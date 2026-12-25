"use strict";

const editor = document.querySelector('#picture-editor');
const settings = document.querySelector('#appearance');
const canvas = editor.querySelector('canvas');
const ctx = canvas.getContext('2d');
const zoom = editor.querySelector('#zoom');
const apply = editor.querySelector('#apply-picture');
const warning = editor.querySelector('#picture-error');
let field, image, mode, source, drag, x, y, request = 0;
const clamp = (n, limit) => Math.min(limit, Math.max(-limit, n));

function paint() {
    if (!image) return;
    const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight) * Number(zoom.value);
    const width = image.naturalWidth * scale;
    const height = image.naturalHeight * scale;
    x = clamp(x, (width - canvas.width) / 2);
    y = clamp(y, (height - canvas.height) / 2);
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(image, (canvas.width - width) / 2 + x, (canvas.height - height) / 2 + y, width, height);
    editor.querySelector('output').value = Math.round(zoom.value * 100) + '%';
}

async function loadPicture(url, choice) {
    const id = ++request;
    apply.disabled = true;
    warning.textContent = '';
    const candidate = new Image();
    candidate.src = url;
    try {
        await candidate.decode();
        if (request !== id) return;
        source = url;
        image = candidate;
        mode = choice;
        x = y = 0;
        zoom.value = '1';
        paint();
        apply.disabled = choice === 'keep';
    } catch {
        if (id === request) warning.textContent = 'Не удалось прочитать изображение.';
    } finally {
        if (choice === 'upload') URL.revokeObjectURL(url);
    }
}

function upload(file) {
    if (!file) return;
    if (!['image/png','image/jpeg','image/webp'].includes(file.type) || file.size > 8388608) {
        warning.textContent = 'Выбери PNG, JPEG или WebP до 8 МБ.';
        return;
    }
    loadPicture(URL.createObjectURL(file), 'upload');
}

for (const button of settings.querySelectorAll('[data-picture]')) {
    button.onclick = () => {
        field = button.dataset.picture;
        const avatar = field === 'avatar';
        canvas.width = avatar ? 512 : 1600;
        canvas.height = avatar ? 512 : 400;
        editor.dataset.field = field;
        editor.querySelector('#preset-banners').hidden = avatar;
        editor.querySelector('h2').textContent = avatar ? 'Изменить аватар' : 'Изменить баннер';
        image = drag = null;
        editor.showModal();
        loadPicture(button.querySelector('img').src, 'keep');
    };
}
const chooser = document.createElement('input');
chooser.type = 'file';
chooser.accept = 'image/png,image/jpeg,image/webp';
chooser.onchange = () => {upload(chooser.files[0]); chooser.value = ''};
editor.querySelector('#upload-picture').onclick = () => chooser.click();
editor.ondragover = event => {event.preventDefault();editor.classList.add('dragging')};
editor.ondragleave = () => editor.classList.remove('dragging');
editor.ondrop = event => {
    event.preventDefault();
    editor.classList.remove('dragging');
    upload(event.dataTransfer.files[0]);
};
editor.querySelector('#reset-picture').onclick = () => {
    loadPicture(field === 'avatar' ? '/static/avatar.svg' : '/static/art-the-end.webp', 'reset');
};
editor.querySelectorAll('[data-art]').forEach(button => button.onclick = () => {
    loadPicture('/static/art-' + button.dataset.art + '.webp', button.dataset.art);
});
function adjust() {
    if (!image) return;
    mode = 'upload';
    apply.disabled = false;
    paint();
}
zoom.oninput = adjust;
canvas.onpointerdown = event => {
    canvas.setPointerCapture(event.pointerId);
    drag = {left:event.clientX,top:event.clientY,x,y};
};
canvas.onpointermove = event => {
    if (!drag || !image) return;
    x = drag.x + (event.clientX - drag.left) * canvas.width / canvas.clientWidth;
    y = drag.y + (event.clientY - drag.top) * canvas.height / canvas.clientHeight;
    adjust();
};
canvas.onlostpointercapture = () => drag = null;
canvas.onkeydown = event => {
    const delta = {ArrowUp:[0,-10],ArrowDown:[0,10],ArrowLeft:[-10,0],ArrowRight:[10,0]}[event.key];
    if (!delta) return;
    event.preventDefault();
    x += delta[0];
    y += delta[1];
    adjust();
};
editor.querySelectorAll('[data-close]').forEach(button => button.onclick = () => editor.close());
editor.onclose = () => {request++;drag=null};
apply.onclick = async () => {
    const id = request;
    const sample = document.getElementById(field + '-sample');
    const files = new DataTransfer();
    let preview = source;
    if (mode === 'upload') {
        apply.disabled = true;
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', .94));
        if (id !== request || !editor.open) return;
        if (!blob) {
            warning.textContent = 'Не удалось сохранить кадр. Попробуй другое изображение.';
            return;
        }
        files.items.add(new File([blob], field + '.webp', {type:blob.type}));
        preview = URL.createObjectURL(blob);
    }
    settings.elements[field].files = files.files;
    settings.elements[field + '_choice'].value = mode;
    if (sample.src.startsWith('blob:')) URL.revokeObjectURL(sample.src);
    sample.src = preview;
    settings.querySelector('[type=submit]').disabled = false;
    editor.close();
};
