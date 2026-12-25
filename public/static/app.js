'use strict';
const byId = id => document.getElementById(id);
function theme(light) {
    document.documentElement.classList.toggle('light', light);
    document.querySelector('.theme').title = light ? 'Включить тёмную тему' : 'Включить светлую тему';
}
try { theme(localStorage.getItem('blendShelfTheme') !== 'dark'); } catch { theme(true); }
document.querySelector('.theme').onclick = () => {
    const light = !document.documentElement.classList.contains('light');
    document.documentElement.classList.add('changing-theme');
    theme(light);
    setTimeout(() => document.documentElement.classList.remove('changing-theme'), 300);
    try { localStorage.setItem('blendShelfTheme', light ? 'light' : 'dark'); } catch {}
};

function control(text, title, action) {
    const button = document.createElement('button');
    button.type = 'button';
    button.title = title;
    button.setAttribute('aria-label', title);
    button.textContent = text;
    button.onclick = action;
    return button;
}

function liveList(input, path, render) {
    let timer, pending;
    function load() {
        clearTimeout(timer);
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        timer = setTimeout(async () => {
            try {
                const response = await fetch(path + '?q=' + encodeURIComponent(input.value), {signal: controller.signal});
                if (!response.ok) throw Error();
                render(await response.json());
            } catch {
                if (!controller.signal.aborted) render(null);
            }
        }, 160);
    }
    input.oninput = load;
    input.onkeydown = event => {
        if (event.key === 'Enter') event.preventDefault();
    };
    return load;
}

// Preserve the full extent of small texture maps and sharp pixel artwork.
function fitPreview(image) {
    if (image.matches('.card-image img') && image.naturalWidth && Math.max(image.naturalWidth, image.naturalHeight) <= 128) {
        image.classList.add('small-preview');
    }
}
document.addEventListener('load', event => {
    if (event.target instanceof HTMLImageElement) fitPreview(event.target);
}, true);
document.querySelectorAll('.card-image img').forEach(fitPreview);

const filters = byId('filters');
if (filters) {
    let pending, timer;
    function search(delay=0) {
        clearTimeout(timer);
        pending?.abort();
        const params = new URLSearchParams(new FormData(filters));
        for (const key of [...params.keys()]) if (!params.get(key)) params.delete(key);
        const url = filters.action + (params.size ? '?'+params : '');
        const controller = new AbortController();
        pending = controller;
        timer = setTimeout(async ()=>{
            try {
                const res = await fetch(url,{signal:controller.signal});
                if (!res.ok) throw Error();
                const page = new DOMParser().parseFromString(await res.text(),'text/html');
                if (controller.signal.aborted) return;
                closeSaves();
                byId('results').replaceChildren(...page.getElementById('results').childNodes);
                byId('total').textContent = page.getElementById('total').textContent;
                document.querySelector('.list-head').replaceWith(page.querySelector('.list-head'));
                history.replaceState(null,'',url);
                if (window.innerWidth > 760) window.scrollTo(0,0);
            } catch {
                if (!controller.signal.aborted) byId('total').textContent='Ошибка поиска. Повтори запрос.';
            }
        },delay);
    }
    document.addEventListener('change', event => {
        if (event.target.name === 'sort') search();
    });
    filters.onchange = event=>{
        if(event.target.name==='category'){
            for(const [id,type] of [['model','models'],['nodes','nodes']]){
                const group=byId(id);
                group.hidden=group.disabled=event.target.value!==type;
                if(group.disabled) for(const input of group.elements){
                    if(input.type==='checkbox')input.checked=false;
                    else input.value='';
                }
            }
        }
        if(event.target.name && event.target.name!=='q')search();
    };
    filters.onsubmit = event=>{event.preventDefault();search()};
    filters.elements.q.oninput = ()=>search(220);
}
document.addEventListener('keydown', event => {
    if (event.key === '/' && !event.target.matches('input,textarea,select') && !document.querySelector('dialog[open]')) {
        event.preventDefault();
        document.querySelector('.lib-search input')?.focus();
    }
});
const reveal = document.querySelector('.reveal');
if (reveal) reveal.onclick = () => {
    const password = reveal.previousElementSibling;
    password.type = password.type === 'password' ? 'text' : 'password';
    reveal.textContent = password.type === 'password' ? 'Показать' : 'Скрыть';
};
document.addEventListener('click',async event=>{
    const button=event.target.closest('[data-share]');
    if(!button)return;
    const url=new URL(button.dataset.share,location.origin).href;
    try{
        await navigator.clipboard.writeText(url);
        button.textContent='Ссылка скопирована';
    }catch{window.prompt('Скопируй ссылку',url)}
});

