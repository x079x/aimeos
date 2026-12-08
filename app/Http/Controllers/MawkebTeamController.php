<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TeamRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Merchant team (invite links + roles) and every member's own account settings.
 *
 * Invitations: there is no mail transport yet, so the owner gets a single-use link
 * (7 days) to share with the employee. Only a SHA-256 hash of the token is stored.
 * Accepting the link creates an account already marked verified: possession of a link
 * the owner sent to that person is the proof, and the e-mail is the one the owner typed.
 * Every team change is written to mawkeb_audit_log.
 */
class MawkebTeamController extends MawkebMerchantController
{
    private const INVITE_DAYS = 7;

    private function audit(Request $request, string $action, string $targetType, string $targetId, array $data = []): void
    {
        DB::table('mawkeb_audit_log')->insert([
            'actor_id' => $request->user()?->id, 'actor_email' => $request->user()?->email, 'action' => $action,
            'target_type' => $targetType, 'target_id' => $targetId, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'ip' => $request->ip(), 'created_at' => now(),
        ]);
    }

    /** Store owner: first non-staff account of the site. */
    private function ownerId(string $siteId): ?int
    {
        $id = DB::table('users')->where('siteid', $siteId)->whereNull('mawkeb_role')->where('superuser', 0)->min('id');
        return $id === null ? null : (int) $id;
    }

    private function members(string $siteId)
    {
        $owner = $this->ownerId($siteId);
        return DB::table('users')->where('siteid', $siteId)
            ->where(fn ($q) => $q->whereNotNull('mawkeb_role')->orWhere('id', $owner))
            ->orderByRaw('mawkeb_role is not null')->orderBy('id')
            ->get(['id', 'name', 'email', 'mobile', 'mawkeb_role', 'mawkeb_disabled_at', 'created_at']);
    }

    private function member(Request $request, string $siteId, int $id): object
    {
        $row = DB::table('users')->where('id', $id)->where('siteid', $siteId)->whereNotNull('mawkeb_role')->first();
        abort_unless($row, 404);
        abort_if((int) $row->id === (int) $request->user()->id, 403);
        return $row;
    }

