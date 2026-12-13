<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mawkeb:locale', function () {
    $context = app('aimeos.context')->get(false);
    $manager = \Aimeos\MShop::create($context, 'locale');
    $site = $manager->getSubManager('site')->find('default');
    $context->setLocale($manager->create()->setSiteId($site->getSiteId()));
    $items = $manager->search($manager->filter()->add('locale.siteid', '==', $site->getSiteId()));
    $db = \Illuminate\Support\Facades\DB::class;
    $db::table('mshop_locale_language')->where('id', 'ar')->update(['status' => 1]);
    $db::table('mshop_locale_currency')->where('id', 'ILS')->update(['status' => 1]);
    $target = null;
    foreach ($items as $item) {
        if ($item->getLanguageId() === 'ar' && $item->getCurrencyId() === 'ILS') {
            $target = $item;
            break;
        }
    }
    $manager->save(($target ?? $manager->create())->setLanguageId('ar')->setCurrencyId('ILS')->setStatus(1)->setPosition(0));
    try {
        $manager->bootstrap('default', 'ar', 'ILS', true);
    } catch (\Throwable $e) {
        foreach ($items as $item) {
            $manager->save($item->setStatus(1));
        }
        $this->warn('Restored existing locales: '.$e->getMessage());
    }
    $this->info('Default store locale: ar / ILS');
})->purpose('Configure the MawkeB default store for Arabic and shekels');

Artisan::command('mawkeb:demo-catalog', function () {
    $context = app('aimeos.context')->get(false);
    $context->setLocale(\Aimeos\MShop::create($context, 'locale')->bootstrap('default', 'ar', 'ILS'));
    $siteId = $context->locale()->getSiteId();
    $products = \Aimeos\MShop::create($context, 'index');
    $products->begin();
    try {
        if (\Illuminate\Support\Facades\DB::table('mshop_product')->where('siteid', $siteId)->exists()) {
            $products->commit();
            return;
        }
        $catalog = \Aimeos\MShop::create($context, 'catalog');
        $category = $catalog->search($catalog->filter(true)->add('catalog.siteid', '==', $siteId)->order('catalog.level'))->first();
        $category ??= $catalog->insert($catalog->create()->setCode('mawkeb-demo')->setLabel('منتجات موكب')->setStatus(1));
        $links = \Aimeos\MShop::create($context, 'product/lists');
        foreach (['headphones' => ['سماعات لاسلكية', 89], 'backpack' => ['حقيبة ظهر', 65], 'watch' => ['ساعة يد كلاسيكية', 120]] as $code => [$label, $value]) {
            $product = $products->create()->setType('default')->setCode('mawkeb-demo-'.$code)->setLabel($label)->setStatus(1);
            $mediaManager = \Aimeos\MShop::create($context, 'media');
            $file = public_path('mawkeb-demo/'.$code.'.jpg');
            $upload = new \GuzzleHttp\Psr7\UploadedFile($file, filesize($file), UPLOAD_ERR_OK, $code.'.jpg', 'image/jpeg');
            $media = $mediaManager->upload($mediaManager->create()->setDomain('product')->setType('default'), $upload);
            $price = \Aimeos\MShop::create($context, 'price')->create()->setType('default')->setDomain('product')->setCurrencyId('ILS')->setValue($value)->setQuantity(1);
            foreach (['media' => $media, 'catalog' => $category, 'price' => $price] as $domain => $ref) {
                $product->addListItem($domain, $links->create()->setType('default')->setStatus(1), $ref);
            }
            $product->addStockItem(\Aimeos\MShop::create($context, 'stock')->create()->setType('default')->setStockLevel(25));
            $products->save($product);
        }
        $products->commit();
    } catch (\Throwable $error) {
        $products->rollback();
        throw $error;
    }
})->purpose('Populate an empty default preview shop with three sample products');

Artisan::command('mawkeb:shipments {--limit=20}', function () {
    if (!\Illuminate\Support\Facades\Schema::hasTable('mawkeb_shipments')) {
        return;
    }
    \Illuminate\Support\Facades\Cache::put('mawkeb:worker:last', now()->toIso8601String(), now()->addDay());
    $carrier = \App\Logistics\ShipmentOutbox::carrier();
    $activated = \App\Logistics\ShipmentOutbox::activate($carrier);
    $calls = \App\Logistics\ShipmentOutbox::process($carrier, max(1, (int) $this->option('limit')));
    if ($activated || $calls) {
        $this->info("MAWKEB shipments: activated {$activated}, carrier calls {$calls} ({$carrier->name()})");
    }
})->purpose('Submit queued MAWKEB shipments to the configured carrier with retries');

