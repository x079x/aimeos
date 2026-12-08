@if($cred = session('credentials'))
    @php($credText = "بيانات الدخول إلى متاجر موكب:\nالرابط: {$cred['login']}\nالبريد: {$cred['email']}\nكلمة المرور: {$cred['password']}")
    <section class="panel invite-ready" role="status">
        <div class="ir-icon">@include('mawkeb.partials.icon', ['name' => 'lock'])</div>
        <div class="ir-body">
            <h3>بيانات الدخول{{ !empty($cred['name']) ? ' لـ '.$cred['name'] : '' }}</h3>
            <p class="sub">انسخها وأرسلها لصاحب الحساب. كلمة المرور لن تظهر مرة أخرى بعد مغادرة الصفحة.</p>
            <dl class="kv creds">
                <dt>رابط الدخول</dt><dd class="ltr">{{ $cred['login'] }}</dd>
                <dt>البريد</dt><dd class="ltr">{{ $cred['email'] }}</dd>
                <dt>كلمة المرور</dt><dd><code class="ltr pw-show">{{ $cred['password'] }}</code></dd>
            </dl>
            <textarea id="cred-text" class="sr" readonly>{{ $credText }}</textarea>
            <div class="share" style="margin-top:14px">
                <button class="btn dark" type="button" data-copy="#cred-text">@include('mawkeb.partials.icon', ['name' => 'copy'])نسخ البيانات</button>
                <a class="btn wa" href="https://wa.me/?text={{ rawurlencode($credText) }}" target="_blank" rel="noopener">@include('mawkeb.partials.icon', ['name' => 'whatsapp'])إرسال عبر واتساب</a>
            </div>
        </div>
    </section>
@endif