    public function index(Request $request)
    {
        $site = $this->site($request);
        $invites = DB::table('mawkeb_invitations')->where('siteid', (string) $site->siteid)
            ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())
            ->orderByDesc('id')->get();
        return view('mawkeb.team', [
            'site' => $site, 'members' => $this->members((string) $site->siteid), 'invites' => $invites,
            'roles' => TeamRoles::ROLES, 'assignable' => TeamRoles::assignable(), 'permissions' => TeamRoles::PERMISSIONS,
            'active' => 'settings', 'settingsTab' => 'team',
        ]);
    }

    public function invite(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate([
            'method' => ['nullable', 'in:account,link'],
            'email' => ['required', 'email', 'max:191'],
            'name' => ['nullable', 'string', 'max:80', 'required_if:method,account'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'role' => ['required', \Illuminate\Validation\Rule::in(array_keys(TeamRoles::assignable()))],
        ], ['email.required' => 'اكتب بريد الموظف.', 'email.email' => 'البريد الإلكتروني غير صحيح.', 'role.required' => 'اختر الصلاحية.',
            'name.required_if' => 'اكتب اسم الموظف.', 'password.min' => 'كلمة المرور 8 أحرف على الأقل.']);
        $email = strtolower(trim($data['email']));
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return back()->withInput()->withErrors(['email' => 'هذا البريد مستخدم بحساب آخر في المنصة. استخدم بريداً مختلفاً للموظف.']);
        }
        $siteId = (string) $site->siteid;
        if (($data['method'] ?? 'account') === 'account') {
            // Manual onboarding: the owner creates the account and hands the password over.
            $password = $data['password'] ?: MawkebPlatformController::generatePassword();
            $user = User::create(['name' => strip_tags($data['name']), 'email' => $email, 'password' => Hash::make($password), 'siteid' => $siteId]);
            $user->forceFill(['mawkeb_role' => $data['role'], 'email_verified_at' => now()])->save();
            try {
                \App\Support\StoreProvisioner::linkAdminGroup($user, $site->code);
            } catch (\Throwable $e) {
                report($e);
                \App\Support\StoreProvisioner::deleteUser($user->id);
                return back()->withInput()->withErrors(['email' => 'تعذّر إنشاء الحساب الآن. حاول مرة أخرى.']);
            }
            $this->audit($request, 'team.member_created', 'user', (string) $user->id, ['email' => $email, 'role' => $data['role'], 'siteid' => $siteId]);
            return redirect()->route('mawkeb.team')->with('credentials', ['name' => $user->name, 'email' => $email, 'password' => $password, 'login' => route('login', ['locale' => 'ar', 'site' => 'default'])])
                ->with('success', 'تم إنشاء حساب '.$user->name.'.');
        }
        DB::table('mawkeb_invitations')->where('siteid', $siteId)->whereRaw('lower(email) = ?', [$email])
            ->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        $token = Str::random(40);
        $id = DB::table('mawkeb_invitations')->insertGetId([
            'siteid' => $siteId, 'email' => $email, 'name' => $data['name'] ? strip_tags($data['name']) : null, 'role' => $data['role'],
            'token_hash' => hash('sha256', $token), 'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(self::INVITE_DAYS), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->audit($request, 'team.invite', 'invitation', (string) $id, ['email' => $email, 'role' => $data['role'], 'siteid' => $siteId]);
        return redirect()->route('mawkeb.team')->with('invite_link', route('mawkeb.team.join', $token))->with('invite_email', $email)
            ->with('success', 'تم إنشاء رابط الدعوة. أرسله للموظف.');
    }

    public function revoke(Request $request, string $id)
    {
        $site = $this->site($request);
        $n = DB::table('mawkeb_invitations')->where('id', (int) $id)->where('siteid', (string) $site->siteid)
            ->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
        abort_unless($n, 404);
        $this->audit($request, 'team.invite_revoked', 'invitation', $id);
        return back()->with('success', 'تم إلغاء الدعوة، والرابط لم يعد يعمل.');
    }

    public function update(Request $request, string $id)
    {
        $site = $this->site($request);
        $row = $this->member($request, (string) $site->siteid, (int) $id);
        $data = $request->validate([
            'role' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(TeamRoles::assignable()))],
            'status' => ['nullable', 'in:active,disabled'],
            'reset_password' => ['nullable', 'in:1'],
        ]);
        if (!empty($data['reset_password'])) {
            $password = MawkebPlatformController::generatePassword();
            DB::table('users')->where('id', $row->id)->update(['password' => Hash::make($password), 'remember_token' => Str::random(60), 'updated_at' => now()]);
            DB::table('sessions')->where('user_id', $row->id)->delete();
            $this->audit($request, 'team.password_reset', 'user', (string) $row->id);
            return back()->with('credentials', ['name' => $row->name, 'email' => $row->email, 'password' => $password, 'login' => route('login', ['locale' => 'ar', 'site' => 'default'])])
                ->with('success', 'تم تعيين كلمة مرور جديدة لـ '.$row->name.'.');
        }
        $changes = [];
        if (!empty($data['role']) && $data['role'] !== $row->mawkeb_role) { $changes['mawkeb_role'] = $data['role']; }
        if (($data['status'] ?? null) === 'disabled' && !$row->mawkeb_disabled_at) { $changes['mawkeb_disabled_at'] = now(); }
        if (($data['status'] ?? null) === 'active' && $row->mawkeb_disabled_at) { $changes['mawkeb_disabled_at'] = null; }
        if ($changes) {
            DB::table('users')->where('id', $row->id)->update($changes + ['updated_at' => now()]);
            if (array_key_exists('mawkeb_disabled_at', $changes) && $changes['mawkeb_disabled_at']) {
                DB::table('sessions')->where('user_id', $row->id)->delete();
            }
            $this->audit($request, 'team.member_updated', 'user', (string) $row->id, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format(DATE_ATOM) : $v, $changes));
        }
        $msg = isset($changes['mawkeb_disabled_at']) ? ($changes['mawkeb_disabled_at'] ? 'تم إيقاف الحساب وتسجيل خروجه.' : 'تم تفعيل الحساب.') : 'تم تحديث الصلاحية.';
        return back()->with('success', $changes ? $msg : 'لا توجد تغييرات.');
    }

    public function remove(Request $request, string $id)
    {
        $site = $this->site($request);
        $row = $this->member($request, (string) $site->siteid, (int) $id);
        DB::transaction(function () use ($row) {
            DB::table('sessions')->where('user_id', $row->id)->delete();
            foreach (['users_list', 'users_address', 'users_property'] as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    DB::table($table)->where('parentid', $row->id)->delete();
                }
            }
            DB::table('users')->where('id', $row->id)->delete();
        });
        $this->audit($request, 'team.member_removed', 'user', (string) $row->id, ['email' => $row->email, 'role' => $row->mawkeb_role]);
        return back()->with('success', 'تمت إزالة '.$row->name.' من الفريق.');
    }

    /* ------------------------------------------------------------------ account */

    public function account(Request $request)
    {
        $site = $this->site($request);
        $user = $request->user();
        $sessions = config('session.driver') === 'database'
            ? DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            : collect();
        return view('mawkeb.account', [
            'site' => $site, 'user' => $user, 'sessions' => $sessions, 'currentSession' => $request->session()->getId(),
            'roleLabel' => TeamRoles::label($user), 'active' => 'settings', 'settingsTab' => 'account',
        ]);
    }

    public function updateProfile(Request $request)
    {
        $this->site($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
        ], ['name.required' => 'اكتب اسمك.', 'mobile.regex' => 'رقم الجوال غير صحيح.']);
        $request->user()->forceFill(['name' => strip_tags($data['name']), 'mobile' => preg_replace('/[^0-9+]/', '', (string) ($data['mobile'] ?? ''))])->save();
        return back()->with('success', 'تم حفظ بياناتك.');
    }

    public function updatePassword(Request $request)
    {
        $this->site($request);
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ], [
            'current_password.required' => 'اكتب كلمة المرور الحالية.', 'current_password.current_password' => 'كلمة المرور الحالية غير صحيحة.',
            'password.required' => 'اكتب كلمة المرور الجديدة.', 'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.', 'password.different' => 'اختر كلمة مرور مختلفة عن الحالية.',
        ]);
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($request->input('password')), 'remember_token' => Str::random(60)])->save();
        $this->dropOtherSessions($request);
        $this->audit($request, 'account.password_changed', 'user', (string) $user->id);
        return back()->with('success', 'تم تغيير كلمة المرور، وتم تسجيل الخروج من الأجهزة الأخرى.');
    }

    public function logoutOthers(Request $request)
    {
        $this->site($request);
        $request->validateWithBag('sessions', ['current_password' => ['required', 'current_password']], [
            'current_password.required' => 'اكتب كلمة المرور للتأكيد.', 'current_password.current_password' => 'كلمة المرور غير صحيحة.',
        ]);
        $this->dropOtherSessions($request);
        return back()->with('success', 'تم تسجيل الخروج من كل الأجهزة الأخرى.');
    }

    private function dropOtherSessions(Request $request): void
    {
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        }
        $request->session()->regenerate();
    }

    /* ------------------------------------------------------------------ public invitation */

    private function invitation(string $token): ?object
    {
        $inv = DB::table('mawkeb_invitations')->where('token_hash', hash('sha256', $token))->first();
        if (!$inv || $inv->accepted_at || $inv->revoked_at || now()->greaterThan($inv->expires_at)) {
            return null;
        }
        $inv->site = DB::table('mshop_locale_site')->where('siteid', $inv->siteid)->where('status', 1)->first();
        return $inv->site ? $inv : null;
    }

    public function showInvitation(Request $request, string $token)
    {
        return view('mawkeb.team-join', ['inv' => $this->invitation($token), 'token' => $token, 'roles' => TeamRoles::ROLES]);
    }

    public function acceptInvitation(Request $request, string $token)
    {
        $inv = $this->invitation($token);
        if (!$inv) {
            return redirect()->route('mawkeb.team.join', $token);
        }
        if (Auth::check()) {
            return back()->withErrors(['name' => 'أنت مسجّل دخول بحساب آخر. سجّل الخروج أولاً ثم افتح الرابط من جديد.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'mobile' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 \-]{8,18}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'اكتب اسمك.', 'mobile.regex' => 'رقم الجوال غير صحيح.', 'password.required' => 'اختر كلمة مرور.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.', 'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
        ]);
        if (User::whereRaw('lower(email) = ?', [strtolower($inv->email)])->exists()) {
            return back()->withErrors(['name' => 'هذا البريد مسجّل مسبقاً. اطلب من صاحب المتجر دعوة ببريد آخر.']);
        }
        $user = DB::transaction(function () use ($inv, $data) {
            $claimed = DB::table('mawkeb_invitations')->where('id', $inv->id)->whereNull('accepted_at')->whereNull('revoked_at')
                ->update(['accepted_at' => now(), 'updated_at' => now()]);
            abort_unless($claimed === 1, 409);
            $user = User::create(['name' => strip_tags($data['name']), 'email' => $inv->email, 'password' => Hash::make($data['password']), 'siteid' => $inv->siteid]);
            $user->forceFill([
                'mawkeb_role' => $inv->role, 'email_verified_at' => now(),
                'mobile' => preg_replace('/[^0-9+]/', '', (string) ($data['mobile'] ?? '')),
            ])->save();
            return $user;
        });
        // Aimeos uses its own DB connection, so the group link must happen after the commit above.
        try {
            $context = app('aimeos.context')->get(false);
            $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap($inv->site->code, 'ar', 'ILS'));
            $context->setI18n(app('aimeos.i18n')->get(['ar', 'en']));
            $group = \Aimeos\MShop::create($context, 'group')->find(config('app.shop_permission', 'admin'));
            $customers = \Aimeos\MShop::create($context, 'customer');
            $customers->save($customers->get($user->id, ['group'])->setGroups([$group->getId()]));
        } catch (\Throwable $e) {
            report($e);
            foreach (['users_list', 'users_address', 'users_property'] as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) { DB::table($table)->where('parentid', $user->id)->delete(); }
            }
            DB::table('users')->where('id', $user->id)->delete();
            DB::table('mawkeb_invitations')->where('id', $inv->id)->update(['accepted_at' => null, 'updated_at' => now()]);
            return back()->withInput()->withErrors(['name' => 'تعذّر إنشاء الحساب الآن. حاول مرة أخرى بعد قليل.']);
        }
        DB::table('mawkeb_audit_log')->insert([
            'actor_id' => $user->id, 'actor_email' => $user->email, 'action' => 'team.invite_accepted', 'target_type' => 'invitation',
            'target_id' => (string) $inv->id, 'data' => json_encode(['role' => $inv->role, 'siteid' => $inv->siteid]), 'ip' => $request->ip(), 'created_at' => now(),
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('mawkeb.dashboard')->with('success', 'أهلاً بك في فريق '.$inv->site->label.'.');
    }
}
