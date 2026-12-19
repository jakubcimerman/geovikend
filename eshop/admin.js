(() => {
    const icons = {
        check:'M4 12l5 5L20 6',
        download:'M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5',
        mail:'M3 5h18v14H3z M3 6l9 7 9-7',
        cancel:'M5 5l14 14M5 19 19 5',
        info:'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18M12 11v5m0-9v.5',
        more:'M5 12v.5m7-.5v.5m7-.5v.5'
    };
    function icon(element,name){
        element.insertAdjacentHTML('afterbegin','<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="'+icons[name]+'"/></svg>');
    }
    for(const [selector,name] of [
        ['button[value=paid],#inventory button,button[value=resolve]','check'],
        ['.documents button,.actions form button,button[value=backup],.staff>.row>.actions>summary','download'],
        ['button.warn,#sendReminders,button[value=receipt],button[value=resend]:not(.warn)','mail'],
        ['button.danger','cancel'],['.operations .actions>summary','more'],['.hint summary','info']
    ])document.querySelectorAll(selector).forEach(el=>icon(el,name));

    function closeMenus(except){
        for(const menu of document.querySelectorAll('.actions[open]')){
            if(menu!==except)menu.open=false;
        }
    }
    document.addEventListener('click',e=>closeMenus(e.target.closest('.actions')));
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape'&&!document.querySelector('dialog[open]')){
            document.querySelector('.actions[open]>summary')?.focus();
            closeMenus();
        }
    });
    for(const menu of document.querySelectorAll('.actions')){
        menu.addEventListener('toggle',()=>{
            if(!menu.open)return;
            closeMenus(menu);
            const box=menu.getBoundingClientRect();
            menu.classList.toggle('up',box.bottom+menu.lastElementChild.offsetHeight>innerHeight && box.top>menu.lastElementChild.offsetHeight);
            menu.classList.toggle('align-right',box.left+menu.lastElementChild.offsetWidth>innerWidth);
        });
    }
    const dialog=document.createElement('dialog');
    dialog.id='decision';
    dialog.setAttribute('aria-labelledby','decisionTitle');
    dialog.innerHTML='<h2 id="decisionTitle"></h2><strong></strong><p></p><div class=row><button class=back autofocus>Späť</button><button class=proceed></button></div>';
    document.querySelector('.staff').append(dialog);
    const proceed=dialog.querySelector('.proceed');
    dialog.querySelector('.back').onclick=()=>dialog.close();
    for(const form of document.querySelectorAll('form[data-context]')){
        let approved=null;
        form.onsubmit=event=>{
            const button=event.submitter;
            if(!button)return false;
            if(approved===button)return true;
            const label=button.textContent.trim();
            dialog.querySelector('h2').textContent=label+'?';
            dialog.querySelector('strong').textContent=form.dataset.context;
            dialog.querySelector('p').textContent=button.dataset.message;
            proceed.textContent=label;
            proceed.className='proceed '+button.className;
            proceed.onclick=()=>{
                dialog.close();
                approved=button;
                try{form.requestSubmit(button)}finally{approved=null}
            };
            dialog.showModal();
            return false;
        };
    }
})();
