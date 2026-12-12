// Network-only: never cache authenticated catalog pages or personal data.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('fetch',event=>{
    if(event.request.mode==='navigate')event.respondWith(fetch(event.request,{cache:'no-store'}).catch(()=>new Response('<!doctype html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Offline</title><h1>Meine Bibliothek</h1><p>Keine Verbindung zum Bibliotheksserver. Bitte Netzwerk prüfen und erneut laden.</p></html>',{headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'},status:503})));
});