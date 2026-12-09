<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Turns the current Aimeos basket into a Cash-on-Delivery order. Shared by the storefront
 * checkout and by manual orders from the merchant console, so both follow the same rules:
 * delivery zone fee, COD service, stock reservation (Aimeos + variants), order flags.
 * Callers validate the customer first; this class only places the order.
 */
final class OrderPlacer
{
    /**
     * @param array{name: string, phone: string, city: string, address: string, notes?: ?string} $customer phone already normalized
     * @param array{success: string, self: string} $urls
     * @throws \DomainException with an Arabic message for the shopper/merchant
     */
    public static function place(array $customer, string $zoneCode, array $urls, string $channel = 'web'): \Aimeos\MShop\Order\Item\Iface
    {
        $zones = Storefront::zones();
        if (!isset($zones[$zoneCode])) {
            throw new \DomainException('هذا المتجر لا يوصّل إلى منطقتك حالياً. اختر منطقة أخرى.');
        }
        $cod = Storefront::codService();
        if (!$cod) {
            throw new \DomainException('هذا المتجر لا يستقبل الطلبات حالياً.');
        }
        [, $country, $state] = DeliveryZones::AREAS[$zones[$zoneCode]['area']];
        $parts = preg_split('/\s+/u', trim($customer['name']), 2);
        $context = Storefront::context();
        $siteId = Storefront::site()->getSiteId();
        AutoOffers::sync();
        $basketCntl = \Aimeos\Controller\Frontend::create($context, 'basket');
        if (!count($basketCntl->get()->getProducts())) {
            throw new \DomainException('السلة فارغة.');
        }
        try {
            $services = \Aimeos\Controller\Frontend::create($context, 'service');
            $basketCntl->deleteAddress('payment')->deleteAddress('delivery')
                ->addAddress('payment', [
                    'order.address.firstname' => $parts[0], 'order.address.lastname' => $parts[1] ?? '',
                    'order.address.mobile' => $customer['phone'], 'order.address.countryid' => $country, 'order.address.state' => $state,
                    'order.address.city' => $customer['city'], 'order.address.address1' => $customer['address'], 'order.address.languageid' => 'ar',
                ])
                ->deleteService('delivery')->deleteService('payment')
                ->addService((clone $services)->uses(['price'])->get($zones[$zoneCode]['id']))
                ->addService($cod);
            $basketCntl->get()->setChannel($channel)->setComment(trim(strip_tags((string) ($customer['notes'] ?? ''))));
            $order = $basketCntl->store();
            OrderRisk::record($siteId, (int) $order->getId(), $customer['phone']);
            VariantStock::take($siteId, (int) $order->getId());
            Notifier::queue($siteId, (int) $order->getId());
            $services->process($order, $cod->getId(), [
                'payment.url-success' => $urls['success'], 'payment.url-self' => $urls['self'], 'payment.url-update' => $urls['success'],
            ], []);
            $basketCntl->clear()->save();
        } catch (\Aimeos\Controller\Frontend\Basket\Exception|\Aimeos\Controller\Frontend\Exception $e) {
            report($e);
            throw new \DomainException('تعذّر إتمام الطلب: '.($e->getCode() === 400 ? 'منطقة التوصيل غير متاحة لهذا العنوان.' : 'تحقق من توفر الكميات وحاول مرة أخرى.'));
        } catch (\Aimeos\MShop\Exception $e) {
            report($e);
            throw new \DomainException('تعذّر إتمام الطلب. تحقق من توفر الكميات وحاول مرة أخرى.');
        }
        return $order;
    }

    /** Options chosen for a product ([attribute id => 1]); throws with Arabic messages per field. */
    public static function options(array $product, array $input): array
    {
        $config = [];
        $missing = [];
        foreach (['size' => 'المقاس', 'color' => 'اللون'] as $type => $label) {
            $values = $product['options'][$type] ?? [];
            if (!$values) { continue; }
            $match = collect($values)->firstWhere('id', (string) ($input[$type] ?? ''));
            if (!$match) { $missing[$type] = 'اختر '.$label.'.'; continue; }
            $config[$match['id']] = 1;
        }
        if ($missing) {
            throw \Illuminate\Validation\ValidationException::withMessages($missing);
        }
        return $config;
    }

    /** Field error when the chosen size/colour has fewer pieces than wanted ([] when fine). */
    public static function shortage(array $product, array $config, int $qty, int $inBasket = 0): array
    {
        if (empty($product['variants'])) { return []; }
        $labels = array_map(fn ($v) => (string) $v, self::chosenLabels($product, $config));
        $left = $product['variants'][VariantStock::key($labels['size'], $labels['color'])] ?? 0;
        if ($left >= $qty + $inBasket) { return []; }
        $what = trim($labels['size'].' '.$labels['color']);
        $msg = $left - $inBasket <= 0 ? 'نفد '.$what.' من المخزون. اختر مقاساً أو لوناً آخر.' : 'المتوفر من '.$what.' '.($left - $inBasket).' فقط.';
        return [!empty($product['options']['size']) ? 'size' : 'color' => $msg];
    }

    /** Labels of the chosen size/colour, for variant stock checks. */
    public static function chosenLabels(array $product, array $config): array
    {
        $labels = ['size' => null, 'color' => null];
        foreach (['size', 'color'] as $type) {
            foreach ($product['options'][$type] ?? [] as $o) {
                if (isset($config[$o['id']])) { $labels[$type] = $o['label']; }
            }
        }
        return $labels;
    }
}
