(function(){var V=window.APP_VERSION||'',els=[],st={t:'chk',txt:'در حال بررسی نسخه...',p:0,btn:false},newV='';
function fa(n){return String(n).replace(/\d/g,function(d){return '۰۱۲۳۴۵۶۷۸۹'[d]})}
function paint(){els.forEach(function(e){e.className='upd '+st.t;e.innerHTML='<div class="ubar"><i style="width:'+st.p+'%"></i></div><span>'+st.txt+'</span>'+(st.btn?'<button type="button" onclick="location.reload()">اعمال به‌روزرسانی</button>':'')})}
function set(o){for(var k in o)st[k]=o[k];paint()}
window.updBind=function(e){if(e){els.push(e);paint()}};
function gt(a,b){var x=String(a).split('.'),y=String(b).split('.');for(var i=0;i<3;i++){var p=+x[i]||0,q=+y[i]||0;if(p!==q)return p>q}return false}
function check(){fetch('version.json?t='+Date.now(),{cache:'no-store'}).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){
 if(gt(j.version,V)){newV=j.version;set({t:'new',txt:'نسخه '+fa(j.version)+' پیدا شد — در حال دانلود...',p:4,btn:false});
  if('serviceWorker' in navigator)navigator.serviceWorker.getRegistration().then(function(r){if(!r)return;r.addEventListener('updatefound',function(){var w=r.installing;if(w)w.addEventListener('statechange',function(){if(w.state==='installed'||w.state==='activated')set({t:'ready',txt:'نسخه '+fa(newV)+' دانلود شد',p:100,btn:true})})});r.update()})}
 else set({t:'ok',txt:'✓ نسخه '+fa(V)+' — به‌روز است',p:100,btn:false})}).catch(function(){set({t:'off',txt:'بدون اینترنت — نسخه '+fa(V),p:0,btn:false})})}
if('serviceWorker' in navigator)navigator.serviceWorker.addEventListener('message',function(e){var m=e.data;if(m&&m.t==='prog'&&st.t==='new'){var p=Math.round(m.n/m.total*100);set({p:p,txt:'در حال دانلود نسخه '+fa(newV)+' — '+fa(p)+'٪'});if(m.n===m.total)set({t:'ready',txt:'نسخه '+fa(newV)+' دانلود شد',p:100,btn:true})}});
window.addEventListener('load',function(){setTimeout(check,400)});window.addEventListener('online',check);
})();
