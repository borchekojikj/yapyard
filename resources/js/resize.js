/**
 * Make a photo small enough to send, and leave out hidden data such as where it
 * was taken. The browser does both by drawing the photo again.
 *
 * Returns the original when the browser can't read it. The server decides then.
 */
export async function shrinkPhoto(file, longestSide) {
    // Drawing a GIF again would keep only its first frame.
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return file;
    }

    const scale = Math.min(1, longestSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');
    // JPEG has no transparency. Without this, transparent parts would turn black.
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.86));
    if (!blob) return file;

    return new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
}

/**
 * Shrink what is chosen in a file field and put the result back in the field.
 */
export function setUpPhotoField(input, onReady = () => {}) {
    input.addEventListener('change', async () => {
        const [chosen] = input.files;
        input.setCustomValidity('');
        if (!chosen) return;

        // Holds back the form until the smaller photo is in place.
        input.setCustomValidity('One moment, the photo is being prepared.');
        const file = await shrinkPhoto(chosen, Number(input.dataset.resize));
        // Another photo may have been chosen meanwhile.
        if (input.files[0] !== chosen) return;

        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;

        const tooLarge = file.size > Number(input.dataset.maxBytes);
        input.setCustomValidity(tooLarge ? 'This photo is too large. Choose a smaller one.' : '');
        if (tooLarge) input.reportValidity();
        else onReady(file);
    });
}
