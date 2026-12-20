/* AIT Camera offline shell: always tries the network first (skipping the browser cache), falls back to the saved copy with no signal. */
const C='aitcam-v128';
self.addEventListener('install',e=>{self.skipWaiting();e.waitUntil(caches.open(C).then(c=>c.addAll(['./','index.html'])).catch(()=>{}))});
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>k!==C).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET'||new URL(r.url).origin!==location.origin)return;
  const nav=r.mode==='navigate'||/\/(index\.html)?$/.test(new URL(r.url).pathname);
  e.respondWith(fetch(nav?new Request(r.url,{cache:'no-store',credentials:'same-origin'}):r).then(res=>{if(res.ok){const cp=res.clone();caches.open(C).then(c=>c.put(nav?'index.html':r,cp))}return res})
    .catch(()=>caches.match(r,{ignoreSearch:true}).then(m=>m||caches.match('index.html'))))});
