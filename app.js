function togglePasswordVisibility(inputId, icon) {
    const input = document.getElementById(inputId);
    if (!input) return;

    const showPassword = input.type === 'password';
    input.type = showPassword ? 'text' : 'password';
    const iconElement = icon.querySelector('i') || icon;
    iconElement.classList.toggle('fa-eye', !showPassword);
    iconElement.classList.toggle('fa-eye-slash', showPassword);
    icon.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
    icon.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;
    setModuleMenuOpen(!sidebar.classList.contains('open'));
}

function setModuleMenuOpen(isOpen, restoreFocus = true) {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    if (!sidebar || !overlay) return;

    const toggle = document.getElementById('module-menu-toggle');
    const search = document.getElementById('module-search');
    sidebar.classList.toggle('open', isOpen);
    overlay.classList.toggle('active', isOpen);
    sidebar.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    overlay.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
    if (isOpen) sidebar.removeAttribute('inert');
    else sidebar.setAttribute('inert', '');
    if (toggle) toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    document.body.classList.toggle('modules-menu-open', isOpen);

    if (isOpen) {
        if (search) window.requestAnimationFrame(() => search.focus());
        return;
    }

    if (search) {
        search.value = '';
        filterModuleMenu();
    }
    if (restoreFocus && toggle) toggle.focus();
}

function normalizeModuleName(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('es')
        .trim();
}

function filterModuleMenu() {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    const search = document.getElementById('module-search');
    const noResults = sidebar.querySelector('.sidebar-no-results');
    const query = normalizeModuleName(search ? search.value : '');
    let visibleCount = 0;

    sidebar.querySelectorAll('.sidebar-menu > ul > li').forEach((item) => {
        const label = item.querySelector('.module-card-label');
        const matches = !query || (label && normalizeModuleName(label.textContent).includes(query));
        item.hidden = !matches;
        if (matches) visibleCount += 1;
    });

    if (noResults) noResults.hidden = visibleCount > 0;
}

function initializeModuleMenu() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    const toggle = document.getElementById('module-menu-toggle');
    const closeButton = sidebar ? sidebar.querySelector('.close-btn') : null;
    const search = document.getElementById('module-search');
    if (!sidebar || !overlay) return;

    if (toggle) toggle.addEventListener('click', toggleSidebar);
    if (closeButton) closeButton.addEventListener('click', () => setModuleMenuOpen(false));
    overlay.addEventListener('click', () => setModuleMenuOpen(false));
    if (search) search.addEventListener('input', filterModuleMenu);

    sidebar.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (link && !link.hasAttribute('aria-disabled')) setModuleMenuOpen(false, false);
    });

    document.addEventListener('keydown', (event) => {
        if (!sidebar.classList.contains('open')) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setModuleMenuOpen(false);
            return;
        }
        if (event.key !== 'Tab') return;

        const focusable = Array.from(sidebar.querySelectorAll('a[href]:not([aria-disabled="true"]), button:not([disabled]), input:not([disabled])'))
            .filter((element) => element.getClientRects().length > 0);
        if (!focusable.length) {
            event.preventDefault();
            return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !sidebar.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !sidebar.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeModuleMenu, { once: true });
} else {
    initializeModuleMenu();
}

const VIVERO_ALERT_CONTEXT_KEY = 'vivero-alert-context';

function normalizeAlertValue(value) {
    return String(value == null ? '' : value).replace(/\s+/g, ' ').trim();
}

function escapeAlertHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character]);
}

function inferAlertAction(message, form, submitter) {
    const text = `${message} ${form ? form.dataset.confirmAction || '' : ''} ${submitter ? `${submitter.title || ''} ${submitter.getAttribute('aria-label') || ''} ${submitter.textContent || ''}` : ''}`.toLocaleLowerCase('es');
    if (/anular/.test(text)) return { button: 'Anular', action: 'anular', icon: 'ban', destructive: true };
    if (/eliminar|borrar/.test(text)) return { button: 'Eliminar', action: 'eliminar', icon: 'trash', destructive: true };
    if (/desactivar/.test(text)) return { button: 'Desactivar', action: 'desactivar', icon: 'toggle', destructive: false };
    if (/activar/.test(text)) return { button: 'Activar', action: 'activar', icon: 'toggle', destructive: false };
    if (/rechazar/.test(text)) return { button: 'Rechazar', action: 'rechazar', icon: 'save', destructive: false };
    if (/aprobar/.test(text)) return { button: 'Aprobar', action: 'aprobar', icon: 'toggle', destructive: false };
    if (/finalizar|completar/.test(text)) return { button: 'Finalizar', action: 'finalizar', icon: 'save', destructive: false };
    if (/cerrar sesi[oó]n|salir/.test(text)) return { button: 'Salir', action: 'salir', icon: 'toggle', destructive: false };
    if (/registr|crear/.test(text)) return { button: 'Registrar', action: 'registrar', icon: 'save', destructive: false };
    if (/guardar|actualizar|editar/.test(text)) return { button: 'Guardar', action: 'guardar', icon: 'save', destructive: false };
    return { button: 'Continuar', action: 'continuar', icon: 'save', destructive: false };
}