const form=document.querySelector('.publish-form');
if(form){
    const members=new Map();
    for(const node of byId('initial-members')?.content.children || []){
        const item=JSON.parse(node.dataset.item);
        members.set(item.id,item);
    }
    let choices=[];
    function draw(){
        const picked=byId('picked');
        byId('picked-count').textContent = members.size + ' / 60';
        const options=byId('choices');
        picked.replaceChildren();
        options.replaceChildren();
        function row(item,chosen){
            const name=item.title+' · '+item.version;
            const node=control(name, name, ()=>{
                if(chosen)members.delete(item.id);
                else members.set(item.id,item);
                draw();
            });
            node.className='member-row';
            if(item.cover){
                const img=new Image();
                img.src='/preview/'+item.cover;
                img.loading='lazy';
                node.prepend(img);
            }
            const action=document.createElement('span');
            action.textContent=chosen?'×':members.has(item.id)?'Заменить':'+';
            node.append(action);
            return node;
        }
        for(const item of members.values()){
            const input=document.createElement('input');
            input.type='hidden';
            input.name='members[]';
            input.value=item.release;
            picked.append(input,row(item,true));
        }
        for(const item of choices||[]){
            if(members.get(item.id)?.release!==item.release)options.append(row(item,false));
        }
        if(!options.children.length)options.textContent=choices?'Нет других результатов':'Ошибка поиска';
    }
    const load=byId('lookup') && liveList(byId('lookup'),'/catalog/choices',items=>{choices=items;draw()});
    function fields(){
        const type=form.dataset.type||form.elements.category.selectedOptions[0].dataset.slug||'';
        for(const group of form.querySelectorAll('[data-for],[data-except]')){
            const list=(group.dataset.for||group.dataset.except).split(' ');
            group.hidden=group.dataset.for?!list.includes(type):list.includes(type);
            for(const input of group.querySelectorAll('input,select,button'))input.disabled=group.hidden;
        }
        const bundle = type==='collections';
        const editing = form.dataset.edit==='1';
        if (form.elements.cover) form.elements.cover.required=!editing && !bundle;
        if (form.elements.title) {
            form.elements.title.minLength = bundle ? 1 : 3;
            form.elements.description.required = !bundle;
            form.elements.description.minLength = bundle ? 0 : 5;
        }
        if (!editing) {
            const heading = byId('publish-title');
            const submit = form.querySelector('[type=submit]');
            if (form.dataset.type === 'collections') {
                submit.textContent = 'Сохранить список';
            } else if (!form.dataset.type) {
                heading.textContent = bundle ? 'Создать коллекцию' : 'Опубликовать ассет';
                submit.textContent = bundle ? 'Создать коллекцию' : 'Опубликовать ассет';
            }
        }
        if(type==='collections' && load){draw();load()}
    }
    for (const zone of form.querySelectorAll('.file-zone')) {
        const input = zone.querySelector('input');
        const label = zone.querySelector('strong');
        const initial = label.textContent;
        const preview = zone.querySelector('img');
        const original = preview?.getAttribute('src');
        input.onchange = () => {
            const file = input.files[0];
            label.textContent = file?.name || initial;
            if (preview) {
                if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
                preview.hidden = !(file || original);
                if (file || original) preview.src = file ? URL.createObjectURL(file) : original;
            }
        };
    }
    form.elements.category?.addEventListener('change',fields);
    fields();
}

