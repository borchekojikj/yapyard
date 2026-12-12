/**
 * Spots: comments pinned to a place on the photo.
 */
export function setUpSpots() {
    const photo = document.querySelector('[data-photo]');
    if (!photo) return;

    showTogether(photo);
    setUpToggle(photo);

    const form = document.querySelector('[data-comment-form]');
    if (form) setUpPicking(photo, form);
}

/** Pointing at a spot marks its comment, and the other way round. */
function showTogether(photo) {
    photo.querySelectorAll('[data-spot]').forEach((spot) => {
        const comment = document.querySelector(`[data-spot-comment="${spot.dataset.spot}"]`);
        if (!comment) return;

        const mark = (on) => [spot, comment].forEach((element) => element.classList.toggle('is-active', on));
        [spot, comment].forEach((element) => {
            element.addEventListener('mouseenter', () => mark(true));
            element.addEventListener('mouseleave', () => mark(false));
        });

        comment.querySelector('[data-spot-show]')?.addEventListener('click', (event) => {
            event.preventDefault();
            photo.classList.remove('hides-spots');
            photo.scrollIntoView({ block: 'nearest' });
            spot.focus({ preventScroll: true });
            spot.classList.add('is-active');
            setTimeout(() => spot.classList.remove('is-active'), 2000);
        });
    });
}

function setUpToggle(photo) {
    const button = document.querySelector('[data-spots-toggle]');
    if (!button) return;

    button.hidden = false;
    button.addEventListener('click', () => {
        const hidden = photo.classList.toggle('hides-spots');
        button.setAttribute('aria-pressed', String(hidden));
        button.querySelector('span').textContent = hidden ? 'Show spots' : 'Hide spots';
    });
}

function setUpPicking(photo, form) {
    const { spot_x: fieldX, spot_y: fieldY } = form.elements;
    const marker = photo.querySelector('[data-spot-new]');
    const pick = form.querySelector('[data-spot-pick]');
    const clear = form.querySelector('[data-spot-clear]');
    const help = form.querySelector('[data-spot-help]');
    const clamp = (value) => Math.min(100, Math.max(0, value));

    form.querySelector('[data-spot-tools]').hidden = false;

    const render = () => {
        const isSet = fieldX.value !== '' && fieldY.value !== '';
        marker.hidden = !isSet;
        clear.hidden = !isSet;
        marker.style.left = `${fieldX.value}%`;
        marker.style.top = `${fieldY.value}%`;
        pick.querySelector('span').textContent = isSet ? 'Move the spot' : 'Pin to a spot on the photo';
    };

    const set = (x, y) => {
        fieldX.value = clamp(x).toFixed(2);
        fieldY.value = clamp(y).toFixed(2);
        render();
    };

    const stop = (message = '') => {
        photo.classList.remove('is-picking');
        photo.removeAttribute('tabindex');
        pick.setAttribute('aria-pressed', 'false');
        help.textContent = message;
    };

    const done = () => {
        stop('Spot set. Now write your comment.');
        form.elements.comment.focus();
    };

    pick.addEventListener('click', () => {
        if (photo.classList.contains('is-picking')) return stop();

        photo.classList.add('is-picking');
        pick.setAttribute('aria-pressed', 'true');
        help.textContent = 'Tap the photo. Or move the spot with the arrow keys and press Enter.';
        photo.tabIndex = 0;
        photo.scrollIntoView({ block: 'center' });
        photo.focus({ preventScroll: true });
    });

    clear.addEventListener('click', () => {
        fieldX.value = '';
        fieldY.value = '';
        stop();
        render();
        pick.focus();
    });

    photo.addEventListener('click', (event) => {
        if (!photo.classList.contains('is-picking')) return;

        event.preventDefault();
        const box = photo.getBoundingClientRect();
        set(((event.clientX - box.left) / box.width) * 100, ((event.clientY - box.top) / box.height) * 100);
        done();
    });

    photo.addEventListener('keydown', (event) => {
        if (!photo.classList.contains('is-picking')) return;

        const move = { ArrowLeft: [-2, 0], ArrowRight: [2, 0], ArrowUp: [0, -2], ArrowDown: [0, 2] }[event.key];
        if (move) {
            event.preventDefault();
            // The first key press puts the spot in the middle.
            if (fieldX.value === '') set(50, 50);
            else set(Number(fieldX.value) + move[0], Number(fieldY.value) + move[1]);
        } else if (event.key === 'Enter' && fieldX.value !== '') {
            event.preventDefault();
            done();
        } else if (event.key === 'Escape') {
            stop();
            pick.focus();
        }
    });

    render();
}
