// node render-video.js <framesDir> [fps]  -> frame-by-frame render of src/video.html
const { chromium } = require('playwright'); const path=require('path'),fs=require('fs');
const out=process.argv[2], fps=+(process.argv[3]||24), W=4;
const TL=JSON.parse(fs.readFileSync(path.join(__dirname,'../video/timeline.json'),'utf8'));
const N=Math.round(TL.duration*fps); fs.mkdirSync(out,{recursive:true});
(async()=>{const b=await chromium.launch();
 await Promise.all([...Array(W).keys()].map(async w=>{
  const p=await b.newPage({viewport:{width:1920,height:1080}});
  await p.addInitScript(tl=>{window.TL=tl},TL);
  await p.goto('file://'+path.join(__dirname,'video.html')); await p.evaluate(()=>document.fonts.ready);
  await p.waitForFunction(()=>[...document.images].every(i=>i.complete&&i.naturalWidth>0));
  for(let f=w;f<N;f+=W){await p.evaluate(t=>setT(t),f/fps);await p.screenshot({path:path.join(out,String(f).padStart(5,'0')+'.jpg'),type:'jpeg',quality:92})}
 }));
 await b.close();})();