const license = byId('license');
const picker = byId('license-picker');
if (license && picker) {
    const summary = picker.querySelector('summary');
    function showLicense() {
        summary.textContent = license.selectedOptions[0].textContent;
        summary.setAttribute('aria-label', 'Лицензия. ' + summary.textContent);
        picker.querySelectorAll('[data-license]').forEach(button => {
            button.setAttribute('aria-pressed', String(license.value === button.dataset.license));
        });
    }
    showLicense();
    license.hidden = true;
    picker.hidden = false;
    license.oninvalid = event => {
        event.preventDefault();
        picker.open = true;
        summary.focus();
    };
    license.onchange = showLicense;
    picker.onclick = event => {
        const button = event.target.closest('[data-license]');
        if (!button) return;
        license.value = button.dataset.license;
        showLicense();
        picker.open = false;
        summary.focus();
    };
    const questions = picker.querySelectorAll('.help');
    function showConditions(active) {
        for (const question of questions) {
            const selected = question === active;
            question.setAttribute('aria-expanded', String(selected));
            byId(question.getAttribute('aria-controls')).hidden = !selected;
        }
    }
    for (const question of questions) {
        question.onpointerenter = question.onfocus = question.onclick = () => showConditions(question);
    }
    picker.ontoggle = () => { if (!picker.open) showConditions(null); };
}

const menu = byId('save-menu');
let activeSave;
function closeSaves() {
    if (!activeSave) return;
    activeSave.setAttribute('aria-expanded', 'false');
    activeSave = null;
    menu.hidden = true;
}
function positionSaves() {
    if (!activeSave) return;
    const rect = activeSave.getBoundingClientRect();
    const top = rect.bottom + 5;
    const height = menu.offsetHeight;
    menu.style.left = Math.max(8, Math.min(rect.right, innerWidth - 8) - menu.offsetWidth) + 'px';
    menu.style.top = Math.max(8, top + height <= innerHeight - 8 ? top : rect.top - height - 5) + 'px';
}
async function saveTo(button, target, set, base = '', extra = {}) {
    if (button.disabled) return;
    button.disabled = true;
    const body = new URLSearchParams({...extra, _token:menu.dataset.token, version:button.dataset.version, target, set:set?'1':'0', base});
    try {
        const response = await fetch(button.dataset.saves, target ? {method:'POST', body} : {});
        if ([401,403].includes(response.status)) {
            location.assign('/login');
            return;
        }
        const data = await response.json();
        if (!response.ok) throw Error(data.error);
        const saved = data.private || !!data.collections?.some(entry => entry.member);
        button.setAttribute('aria-pressed', String(saved));
        button.querySelector('span').textContent = saved ? 'Сохранено' : 'Сохранить';
        if (location.pathname === '/favorites' && !saved) {
            location.reload();
            return;
        }
        if (activeSave !== button) return;
        menu.replaceChildren();
        const option = (title, checked, slug, release) => {
            const row = control(title, title, () => saveTo(button, slug, !checked, release));
            row.setAttribute('aria-pressed', String(checked));
            menu.append(row);
            if (slug === (target || 'private')) row.focus({preventScroll:true});
        };
        option('Личное избранное', data.private, 'private');
        if (data.collections) {
            const label = document.createElement('small');
            label.textContent = 'Мои коллекции';
            menu.append(label);
            for (const entry of data.collections) {
                option(entry.title + " · " + data.access[entry.visibility], entry.member !== null, entry.slug, entry.release);
            }
            const create = document.createElement('a');
            create.href = '/publish?collection=1&add=' + button.dataset.version;
            create.textContent = '＋ Создать коллекцию';
            create.onclick = event => {
                event.preventDefault();
                const quick = document.createElement('form');
                quick.className = 'stack quick-create';
                const title = document.createElement('input');
                title.placeholder = 'Название коллекции';
                title.setAttribute('aria-label', title.placeholder);
                title.required = true;
                title.maxLength = 100;
                const visibility = document.createElement('select');
                visibility.setAttribute('aria-label','Доступ');
                for (const [value,name] of Object.entries(data.access)) visibility.add(new Option(name,value));
                const submit = document.createElement('button');
                submit.textContent = 'Создать';
                quick.onsubmit = e => {
                    e.preventDefault();
                    saveTo(button,'create',true,'',{title:title.value, visibility:visibility.value});
                };
                quick.append(title, visibility, submit);
                create.replaceWith(quick);
                positionSaves();
                title.focus({preventScroll:true});
            };
            menu.append(create);
        }
    } catch (error) {
        if (activeSave !== button) return;
        menu.querySelector('[role=alert]')?.remove();
        const message = document.createElement('small');
        message.setAttribute('role','alert');
        message.textContent = error instanceof SyntaxError ? 'Не удалось сохранить. Повтори попытку.' : error.message;
        menu.append(message);
    } finally {
        button.disabled = false;
        positionSaves();
    }
}