Artisan::command('mawkeb:repair-groups', function () {
    // Registrations before 2026-12-08 linked merchants to their group by code instead of ID,
    // so Aimeos never recognised them as store admins. Re-point those links to the group ID
    // of the same site. Idempotent; touches only group links whose refid is a group code.
    $rows = \Illuminate\Support\Facades\DB::table('users_list as l')
        ->join('mshop_group as g', function ($join) {
            $join->on('g.code', '=', 'l.refid')->on('g.siteid', '=', 'l.siteid');
        })
        ->where('l.domain', 'group')
        ->get(['l.id', 'l.parentid', 'l.siteid', 'l.refid', 'g.id as group_id']);
    $fixed = 0;
    foreach ($rows as $row) {
        $exists = \Illuminate\Support\Facades\DB::table('users_list')->where('parentid', $row->parentid)
            ->where('siteid', $row->siteid)->where('domain', 'group')->where('refid', (string) $row->group_id)->exists();
        if ($exists) {
            \Illuminate\Support\Facades\DB::table('users_list')->where('id', $row->id)->delete();
        } else {
            \Illuminate\Support\Facades\DB::table('users_list')->where('id', $row->id)->update(['refid' => (string) $row->group_id, 'key' => 'group|default|'.$row->group_id]);
        }
        $fixed++;
    }
    $this->info("MAWKEB group links repaired: {$fixed}");
})->purpose('Repair merchant group links stored by code instead of group ID');

Artisan::command('mawkeb:platform-admins', function () {
    // Grants platform-administrator rights to the verified accounts listed in MAWKEB_PLATFORM_ADMINS
    // (comma separated e-mails). Never removes rights automatically; every grant is audited.
    $emails = array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('MAWKEB_PLATFORM_ADMINS', ''))));
    foreach ($emails as $email) {
        $user = \App\Models\User::whereRaw('lower(email) = ?', [$email])->whereNotNull('email_verified_at')->first();
        if (!$user || $user->superuser) { continue; }
        $user->forceFill(['superuser' => 1])->save();
        if (\Illuminate\Support\Facades\Schema::hasTable('mawkeb_audit_log')) {
            \Illuminate\Support\Facades\DB::table('mawkeb_audit_log')->insert(['actor_email' => 'system:MAWKEB_PLATFORM_ADMINS', 'action' => 'user.grant_platform_admin',
                'target_type' => 'user', 'target_id' => (string) $user->id, 'data' => json_encode(['email' => $user->email]), 'created_at' => now()]);
        }
        $this->info('MAWKEB platform admin granted: user '.$user->id);
    }
})->purpose('Grant platform admin rights to verified users listed in MAWKEB_PLATFORM_ADMINS');

Artisan::command('mawkeb:notify', function () {
    if (!\App\Support\Notifier::enabled()) {
        $this->line('Telegram notifications are off (no bot token).');
        return 0;
    }
    try {
        $linked = \App\Support\Notifier::collectLinks();
        [$sent, $failed] = \App\Support\Notifier::sendPending();
        $this->line("Telegram: linked={$linked} sent={$sent} failed={$failed}");
    } catch (\Throwable $e) {
        report($e);
        $this->error('Telegram run failed: '.$e->getMessage());
        return 1;
    }
    return 0;
})->purpose('Link merchant Telegram chats and send queued new-order messages');

/*
 * Lists platform admins and the default store's team (emails only, never passwords), and, when
 * MAWKEB_ACCESS_RESET="email=password;email2=password2" is set, sets those passwords. Meant for
 * one deploy only: remove the variable right after (it would reset the passwords on every start).
 */
Artisan::command('mawkeb:access', function () {
    $default = (string) config('mawkeb.default_store', 'sadeem');
    $siteId = (string) DB::table('mshop_locale_site')->where('code', $default)->value('siteid');
    $users = DB::table('users')->where('superuser', '>', 0)->orWhere(fn ($q) => $q->where('siteid', $siteId)->where('siteid', '!=', ''))->orderBy('id')->get();
    foreach ($users as $u) {
        $this->line('MAWKEB ACCESS: '.($u->superuser ? 'platform-admin' : 'store '.$default.' '.($u->mawkeb_role ?? 'owner')).' '.$u->email.($u->mawkeb_disabled_at ? ' (disabled)' : ''));
    }
    $raw = (string) env('MAWKEB_ACCESS_RESET', '');
    if ($raw === '') { return 0; }
    foreach (array_filter(explode(';', $raw)) as $pair) {
        [$email, $password] = array_pad(explode('=', $pair, 2), 2, '');
        $user = \App\Models\User::where('email', trim($email))->first();
        if (!$user || strlen($password) < 10) { $this->warn('MAWKEB ACCESS: skipped '.trim($email)); continue; }
        $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password), 'email_verified_at' => $user->email_verified_at ?? now(), 'mawkeb_disabled_at' => null])->save();
        $this->line('MAWKEB ACCESS: password set for '.$user->email);
    }
    return 0;
})->purpose('List platform/demo accounts and apply a one-time password reset from MAWKEB_ACCESS_RESET');
