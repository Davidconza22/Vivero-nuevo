document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('perfil-formulario');
    const fileInput = document.getElementById('foto_perfil');
    const openButton = document.getElementById('abrir-selector-foto');
    const modal = document.getElementById('profile-crop-modal');
    const closeButton = document.getElementById('profile-crop-close');
    const cancelButton = document.getElementById('profile-crop-cancel');
    const saveButton = document.getElementById('profile-crop-save');
    const stage = document.getElementById('profile-crop-stage');
    const canvas = document.getElementById('profile-crop-canvas');
    const errorMessage = document.getElementById('profile-crop-error');
    const context = canvas.getContext('2d');
    const crop = { image: null, objectUrl: '', rotation: 0, zoom: 1, offsetX: 0, offsetY: 0, pointer: null };
    const zoomMin = 1;
    const zoomMax = 4;

    function rotationBounds(width, height) {
        const radians = crop.rotation * Math.PI / 180;
        return {
            width: Math.abs(width * Math.cos(radians)) + Math.abs(height * Math.sin(radians)),
            height: Math.abs(width * Math.sin(radians)) + Math.abs(height * Math.cos(radians))
        };
    }

    function cropMetrics(size) {
        const bounds = rotationBounds(crop.image.naturalWidth, crop.image.naturalHeight);
        const scale = Math.max(size / bounds.width, size / bounds.height);
        return { scale: scale, bounds: bounds };
    }

    function clampOffset(size, scale) {
        const bounds = rotationBounds(crop.image.naturalWidth, crop.image.naturalHeight);
        const scaled = scale * crop.zoom;
        const maxX = Math.max(0, (bounds.width * scaled - size) / 2);
        const maxY = Math.max(0, (bounds.height * scaled - size) / 2);
        crop.offsetX = Math.max(-maxX, Math.min(maxX, crop.offsetX));
        crop.offsetY = Math.max(-maxY, Math.min(maxY, crop.offsetY));
    }

    function renderCrop() {
        if (!crop.image) return;
        const rect = stage.getBoundingClientRect();
        const size = Math.max(1, rect.width);
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
        const pixelSize = Math.round(size * pixelRatio);
        if (canvas.width !== pixelSize || canvas.height !== pixelSize) {
            canvas.width = pixelSize;
            canvas.height = pixelSize;
        }
        context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
        context.clearRect(0, 0, size, size);
        const metrics = cropMetrics(size);
        clampOffset(size, metrics.scale);
        context.save();
        context.translate(size / 2 + crop.offsetX, size / 2 + crop.offsetY);
        context.rotate(crop.rotation * Math.PI / 180);
        context.scale(metrics.scale * crop.zoom, metrics.scale * crop.zoom);
        context.drawImage(crop.image, -crop.image.naturalWidth / 2, -crop.image.naturalHeight / 2);
        context.restore();
    }

    function showCropError(message) {
        errorMessage.textContent = message;
        errorMessage.hidden = false;
        window.viveroNotify(message, 'error');
    }

    function releaseCropImage() {
        if (crop.objectUrl) URL.revokeObjectURL(crop.objectUrl);
        crop.objectUrl = '';
        crop.image = null;
        crop.pointer = null;
    }

    function closeCropModal(clearSelection) {
        modal.hidden = true;
        document.body.classList.remove('profile-crop-open');
        releaseCropImage();
        if (clearSelection) fileInput.value = '';
    }

    function openCropModal(file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            fileInput.value = '';
            window.viveroNotify('Selecciona una imagen JPG, PNG o WEBP.', 'error');
            return;
        }
        releaseCropImage();
        crop.objectUrl = URL.createObjectURL(file);
        errorMessage.hidden = true;
        modal.hidden = false;
        document.body.classList.add('profile-crop-open');
        const image = new Image();
        image.onload = function () {
            crop.image = image;
            crop.rotation = 0;
            crop.zoom = 1;
            crop.offsetX = 0;
            crop.offsetY = 0;
            errorMessage.hidden = true;
            window.requestAnimationFrame(renderCrop);
            closeButton.focus();
        };
        image.onerror = function () {
            showCropError('No se pudo leer la imagen. Selecciona otro archivo.');
        };
        image.src = crop.objectUrl;
    }

    function adjustZoom(amount) {
        crop.zoom = Math.max(zoomMin, Math.min(zoomMax, crop.zoom + amount));
        renderCrop();
    }

    function createCroppedFile() {
        const outputSize = 512;
        const output = document.createElement('canvas');
        output.width = outputSize;
        output.height = outputSize;
        const outputContext = output.getContext('2d');
        const metrics = cropMetrics(stage.getBoundingClientRect().width);
        const ratio = outputSize / stage.getBoundingClientRect().width;
        clampOffset(stage.getBoundingClientRect().width, metrics.scale);
        outputContext.fillStyle = '#ffffff';
        outputContext.fillRect(0, 0, outputSize, outputSize);
        outputContext.translate(outputSize / 2 + crop.offsetX * ratio, outputSize / 2 + crop.offsetY * ratio);
        outputContext.rotate(crop.rotation * Math.PI / 180);
        outputContext.scale(metrics.scale * crop.zoom * ratio, metrics.scale * crop.zoom * ratio);
        outputContext.drawImage(crop.image, -crop.image.naturalWidth / 2, -crop.image.naturalHeight / 2);
        return new Promise(function (resolve, reject) {
            output.toBlob(function (blob) {
                if (!blob) {
                    reject(new Error('No se pudo generar la imagen recortada.'));
                    return;
                }
                resolve(new File([blob], 'foto-perfil.jpg', { type: 'image/jpeg' }));
            }, 'image/jpeg', 0.9);
        });
    }

    openButton.addEventListener('click', function () {
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        if (this.files && this.files[0]) openCropModal(this.files[0]);
    });

    document.querySelectorAll('[data-crop-action]').forEach(function (button) {
        button.addEventListener('click', function () {
            const action = this.getAttribute('data-crop-action');
            if (action === 'rotate-left') crop.rotation = (crop.rotation - 90 + 360) % 360;
            if (action === 'rotate-right') crop.rotation = (crop.rotation + 90) % 360;
            if (action === 'zoom-out') crop.zoom = Math.max(zoomMin, crop.zoom - 0.2);
            if (action === 'zoom-in') crop.zoom = Math.min(zoomMax, crop.zoom + 0.2);
            renderCrop();
        });
    });

    stage.addEventListener('pointerdown', function (event) {
        if (!crop.image) return;
        crop.pointer = { id: event.pointerId, x: event.clientX, y: event.clientY, offsetX: crop.offsetX, offsetY: crop.offsetY };
        stage.setPointerCapture(event.pointerId);
    });

    stage.addEventListener('pointermove', function (event) {
        if (!crop.pointer || crop.pointer.id !== event.pointerId) return;
        crop.offsetX = crop.pointer.offsetX + event.clientX - crop.pointer.x;
        crop.offsetY = crop.pointer.offsetY + event.clientY - crop.pointer.y;
        renderCrop();
    });

    stage.addEventListener('pointerup', function () {
        crop.pointer = null;
    });

    stage.addEventListener('pointercancel', function () {
        crop.pointer = null;
    });

    stage.addEventListener('wheel', function (event) {
        event.preventDefault();
        adjustZoom(event.deltaY < 0 ? 0.15 : -0.15);
    }, { passive: false });

    saveButton.addEventListener('click', async function () {
        if (!crop.image) {
            showCropError('Selecciona una imagen válida antes de guardarla.');
            return;
        }
        saveButton.disabled = true;
        saveButton.textContent = 'PROCESANDO...';
        errorMessage.hidden = true;
        try {
            const croppedFile = await createCroppedFile();
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            fileInput.files = transfer.files;
            modal.hidden = true;
            document.body.classList.remove('profile-crop-open');
            if (typeof form.requestSubmit === 'function') form.requestSubmit();
            else form.submit();
        } catch (error) {
            showCropError(error.message || 'No se pudo preparar la foto. Inténtalo nuevamente.');
            saveButton.disabled = false;
            saveButton.textContent = 'GUARDAR FOTO';
        }
    });

    [closeButton, cancelButton].forEach(function (button) {
        button.addEventListener('click', function () {
            closeCropModal(true);
        });
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeCropModal(true);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closeCropModal(true);
    });

    document.querySelectorAll('[data-profile-tab]').forEach(function (tab) {
        tab.addEventListener('click', function () {
            const targetId = this.getAttribute('data-profile-tab');
            document.querySelectorAll('[data-profile-tab]').forEach(function (item) {
                const selected = item === tab;
                item.classList.toggle('active', selected);
                item.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            document.querySelectorAll('.profile-tab-panel').forEach(function (panel) {
                const selected = panel.id === targetId;
                panel.classList.toggle('active', selected);
                panel.hidden = !selected;
            });
        });
    });

    window.addEventListener('resize', renderCrop);
});
