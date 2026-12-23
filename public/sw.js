// Minimaler Service Worker: nur für die Installierbarkeit und eine Offline-Meldung.
// Es werden bewusst keine Seiten oder API-Antworten zwischengespeichert (Aktualität, Datenschutz).
const C='netmon-offline-v1';
self.addEventListener('install',e=>{e.waitUntil(caches.open(C).then(c=>c.add('offline.html')));self.skipWaiting()});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==C).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});
self.addEventListener('fetch',e=>{if(e.request.mode==='navigate')e.respondWith(fetch(e.request).catch(()=>caches.match('offline.html')))});