function alertEntity(message, form) {
    const source = `${message} ${form ? `${form.dataset.alertEntity || ''} ${form.dataset.confirmTitle || ''}` : ''}`.toLocaleLowerCase('es');
    const entities = [
        ['proveedor', 'Proveedor'],
        ['cliente', 'Cliente'],
        ['usuario', 'Usuario'],
        ['cuenta', 'Usuario'],
        ['insumo', 'Insumo'],
        ['planta', 'Planta'],
        ['ciclo', 'Ciclo'],
        ['actividad', 'Actividad'],
        ['compra', 'Compra'],
        ['solicitud', 'Solicitud'],
        ['perfil', 'Perfil'],
    ];
    const match = entities.find((entry) => source.includes(entry[0]));
    return form && form.dataset.alertEntity ? form.dataset.alertEntity : (match ? match[1] : 'Registro');
}

function alertActionTitle(action, entity) {
    if (action.title) return action.title;
    if (action.action === 'eliminar') return `Eliminar ${entity.toLocaleLowerCase('es')}`;
    if (action.action === 'rechazar') return `Rechazar ${entity.toLocaleLowerCase('es')}`;
    if (action.action === 'aprobar') return `Aprobar ${entity.toLocaleLowerCase('es')}`;
    if (action.action === 'finalizar') return `Finalizar ${entity.toLocaleLowerCase('es')}`;
    if (action.action === 'activar' || action.action === 'desactivar') return `${action.button} ${entity.toLocaleLowerCase('es')}`;
    if (action.action === 'registrar') return `Registrar ${entity.toLocaleLowerCase('es')}`;
    return 'Guardar cambios';
}

function persistAlertContext(context) {
    window.viveroPendingAlertContext = context;
    try {
        window.sessionStorage.setItem(VIVERO_ALERT_CONTEXT_KEY, JSON.stringify(context));
    } catch (error) {
        console.warn('No se pudo conservar el contexto de la alerta tras el envío del formulario.', error);
    }
}

function readAlertContext() {
    if (window.viveroPendingAlertContext) return window.viveroPendingAlertContext;
    try {
        const stored = window.sessionStorage.getItem(VIVERO_ALERT_CONTEXT_KEY);
        return stored ? JSON.parse(stored) : null;
    } catch (error) {
        console.warn('No se pudo recuperar el contexto de la alerta.', error);
        return null;
    }
}

function clearAlertContext() {
    window.viveroPendingAlertContext = null;
    try {
        window.sessionStorage.removeItem(VIVERO_ALERT_CONTEXT_KEY);
    } catch (error) {
        console.warn('No se pudo limpiar el contexto temporal de la alerta.', error);
    }
}

function consumeAlertContext() {
    const context = readAlertContext();
    clearAlertContext();
    return context || {};
}

const VIVERO_ALERT_ICONS = {
    save: '<svg role="img" aria-label="Guardar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h12l4 4v14H3V3h2Z"/><path d="M7 3v6h10V3M7 21v-7h10v7"/><circle cx="12" cy="17" r="1.5"/></svg>',
    success: '<svg role="img" aria-label="Correcto" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>',
    trash: '<svg role="img" aria-label="Eliminar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>',
    ban: '<svg role="img" aria-label="Anular" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/></svg>',
    toggle: '<svg role="img" aria-label="Cambiar estado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="6"/><circle cx="9" cy="12" r="3"/></svg>',
    error: '<svg role="img" aria-label="Error" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>',
    info: '<svg role="img" aria-label="Aviso" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>',
};

function alertIconHtml(name) {
    return VIVERO_ALERT_ICONS[name] || VIVERO_ALERT_ICONS.save;
}