const dropdowns = [byId('profile'), picker].filter(Boolean);
document.addEventListener('click', event => {
    for (const dropdown of dropdowns) if (!dropdown.contains(event.target)) dropdown.open = false;
    if (!menu || event.composedPath().includes(menu)) return;
    const button = event.target.closest('[data-saves]');
    const closing = button === activeSave;
    closeSaves();
    if (!button || closing) return;
    activeSave = button;
    button.setAttribute('aria-expanded','true');
    menu.hidden = false;
    const alreadySaved = button.getAttribute('aria-pressed') === 'true';
    menu.textContent = alreadySaved ? 'Загрузка…' : 'Сохранение…';
    positionSaves();
    saveTo(button, alreadySaved ? null : 'private', true);
});
document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    for (const dropdown of dropdowns) {
        if (!dropdown.open) continue;
        dropdown.open = false;
        dropdown.querySelector('summary').focus();
    }
    activeSave?.focus({preventScroll:true});
    closeSaves();
});
window.addEventListener('resize', positionSaves);
window.addEventListener('scroll', closeSaves);

const backLink = document.querySelector('[data-back]');
if (backLink) {
    // Keep the catalogue query across tabs and edits of the same publication.
    const key = 'from:' + location.pathname;
    try {
        const previous = document.referrer && new URL(document.referrer);
        const here = location.pathname;
        const internal = previous && previous.origin === location.origin;
        const list = internal && ['/', '/favorites', '/history'].includes(previous.pathname);
        const asset = internal && /^\/assets\/[a-z0-9_-]+$/.test(previous.pathname);
        // Returning from a member must not replace the playlist's original catalogue link.
        const playlist = backLink.dataset.back === 'collection';
        if (list || (asset && !playlist && previous.pathname !== here)) {
            sessionStorage.setItem(key, previous.pathname + previous.search);
        } else if (!internal || !(asset || previous.pathname.startsWith(here + '/'))) {
            sessionStorage.removeItem(key);
        }
        const path = sessionStorage.getItem(key);
        if (path && /^\/(?!\/)/.test(path)) backLink.href = path;
    } catch {}
}
const playlist = byId('members');
if (playlist) {
    playlist.addEventListener('click', event => {
        const button = event.target.closest('[data-move]');
        if (!button) return;
        const item = button.closest('li');
        if (button.dataset.move === 'up' && item.previousElementSibling) item.previousElementSibling.before(item);
        else if (button.dataset.move === 'down' && item.nextElementSibling) item.nextElementSibling.after(item);
        else if (button.dataset.move === 'remove' && item.parentNode.children.length > 1) item.remove();
        else return;
        byId('order-actions').hidden = false;
        playlist.querySelector('h2 span').textContent = playlist.querySelectorAll('li').length;
    });
}


const profile = byId('profile');
if (profile) {
    let timer;
    const summary = profile.querySelector('summary');
    profile.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'mouse') return;
        clearTimeout(timer);
        profile.open = true;
    });
    profile.addEventListener('pointerleave', event => {
        if (event.pointerType === 'mouse') timer = setTimeout(() => profile.open = false, 240);
    });
    summary.addEventListener('click', event => {
        if (event.pointerType === 'mouse' && profile.open) event.preventDefault();
    });
    profile.addEventListener('focusin', () => clearTimeout(timer));
    profile.addEventListener('focusout', event => {
        if (!profile.contains(event.relatedTarget) && !profile.matches(':hover')) profile.open = false;
    });
}
