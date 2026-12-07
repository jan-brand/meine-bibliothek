import QRCode from 'qrcode';
import {validIsbnBarcode} from './scanner.js';

const api=async(action, data={})=>{
    const response=await fetch('/scan-pair/'+action,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(data)});
    if(!response.ok)throw Object.assign(new Error('Verbindung fehlgeschlagen'),{status:response.status});
    return response.json();
};
const desktop=document.querySelector('[data-desktop-pair]');
if(desktop){
    const status=desktop.querySelector('[data-pair-status]'), details=desktop.querySelector('[data-pair-details]'), code=desktop.querySelector('[data-pair-code]'), link=desktop.querySelector('[data-pair-link]'), canvas=desktop.querySelector('canvas'), apply=desktop.querySelector('[data-pair-apply]'), isbn=document.querySelector('#isbn');
    let token=sessionStorage.getItem('library.scanPair'), pending=null, timer, busy=false;
    const show=()=>{details.hidden=false;code.value=token;link.href=location.origin+'/scan-phone#'+token;QRCode.toCanvas(canvas,link.href,{width:220,margin:4}).catch(()=>{canvas.hidden=true;});};
    const reset=()=>{clearTimeout(timer);token=null;pending=null;sessionStorage.removeItem('library.scanPair');details.hidden=true;apply.hidden=true;};
    const poll=async()=>{
        if(!token)return;
        const current=token;
        try{
            const result=await api('poll',{token:current});
            if(token!==current)return;
            pending=result.event_id?result:null;
            apply.hidden=!pending;
            status.textContent=pending?'ISBN empfangen: '+pending.isbn+'. Bitte übernehmen.':result.connected?'Handy verbunden. Bereit zum Scannen.':'Warte auf Handy …';
        }catch(e){if(token!==current)return;if([401,403,404,419].includes(e.status)){reset();status.textContent='Verbindung beendet. Bitte neu koppeln.';return;}status.textContent='Verbindung unterbrochen; erneuter Versuch …';}
        if(token===current)timer=setTimeout(poll,1500);
    };
    desktop.querySelector('[data-pair-start]').addEventListener('click',async()=>{
        if(busy)return;busy=true;reset();
        try{token=(await api('create')).token;sessionStorage.setItem('library.scanPair',token);show();poll();}catch{status.textContent='Kopplung konnte nicht gestartet werden.';}finally{busy=false;}
    });
    desktop.querySelector('[data-pair-stop]').addEventListener('click',async()=>{if(busy)return;const old=token;try{if(old)await api('close',{token:old});reset();status.textContent='Verbindung getrennt.';}catch{status.textContent='Trennen fehlgeschlagen. Bitte erneut versuchen.';}});
    apply.addEventListener('click',async()=>{
        if(!pending||busy)return;
        if(isbn.value.trim()&&isbn.value.trim()!==pending.isbn&&!confirm('Vorhandene ISBN ersetzen? Bereits ausgefüllte Metadaten bleiben erhalten.'))return;
        if(document.querySelector('[data-metadata-lookup]')?.disabled)return;
        busy=true;const item=pending;
        try{await api('ack',{token,event_id:item.event_id});pending=null;apply.hidden=true;isbn.value=item.isbn;document.dispatchEvent(new Event('isbn:scanned'));status.textContent='ISBN übernommen.';}catch{status.textContent='Übernahme fehlgeschlagen. Bitte erneut versuchen.';}finally{busy=false;}
    });
    if(token){show();poll();}
    window.addEventListener('pagehide',()=>clearTimeout(timer));
    window.addEventListener('pageshow',event=>{if(event.persisted&&token)poll();});
}
const phone=document.querySelector('[data-phone-scanner]');
if(phone){
    const code=phone.querySelector('#pair-code'),status=phone.querySelector('[data-phone-status]'),controls=phone.querySelector('[data-phone-controls]'),isbn=phone.querySelector('#isbn'),send=phone.querySelector('[data-phone-send]');
    let token=null;
    if(/^#[a-f0-9]{64}$/.test(location.hash)){code.value=location.hash.slice(1);history.replaceState(null,'',location.pathname);}
    phone.querySelector('[data-phone-connect]').addEventListener('click',async()=>{
        controls.hidden=true;token=null;
        try{const candidate=code.value.trim();await api('connect',{token:candidate});token=candidate;controls.hidden=false;status.textContent='Verbunden. ISBN scannen oder eingeben.';}catch{status.textContent='Kopplung fehlgeschlagen. Gleiches Konto und aktuellen Code prüfen.';}
    });
    send.addEventListener('click',async()=>{
        if(!token||!validIsbnBarcode(isbn.value.trim())){status.textContent='Bitte gültige ISBN-13 eingeben.';return;}
        send.disabled=true;
        try{await api('send',{token,isbn:isbn.value.trim()});status.textContent='ISBN gesendet. Am PC übernehmen.';isbn.value='';}catch(e){status.textContent=e.status===409?'Bitte zuerst den vorherigen Scan am PC übernehmen.':'Übertragung fehlgeschlagen. Verbindung prüfen.';}finally{send.disabled=false;}
    });
    document.addEventListener('isbn:scanned',()=>send.click());
}
