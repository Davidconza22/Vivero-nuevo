(() => {
    'use strict';

    const API_URL = 'produccion_api.php';
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const elements = {
        cycleForm: document.getElementById('cycle-form'),
        operationForm: document.getElementById('operation-form'),
        operationCycle: document.getElementById('operation-cycle'),
        operationType: document.getElementById('operation-type'),
        operationFields: document.getElementById('operation-fields'),
        operationSubmit: document.getElementById('operation-submit'),
        cycleList: document.getElementById('cycle-list'),
        emptyState: document.getElementById('production-empty-state'),
        cycleCount: document.getElementById('cycle-count-label'),
        activeCount: document.getElementById('active-cycle-count'),
        availableCount: document.getElementById('available-plant-count'),
        lossCount: document.getElementById('total-loss-count'),
        notice: document.getElementById('production-notice'),
    };

    let cycles = [];
    let supplies = [];

    function showNotice(message, success = false, alertOptions = {}) {
        elements.notice.textContent = message;
        elements.notice.classList.toggle('success', success);
        elements.notice.hidden = false;
        window.viveroNotify(message, success ? 'success' : 'error', alertOptions);
    }

    async function apiRequest(method, data = null) {
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin' };
        if (method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfMeta.content;
            options.body = JSON.stringify(data);
        }
        const response = await fetch(API_URL, options);
        let result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error('El servidor devolvió una respuesta inválida. Recarga la página y vuelve a intentarlo.');
        }
        if (!response.ok) throw new Error(result.error || `No se pudo completar la solicitud (${response.status}).`);
        return result;
    }

    function createElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    }

    function createIcon(name) {
        const icon = document.createElement('i');
        icon.className = `fa-solid ${name}`;
        icon.setAttribute('aria-hidden', 'true');
        return icon;
    }

    function formatQuantity(value) {
        return new Intl.NumberFormat('es', { maximumFractionDigits: 3 }).format(Number(value) || 0);
    }

    function formatDate(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        return Number.isNaN(date.getTime()) ? String(value) : new Intl.DateTimeFormat('es', { dateStyle: 'medium' }).format(date);
    }

    function addOption(select, value, label, disabled = false) {
        const option = createElement('option', '', label);
        option.value = value;
        option.disabled = disabled;
        select.append(option);
    }

    function addField(container, labelText, name, type = 'text', options = {}) {
        const id = `production-field-${name}`;
        const label = createElement('label', options.full ? 'production-field-full' : '', labelText);
        label.htmlFor = id;
        let input;
        if (options.choices) {
            input = document.createElement('select');
            addOption(input, '', options.placeholder || 'Selecciona una opción');
            options.choices.forEach((choice) => addOption(input, String(choice.value), choice.label, choice.disabled));
        } else if (type === 'textarea') {
            input = document.createElement('textarea');
            input.rows = options.rows || 2;
        } else {
            input = document.createElement('input');
            input.type = type;
        }
        input.id = id;
        input.name = name;
        if (options.required) input.required = true;
        if (options.maxlength) input.maxLength = options.maxlength;
        if (options.min !== undefined) input.min = options.min;
        if (options.step !== undefined) input.step = options.step;
        if (options.placeholder) input.placeholder = options.placeholder;
        label.append(input);
        container.append(label);
        return input;
    }

    function currentCycle() {
        return cycles.find((cycle) => String(cycle.id) === elements.operationCycle.value);
    }

    function cycleChoices() {
        const cycle = currentCycle();
        return cycle ? cycle.lots.map((lot) => ({ value: lot.id, label: `${lot.nombre_lote} · ${formatQuantity(lot.stock)} plantas` })) : [];
    }

    function updateOperationButton() {
        elements.operationSubmit.disabled = !elements.operationCycle.value || !elements.operationType.value;
    }

    function renderOperationFields() {
        elements.operationFields.replaceChildren();
        const operation = elements.operationType.value;
        const lots = cycleChoices();
        if (!operation) {
            updateOperationButton();
            return;
        }

        if (operation === 'seguimiento') {
            addField(elements.operationFields, 'Etapa de crecimiento', 'stage', 'text', { required: true, maxlength: 80, placeholder: 'Ej. Desarrollo de follaje' });
            addField(elements.operationFields, 'Observación', 'observation', 'textarea', { maxlength: 500, placeholder: 'Observación breve (opcional)', full: true });
        }
        if (operation === 'compra') {
            addField(elements.operationFields, 'Lote de destino', 'lotId', 'select', { required: true, choices: lots, full: true });
            addField(elements.operationFields, 'Cantidad comprada', 'quantity', 'number', { required: true, min: '0.001', step: '0.001' });
            addField(elements.operationFields, 'Observación', 'observation', 'textarea', { maxlength: 500, placeholder: 'Detalle opcional' });
        }
        if (operation === 'traslado') {
            addField(elements.operationFields, 'Lote de origen', 'originLotId', 'select', { required: true, choices: lots });
            addField(elements.operationFields, 'Lote de destino', 'destinationLotId', 'select', { required: true, choices: lots });
            addField(elements.operationFields, 'Cantidad a trasladar', 'quantity', 'number', { required: true, min: '0.001', step: '0.001' });
            addField(elements.operationFields, 'Observación', 'observation', 'textarea', { maxlength: 500, placeholder: 'Detalle opcional' });
        }
        if (operation === 'perdida') {
            addField(elements.operationFields, 'Lote afectado', 'lotId', 'select', { required: true, choices: lots });
            addField(elements.operationFields, 'Cantidad perdida', 'quantity', 'number', { required: true, min: '0.001', step: '0.001' });
            addField(elements.operationFields, 'Motivo', 'reason', 'text', { required: true, maxlength: 180, placeholder: 'Ej. Daño por plaga' });
            addField(elements.operationFields, 'Observación', 'observation', 'textarea', { maxlength: 500, placeholder: 'Detalle adicional (opcional)', full: true });
        }
        if (operation === 'insumo') {
            const choices = supplies.map((supply) => ({ value: supply.id, label: `${supply.nombre} · ${formatQuantity(supply.stock)} ${supply.unidad}`, disabled: supply.stock <= 0 }));
            addField(elements.operationFields, 'Insumo disponible', 'supplyId', 'select', { required: true, choices, full: true });
            addField(elements.operationFields, 'Cantidad utilizada', 'quantity', 'number', { required: true, min: '0.001', step: '0.001' });
            addField(elements.operationFields, 'Observación', 'observation', 'textarea', { maxlength: 500, placeholder: 'Detalle opcional' });
            if (!choices.some((choice) => !choice.disabled)) {
                elements.operationFields.append(createElement('p', 'production-field-hint production-field-full', 'No hay insumos clasificados con existencia disponible.'));
            }
        }
        if (operation === 'lote') {
            addField(elements.operationFields, 'Nombre del lote', 'lotName', 'text', { required: true, maxlength: 80, placeholder: 'Ej. Lote B' });
            addField(elements.operationFields, 'Ubicación', 'location', 'text', { maxlength: 120, placeholder: 'Ubicación (opcional)' });
        }
        updateOperationButton();
    }

    function activityLabel(type) {
        const labels = { compra: 'Compra nueva', traslado: 'Traslado', perdida: 'Pérdida', seguimiento: 'Seguimiento' };
        return labels[type] || type;
    }

    function renderLots(cycle) {
        const list = createElement('div', 'production-lot-list');
        cycle.lots.forEach((lot) => {
            const item = createElement('div', 'production-lot');
            const details = createElement('div', 'production-lot-details');
            details.append(createElement('strong', '', lot.nombre_lote));
            details.append(createElement('span', '', lot.ubicacion || 'Sin ubicación asignada'));
            item.append(details);
            item.append(createElement('strong', 'production-lot-stock', `${formatQuantity(lot.stock)} plantas`));
            list.append(item);
        });
        return list;
    }

    function renderHistory(cycle) {
        const details = document.createElement('details');
        details.className = 'production-history';
        const summary = createElement('summary', '', `Movimientos recientes (${cycle.events.length})`);
        details.append(summary);
        if (!cycle.events.length) {
            details.append(createElement('p', 'production-history-empty', 'Aún no hay movimientos registrados.'));
            return details;
        }
        const list = createElement('ul', 'production-history-list');
        cycle.events.forEach((event) => {
            const item = document.createElement('li');
            const headline = createElement('div', 'production-history-headline');
            headline.append(createElement('strong', '', activityLabel(event.tipo)));
            headline.append(createElement('time', '', formatDate(event.creado_en)));
            item.append(headline);
            const parts = [];
            if (event.quantity > 0) parts.push(`${formatQuantity(event.quantity)} plantas`);
            if (event.etapa) parts.push(event.etapa);
            if (event.motivo) parts.push(event.motivo);
            if (event.observacion) parts.push(event.observacion);
            if (parts.length) item.append(createElement('p', '', parts.join(' · ')));
            list.append(item);
        });
        details.append(list);
        if (cycle.inputs.length) {
            const inputs = createElement('div', 'production-input-history');
            inputs.append(createElement('h4', '', 'Insumos utilizados'));
            cycle.inputs.forEach((input) => inputs.append(createElement('p', '', `${input.productName}: ${formatQuantity(input.quantity)} ${input.unidad}${input.observacion ? ` · ${input.observacion}` : ''}`)));
            details.append(inputs);
        }
        return details;
    }

    function renderCycles() {
        elements.cycleList.replaceChildren();
        elements.emptyState.hidden = cycles.length > 0;
        elements.cycleCount.textContent = `${cycles.length} ${cycles.length === 1 ? 'ciclo registrado' : 'ciclos registrados'}`;
        cycles.forEach((cycle) => {
            const card = createElement('article', 'production-cycle-card');
            const header = createElement('div', 'production-cycle-header');
            const titleGroup = createElement('div', 'production-cycle-title');
            titleGroup.append(createElement('h3', '', cycle.nombre_planta));
            titleGroup.append(createElement('p', '', `Inicio: ${formatDate(cycle.fecha_inicio)} · Etapa: ${cycle.etapa_actual}`));
            header.append(titleGroup);
            header.append(createElement('span', `production-status ${cycle.estado === 'activo' ? 'is-active' : 'is-complete'}`, cycle.estado === 'activo' ? 'Activo' : 'Completado'));
            card.append(header);

            const metrics = createElement('div', 'production-cycle-metrics');
            metrics.append(createElement('span', '', `${formatQuantity(cycle.totalStock)} plantas disponibles`));
            metrics.append(createElement('span', '', `${cycle.lots.length} ${cycle.lots.length === 1 ? 'lote' : 'lotes'}`));
            if (cycle.totalInputCost > 0) metrics.append(createElement('span', '', `Costo de insumos: ${new Intl.NumberFormat('es-EC', { style: 'currency', currency: 'USD' }).format(cycle.totalInputCost)}`));
            card.append(metrics);
            card.append(renderLots(cycle));
            card.append(renderHistory(cycle));

            if (cycle.estado === 'activo') {
                const action = createElement('div', 'production-cycle-actions');
                const complete = createElement('button', 'production-secondary-button', 'Completar ciclo');
                complete.type = 'button';
                complete.dataset.action = 'complete-cycle';
                complete.dataset.cycleId = cycle.id;
                complete.prepend(createIcon('fa-check'));
                action.append(complete);
                card.append(action);
            }
            elements.cycleList.append(card);
        });
    }

    function renderCycleOptions(selectedCycleId = '') {
        elements.operationCycle.replaceChildren();
        addOption(elements.operationCycle, '', 'Selecciona un ciclo');
        cycles.filter((cycle) => cycle.estado === 'activo').forEach((cycle) => {
            addOption(elements.operationCycle, cycle.id, `${cycle.nombre_planta} · ${cycle.etapa_actual}`);
        });
        if (selectedCycleId && cycles.some((cycle) => String(cycle.id) === selectedCycleId && cycle.estado === 'activo')) {
            elements.operationCycle.value = selectedCycleId;
        } else if (elements.operationCycle.options.length > 1) {
            elements.operationCycle.selectedIndex = 1;
        }
        renderOperationFields();
    }

    async function loadProduction(selectedCycleId = '') {
        const data = await apiRequest('GET');
        cycles = data.cycles || [];
        supplies = data.supplies || [];
        elements.activeCount.textContent = formatQuantity(data.summary.activeCycles);
        elements.availableCount.textContent = formatQuantity(data.summary.availablePlants);
        elements.lossCount.textContent = formatQuantity(data.summary.losses);
        renderCycles();
        renderCycleOptions(selectedCycleId);
    }

    function formValues(form) {
        return Object.fromEntries(new FormData(form).entries());
    }

    elements.operationType.addEventListener('change', renderOperationFields);
    elements.operationCycle.addEventListener('change', renderOperationFields);

    elements.cycleForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const submit = elements.cycleForm.querySelector('button[type="submit"]');
        submit.disabled = true;
        try {
            const cycle = formValues(elements.cycleForm);
            await apiRequest('POST', { action: 'crear_ciclo', ...cycle });
            elements.cycleForm.reset();
            await loadProduction();
            showNotice('El ciclo de producción se registró correctamente.', true, {
                title: 'Ciclo registrado',
                rows: [
                    { label: 'Planta', value: cycle.plantName },
                    { label: 'Lote', value: cycle.lotName },
                    { label: 'Cantidad', value: `${formatQuantity(cycle.quantity)} plantas` },
                    { label: 'Estado', value: 'Activo' },
                ],
            });
        } catch (error) {
            showNotice(error.message);
        } finally {
            submit.disabled = false;
        }
    });

    elements.operationForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!elements.operationForm.reportValidity()) return;
        const operation = elements.operationType.value;
        const selectedCycleId = elements.operationCycle.value;
        const payload = formValues(elements.operationForm);
        const actions = { seguimiento: 'seguimiento', compra: 'compra', traslado: 'traslado', perdida: 'perdida', insumo: 'insumo', lote: 'crear_lote' };
        payload.action = actions[operation];
        elements.operationSubmit.disabled = true;
        try {
            await apiRequest('POST', payload);
            const activityTitles = {
                seguimiento: 'Seguimiento registrado',
                compra: 'Lote actualizado',
                traslado: 'Traslado registrado',
                perdida: 'Pérdida registrada',
                insumo: 'Insumo registrado',
                lote: 'Lote registrado',
            };
            const alertContext = window.viveroPendingAlertContext;
            elements.operationType.value = '';
            renderOperationFields();
            await loadProduction(selectedCycleId);
            showNotice('La actividad se registró correctamente.', true, {
                title: activityTitles[operation] || 'Actividad registrada',
                rows: alertContext ? alertContext.rows : [],
            });
        } catch (error) {
            showNotice(error.message);
            updateOperationButton();
        }
    });

    elements.cycleList.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action="complete-cycle"]');
        if (!button) return;
        const cycle = cycles.find((item) => String(item.id) === String(button.dataset.cycleId));
        if (!await window.viveroConfirm('¿Marcar este ciclo como completado?', document.body, {
            title: 'Finalizar ciclo',
            confirmButtonText: 'Finalizar',
            rows: [
                { label: 'Planta', value: cycle ? cycle.nombre_planta : '' },
                { label: 'Cantidad', value: cycle ? `${formatQuantity(cycle.totalStock)} plantas` : '' },
                { label: 'Estado', value: cycle && cycle.estado === 'activo' ? 'Activo' : '' },
            ],
        })) return;
        button.disabled = true;
        try {
            const result = await apiRequest('POST', { action: 'completar_ciclo', cycleId: button.dataset.cycleId });
            await loadProduction();
            const releasedQuantity = Number(result.releasedQuantity);
            showNotice(releasedQuantity > 0
                ? `Ciclo completado; ${Number(result.releasedQuantity).toLocaleString('es-EC')} plantas liberadas al inventario de venta.`
                : 'El ciclo se marcó como completado.', true, {
                    title: 'Ciclo finalizado',
                    rows: [
                        { label: 'Planta', value: cycle ? cycle.nombre_planta : '' },
                        { label: 'Cantidad', value: `${formatQuantity(releasedQuantity || (cycle ? cycle.totalStock : 0))} plantas` },
                        { label: 'Estado', value: 'Finalizado' },
                    ],
                });
        } catch (error) {
            showNotice(error.message);
            button.disabled = false;
        }
    });

    loadProduction().catch((error) => showNotice(error.message));
})();
