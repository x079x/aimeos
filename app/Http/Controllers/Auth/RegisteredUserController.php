<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function create(): View
    {
        if (!config('mawkeb.public_registration')) {
            return view('auth.register-closed');
        }
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Onboarding is manual (stores are created from the platform console).
        abort_unless(config('mawkeb.public_registration'), 403);
        $request->merge(['code' => strtolower(trim((string)$request->input('code')))]);
        $this->check($request);

        try {
            $user = $this->user($request);
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->rollbackProvisioning();
            throw $error;
        } catch (\Throwable $error) {
            // Never leave an orphaned store or a half-created merchant account behind.
            $this->rollbackProvisioning();
            report($error);
            throw \Illuminate\Validation\ValidationException::withMessages([
                'code' => 'تعذر إنشاء المتجر حالياً ولم يتم حفظ أي بيانات. حاول مرة أخرى بعد قليل.',
            ]);
        }

        try {
            event(new Registered($user));
        } catch (\Throwable $error) {
            // A mail transport failure must not break an otherwise complete registration;
            // the merchant can request a new verification link from the dashboard.
            report($error);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('mawkeb.dashboard');
    }


    /** Aimeos site item ID created during the current registration, if any. */
    private ?string $provisionedSite = null;

    /** Laravel user ID created during the current registration, if any. */
    private ?string $provisionedUser = null;


    /**
     * Removes everything created by a failed registration attempt.
     * Deleting an Aimeos site also clears all data stored for that site.
     */
    protected function rollbackProvisioning(): void
    {
        if ($this->provisionedUser !== null) {
            try {
                foreach (['users_list', 'users_address', 'users_property'] as $table) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                        \Illuminate\Support\Facades\DB::table($table)->where('parentid', $this->provisionedUser)->delete();
                    }
                }
                User::whereKey($this->provisionedUser)->delete();
            } catch (\Throwable $error) {
                report($error);
            }
        }

        if ($this->provisionedSite !== null) {
            try {
                $context = app('aimeos.context')->get(false);
                \Aimeos\MShop::create($context, 'locale/site')->delete($this->provisionedSite);
            } catch (\Throwable $error) {
                report($error);
            }
        }

        $this->provisionedUser = $this->provisionedSite = null;
    }


    /**
     * Returns the site ID the user should be associated to
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string Site ID
     */
    protected function siteid(Request $request) : string
    {
        $context = app( 'aimeos.context' )->get();
        $manager = \Aimeos\MShop::create( $context, 'locale/site' );

        $site = $request->route( 'site', $request->input( 'site', config( 'shop.mshop.locale.site', 'default' ) ) );
        if (config('app.shop_multishop') && config('app.shop_registration')) { $site = 'default'; }
        $root = $manager->find( $site );
        $siteId = $root->getSiteId();

        if( config( 'app.shop_multishop' ) && config( 'app.shop_registration' ) )
        {
            $code = $request->code;
            $item = $manager->create()->setCode( $code )->setLabel( strip_tags($request->input('store_name', $code)) )->setStatus( 1 );
            $site = $manager->insert( $item, $root->getId() );
            $this->provisionedSite = (string) $site->getId();

            \Aimeos\Setup::use( new \Aimeos\Bootstrap() )->context( $context )->verbose( '' )->up( $code );

            $siteId = $site->getSiteId();
            $locale = \Aimeos\MShop::create($context, 'locale');
            $context->setLocale($locale->create()->setSiteId($siteId));
            $items = $locale->search($locale->filter()->add('locale.siteid', '==', $siteId));
            $target = null;
            foreach ($items as $item) {
                if ($item->getLanguageId() === 'ar' && $item->getCurrencyId() === 'ILS') { $target = $item; break; }
            }
            $locale->save(($target ?? $locale->create())->setSiteId($siteId)->setLanguageId('ar')->setCurrencyId('ILS')->setStatus(1)->setPosition(0));
        }

        return $siteId;
    }


    /**
     * Returns the newly created user
     *
     * @param  \Illuminate\Http\Request $request
     * @return \App\Models\User $user
     */
    protected function user(Request $request) : \App\Models\User
    {
        $user = User::create([
            'name' => strip_tags( $request->input('name') ?: $request->code ),
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'siteid' => $this->siteid($request),
        ]);
        if ($request->filled('mobile')) {
            $user->forceFill(['mobile' => preg_replace('/[^0-9+]/', '', (string) $request->input('mobile'))])->save();
        }
        $this->provisionedUser = (string) $user->getKey();

        if( config( 'app.shop_multishop' ) && config( 'app.shop_registration' ) )
        {
            $context = app( 'aimeos.context' )->get();
            $context->setLocale( \Aimeos\MShop::create( $context, 'locale' )->bootstrap( $request->code ) );

            $manager = \Aimeos\MShop::create( $context, 'customer' );

            $group = \Aimeos\MShop::create( $context, 'group' )->find( config( 'app.shop_permission', 'admin' ) );
            // Aimeos stores the values of setGroups() as list refids and checks them against group IDs.
            $customer = $manager->get( $user->id, ['group'] )->setGroups( [$group->getId()] );

            $manager->save( $customer );
        }

        return $user;
    }


    /**
     * Validates the values entered for the user
     *
     * @param  \Illuminate\Http\Request $request
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function check(Request $request)
    {
        $rules = [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];

        if( config( 'app.shop_multishop' ) && config( 'app.shop_registration' ) ) {
            $rules['name'] = ['required', 'string', 'max:100'];
            $rules['store_name'] = ['required', 'string', 'max:100'];
            $rules['mobile'] = ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{7,18}$/'];
            $rules['code'] = ['required', 'string', 'min:3', 'max:50', 'unique:mshop_locale_site,code', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'not_in:default,admin,merchant,api,www,mail,shop'];
        } else {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        $request->validate($rules);
    }
}
