<?php
namespace App\Http\Controllers;

use App\Support\Coupons;
use App\Support\ProductExtras;
use App\Support\ProductOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Product CSV export/import and bulk price tools. Import rows go through the same
 * storeProduct/updateProduct code as the product form, so validation and site checks match.
 */
class MawkebCatalogController extends MawkebMerchantController
{
    /** CSV column => [Arabic header, accepted header aliases]. */
    public const COLUMNS = [
        'code' => ['الكود', ['code', 'sku', 'رمز المنتج']],
        'name' => ['الاسم', ['name', 'label', 'اسم المنتج']],
        'price' => ['السعر', ['price']],
        'original_price' => ['السعر قبل الخصم', ['original_price', 'compare_at_price']],
        'stock' => ['الكمية', ['stock', 'quantity', 'المخزون']],
        'status' => ['منشور', ['status', 'published']],
        'categories' => ['الأقسام', ['categories', 'category', 'القسم']],
        'sizes' => ['المقاسات', ['sizes', 'size']],
        'colors' => ['الألوان', ['colors', 'color']],
        'description' => ['الوصف', ['description']],
        'image_url' => ['رابط الصورة', ['image', 'image_url', 'الصورة']],
        'tags' => ['كلمات مفتاحية', ['tags', 'الوسوم']],
        'specs' => ['المواصفات', ['specs', 'specifications']],
    ];
    public const MAX_ROWS = 500;

    private function context(object $site)
    {
        return \App\Support\Storefront::forStore($site->code);
    }

    /* ---------------------------------------------------------------- export */

    public function export(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $context = $this->context($site);
        $manager = \Aimeos\MShop::create($context, 'product');
        $template = $request->query('template') === '1';
        return response()->streamDownload(function () use ($manager, $siteId, $template) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(239).chr(187).chr(191));
            fputcsv($out, array_map(fn ($c) => $c[0], self::COLUMNS), ',', '"', '');
            $safe = fn ($v) => preg_match('/^([[:space:]]*[=+@-]|[[:cntrl:]])/', (string) $v) ? "'".$v : (string) $v;
            if ($template) {
                fputcsv($out, ['', 'قميص قطن صيفي', '89', '120', '10', 'نعم', 'رجالي؛ صيفي', 'S، M، L', 'أبيض، كحلي', 'قميص مريح بقصة عادية', '', 'قطن، صيفي', 'الخامة: قطن 100٪؛ بلد الصنع: تركيا'], ',', '"', '');
                fclose($out);
                return;
            }
            $cats = DB::table('mshop_catalog')->where('siteid', $siteId)->pluck('label', 'id');
            $filter = $manager->filter()->add('product.siteid', '==', $siteId)->add('product.code', '!=', Coupons::REBATE_CODE)->order('product.id');
            $cursor = $manager->cursor($filter);
            while ($items = $manager->iterate($cursor, ['price', 'stock', 'text', 'catalog', 'media', 'attribute'])) {
                foreach ($items as $item) {
                    $price = $item->getRefItems('price', 'default', 'default')->first();
                    $value = $price ? (float) $price->getValue() : null;
                    $original = $price && (float) $price->getRebate() > 0 ? $value + (float) $price->getRebate() : null;
                    $stock = $item->getStockItems('default')->first();
                    $opts = ProductOptions::current($item);
                    $mk = (array) ($item->getConfig()['mawkeb'] ?? []);
                    $media = $item->getRefItems('media', 'default', 'default')->first();
                    $catNames = $item->getListItems('catalog', 'default', null, false)->map(fn ($l) => $cats[$l->getRefId()] ?? null)->filter()
                        ->filter(fn ($n) => $n !== null)->values()->all();
                    $desc = $item->getRefItems('text', 'long', 'default')->first();
                    fputcsv($out, array_map($safe, [
                        $item->getCode(), $item->getLabel(), $value !== null ? number_format($value, 2, '.', '') : '', $original ? number_format($original, 2, '.', '') : '',
                        $stock && $stock->getStockLevel() !== null ? (int) $stock->getStockLevel() : '', $item->getStatus() > 0 ? 'نعم' : 'لا',
                        implode('؛ ', array_slice($catNames, 1) ?: $catNames), implode('، ', $opts['size']), implode('، ', $opts['color']),
                        $desc ? html_entity_decode(strip_tags($desc->getContent()), ENT_QUOTES, 'UTF-8') : '',
                        $media ? \App\Support\StoreBrand::mediaUrl($media->getUrl()) : '', implode('، ', (array) ($mk['tags'] ?? [])),
                        implode('؛ ', array_map(fn ($r) => $r[0].': '.$r[1], (array) ($mk['specs'] ?? []))),
                    ]), ',', '"', '');
                }
            }
            fclose($out);
        }, ($template ? 'products-template' : 'products-'.now()->format('Y-m-d')).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /* ---------------------------------------------------------------- import */