function titleForSuccess(message, context = {}, preferredTitle = '') {
    const source = normalizeAlertValue(`${preferredTitle} ${message} ${context.action || ''}`).toLocaleLowerCase('es');
    const modules = [
        ['proveedor', 'Proveedor', 'm'],
        ['cliente', 'Cliente', 'm'],
        ['usuario', 'Usuario', 'm'],
        ['cuenta', 'Cuenta', 'f'],
        ['planta', 'Planta', 'f'],
        ['insumo', 'Insumo', 'm'],
        ['compra', 'Compra', 'f'],
        ['ciclo', 'Ciclo', 'm'],
        ['lote', 'Lote', 'm'],
        ['actividad', 'Actividad', 'f'],
        ['consumo', 'Consumo', 'm'],
        ['categoría', 'Categoría', 'f'],
        ['subcategoría', 'Subcategoría', 'f'],
        ['solicitud', 'Solicitud', 'f'],
        ['contraseña', 'Contraseña', 'f'],
        ['administrador', 'Administrador', 'm'],
        ['perfil', 'Perfil', 'm'],
    ];
    const module = modules.find((entry) => source.includes(entry[0]))
        || modules.find((entry) => context.entity && entry[1].toLocaleLowerCase('es') === String(context.entity).toLocaleLowerCase('es'));
    const genderIndex = module && module[2] === 'f' ? 1 : 0;
    const action = /anul/.test(source) ? ['anulado', 'anulada']
        : /elimin|borr/.test(source) ? ['eliminado', 'eliminada']
            : /desactiv/.test(source) ? ['desactivado', 'desactivada']
                : /activ/.test(source) ? ['activado', 'activada']
                    : /actualiz/.test(source) ? ['actualizado', 'actualizada']
                        : /aprob/.test(source) ? ['aprobado', 'aprobada']
                            : /rechaz/.test(source) ? ['rechazado', 'rechazada']
                                : /finaliz|complet/.test(source) ? ['finalizado', 'finalizada']
                                    : /registr/.test(source) ? ['registrado', 'registrada']
                                        : /cread|creó/.test(source) ? ['creado', 'creada']
                                            : /guard|actualiz/.test(source) ? ['guardado', 'guardada']
                                                : null;
    if (!action) return message;
    const entity = module ? module[1] : '';
    return `${entity ? `${entity} ` : ''}${action[genderIndex]} correctamente`;
}

function successDescription(message, context = {}, preferredTitle = '') {
    const normalized = normalizeAlertValue(message);
    const source = normalized.toLocaleLowerCase('es');
    if (normalized.length > 72 || /\d|historial|seleccion|iniciar sesi[oó]n|contraseñ|total/i.test(normalized)) return message;

    const successContext = normalizeAlertValue(`${preferredTitle} ${context.action || ''}`).toLocaleLowerCase('es');
    const entityName = context.entity || [
        'proveedor', 'cliente', 'usuario', 'cuenta', 'planta', 'insumo', 'compra',
        'ciclo', 'lote', 'actividad', 'consumo', 'categoría', 'subcategoría',
        'solicitud', 'administrador', 'perfil',
    ].find((module) => `${source} ${successContext}`.includes(module));
    const hasModule = Boolean(entityName);
    if (!hasModule) return message;

    const actionSource = `${source} ${successContext}`;
    if (/anul/.test(actionSource)) return 'La compra quedó registrada como anulada.';
    if (/elimin|borr/.test(actionSource)) return 'El registro ya no aparece en tu lista.';
    if (/desactiv/.test(actionSource)) return 'El estado del registro quedó inactivo.';
    if (/activ/.test(actionSource)) return 'El estado del registro quedó activo.';
    if (/finaliz|complet/.test(actionSource)) return 'El ciclo quedó finalizado.';
    if (/aprob/.test(actionSource)) return 'La solicitud fue aprobada.';
    if (/rechaz/.test(actionSource)) return 'La solicitud fue rechazada.';
    if (/actualiz/.test(actionSource) || /cambios/.test(source)) return 'Los cambios se guardaron correctamente.';
    if (/registr|cread|creó|guardad/.test(actionSource)) {
        const entity = String(entityName).toLocaleLowerCase('es');
        const feminine = /^(cuenta|planta|compra|actividad|categoría|subcategoría|solicitud)$/.test(entity);
        return `${feminine ? 'La' : 'El'} ${entity} ya está en tu lista.`;
    }
    return message;
}

