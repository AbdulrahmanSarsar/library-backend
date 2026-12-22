<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>حذف حساب Library – المكتبة | مكتبة كلية الهندسة المعلوماتية</title><style>body{font:1rem/1.75 system-ui;background:#f8f7fb;color:#202035;margin:0}main{max-width:45rem;margin:auto;padding:2rem 1.2rem}label{display:block;margin-top:.5rem}input:not([type=checkbox]),button{font:inherit;padding:.4rem;margin:.3rem 0}a{color:#47229a}bdi{direction:ltr}</style><main><h1>حذف حساب Library – المكتبة</h1><p>من هون فيك تحذف حساب القارئ في تطبيق «مكتبة كلية الهندسة المعلوماتية» من دون تنزيل التطبيق. الحذف نهائي وبيزيل ملف الحساب وبيانات تسجيل الدخول والعناوين المحفوظة والإشعارات التابعة له.</p>
@if (session('account_deleted'))
<p role="status">تم حذف الحساب.</p>
@else
@if ($errors->any())
<ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
@endif
<form method="post" action="{{ route('account-deletion.submit') }}">
    @csrf
    <label>رقم هاتف الحساب <input type="tel" name="phone" required maxlength="24" autocomplete="username" dir="ltr"></label>
    <label>كلمة المرور <input type="password" name="password" required maxlength="72" autocomplete="current-password"></label>
    <label><input type="checkbox" name="confirm_deletion" value="yes" required> أطلب حذف حسابي وبياناته نهائياً.</label>
    <button type="submit">حذف حساب القارئ</button>
</form>
@endif
<h2>إذا عندك طلبات مرتبطة أو ما عم تقدر تسجّل دخول</h2>
<p><a href="mailto:abdulrahmansarsar2006@gmail.com?subject=Library%20account%20deletion%20request">أرسل طلب حذف لفريق المكتبة بالبريد</a>. اذكر رقم الحساب فقط ولا ترسل كلمة المرور أو بيانات الدفع. الفريق يتحقق من الملكية ويراجع الطلبات والإعارات والمدفوعات المرتبطة قبل تأكيد الحذف، ويوضح لك أي بيانات يلزم الاحتفاظ بها وسببها.</p>
<p><a href="{{ route('privacy') }}">سياسة الخصوصية</a></p></main></html>