    public function importForm(Request $request)
    {
        $site = $this->site($request);
        return view('mawkeb.products-import', ['site' => $site, 'columns' => self::COLUMNS, 'report' => session('import_report'), 'active' => 'products']);
    }

    /** Reads the uploaded CSV into [line => [column => value]]. */
    private function readCsv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1256'); // Arabic Excel default
        }
        $first = strtok($raw, "\n");
        $delimiter = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : (substr_count((string) $first, "\t") > substr_count((string) $first, ',') ? "\t" : ',');
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $header = fgetcsv($fh, 0, $delimiter, '"', '') ?: [];
        $map = [];
        foreach ($header as $i => $h) {
            $h = mb_strtolower(trim((string) $h));
            foreach (self::COLUMNS as $key => [$ar, $aliases]) {
                if ($h === mb_strtolower($ar) || in_array($h, $aliases, true)) { $map[$i] = $key; }
            }
        }
        if (!in_array('name', $map, true)) {
            throw ValidationException::withMessages(['file' => 'لم نجد عمود «الاسم» في السطر الأول. حمّل القالب واستخدم نفس العناوين.']);
        }
        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($fh, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) { continue; }
            $row = [];
            foreach ($map as $i => $key) { $row[$key] = trim((string) ($cells[$i] ?? '')); }
            $rows[$line] = $row;
            if (count($rows) > self::MAX_ROWS) {
                throw ValidationException::withMessages(['file' => 'الملف فيه أكثر من '.self::MAX_ROWS.' منتج. قسّمه إلى أكثر من ملف.']);
            }
        }
        fclose($fh);
        return $rows;
    }

    private static function number(?string $v): ?string
    {
        $v = strtr(trim((string) $v), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', ',' => '', '₪' => '', ' ' => '']);
        return $v === '' ? null : $v;
    }

    private static function list(?string $v): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;؛]+/u', (string) $v)), fn ($x) => $x !== ''));
    }

    /** Category ids for names, creating missing ones under the store root. */
    private function categoryIds(object $site, array $names, $context): array
    {
        $ids = [];
        $root = DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', 0)->value('id');
        $manager = \Aimeos\MShop::create($context, 'catalog');
        foreach ($names as $name) {
            $name = mb_substr(strip_tags($name), 0, 60);
            $id = DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)->whereRaw('lower(label) = ?', [mb_strtolower($name)])->value('id');
            if (!$id && $root && DB::table('mshop_catalog')->where('siteid', $site->siteid)->where('level', '>', 0)->count() < 50) {
                $id = $manager->insert($manager->create()->setCode('cat-'.Str::lower(Str::random(8)))->setLabel($name)->setStatus(1), (string) $root)->getId();
                $context->cache()->deleteByTags(['catalog']);
            }
            if ($id) { $ids[] = (int) $id; }
        }
        return $ids;
    }

    /** Downloads a product image from a public https URL (no private/internal hosts). */
    private function fetchImage(string $url): \Illuminate\Http\UploadedFile
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || $host === '' || filter_var($host, FILTER_VALIDATE_IP) || $host === 'localhost' || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
            throw new \DomainException('رابط الصورة يجب أن يبدأ بـ https ومن موقع عام.');
        }
        foreach ((array) @gethostbynamel($host) as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \DomainException('رابط الصورة غير مسموح.');
            }
        }
        $response = \Illuminate\Support\Facades\Http::timeout(15)->withOptions(['allow_redirects' => false])->get($url);
        $type = strtolower(strtok((string) $response->header('Content-Type'), ';'));
        if (!$response->ok() || !in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true) || strlen($response->body()) > 4 * 1024 * 1024) {
            throw new \DomainException('تعذّر تحميل الصورة (JPG أو PNG أو WEBP حتى 4 ميغابايت).');
        }
        $path = tempnam(sys_get_temp_dir(), 'mkimg');
        file_put_contents($path, $response->body());
        return new \Illuminate\Http\UploadedFile($path, 'image.'.explode('/', $type)[1], $type, null, true);
    }

    public function import(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']], [
            'file.required' => 'اختر ملف CSV.', 'file.mimes' => 'الملف يجب أن يكون CSV (احفظه من Excel بصيغة CSV UTF-8).', 'file.max' => 'حجم الملف حتى 2 ميغابايت.',
        ]);
        $rows = $this->readCsv($request->file('file')->getRealPath());
        $context = $this->context($site);
        $report = ['created' => 0, 'updated' => 0, 'errors' => []];
        foreach ($rows as $line => $row) {
            try {
                $this->importRow($request, $site, $row, $context, $report);
            } catch (ValidationException $e) {
                $report['errors'][] = [$line, $row['name'] ?? '', self::arabicError($e)];
            } catch (\DomainException $e) {
                $report['errors'][] = [$line, $row['name'] ?? '', $e->getMessage()];
            } catch (\Throwable $e) {
                report($e);
                $report['errors'][] = [$line, $row['name'] ?? '', 'تعذّر حفظ هذا المنتج.'];
            }
        }
        $context->cache()->deleteByTags(['product', 'catalog']);
        $report['errors'] = array_slice($report['errors'], 0, 200);
        return redirect()->route('mawkeb.products.import')->with('import_report', $report);
    }

    private static function arabicError(ValidationException $e): string
    {
        $field = (string) array_key_first($e->errors());
        $message = (string) collect($e->errors())->flatten()->first();
        if (preg_match('/\p{Arabic}/u', $message)) { return $message; }
        return [
            'label' => 'اسم المنتج مطلوب (حتى 255 حرفاً).', 'price' => 'السعر يجب أن يكون رقماً مثل 89 أو 89.50.',
            'original_price' => 'السعر قبل الخصم يجب أن يكون رقماً أكبر من السعر.', 'stock' => 'الكمية يجب أن تكون رقماً صحيحاً.',
            'code' => 'الكود: أحرف إنجليزية وأرقام و - فقط، وغير مستخدم لمنتج آخر.', 'image' => 'الصورة يجب أن تكون JPG أو PNG أو WEBP.',
            'description' => 'الوصف طويل جداً.',
        ][explode('.', $field)[0]] ?? 'تحقق من قيمة «'.$field.'».';
    }

    private function importRow(Request $request, object $site, array $row, $context, array &$report): void
    {
        $siteId = (string) $site->siteid;
        $code = trim($row['code'] ?? '');
        $existing = $code !== '' ? DB::table('mshop_product')->where('siteid', $siteId)->where('code', $code)->value('id') : null;
        $status = mb_strtolower(trim($row['status'] ?? ''));
        $published = $status === '' ? null : (in_array($status, ['1', 'نعم', 'yes', 'y', 'true', 'منشور'], true) ? '1' : '0');
        $input = array_filter([
            'label' => $row['name'] ?? null,
            'code' => $code ?: null,
            'price' => self::number($row['price'] ?? null),
            'original_price' => self::number($row['original_price'] ?? null),
            'stock' => self::number($row['stock'] ?? null),
            'description' => ($row['description'] ?? '') !== '' ? $row['description'] : null,
        ], fn ($v) => $v !== null && $v !== '');
        if (!$existing && !isset($input['label'])) { throw new \DomainException('اسم المنتج مطلوب.'); }
        if (($row['categories'] ?? '') !== '') {
            $input['categories_form'] = 1;
            $input['categories'] = $this->categoryIds($site, self::list($row['categories']), $context);
        }
        $files = [];
        if (($row['image_url'] ?? '') !== '' && (!$existing || !DB::table('mshop_product_list')->where('siteid', $siteId)->where('parentid', $existing)->where('domain', 'media')->exists())) {
            $files['image'] = $this->fetchImage($row['image_url']);
        }
        if ($existing) {
            $current = DB::table('mshop_product')->where('id', $existing)->first(['label', 'status']);
            $input += ['label' => $current->label];
            $input['status'] = $published ?? (string) $current->status;
        } else {
            if (!isset($input['price'])) { throw new \DomainException('السعر مطلوب للمنتج الجديد.'); }
            $input += ['stock' => '0'];
            $input['status'] = $published ?? '1';
        }
        $sub = Request::create('/merchant/products', 'POST', $input, [], $files);
        $sub->setUserResolver(fn () => $request->user());
        $sub->setLaravelSession($request->session());
        $existing ? $this->updateProduct($sub, (string) $existing) : $this->storeProduct($sub);
        // storeProduct generates a code when the row has none and merges it into the request
        $id = $existing ?: (int) DB::table('mshop_product')->where('siteid', $siteId)->where('code', (string) $sub->input('code'))->value('id');
        $this->applyExtras($context, $siteId, $id, $row);
        $existing ? $report['updated']++ : $report['created']++;
    }

    /** Sizes, colours, tags and specs from the CSV, without touching other product settings. */
    private function applyExtras($context, string $siteId, int $id, array $row): void
    {
        $has = fn ($k) => ($row[$k] ?? '') !== '';
        if (!$id || !($has('sizes') || $has('colors') || $has('tags') || $has('specs'))) { return; }
        $manager = \Aimeos\MShop::create($context, 'index');
        $item = $manager->get((string) $id, ['attribute', 'catalog', 'media', 'price', 'product', 'product/property', 'supplier', 'text', 'stock']);
        if ($item->getSiteId() !== $siteId) { return; }
        if ($has('sizes') || $has('colors')) {
            $current = ProductOptions::current($item);
            ProductOptions::sync($context, $item, $siteId, [
                'size' => $has('sizes') ? ProductOptions::parseList($row['sizes']) : $current['size'],
                'color' => $has('colors') ? ProductOptions::parseList($row['colors']) : $current['color'],
            ]);
        }
        $config = $item->getConfig();
        if ($has('tags')) { $config['mawkeb']['tags'] = ProductExtras::parseTags($row['tags']); }
        if ($has('specs')) { $config['mawkeb']['specs'] = ProductExtras::parseSpecs(preg_replace('/[;؛]\s*/u', "\n", $row['specs'])); }
        $item->setConfig($config);
        if ($has('tags')) { ProductExtras::syncKeywords($context, $item, $siteId, $config['mawkeb']['tags']); }
        $manager->save($item);
    }

    /* ---------------------------------------------------------------- bulk prices */

    public function bulkPrices(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $data = $request->validate([
            'mode' => ['required', 'in:raise,lower,sale,end_sale,set'],
            'percent' => ['required_if:mode,raise,lower,sale', 'nullable', 'numeric', 'min:1', 'max:90'],
            'amount' => ['required_if:mode,set', 'nullable', 'numeric', 'min:0', 'max:999999'],
            'ids' => ['nullable', 'array', 'max:100'], 'ids.*' => ['integer'],
            'category' => ['nullable', 'integer'],
        ], ['percent.required_if' => 'اكتب النسبة.', 'amount.required_if' => 'اكتب السعر الجديد.']);
        $query = DB::table('mshop_product')->where('siteid', $siteId)->where('code', '!=', Coupons::REBATE_CODE);
        if (!empty($data['category'])) {
            abort_unless(DB::table('mshop_catalog')->where('siteid', $siteId)->where('id', $data['category'])->exists(), 404);
            $query->whereIn('id', DB::table('mshop_product_list')->where('siteid', $siteId)->where('domain', 'catalog')->where('refid', (string) $data['category'])->selectRaw('parentid'));
        } elseif (!empty($data['ids'])) {
            $query->whereIn('id', $data['ids']);
        } else {
            throw ValidationException::withMessages(['ids' => 'اختر منتجات أو قسماً.']);
        }
        $ids = $query->limit(1000)->pluck('id')->map(fn ($v) => (string) $v)->all();
        if (!$ids) { return back()->withErrors(['ids' => 'لا توجد منتجات مطابقة.']); }
        $context = $this->context($site);
        $manager = \Aimeos\MShop::create($context, 'index');
        $domains = ['attribute', 'catalog', 'media', 'price', 'product', 'product/property', 'supplier', 'text', 'stock'];
        $p = (float) ($data['percent'] ?? 0) / 100;
        $changed = 0;
        foreach (array_chunk($ids, 100) as $chunk) {
            foreach ($manager->search($manager->filter()->add('product.id', '==', $chunk)->slice(0, 100), $domains) as $item) {
                if ($item->getSiteId() !== $siteId) { continue; }
                foreach ($item->getRefItems('price', 'default', 'default', false) as $price) {
                    if ($price->getSiteId() !== $siteId || $price->getCurrencyId() !== 'ILS') { continue; }
                    $value = (float) $price->getValue();
                    $original = $value + (float) $price->getRebate();
                    [$newValue, $newRebate] = match ($data['mode']) {
                        'raise' => [round($value * (1 + $p), 2), (float) $price->getRebate() > 0 ? round($original * (1 + $p), 2) - round($value * (1 + $p), 2) : 0],
                        'lower' => [round($value * (1 - $p), 2), (float) $price->getRebate() > 0 ? max(0, $original - round($value * (1 - $p), 2)) : 0],
                        'sale' => [round($original * (1 - $p), 2), round($original - round($original * (1 - $p), 2), 2)],
                        'end_sale' => [$original, 0],
                        'set' => [(float) $data['amount'], 0],
                    };
                    $price->setValue(number_format(max(0, $newValue), 2, '.', ''))->setRebate(number_format(max(0, $newRebate), 2, '.', ''));
                    $item->addListItem('price', $item->getListItem('price', 'default', $price->getId(), false), $price);
                }
                $manager->save($item);
                $changed++;
            }
        }
        $context->cache()->deleteByTags(array_merge(['product'], array_map(fn ($id) => 'product-'.$id, $ids)));
        $label = ['raise' => 'رفع الأسعار', 'lower' => 'تخفيض الأسعار', 'sale' => 'وضع خصم', 'end_sale' => 'إنهاء الخصم', 'set' => 'توحيد السعر'][$data['mode']];
        return back()->with('success', 'تم '.$label.' لـ '.$changed.' منتج.');
    }
}
