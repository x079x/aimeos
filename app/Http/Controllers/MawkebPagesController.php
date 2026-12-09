<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Store pages (about, FAQ, …) and extra menu links for the header/footer. Site-scoped. */
class MawkebPagesController extends MawkebMerchantController
{
    public const PLACES = ['header' => 'القائمة العلوية', 'footer' => 'أسفل الصفحة', 'both' => 'الاثنين', 'none' => 'مخفي من القوائم'];
    private const MAX = 30;

    public function index(Request $request)
    {
        $site = $this->site($request);
        $items = DB::table('mawkeb_pages')->where('siteid', $site->siteid)->orderBy('position')->orderBy('id')->get();
        return view('mawkeb.pages', ['site' => $site, 'items' => $items, 'places' => self::PLACES, 'edit' => null, 'active' => 'pages']);
    }

    public function edit(Request $request, string $id)
    {
        $site = $this->site($request);
        $edit = DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('id', (int) $id)->first();
        abort_unless($edit, 404);
        $items = DB::table('mawkeb_pages')->where('siteid', $site->siteid)->orderBy('position')->orderBy('id')->get();
        return view('mawkeb.pages', ['site' => $site, 'items' => $items, 'places' => self::PLACES, 'edit' => $edit, 'active' => 'pages']);
    }

    private function rules(): array
    {
        return [
            'kind' => ['required', 'in:page,link'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required_if:kind,page', 'nullable', 'string', 'max:20000'],
            'url' => ['required_if:kind,link', 'nullable', 'string', 'max:300', 'regex:#^(https://|/)#'],
            'place' => ['required', Rule::in(array_keys(self::PLACES))],
            'status' => ['nullable', 'in:1'],
        ];
    }

    private const MESSAGES = ['title.required' => 'اكتب العنوان.', 'body.required_if' => 'اكتب محتوى الصفحة.', 'url.required_if' => 'اكتب الرابط.', 'url.regex' => 'الرابط يبدأ بـ https:// أو /'];

    private function slug(object $site, string $title, ?int $except = null): string
    {
        $base = Str::slug($title) ?: 'page';
        $base = substr(preg_replace('/[^a-z0-9-]/', '', $base) ?: 'page', 0, 60);
        $slug = $base;
        for ($i = 2; DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('slug', $slug)->when($except, fn ($q) => $q->where('id', '!=', $except))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }
        return $slug;
    }

    public function store(Request $request)
    {
        $site = $this->site($request);
        $data = $request->validate($this->rules(), self::MESSAGES);
        if (DB::table('mawkeb_pages')->where('siteid', $site->siteid)->count() >= self::MAX) {
            return back()->withInput()->withErrors(['title' => 'وصلت للحد الأقصى ('.self::MAX.' صفحة ورابط).']);
        }
        $slug = $this->slug($site, Str::ascii($data['title']) ?: 'page');
        $position = (int) DB::table('mawkeb_pages')->where('siteid', $site->siteid)->max('position') + 1;
        DB::table('mawkeb_pages')->insert([
            'siteid' => (string) $site->siteid, 'slug' => $slug, 'title' => strip_tags($data['title']),
            'body' => $data['kind'] === 'page' ? strip_tags((string) $data['body']) : null, 'url' => $data['kind'] === 'link' ? $data['url'] : null,
            'place' => $data['place'], 'position' => $position, 'status' => $request->boolean('status', true), 'created_at' => now(), 'updated_at' => now(),
        ]);
        return redirect()->route('mawkeb.pages')->with('success', $data['kind'] === 'page' ? 'تم إنشاء الصفحة.' : 'تمت إضافة الرابط.');
    }

    public function update(Request $request, string $id)
    {
        $site = $this->site($request);
        $row = DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('id', (int) $id)->first();
        abort_unless($row, 404);
        $data = $request->validate($this->rules(), self::MESSAGES);
        DB::table('mawkeb_pages')->where('id', $row->id)->update([
            'title' => strip_tags($data['title']), 'body' => $data['kind'] === 'page' ? strip_tags((string) $data['body']) : null,
            'url' => $data['kind'] === 'link' ? $data['url'] : null, 'place' => $data['place'], 'status' => $request->boolean('status'), 'updated_at' => now(),
        ]);
        return redirect()->route('mawkeb.pages')->with('success', 'تم الحفظ.');
    }

    public function move(Request $request, string $id)
    {
        $site = $this->site($request);
        $dir = $request->input('dir') === 'up' ? -1 : 1;
        $rows = DB::table('mawkeb_pages')->where('siteid', $site->siteid)->orderBy('position')->orderBy('id')->pluck('id')->all();
        $i = array_search((int) $id, array_map('intval', $rows), true);
        abort_if($i === false, 404);
        $j = $i + $dir;
        if ($j >= 0 && $j < count($rows)) { [$rows[$i], $rows[$j]] = [$rows[$j], $rows[$i]]; }
        foreach ($rows as $pos => $rid) { DB::table('mawkeb_pages')->where('id', $rid)->update(['position' => $pos]); }
        return back();
    }

    public function destroy(Request $request, string $id)
    {
        $site = $this->site($request);
        DB::table('mawkeb_pages')->where('siteid', $site->siteid)->where('id', (int) $id)->delete();
        return redirect()->route('mawkeb.pages')->with('success', 'تم الحذف.');
    }

    /* ---------------------------------------------------------------- back-in-stock requests */

    public function stockAlerts(Request $request)
    {
        $site = $this->site($request);
        $siteId = (string) $site->siteid;
        $rows = DB::table('mawkeb_stock_alerts as a')->join('mshop_product as p', fn ($j) => $j->on('p.id', '=', 'a.prodid')->on('p.siteid', '=', 'a.siteid'))
            ->leftJoin('mshop_stock as s', fn ($j) => $j->on('s.prodid', '=', DB::raw('CAST(p.id AS VARCHAR)'))->on('s.siteid', '=', 'p.siteid')->where('s.type', 'default'))
            ->leftJoin('mawkeb_variant_stock as v', fn ($j) => $j->on('v.prodid', '=', 'a.prodid')->on('v.siteid', '=', 'a.siteid')->on('v.size', '=', 'a.size')->on('v.color', '=', 'a.color'))
            ->where('a.siteid', $siteId)->whereNull('a.notified_at')
            ->orderByRaw('case when coalesce(v.qty, s.stocklevel, 1) > 0 then 0 else 1 end')->orderByDesc('a.id')
            ->paginate(50, ['a.*', 'p.label', 's.stocklevel', 'v.qty as variant_qty']);
        $done = DB::table('mawkeb_stock_alerts')->where('siteid', $siteId)->whereNotNull('notified_at')->count();
        return view('mawkeb.stock-alerts', ['site' => $site, 'rows' => $rows, 'done' => $done, 'active' => 'stock-alerts']);
    }

    public function stockAlertDone(Request $request, string $id)
    {
        $site = $this->site($request);
        DB::table('mawkeb_stock_alerts')->where('siteid', $site->siteid)->where('id', (int) $id)->update(['notified_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'تم.');
    }
}
