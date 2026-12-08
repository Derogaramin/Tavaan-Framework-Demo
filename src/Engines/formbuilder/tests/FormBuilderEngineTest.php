<?php

declare(strict_types=1);

use Tavaan\Engines\Csrf\CsrfEngine;
use Tavaan\Engines\ErrorBag\ErrorBagEngine;
use Tavaan\Engines\FormBuilder\FormBuilderEngine;
use Tavaan\Engines\FormBuilder\FormBuilderEngineFactory;
use Tavaan\Engines\Session\SessionConfig;
use Tavaan\Engines\Session\SessionEngine;
use Tavaan\Engines\CacheEngine;
use Tavaan\Engines\Clock\ClockEngine;
use Tavaan\Tests\TestRunner;

/**
 * تست‌های رفتاری + امنیتی موتور FormBuilder (موتور ۱۰۳، گروه ۷b).
 *
 * HIGH: CsrfEngine تزریق می‌شود — open() auto-CSRF (_csrf_token) + _method spoofing.
 * withErrors (ErrorBag) + old (repopulation) + انواع فیلد. escape همواره حفظ می‌شود.
 */
return static function (TestRunner $t): void {
    $mk = function (): FormBuilderEngine {
        $session = new SessionEngine(new CacheEngine(), new SessionConfig());
        $session->start();
        $csrf = new CsrfEngine($session, new ClockEngine());
        $form = new FormBuilderEngine($csrf);
        $form->register();
        $form->boot();

        return $form;
    };

    // متادیفکت: کارخانه با تزریق Csrf بدون TypeError سازنده می‌سازد.
    $t->run('FormBuilder factory با Csrf بدون TypeError سازنده می‌سازد', function () use ($t): void {
        $session = new SessionEngine(new CacheEngine(), new SessionConfig());
        $session->start();
        $e = FormBuilderEngineFactory::create(new CsrfEngine($session, new ClockEngine()));
        $t->assertInstanceOf(FormBuilderEngine::class, $e);
        $t->assertSame('engine.form-builder', $e->manifest()->id);
    });

    // open(POST) خودکار فیلد _csrf_token را می‌افزاید (نام صحیح، نه _csrf قدیمی).
    $t->run('FormBuilder open POST فیلد _csrf_token را خودکار می‌افزاید', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->open('/users', 'POST');
        $t->assertTrue(str_starts_with($html, '<form action="/users" method="POST">'));
        $t->assertTrue(str_contains($html, '<input type="hidden" name="_csrf_token" value="'));
        $t->assertFalse(str_contains($html, 'name="_csrf"'), 'نام قدیمی _csrf نباید باشد');
    });

    // open(GET) فیلد CSRF نمی‌افزاید.
    $t->run('FormBuilder open GET فیلد CSRF نمی‌افزاید', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->open('/search', 'GET');
        $t->assertFalse(str_contains($html, '_csrf_token'), 'GET نباید CSRF بفرستد');
    });

    // open(PUT) فیلد _method=PUT spoofing می‌افزاید.
    $t->run('FormBuilder open PUT فیلد _method spoofing می‌افزاید', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->open('/users/1', 'PUT');
        $t->assertTrue(str_contains($html, '<input type="hidden" name="_method" value="PUT">'));
        $t->assertTrue(str_contains($html, 'method="POST"'), 'فرم همواره POST می‌فرستد');
    });

    // input با مقدار XSS → escape.
    $t->run('FormBuilder input مقدار XSS را escape می‌کند', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->input('name', 'text', '<script>');
        $t->assertTrue(str_contains($html, 'value="&lt;script&gt;"'), 'مقدار باید escape شود');
        $t->assertFalse(str_contains($html, 'value="<script>'), 'مقدار خام نباید باشد');
    });

    // input با label.
    $t->run('FormBuilder input با label', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->input('email', 'email', 'a@b.c', 'ایمیل');
        $t->assertTrue(str_contains($html, '<label for="email">ایمیل</label>'));
        $t->assertTrue(str_contains($html, 'type="email"'));
    });

    // withErrors: input پیام خطا را زیر فیلد می‌گذارد.
    $t->run('FormBuilder withErrors پیام خطا را زیر فیلد می‌گذارد', function () use ($t, $mk): void {
        $form = $mk();
        $bag = new ErrorBagEngine();
        $bag->add('email', 'ایمیل نامعتبر است');
        $html = $form->withErrors($bag)->input('email', 'email');
        $t->assertTrue(str_contains($html, '<span class="error">ایمیل نامعتبر است</span>'), 'پیام خطا باید نمایش داده شود');
    });

    // withErrors بدون خطا برای فیلد → بدون span.
    $t->run('FormBuilder withErrors بدون خطا span نمی‌گذارد', function () use ($t, $mk): void {
        $form = $mk();
        $bag = new ErrorBagEngine();
        $html = $form->withErrors($bag)->input('name');
        $t->assertFalse(str_contains($html, 'class="error"'), 'بدون خطا span نباید باشد');
    });

    // old: repopulation مقدار قبلی را بازمی‌گرداند.
    $t->run('FormBuilder old مقدار قبلی را برای repopulation بازمی‌گرداند', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->old(['name' => 'kept'])->input('name', 'text', 'default');
        $t->assertTrue(str_contains($html, 'value="kept"'), 'مقدار old باید بازگردد');
        $t->assertFalse(str_contains($html, 'value="default"'), 'مقدار پیش‌فرض نباید باشد');
    });

    // select با گزینه‌ها و escape.
    $t->run('FormBuilder select گزینه‌ها را با escape رندر می‌کند', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->select('role', ['admin' => 'مدیر', 'user' => 'کاربر'], 'user');
        $t->assertTrue(str_contains($html, '<select name="role"'));
        $t->assertTrue(str_contains($html, '<option value="user" selected>کاربر</option>'));
        $t->assertFalse(str_contains($html, 'value="<'), 'گزینه‌ها نباید خام باشند');
    });

    // textarea با محتوای escape (ضد </textarea> breakout).
    $t->run('FormBuilder textarea محتوا را escape می‌کند (ضد breakout)', function () use ($t, $mk): void {
        $form = $mk();
        $html = $form->textarea('body', '</textarea><script>');
        $t->assertTrue(str_contains($html, '<textarea name="body"'));
        $t->assertTrue(str_contains($html, '&lt;/textarea&gt;'), 'محتوا باید escape شود');
        $t->assertFalse(str_contains($html, '</textarea><script>'), 'breakout نباید باشد');
    });

    // checkbox/radio/label/button.
    $t->run('FormBuilder checkbox/radio/button با escape', function () use ($t, $mk): void {
        $form = $mk();
        $cb = $form->checkbox('agree', '1', true, 'موافقم');
        $t->assertTrue(str_contains($cb, 'type="checkbox"'), 'checkbox type');
        $t->assertTrue(str_contains($cb, ' checked'), 'checkbox checked');
        $t->assertTrue(str_contains($cb, 'value="1"'), 'checkbox value');
        $rd = $form->radio('gender', 'm', false, 'مرد');
        $t->assertTrue(str_contains($rd, 'type="radio"'), 'radio type');
        $t->assertFalse(str_contains($rd, ' checked'), 'radio unchecked');
        $t->assertSame('<button type="submit">ذخیره</button>', $form->button('ذخیره', 'submit'));
    });

    // مانیفست: dependsOn = ['engine.csrf'] (phantom view/validator حذف).
    $t->run('FormBuilder manifest dependsOn engine.csrf (phantom removed)', function () use ($t, $mk): void {
        $m = $mk()->manifest();
        $t->assertSame(['engine.csrf'], $m->dependsOn);
        $t->assertFalse(in_array('engine.view', $m->dependsOn, true), 'view phantom حذف');
        $t->assertFalse(in_array('engine.validator', $m->dependsOn, true), 'validator phantom حذف');
    });
};
