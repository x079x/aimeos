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
    $target = null;
    foreach ($items as $item) {
        if ($item->getLanguageId() === 'ar' && $item->getCurrencyId() === 'ILS') {
            $target = $item;
            break;
        }
    }
    $manager->save(($target ?? $manager->create())->setLanguageId('ar')->setCurrencyId('ILS')->setStatus(1)->setPosition(0));
    foreach ($items as $item) {
        if ($item->getLanguageId() !== 'ar' || $item->getCurrencyId() !== 'ILS') {
            $manager->save($item->setStatus(0));
        }
    }
    $this->info('Default store locale: ar / ILS');
})->purpose('Configure the MawkeB default store for Arabic and shekels');
