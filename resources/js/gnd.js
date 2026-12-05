document.querySelectorAll('[data-gnd-search]').forEach(panel=>{
    const button=panel.querySelector('[data-gnd-button]');
    const query=panel.querySelector('[data-gnd-query]');
    const status=panel.querySelector('[data-gnd-status]');
    const results=panel.querySelector('[data-gnd-results]');
    const target=panel.closest('form')?.querySelector('[name="gnd_id"]');
    button.addEventListener('click',async()=>{
        results.replaceChildren();
        const q=query.value.trim();
        if(q.length<2){status.textContent='Mindestens zwei Zeichen eingeben.';return;}
        button.disabled=true;status.textContent='Suche läuft …';
        try{
            const response=await fetch(panel.dataset.endpoint+'?'+new URLSearchParams({q,kind:panel.dataset.kind}),{headers:{Accept:'application/json'},cache:'no-store'});
            if(!response.ok)throw new Error();
            const data=await response.json();
            status.textContent=data.results.length+' Treffer. Bitte Identität prüfen.';
            for(const item of data.results){
                const row=document.createElement('div');row.className='note';
                const title=document.createElement('strong');title.textContent=item.name;
                const details=document.createElement('p');details.className='help';details.textContent=[item.birth,item.death,item.profession,item.id].filter(Boolean).join(' · ');
                const link=document.createElement('a');link.href='https://d-nb.info/gnd/'+encodeURIComponent(item.id);link.target='_blank';link.rel='noopener noreferrer';link.textContent='GND-Datensatz prüfen';
                const pick=document.createElement('button');pick.type='button';pick.className='btn btn-outline';pick.textContent='Kennung übernehmen';
                pick.addEventListener('click',()=>{if(target){target.value=item.id;status.textContent='GND '+item.id+' ausgewählt. Bitte Formular speichern.';target.focus();}});
                row.append(title,details,link,document.createElement('br'),pick);results.append(row);
            }
        }catch{status.textContent='GND derzeit nicht erreichbar. Manuelle Eingabe bleibt möglich.';}
        finally{button.disabled=false;}
    });
});