function mostrarAlerta(message, type = 'success', options = {}) {
    const alertType = ['success', 'error', 'info', 'warning'].includes(type) ? type : 'info';
    const isSuccess = alertType === 'success';
    const title = options.title || (isSuccess ? titleForSuccess(message) : message);
    if (window.Swal) {
        return window.Swal.fire({
            icon: alertType,
            iconHtml: alertIconHtml(alertType === 'success' ? 'success' : alertType === 'error' ? 'error' : 'info'),
            title: escapeAlertHtml(title),
            text: options.text || (isSuccess ? message : ''),
            target: options.target || document.querySelector('dialog[open]') || document.body,
            confirmButtonText: isSuccess ? 'Listo' : 'Aceptar',
            showConfirmButton: true,
            buttonsStyling: false,
            allowEscapeKey: true,
            showClass: { popup: '' },
            hideClass: { popup: '' },
            customClass: {
                container: 'vivero-alert-container',
                popup: `vivero-alert-popup vivero-alert-popup-${alertType}`,
                icon: 'vivero-alert-icon',
                title: 'vivero-alert-title',
                htmlContainer: 'vivero-alert-message',
                confirmButton: `vivero-alert-confirm vivero-alert-confirm-${alertType}`,
            },
            didOpen: (popup) => {
                popup.setAttribute('role', 'dialog');
                popup.setAttribute('aria-modal', 'true');
            },
        });
    }

    window.alert(message);
    return Promise.resolve();
}

window.mostrarExito = function (message, options = {}) {
    const context = consumeAlertContext();
    return mostrarAlerta(message, 'success', {
        ...context,
        ...options,
        title: titleForSuccess(message, context, options.title || context.successTitle || ''),
        text: options.text || successDescription(message, context, options.title || context.successTitle || ''),
    });
};

window.mostrarConfirmacion = function (message, options = {}) {
    const inferredAction = inferAlertAction(`${message} ${options.title || ''} ${options.confirmButtonText || ''}`, null, null);
    const confirmButtonText = options.confirmButtonText || inferredAction.button;
    const destructive = options.destructive === true || inferredAction.destructive;
    if (window.Swal) {
        return window.Swal.fire({
            icon: 'warning',
            iconHtml: alertIconHtml(options.icon || inferredAction.icon),
            title: 'Confirma esta acción',
            text: message,
            target: options.target || document.querySelector('dialog[open]') || document.body,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: options.cancelButtonText || 'Cancelar',
            reverseButtons: true,
            focusConfirm: true,
            allowEscapeKey: true,
            buttonsStyling: false,
            showClass: { popup: '' },
            hideClass: { popup: '' },
            customClass: {
                container: 'vivero-alert-container',
                popup: `vivero-alert-popup vivero-alert-popup-confirmation${destructive ? ' is-destructive' : ''}`,
                icon: 'vivero-alert-icon',
                title: 'vivero-alert-title',
                htmlContainer: 'vivero-alert-message',
                confirmButton: 'vivero-alert-confirm',
                cancelButton: 'vivero-alert-cancel',
            },
            didOpen: (popup) => {
                popup.setAttribute('role', 'dialog');
                popup.setAttribute('aria-modal', 'true');
            },
        }).then((result) => result.isConfirmed);
    }

    return Promise.resolve(window.confirm(message));
};

window.viveroNotify = function (message, type = 'success', options = {}) {
    if (type === 'success') return window.mostrarExito(message, options);
    clearAlertContext();
    return mostrarAlerta(message, type, options);
};

window.viveroConfirm = function (message, target = document.body, options = {}) {
    return window.mostrarConfirmacion(message, Object.assign({}, options, { target }));
};

document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
    if (form.dataset.confirmed === 'true') {
        delete form.dataset.confirmed;
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();
    const submitter = event.submitter || form.querySelector('[type="submit"]');
    const inferredAction = inferAlertAction(form.dataset.confirm, form, submitter);
    const entity = alertEntity(form.dataset.confirm, form);
    const context = {
        action: inferredAction.action,
        entity,
    };
    window.viveroConfirm(form.dataset.confirm, form.closest('dialog') || document.body, {
        title: form.dataset.confirmTitle || alertActionTitle(inferredAction, entity),
        confirmButtonText: form.dataset.confirmLabel || inferredAction.button,
        icon: inferredAction.icon,
        destructive: inferredAction.destructive,
    }).then((confirmed) => {
        if (confirmed) {
            persistAlertContext(context);
            form.dataset.confirmed = 'true';
            if (typeof form.requestSubmit === 'function') {
                if (event.submitter) form.requestSubmit(event.submitter);
                else form.requestSubmit();
            } else {
                const submitEvent = document.createEvent('Event');
                submitEvent.initEvent('submit', true, true);
                form.dispatchEvent(submitEvent);
                if (!submitEvent.defaultPrevented) form.submit();
            }
        }
    });
}, true);

document.addEventListener('DOMContentLoaded', function () {
    const successNotice = document.querySelector('[data-swal-success]');
    if (successNotice) {
        window.viveroNotify(successNotice.textContent.trim(), 'success');
    } else {
        clearAlertContext();
    }

    const errorNotice = document.querySelector('[data-swal-error]');
    if (errorNotice) window.viveroNotify(errorNotice.textContent.trim(), 'error');
});