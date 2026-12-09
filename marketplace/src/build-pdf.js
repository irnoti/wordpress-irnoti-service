const { chromium } = require('playwright'); const path=require('path'), fs=require('fs');
const root=path.resolve(__dirname,'../..'); const F=p=>'file://'+path.join(root,p);
const shot=n=>F(`.wordpress-org/screenshot-${n}.png`);
const step=(n,t,d,img)=>`<div class="st"><div class="n">${n}</div><div><h3>${t}</h3><p>${d}</p>${img?`<img src="${shot(img)}">`:''}</div></div>`;
const html=`<html><head><meta charset=utf-8><style>
@font-face{font-family:V;font-weight:400;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Regular.woff2')})}
@font-face{font-family:V;font-weight:700;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Bold.woff2')})}
@page{size:A4;margin:16mm}body{font-family:V;direction:rtl;color:#222;font-size:13px;line-height:2}
h1{font-size:30px;color:#ff3300;margin:0}h2{font-size:20px;border-bottom:2px solid #ff3300;padding-bottom:4px;margin-top:26px}h3{margin:0;font-size:15px}
.cov{background:#1f1613;color:#fff;border-radius:16px;padding:30px;margin-bottom:10px}.cov p{margin:6px 0 0;opacity:.85}
.st{display:flex;gap:12px;margin:12px 0;page-break-inside:avoid}.n{flex:none;width:34px;height:34px;border-radius:50%;background:#ff3300;color:#fff;text-align:center;line-height:34px;font-weight:700}
img{width:100%;border:1px solid #ddd;border-radius:8px;margin-top:8px}code{direction:ltr;unicode-bidi:embed;background:#f3efec;padding:0 5px;border-radius:4px}
table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:4px 8px;text-align:right}th{background:#faf8f6}.box{background:#fff4ef;border-right:4px solid #ff3300;padding:6px 12px;border-radius:6px;margin:10px 0}
</style></head><body>
<div class="cov"><h1 style="color:#fff">راهنمای نصب و راه‌اندازی IRNoti Service</h1><p>افزونهٔ وردپرس برای پیامک، ربات بله/تلگرام، ایمیل، ویجت چت، سئو با هوش مصنوعی و VoIP · نسخه ۱.۲.۳</p></div>
<h2>۱. پیش‌نیازها</h2><ul><li>وردپرس ۶.۳ یا بالاتر و PHP ۸.۰ یا بالاتر (با OpenSSL)</li><li>ووکامرس (اختیاری؛ برای پیامک سفارش و ربات)</li><li>حساب کاربری IRNoti و یک کلید API که با <code>irn_</code> شروع می‌شود</li></ul>
<h2>۲. نصب</h2>
${step('۱','بارگذاری افزونه','وردپرس ← افزونه‌ها ← افزودن ← بارگذاری افزونه ← انتخاب فایل zip ← «همین حالا نصب کن».')}
${step('۲','فعال‌سازی','روی «فعال‌سازی» بزنید. منوی «IRNoti» در پیشخوان اضافه می‌شود.')}
${step('۳','اتصال','IRNoti ← اتصال ← کلید API را وارد و ذخیره کنید؛ وضعیت باید «متصل» شود.','1')}
<div class="box"><b>دسترسی‌های کلید API:</b> پیامک <code>sms.send</code> <code>sms.read</code> · ایمیل <code>email.send</code> <code>email.read</code> · ربات <code>bot.read</code> <code>bot.send</code> · کیف پول <code>wallet.read</code> · سئو و AI <code>ai.read</code> <code>ai.chat</code> <code>ai.image</code>. VoIP از دسترسی‌های پیامک استفاده می‌کند.</div>
<h2>۳. پیامک سفارش‌ها</h2>
${step('۱','ساخت قانون','IRNoti ← پیامک ← قوانین ← قانون جدید. رویداد (مثلاً «سفارش جدید») و گیرنده (مشتری/مدیر/شمارهٔ دلخواه) را انتخاب کنید.','2')}
${step('۲','متن یا الگو','با کلیک روی متغیرها ({order_id}، {first_name}، {total}…) متن بسازید یا یک الگوی تأییدشده انتخاب کنید. پیش‌نمایش زنده و شمارندهٔ بخش پیامک را ببینید.')}
${step('۳','شرط‌ها و آزمایش','در صورت نیاز شرط‌ها (حداقل مبلغ، روش پرداخت، منبع سفارش) را بگذارید. از «ارسال و گزارش» پیام آزمایشی بفرستید. خط پیش‌فرض را در «تنظیمات» انتخاب کنید.')}
<h2>۴. ربات فروشگاهی بله/تلگرام</h2>
${step('۱','ساخت ربات','در پنل IRNoti یک ربات فروشگاهی بسازید و به بله یا تلگرام وصل کنید.')}
${step('۲','همگام‌سازی','IRNoti ← ربات و محصولات ← ربات را انتخاب، همگام‌سازی خودکار را روشن و «همگام‌سازی همه محصولات» را بزنید. سپس «دریافت سفارش‌ها» را برای ساخت خودکار سفارش ووکامرس روشن کنید.','3')}
<h2>۵. ویجت چت، سئو و ایمیل</h2>
${step('۱','ویجت چت','تب «ویجت سایت»: کد پروژه (<code>pj_…</code>) را وارد کنید؛ دامنه را در استودیو مجاز کنید. محدودهٔ نمایش و تأخیر را تنظیم کنید.','5')}
${step('۲','سئو و محتوا','تب «محتوا و سئو (AI)»: امتیاز هر نوشته/محصول را ببینید. در ویرایشگر از جعبهٔ IRNoti برای عنوان، متا، FAQ و تصویر شاخص استفاده کنید.','4')}
${step('۳','ایمیل','تب «ایمیل»: روشن کنید، فرستنده را روی دامنهٔ تأییدشده بگذارید و «ایمیل آزمایشی» بفرستید. در خطا خودکار با ایمیل وردپرس ارسال می‌شود.')}
<h2>۶. VoIP و سافت‌فون</h2>
${step('۱','حساب SIP و اتصال','تب «VoIP و سافت‌فون» ← حساب‌های SIP ← ساخت حساب؛ سپس در «تلفن» حساب را انتخاب و «اتصال» را بزنید. نیاز به https و اجازهٔ میکروفون مرورگر دارد.','6')}
<h2>۷. عیب‌یابی سریع</h2>
<table><tr><th>مشکل</th><th>راه‌حل</th></tr>
<tr><td>وضعیت «متصل» نمی‌شود</td><td>کلید را دوباره وارد کنید؛ «سلامت سیستم» را باز کنید.</td></tr>
<tr><td>پیامک نمی‌رود</td><td>فعال بودن قانون، خط پیش‌فرض، اعتبار و شمارهٔ مشتری را بررسی کنید.</td></tr>
<tr><td>ویجت دیده نمی‌شود</td><td>دامنه را در استودیو مجاز و کش را پاک کنید.</td></tr>
<tr><td>سفارش‌های ربات دیر می‌رسند</td><td>WP-Cron را بررسی کنید یا کرون واقعی سرور بسازید.</td></tr></table>
<div class="box">برای پشتیبانی، گزارش «IRNoti ← سلامت سیستم» را کپی و همراه تیکت ارسال کنید.</div>
</body></html>`;
(async()=>{const b=await chromium.launch();const p=await b.newPage();const f=path.join(__dirname,'_pdf.html');fs.writeFileSync(f,html);await p.goto('file://'+f);await p.evaluate(()=>document.fonts.ready);
await p.pdf({path:path.join(root,'marketplace/dist/irnoti-service-guide-fa.pdf'),format:'A4',printBackground:true});await b.close();fs.unlinkSync(f)})();
