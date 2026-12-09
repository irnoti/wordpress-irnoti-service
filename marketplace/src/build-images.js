// node marketplace/src/build-images.js  -> renders marketplace/images/*.png (needs playwright)
const { chromium } = require('playwright');
const path = require('path');
const root = path.resolve(__dirname, '../..');
const F = p => 'file://' + path.join(root, p);
const font = `
@font-face{font-family:V;font-weight:400;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Regular.woff2')})}
@font-face{font-family:V;font-weight:500;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Medium.woff2')})}
@font-face{font-family:V;font-weight:700;src:url(${F('irnoti-service/assets/fonts/Vazirmatn-Bold.woff2')})}
*{box-sizing:border-box;margin:0;padding:0}body{font-family:V,sans-serif;direction:rtl;overflow:hidden}
.dark{background:radial-gradient(circle at 15% 85%,#7a1d05 0,#2a1a16 38%,#171212 100%);color:#fff}
.o{color:#ff3300}.logo{width:90px;height:90px}
.chip{display:inline-block;padding:8px 16px;border-radius:99px;background:rgba(255,255,255,.12);font-size:20px;margin:4px}
.bub{border-radius:20px;padding:18px 22px;font-size:22px;line-height:1.8}
`;
const logo = F('irnoti-service/assets/img/icon.png');
const shot = n => F(`.wordpress-org/screenshot-${n}.png`);

const sms = `<div style="background:#fff;border-radius:26px;padding:22px;color:#222;box-shadow:0 20px 50px #0008">
<div style="font-size:15px;color:#999;margin-bottom:10px">سفارش #۱۲۴۸ · ووکامرس ← پیامک</div>
<div class="bub" style="background:#ff3300;color:#fff;transform:rotate(-1.5deg)">سلام علی عزیز، سفارش ۱۲۴۸ به مبلغ ۱,۲۵۰,۰۰۰ تومان ثبت شد. ممنون از خرید شما.</div>
<div class="bub" style="background:#f3efec;margin-top:12px;font-size:18px">✓ تحویل شد · ۰۹۱۲۳۴۵۶۷۸۹</div></div>`;

const feats = [['پیامک هوشمند سفارش‌ها','قوانین شرطی، الگو و پیش‌نمایش زنده'],['ربات فروشگاهی بله/تلگرام','محصولات و سفارش‌ها همگام با ووکامرس'],['سئو با هوش مصنوعی','عنوان، متا، FAQ و تصویر شاخص'],['ویجت چت سایت','پشتیبانی و پاسخ‌گوی AI برای بازدیدکننده'],['ایمیل از مسیر مطمئن','با بازگشت خودکار به ایمیل وردپرس'],['VoIP و سافت‌فون','تماس از داخل پیشخوان وردپرس']];

