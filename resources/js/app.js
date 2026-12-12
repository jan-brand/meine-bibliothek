import './metadata.js';

// Progressive enhancement: every form also works without JavaScript.
document.querySelectorAll('[data-location-select]').forEach((location) => {
    const form = location.closest('form');
    const shelf = form?.querySelector('[data-shelf-select]');
    if (!shelf) return;

    const update = () => {
        for (const option of shelf.options) {
            if (!option.value) continue;
            const allowed = option.dataset.locationId === location.value;
            option.disabled = !allowed;
            option.hidden = !allowed;
        }
        if (shelf.selectedOptions[0]?.disabled) shelf.value = '';
    };

    location.addEventListener('change', update);
    update();
});

document.querySelectorAll('[data-keyword-picker]').forEach((picker) => {
    const existing = JSON.parse(picker.dataset.existing || '[]');
    const hidden = picker.querySelector('[data-keyword-value]');
    const input = picker.querySelector('[data-keyword-input]');
    const selectedArea = picker.querySelector('[data-keyword-selected]');
    const optionsArea = picker.querySelector('[data-keyword-options]');
    const selected = (hidden.value || '').split(',').map(s => s.trim()).filter(Boolean);
    const normalized = value => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase('de');
    const unique = () => [...new Map(selected.map(s => [normalized(s), s])).values()];

    const draw = () => {
        selected.splice(0, selected.length, ...unique());
        hidden.value = selected.join(', ');
        selectedArea.replaceChildren();
        optionsArea.replaceChildren();

        for (const word of selected) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'keyword-chip';
            button.setAttribute('aria-label', word + ' entfernen');
            button.textContent = word + ' ×';
            button.addEventListener('click', () => {
                selected.splice(selected.findIndex(w => normalized(w) === normalized(word)), 1);
                draw();
            });
            selectedArea.append(button);
        }

        const q = normalized(input.value);
        existing.filter(word => normalized(word).includes(q) && !selected.some(s => normalized(s) === normalized(word)))
            .slice(0, 20).forEach(word => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'keyword-chip';
                button.textContent = '+ ' + word;
                button.addEventListener('click', () => add(word));
                optionsArea.append(button);
            });
    };

    const add = value => {
        const word = value.trim().replace(/\s+/g, ' ');
        if (!word) return;
        const canonical = existing.find(t => normalized(t) === normalized(word)) || word;
        if (!selected.some(s => normalized(s) === normalized(canonical))) selected.push(canonical);
        input.value = '';
        draw();
        input.focus();
    };

    picker.querySelector('[data-keyword-add]').addEventListener('click', () => add(input.value));
    input.addEventListener('input', draw);
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            add(input.value);
        }
    });
    picker.addEventListener('keywords:import', event => {
        String(event.detail || '').split(',').map(s => s.trim()).filter(Boolean).forEach(s => {
            if (!selected.some(w => normalized(w) === normalized(s))) selected.push(s);
        });
        draw();
    });
    draw();
});

import './scanner.js';

// Navigation remains visible without JavaScript.
const menu = document.querySelector('[data-menu-toggle]');
const nav = document.getElementById('main-nav');
if (menu && nav) {
    const mobile = window.matchMedia('(max-width: 760px)');
    const setOpen = open => {
        menu.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('is-open', open);
    };
    document.documentElement.classList.add('menu-ready');
    menu.addEventListener('click', () => setOpen(menu.getAttribute('aria-expanded') !== 'true'));
    mobile.addEventListener('change', () => setOpen(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches && nav.classList.contains('is-open')) {
            setOpen(false);
            menu.focus();
        }
    });
}

import './classification.js';
const pwaHelp=document.querySelector('[data-pwa-help]');
const installed=window.matchMedia('(display-mode: standalone)').matches || navigator.standalone===true;
if(installed && pwaHelp) pwaHelp.hidden=true;
if (window.isSecureContext && 'serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(()=>{});
if(!window.isSecureContext && pwaHelp){
    const message=document.createElement('p');message.textContent='Für die App-Installation ist eine vertrauenswürdige HTTPS-Verbindung erforderlich.';pwaHelp.append(message);
}
let installEvent;
const installButton=document.querySelector('[data-install-app]');
window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();installEvent=event;if(installButton)installButton.hidden=false;});
installButton?.addEventListener('click',async()=>{if(!installEvent)return;await installEvent.prompt();installEvent=null;installButton.hidden=true;});
window.addEventListener('appinstalled',()=>{if(installButton)installButton.hidden=true;if(pwaHelp)pwaHelp.hidden=true;});

import './gnd.js';

// Native disclosure navigation works without JS; enhancements close on outside click or Escape.
const navGroups=[...document.querySelectorAll('[data-nav-group]')];
navGroups.forEach(group=>group.addEventListener('toggle',()=>{if(group.open)navGroups.filter(other=>other!==group).forEach(other=>other.open=false);}));
document.addEventListener('click',event=>navGroups.forEach(group=>{if(!group.contains(event.target))group.open=false;}));
document.addEventListener('keydown',event=>{if(event.key==='Escape'){const active=navGroups.find(group=>group.open);if(active){active.open=false;active.querySelector('summary').focus();}}});
document.querySelectorAll('[data-copy-id]').forEach(button=>{if(!navigator.clipboard||!window.isSecureContext)return;button.hidden=false;button.addEventListener('click',async()=>{const feedback=button.parentElement.querySelector('[data-copy-feedback]');try{await navigator.clipboard.writeText(button.dataset.copyId);feedback.textContent='Kopiert.';}catch{feedback.textContent='Bitte Medien-ID manuell markieren.';}});});

import './phone-pair.js';

import './labels.js';
