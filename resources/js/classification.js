document.querySelectorAll('select[data-ddc]').forEach(original => {
    const options = [...original.options].filter(o => o.value).map(o => ({id:o.value,parent:o.dataset.parent||'',label:o.textContent.trim()}));
    const box=document.createElement('div'); box.className='form-grid';
    const selects=['Hauptklasse','Abteilung','Sektion'].map((label,i)=>{
        const field=document.createElement('div'); field.className='field';
        const l=document.createElement('label'); l.textContent=label;
        const s=document.createElement('select'); s.id=original.id+'-level-'+i; l.htmlFor=s.id;
        field.append(l,s); box.append(field); return s;
    });
    function fill(s,items,value,placeholder){
        s.replaceChildren(new Option(placeholder,''));
        items.forEach(o=>s.add(new Option(o.label,o.id)));
        s.value=value||''; s.disabled=items.length===0;
    }
    function sync(){
        let node=options.find(o=>o.id===original.value), path=[];
        while(node && path.length<3){path.unshift(node.id);node=options.find(o=>o.id===node.parent);}
        fill(selects[0],options.filter(o=>!o.parent),path[0],'Bitte wählen');
        fill(selects[1],options.filter(o=>o.parent && o.parent===path[0]),path[1],'Alle / keine weitere');
        fill(selects[2],options.filter(o=>o.parent && o.parent===path[1]),path[2],'Alle / keine weitere');
    }
    selects.forEach((s,i)=>s.addEventListener('change',()=>{original.value=s.value|| (i>0?selects[i-1].value:'');original.dispatchEvent(new Event('change',{bubbles:true}));sync();}));
    original.addEventListener('change',sync);
    original.addEventListener('input',sync);
    original.insertAdjacentElement('afterend',box);
    // Keep original accessible and usable for metadata imports and validation.
    sync();
});
