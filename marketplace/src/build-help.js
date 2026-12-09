// node build-help.js <out.pdf>  -> Help.pdf (install + update guide; no links/ads, per Zhaket rules)
const { chromium } = require('playwright'); const path=require('path'),fs=require('fs');
const root=path.resolve(__dirname,'../..'); const F=p=>'file://'+path.join(root,p);
const out=process.argv[2];
const ver=(fs.readFileSync(path.join(root,'irnoti-service/irnoti-service.php'),'utf8').match(/Version:\s*([0-9.]+)/)||[])[1];
const li=a=>a.map(x=>`<li>${x}</li>`).join('');
const html=`<html><head><meta charset=utf-8><style>
@font-face{font-family:V;font-weight:400;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Regular.woff2')})}
@font-face{font-family:V;font-weight:700;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Bold.woff2')})}
@page{size:A4;margin:16mm}body{font-family:V;direction:rtl;color:#222;font-size:13px;line-height:2}
.cov{background:#1f1613;color:#fff;border-radius:16px;padding:28px}h1{margin:0;font-size:28px}.cov p{margin:6px 0 0;opacity:.85}
h2{font-size:19px;border-bottom:2px solid #ff3300;padding-bottom:4px;margin-top:24px}code{direction:ltr;unicode-bidi:embed;background:#f3efec;padding:0 5px;border-radius:4px}
.box{background:#fff4ef;border-right:4px solid #ff3300;padding:6px 12px;border-radius:6px;margin:10px 0}ol,ul{padding-right:22px}
</style></head><body>
<div class="cov"><h1>Help — راهنمای نصب و به‌روزرسانی</h1><p>افزونهٔ IRNoti Service · نسخهٔ ${ver} · وردپرس ۶.۳+ · PHP 8.0+</p></div>
<h2>۱. پیش از نصب</h2><ul>${li(['از سایت خود نسخهٔ پشتیبان (فایل‌ها و پایگاه داده) بگیرید.','وردپرس ۶.۳ یا بالاتر و PHP نسخهٔ ۸.۰ یا بالاتر با افزونهٔ OpenSSL لازم است.','ووکامرس اختیاری است و فقط برای پیامک سفارش و همگام‌سازی ربات فروشگاهی لازم می‌شود.','برای استفاده از خدمات (پیامک، ایمیل، هوش مصنوعی، VoIP) به حساب کاربری سرویس IRNoti و یک کلید API (شروع با <code>irn_</code>) نیاز دارید؛ هزینهٔ این خدمات از اعتبار همان حساب کسر می‌شود و جزو قیمت افزونه نیست.','فایل خریداری‌شده را از حالت فشرده خارج کنید؛ افزونه در پوشهٔ <code>Plugins</code> و به‌صورت یک فایل zip استاندارد است. این فایل zip را استخراج نکنید.'])}</ul>
<h2>۲. نصب از پیشخوان وردپرس (روش پیشنهادی)</h2><ol>${li(['وارد پیشخوان وردپرس شوید: افزونه‌ها ← افزودن ← بارگذاری افزونه.','فایل <code>irnoti-service.zip</code> را انتخاب و روی «همین حالا نصب کن» بزنید.','روی «فعال‌سازی افزونه» بزنید. منوی «IRNoti» در پیشخوان ظاهر می‌شود.','IRNoti ← اتصال: کلید API را وارد و ذخیره کنید. وضعیت باید «متصل» شود.','از «نمای کلی» مراحل راه‌اندازی را دنبال کنید و خدمات موردنیاز را روشن کنید.'])}</ol>
<h2>۳. نصب دستی (FTP / مدیریت فایل هاست)</h2><ol>${li(['فایل <code>irnoti-service.zip</code> را روی رایانهٔ خود استخراج کنید تا پوشهٔ <code>irnoti-service</code> ساخته شود.','با نرم‌افزار FileZilla یا مدیریت فایل هاست وارد سایت شوید.','کل پوشهٔ <code>irnoti-service</code> را در مسیر <code>wp-content/plugins/</code> بارگذاری کنید.','در پیشخوان به افزونه‌ها بروید و «IRNoti Service» را فعال کنید.','مانند بخش قبل، کلید API را در «IRNoti ← اتصال» ذخیره کنید.'])}</ol>
<h2>۴. به‌روزرسانی افزونه</h2>
<div class="box">تنظیمات، قوانین پیامک و سابقهٔ ارسال در پایگاه داده نگهداری می‌شوند و با به‌روزرسانی پاک نمی‌شوند. با این حال حتماً پیش از شروع پشتیبان بگیرید. افزونه سیستم به‌روزرسانی خودکار ندارد؛ نسخهٔ جدید را از بخش دانلودهای خود در همین فروشگاه بگیرید.</div>
<p><b>روش اول: از پیشخوان</b></p><ol>${li(['افزونه‌ها ← افزودن ← بارگذاری افزونه و فایل zip نسخهٔ جدید را انتخاب کنید.','وردپرس تشخیص می‌دهد افزونه قبلاً نصب شده است؛ گزینهٔ «جایگزینی افزونهٔ فعلی با نسخهٔ بارگذاری‌شده» را بزنید.','پس از پایان، در «IRNoti ← سلامت سیستم» وضعیت‌ها را بررسی کنید.'])}</ol>
<p><b>روش دوم: دستی با FTP</b></p><ol>${li(['افزونه را در پیشخوان غیرفعال کنید (اختیاری ولی توصیه‌شده).','فایل zip نسخهٔ جدید را روی رایانه استخراج کنید.','پوشهٔ <code>wp-content/plugins/irnoti-service</code> را روی هاست با پوشهٔ جدید جایگزین کنید (فایل‌های قدیمی را پیش از جایگزینی حذف کنید تا فایل اضافه نماند).','افزونه را دوباره فعال کنید و کلید API را در «اتصال» بررسی کنید.'])}</ol>
<h2>۵. حذف افزونه</h2><p>با «حذف» از فهرست افزونه‌ها، تنظیمات و داده‌های افزونه (قوانین، سابقه، امتیازهای سئو و کلیدهای ذخیره‌شده) از پایگاه داده پاک می‌شود. اگر قصد نصب دوباره دارید، پیش از حذف پشتیبان بگیرید یا افزونه را فقط غیرفعال کنید.</p>
<h2>۶. راهنمای کامل استفاده</h2><p>راهنمای تصویری هر بخش (پیامک، ربات، ایمیل، ویجت، سئو، VoIP) و عیب‌یابی در پوشهٔ <code>Documentation</code> همراه این بسته است.</p>
<h2>۷. نکات</h2><ul>${li(['سافت‌فون VoIP به https و اجازهٔ میکروفون مرورگر نیاز دارد و کتابخانهٔ JsSIP (مجوز MIT) همراه افزونه است.','در صورت مشکل در اتصال، گزارش «IRNoti ← سلامت سیستم» را کپی کنید و همراه تیکت ارسال کنید.','اگر افزونه‌های بهینه‌سازی سرعت یا کش دارید، پس از فعال‌سازی ویجت یا به‌روزرسانی کش را پاک کنید.'])}</ul>
</body></html>`;
(async()=>{const b=await chromium.launch();const p=await b.newPage();const f=path.join(__dirname,'_help.html');fs.writeFileSync(f,html);await p.goto('file://'+f);await p.evaluate(()=>document.fonts.ready);await p.pdf({path:out,format:'A4',printBackground:true});await b.close();fs.unlinkSync(f)})();