const slides = {
 'cover-1-700x700': {w:700,h:700,html:`<div class="dark" style="width:700px;height:700px;padding:48px;position:relative">
  <img class="logo" src="${logo}"><div style="font-size:50px;font-weight:700;line-height:1.4;margin-top:22px">همه‌ی ارتباطات<br>فروشگاه شما، <span class="o">در یک افزونه</span></div>
  <div style="font-size:24px;opacity:.85;margin-top:14px">پیامک · ربات بله/تلگرام · سئو با AI · ویجت چت · ایمیل · VoIP</div>
  <div style="position:absolute;bottom:44px;left:44px;right:44px">${sms}</div>
  <div style="position:absolute;top:56px;left:48px;font-size:22px;font-weight:700;direction:ltr;opacity:.9">IRNoti Service</div></div>`},
 'cover-2-700x700': {w:700,h:700,html:`<div style="width:700px;height:700px;background:#faf8f6;padding:40px;position:relative">
  <div style="font-size:40px;font-weight:700;color:#1f1613;line-height:1.5">به‌جای <span class="o">چند افزونهٔ جدا</span>،<br>یک مرکز فرمان برای وردپرس</div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:26px">${feats.map(f=>`<div style="background:#fff;border:1px solid #eee3dc;border-radius:18px;padding:16px 18px"><div style="font-size:21px;font-weight:700;color:#ff3300">✓ ${f[0]}</div><div style="font-size:16px;color:#6b5d57;margin-top:6px;line-height:1.7">${f[1]}</div></div>`).join('')}</div>
  <div style="position:absolute;bottom:30px;left:40px;right:40px;background:#1f1613;color:#fff;border-radius:18px;padding:16px 22px;font-size:21px;text-align:center">راه‌اندازی در چند دقیقه · پنل کاملاً فارسی (RTL)</div></div>`},
 'thumb-400x400': {w:400,h:400,html:`<div class="dark" style="width:400px;height:400px;padding:34px;text-align:center">
  <img src="${logo}" style="width:96px;height:96px;margin-top:10px"><div style="font-size:34px;font-weight:700;direction:ltr;margin-top:14px">IRNoti Service</div>
  <div style="font-size:26px;font-weight:700;line-height:1.6;margin-top:18px">پیامک، ربات، سئو AI<br><span class="o">و ویجت چت</span> برای ووکامرس</div>
  <div style="margin-top:14px;font-size:16px;opacity:.8">افزونهٔ فارسی وردپرس</div></div>`},
 'icon-80x80': {w:80,h:80,html:`<div style="width:80px;height:80px;background:#fff;display:flex;align-items:center;justify-content:center"><img src="${logo}" style="width:68px;height:68px"></div>`},
 'video-cover-1280x720': {w:1280,h:720,html:`<div class="dark" style="width:1280px;height:720px;padding:70px;position:relative">
  <img class="logo" src="${logo}" style="width:110px;height:110px"><div style="font-size:84px;font-weight:700;line-height:1.35;margin-top:30px">ببینید چطور فروشگاه‌تان<br><span class="o">خودکار حرف می‌زند</span></div>
  <div style="font-size:34px;opacity:.85;margin-top:22px">معرفی ویدئویی افزونه IRNoti Service · ۱ دقیقه</div>
  <div style="position:absolute;bottom:70px;left:70px;width:62px;height:62px"></div>
  <div style="position:absolute;left:90px;bottom:80px;width:140px;height:140px;border-radius:50%;background:#ff3300;display:flex;align-items:center;justify-content:center;font-size:60px;box-shadow:0 0 0 18px #ff330040">▶</div></div>`},
};
// gallery: real screenshots in browser frame + caption
const gal = [
 [1,'نمای کلی: وضعیت همه‌ی خدمات و مراحل راه‌اندازی در یک نگاه'],
 [2,'قوانین پیامک: «وقتی این اتفاق افتاد، این پیام برود» با شرط و پیش‌نمایش زنده'],
 [3,'ربات بله/تلگرام: محصولات، موجودی و سفارش‌ها همگام با ووکامرس'],
 [4,'سئو با هوش مصنوعی: امتیاز هر نوشته و محصول و پیشنهاد اصلاح'],
 [5,'ویجت چت سایت: فقط کد پروژه را وارد کنید، تنظیم ظاهر در استودیو'],
 [6,'VoIP و سافت‌فون: تماس، گزارش، ضبط مکالمات و مسدودسازی شماره'],
];
gal.forEach(([n,c],i)=>{slides[`gallery-${i+1}-1400x900`]={w:1400,h:900,html:`<div class="dark" style="width:1400px;height:900px;padding:44px 60px;text-align:center">
 <div style="font-size:40px;font-weight:700;line-height:1.5">${c}</div>
 <div style="margin:26px auto 0;width:760px;height:650px;border-radius:18px 18px 0 0;overflow:hidden;background:#fff;box-shadow:0 30px 80px #000a;position:relative"><div style="height:30px;background:#e9e4e0;text-align:left;padding:8px 14px"><span style="color:#ff5f57">●</span> <span style="color:#febc2e">●</span> <span style="color:#28c840">●</span></div>
 <img src="${shot(n)}" style="width:100%;display:block"></div></div>`}});
slides['gallery-7-setup-1400x900']={w:1400,h:900,html:`<div style="width:1400px;height:900px;background:#faf8f6;padding:70px 90px">
 <div style="font-size:60px;font-weight:700;color:#1f1613">راه‌اندازی در <span class="o">۳ قدم</span></div>
 <div style="display:flex;gap:30px;margin-top:70px">${[['۱','نصب و فعال‌سازی','فایل زیپ را از «افزونه‌ها ← افزودن» آپلود کنید.'],['۲','اتصال به IRNoti','کلید API را در «IRNoti ← اتصال» وارد و ذخیره کنید.'],['۳','فعال‌سازی خدمات','پیامک، ربات، ویجت یا سئو را روشن کنید؛ تمام.']].map(s=>`<div style="flex:1;background:#fff;border:1px solid #eee3dc;border-radius:28px;padding:40px"><div style="width:84px;height:84px;border-radius:50%;background:#ff3300;color:#fff;font-size:46px;font-weight:700;display:flex;align-items:center;justify-content:center">${s[0]}</div><div style="font-size:38px;font-weight:700;margin-top:28px">${s[1]}</div><div style="font-size:27px;color:#6b5d57;line-height:1.9;margin-top:14px">${s[2]}</div></div>`).join('')}</div>
 <div style="margin-top:60px;font-size:28px;color:#6b5d57">نیازمند حساب کاربری IRNoti (irnoti.com) · وردپرس ۶.۳ به بالا · PHP 8.0 به بالا</div></div>`};

(async()=>{
 const b = await chromium.launch(); 
 for (const [name,s] of Object.entries(slides)) {
  const p = await b.newPage({viewport:{width:s.w,height:s.h}, deviceScaleFactor:1});
  const f=path.join(root,'marketplace/src/_tmp.html'); require('fs').writeFileSync(f,`<html><head><meta charset=utf-8><style>${font}</style></head><body>${s.html}</body></html>`); await p.goto('file://'+f);
  await p.evaluate(()=>document.fonts.ready); await p.waitForTimeout(300);
  await p.screenshot({path:path.join(root,'marketplace/images',name+'.png')}); await p.close();
 }
 await b.close();
})();
