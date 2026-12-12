import QRCode from 'qrcode';
const labels=[...document.querySelectorAll('[data-media-label]')];
const print=document.querySelector('[data-print-labels]');
if(print){
    print.disabled=true;
    Promise.all(labels.map(canvas=>QRCode.toCanvas(canvas,canvas.dataset.mediaLabel,{width:180,margin:4,errorCorrectionLevel:'M'})))
      .then(()=>{print.disabled=labels.length===0;})
      .catch(()=>{document.querySelector('[data-label-status]').textContent='QR-Codes konnten nicht erzeugt werden. Bitte Seite neu laden.';});
    print.addEventListener('click',()=>window.print());
}
