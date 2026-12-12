import './bootstrap';
import { setUpPhotoField } from './resize';
import { setUpSpots } from './spots';

setUpSpots();

// Like and save without loading the page again. If that fails, the form is sent the normal way.
document.querySelectorAll('form[data-toggle]').forEach((form) => {
    const button = form.querySelector('button');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        button.disabled = true;

        try {
            const { data } = await window.axios.post(form.action);
            button.setAttribute('aria-pressed', String(data.active));
            const count = button.querySelector('[data-count]');
            if (count) count.textContent = data.count || '';
            const label = button.querySelector('[data-label]');
            if (label) label.textContent = data.active ? form.dataset.on : form.dataset.off;
        } catch {
            form.submit();
        } finally {
            button.disabled = false;
        }
    });
});

// Copy the address of a discussion.
document.querySelectorAll('[data-copy]').forEach((button) => {
    if (!navigator.clipboard) return;

    const label = button.querySelector('span');
    button.hidden = false;
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(button.dataset.copy);
        label.textContent = 'Link copied';
        setTimeout(() => { label.textContent = 'Copy link'; }, 2000);
    });
});

// Messages leave by themselves. Errors stay until they are closed.
document.querySelectorAll('[data-toasts] .flash').forEach((toast) => {
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'Close';
    close.addEventListener('click', () => toast.remove());
    toast.append(close);

    if (!toast.classList.contains('flash--error')) setTimeout(() => toast.remove(), 7000);
});

// The account menu closes on a click elsewhere and on Escape.
const menu = document.querySelector('.menu');
if (menu) {
    document.addEventListener('click', (event) => { if (!menu.contains(event.target)) menu.open = false; });
    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        menu.open = false;
        menu.querySelector('summary').focus();
    });
}

// Live preview beside the "start" and "edit" discussion forms.
const form = document.querySelector('[data-preview-form]');
const target = (name) => document.querySelector(`[data-preview="${name}"]`);

document.querySelectorAll('input[type="file"][data-resize]').forEach((input) => {
    setUpPhotoField(input, (file) => {
        if (input.form !== form) return;

        const image = document.createElement('img');
        image.alt = '';
        image.src = URL.createObjectURL(file);
        target('photo').replaceChildren(image);

        // A new photo only replaces the old one when "keep" is off.
        if (form.elements.keep_photo) form.elements.keep_photo.checked = false;
    });
});

if (form) {
    const mirror = (input, name) => {
        const fallback = target(name).dataset.empty;
        const update = () => { target(name).textContent = input.value.trim() || fallback; };
        input.addEventListener('input', update);
        update();
    };

    mirror(form.elements.title, 'title');
    mirror(form.elements.desc, 'desc');

    form.querySelectorAll('[name="category_id"]').forEach((radio) => {
        const update = () => { if (radio.checked) target('category').textContent = radio.dataset.label; };
        radio.addEventListener('change', update);
        update();
    });
}
