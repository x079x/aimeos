<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * New-order messages to merchants over Telegram (Bot API: sendMessage / getUpdates).
 * Orders are queued at placement and sent by `php artisan mawkeb:notify` (background worker),
 * so a slow or failing Telegram never delays a shopper's checkout.
 */
final class Notifier
{
    public const MAX_ATTEMPTS = 5;

    public static function enabled(): bool
    {
        return (string) config('mawkeb.telegram.token') !== '' && (string) config('mawkeb.telegram.username') !== '';
    }

    /** Queues a message when the store has at least one linked Telegram chat. */
    public static function queue(string $siteId, int $orderId): void
    {
        if (!self::enabled() || !DB::table('mawkeb_telegram_links')->where('siteid', $siteId)->whereNotNull('chat_id')->exists()) {
            return;
        }
        DB::table('mawkeb_notifications')->insertOrIgnore([
            'siteid' => $siteId, 'order_id' => $orderId, 'channel' => 'telegram', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** A personal deep link (t.me/<bot>?start=<token>) that links the user's chat to the store. */
    public static function linkFor(string $siteId, int $userId): ?string
    {
        if (!self::enabled()) { return null; }
        $row = DB::table('mawkeb_telegram_links')->where('siteid', $siteId)->where('user_id', $userId)->whereNull('chat_id')->first();
        $token = $row->token ?? Str::random(32);
        if (!$row) {
            DB::table('mawkeb_telegram_links')->insert(['siteid' => $siteId, 'user_id' => $userId, 'token' => $token, 'created_at' => now(), 'updated_at' => now()]);
        }
        return 'https://t.me/'.config('mawkeb.telegram.username').'?start='.$token;
    }

    private static function api(string $method, array $payload): array
    {
        $response = Http::timeout(8)->asJson()->post('https://api.telegram.org/bot'.config('mawkeb.telegram.token').'/'.$method, $payload);
        $body = (array) $response->json();
        if (!$response->ok() || empty($body['ok'])) {
            throw new \RuntimeException('Telegram '.$method.' failed: HTTP '.$response->status().' '.mb_substr((string) ($body['description'] ?? ''), 0, 200));
        }
        return $body;
    }

    /** Reads /start <token> messages and stores the chat id of the matching link. */
    public static function collectLinks(): int
    {
        $offset = (int) cache()->get('mawkeb_telegram_offset', 0);
        $updates = self::api('getUpdates', ['offset' => $offset, 'timeout' => 0, 'allowed_updates' => ['message']])['result'] ?? [];
        $linked = 0;
        foreach ($updates as $u) {
            $offset = max($offset, (int) $u['update_id'] + 1);
            $text = trim((string) ($u['message']['text'] ?? ''));
            $chat = $u['message']['chat'] ?? null;
            if (!$chat || !preg_match('/^\/start\s+([A-Za-z0-9]{32})$/', $text, $m)) { continue; }
            $row = DB::table('mawkeb_telegram_links')->where('token', $m[1])->whereNull('chat_id')->where('created_at', '>=', now()->subDays(2))->first();
            if (!$row) { continue; }
            $name = trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? '')) ?: ($chat['title'] ?? '');
            DB::table('mawkeb_telegram_links')->where('id', $row->id)->update(['chat_id' => (string) $chat['id'], 'chat_name' => mb_substr($name, 0, 120), 'linked_at' => now(), 'updated_at' => now()]);
            $store = (string) DB::table('mshop_locale_site')->where('siteid', $row->siteid)->value('label');
            self::api('sendMessage', ['chat_id' => $chat['id'], 'text' => 'تم ربط إشعارات الطلبات لمتجر «'.$store.'». سيصلك هنا كل طلب جديد.']);
            $linked++;
        }
        cache()->forever('mawkeb_telegram_offset', $offset);
        return $linked;
    }

    public static function message(string $siteId, int $orderId): ?string
    {
        $order = DB::table('mshop_order')->where('siteid', $siteId)->where('id', $orderId)->first();
        if (!$order) { return null; }
        $addr = DB::table('mshop_order_address')->where('siteid', $siteId)->where('parentid', $orderId)->orderByRaw("case when type = 'payment' then 0 else 1 end")->first();
        $items = DB::table('mshop_order_product')->where('siteid', $siteId)->where('parentid', $orderId)->where('prodcode', '!=', Coupons::REBATE_CODE)->orderBy('pos')
            ->get(['name', 'quantity'])->map(fn ($p) => '• '.$p->name.' × '.rtrim(rtrim(number_format((float) $p->quantity, 2, '.', ''), '0'), '.'))->implode("\n");
        $zone = (string) DB::table('mshop_order_service')->where('siteid', $siteId)->where('parentid', $orderId)->where('type', 'delivery')->value('name');
        $total = number_format((float) $order->price + (float) $order->costs, 2);
        return "🛍 طلب جديد #{$orderId}\n"
            .trim(($addr->firstname ?? '').' '.($addr->lastname ?? ''))." — ".($addr->mobile ?? '')."\n"
            .trim($zone.' · '.($addr->city ?? ''), ' ·')."\n{$items}\n"
            ."المبلغ عند الاستلام: {$total} ₪\n"
            .url('/merchant/orders/'.$orderId);
    }

    /** Sends queued messages; returns [sent, failed]. */
    public static function sendPending(int $limit = 30): array
    {
        $sent = $failed = 0;
        $rows = DB::table('mawkeb_notifications')->whereNull('sent_at')->where('attempts', '<', self::MAX_ATTEMPTS)->orderBy('id')->limit($limit)->get();
        foreach ($rows as $row) {
            try {
                $text = self::message($row->siteid, (int) $row->order_id);
                foreach (DB::table('mawkeb_telegram_links')->where('siteid', $row->siteid)->whereNotNull('chat_id')->pluck('chat_id') as $chat) {
                    if ($text !== null) { self::api('sendMessage', ['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => true]); }
                }
                DB::table('mawkeb_notifications')->where('id', $row->id)->update(['sent_at' => now(), 'attempts' => $row->attempts + 1, 'last_error' => null, 'updated_at' => now()]);
                $sent++;
            } catch (\Throwable $e) {
                DB::table('mawkeb_notifications')->where('id', $row->id)->update(['attempts' => $row->attempts + 1, 'last_error' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => now()]);
                $failed++;
            }
        }
        return [$sent, $failed];
    }
}
