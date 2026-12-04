(() => {
    'use strict';

    const API = 'controllers/proveedores_api.php';
    const LOCATIONS_API = 'assets/data/ecuador_ubicaciones.json?v=2';
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const el = {
        body: document.getElementById('providers-body'),
        empty: document.getElementById('providers-empty'),
        search: document.getElementById('provider-search'),
        type: document.getElementById('provider-type'),
        dialog: document.getElementById('provider-dialog'),
        form: document.getElementById('provider-form'),
        province: document.getElementById('provider-province'),
        city: document.getElementById('provider-city'),
        canton: document.getElementById('provider-canton'),
        parish: document.getElementById('provider-parish'),
        historyDialog: document.getElementById('provider-history-dialog'),
        history: document.getElementById('provider-history-content'),
        historyTitle: document.getElementById('provider-history-title'),
    };
    let rows = [];
    let locations = [];
    let locationsReady = false;

    async function request(url, options = {}) {
        const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
        if (options.body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrf;
        }
        const response = await fetch(url, Object.assign({ credentials: 'same-origin', headers }, options));
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'No se pudo completar la solicitud.');
        return data;
    }

    function message(text, icon = 'error', options = {}) {
        return window.viveroNotify(text, icon, {
            ...options,
            target: el.dialog.open ? el.dialog : document.body,
        });
    }

    function text(tag, value, className = '') {
        const node = document.createElement(tag);
        if (className) node.className = className;
        node.textContent = value == null ? '' : String(value);
        return node;
    }

    async function loadLocations() {
        const response = await fetch(LOCATIONS_API, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error('No se pudo cargar el catálogo de ciudades y cantones.');
        const data = await response.json();
        if (!Array.isArray(data.provincias)) throw new Error('El catálogo geográfico no tiene un formato válido.');
        locations = data.provincias;
    }

    function currentProvince() {
        return locations.find((province) => province.codigo === el.province.value);
    }

    function populateParishes(parishValue = '') {
        const province = currentProvince();
        const canton = province && province.cantones.find((item) => item.codigo === el.canton.value);
        el.parish.replaceChildren(new Option(canton ? 'Selecciona una parroquia' : 'Selecciona primero un cantón', ''));
        el.parish.disabled = !canton;
        if (!canton) return;
        canton.parroquias.forEach((parish) => el.parish.add(new Option(parish.nombre, parish.codigo)));
        const selected = canton.parroquias.find((parish) => parish.nombre === parishValue);
        if (selected) el.parish.value = selected.codigo;
    }

    function populateCantons(cantonValue = '', parishValue = '') {
        const province = currentProvince();
        const city = province && province.ciudades.find((item) => item.codigo === el.city.value);
        const cantons = city ? province.cantones.filter((item) => item.codigo === city.canton_codigo) : [];
        el.canton.replaceChildren(new Option(city ? 'Selecciona un cantón' : 'Selecciona primero una ciudad', ''));
        el.canton.disabled = !city;
        cantons.forEach((canton) => el.canton.add(new Option(canton.nombre, canton.codigo)));
        const selected = cantons.find((canton) => canton.nombre === cantonValue);
        if (selected) el.canton.value = selected.codigo;
        else if (cantons.length === 1) el.canton.value = cantons[0].codigo;
        populateParishes(parishValue);
    }

    function populateCityAndCanton(cityValue = '', cantonValue = '', parishValue = '') {
        const province = currentProvince();
        el.city.replaceChildren(new Option('Selecciona una ciudad', ''));
        el.city.disabled = !province;
        if (!province) {
            el.city.options[0].textContent = 'Selecciona primero una provincia';
            populateCantons();
            return;
        }
        province.ciudades.forEach((city) => el.city.add(new Option(city.nombre, city.codigo)));
        const selected = province.ciudades.find((city) => city.nombre === cityValue
            && (!cantonValue || city.canton_codigo === (province.cantones.find((canton) => canton.nombre === cantonValue) || {}).codigo));
        if (selected) el.city.value = selected.codigo;
        populateCantons(cantonValue, parishValue);
    }

    function fillProvince(select, value = '', cityValue = '', cantonValue = '', parishValue = '') {
        select.replaceChildren(new Option('Selecciona una provincia', ''));
        locations.forEach((province) => select.add(new Option(province.nombre, province.codigo)));
        const selected = locations.find((province) => province.nombre === value);
        if (selected) select.value = selected.codigo;
        populateCityAndCanton(cityValue, cantonValue, parishValue);
    }

    function providerName(provider) {
        return [provider.nombres, provider.apellidos].filter(Boolean).join(' ');
    }

    function drawProviders() {
        el.body.replaceChildren();
        rows.forEach((provider) => {
            const tr = document.createElement('tr');
            const cityCanton = document.createElement('td');
            cityCanton.append(text('strong', provider.ciudad), text('small', provider.canton));
            [
                text('td', provider.nombres),
                text('td', provider.apellidos),
                text('td', provider.cedula),
                text('td', provider.celular),
                text('td', provider.correo),
                text('td', provider.provincia),
                cityCanton,
                text('td', provider.parroquia),
                text('td', provider.tipo_abastecimiento),
            ].forEach((cell) => tr.append(cell));
            const actions = document.createElement('td');
            const edit = text('button', '');
            edit.type = 'button'; edit.className = 'commerce-icon-button'; edit.title = 'Editar proveedor'; edit.setAttribute('aria-label', `Editar ${providerName(provider)}`);
            edit.disabled = !locationsReady;
            edit.innerHTML = '<i class="fa-solid fa-pen"></i>';
            edit.addEventListener('click', () => openEdit(provider));
            const history = text('button', '');
            history.type = 'button'; history.className = 'commerce-icon-button'; history.title = 'Historial de abastecimiento'; history.setAttribute('aria-label', `Historial de ${providerName(provider)}`);
            history.innerHTML = '<i class="fa-solid fa-clock-rotate-left"></i>';
            history.addEventListener('click', () => showHistory(provider));
            const remove = text('button', '');
            remove.type = 'button'; remove.className = 'commerce-icon-button danger'; remove.title = 'Eliminar proveedor'; remove.setAttribute('aria-label', `Eliminar ${providerName(provider)}`);
            remove.innerHTML = '<i class="fa-solid fa-trash"></i>';
            remove.addEventListener('click', () => deleteProvider(provider));
            actions.append(edit, history, remove);
            tr.append(actions);
            el.body.append(tr);
        });
        el.empty.hidden = rows.length > 0;
    }

    async function load() {
        const params = new URLSearchParams({ q: el.search.value.trim(), tipo: el.type.value });
        try {
            const data = await request(`${API}?${params.toString()}`);
            rows = data.providers || [];
            drawProviders();
        } catch (error) {
            message(error.message);
        }
    }

    function resetForm() {
        el.form.reset();
        document.getElementById('provider-id').value = '';
        document.getElementById('provider-dialog-title').textContent = 'Registrar proveedor';
        fillProvince(el.province);
    }

    function openEdit(provider) {
        resetForm();
        document.getElementById('provider-dialog-title').textContent = 'Editar proveedor';
        document.getElementById('provider-id').value = provider.id_proveedor;
        document.getElementById('provider-cedula').value = provider.cedula;
        document.getElementById('provider-names').value = provider.nombres;
        document.getElementById('provider-surnames').value = provider.apellidos;
        document.getElementById('provider-phone').value = provider.celular;
        document.getElementById('provider-email').value = provider.correo;
        fillProvince(el.province, provider.provincia, provider.ciudad, provider.canton, provider.parroquia);
        document.getElementById('provider-supply-type').value = provider.tipo_abastecimiento;
        el.dialog.showModal();
    }

    async function deleteProvider(provider) {
        const confirmed = await window.mostrarConfirmacion(
            '¿Eliminar este proveedor? Se ocultará de nuevas compras y su historial se conservará.',
            {
                title: 'Eliminar proveedor',
                confirmButtonText: 'Eliminar',
                rows: [
                    { label: 'Proveedor', value: providerName(provider) },
                    { label: 'Contacto', value: [provider.celular, provider.correo].filter(Boolean).join(' · ') },
                    { label: 'Estado', value: 'Activo' },
                ],
            }
        );
        if (!confirmed) return;
        try {
            await request(API, { method: 'POST', body: JSON.stringify({ action: 'delete', id: provider.id_proveedor }) });
            await load();
            message('Proveedor eliminado. Su historial se conserva.', 'success', {
                title: 'Proveedor eliminado',
                rows: [
                    { label: 'Proveedor', value: providerName(provider) },
                    { label: 'Contacto', value: [provider.celular, provider.correo].filter(Boolean).join(' · ') },
                ],
            });
        } catch (error) { message(error.message); }
    }

    async function showHistory(provider) {
        el.historyTitle.textContent = `Historial: ${providerName(provider)}`;
        el.history.replaceChildren(text('p', 'Cargando historial...'));
        el.historyDialog.showModal();
        try {
            const data = await request(`${API}?action=history&id=${encodeURIComponent(provider.id_proveedor)}`);
            el.history.replaceChildren();
            if (!data.purchases.length) {
                el.history.append(text('p', 'Este proveedor aún no registra compras.'));
                return;
            }
            data.purchases.forEach((purchase) => {
                const card = document.createElement('article');
                card.className = 'history-card';
                const header = document.createElement('header');
                header.append(text('span', `${purchase.fecha_compra} · ${purchase.numero_comprobante || 'Sin comprobante'}`), text('strong', `$${Number(purchase.total_compra).toFixed(2)}`));
                const list = document.createElement('ul');
                purchase.items.forEach((item) => {
                    const size = item.nombre_categoria ? ` — ${item.nombre_categoria} (${item.rango_centimetros})` : '';
                    list.append(text('li', `${item.tipo_item}: ${item.nombre_item}${size} × ${item.cantidad} · $${Number(item.subtotal).toFixed(2)}`));
                });
                card.append(header, list);
                el.history.append(card);
            });
        } catch (error) {
            el.history.replaceChildren(text('p', error.message));
        }
    }

    const addProviderButton = document.getElementById('provider-add');
    addProviderButton.disabled = true;
    addProviderButton.addEventListener('click', () => { resetForm(); el.dialog.showModal(); });
    document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
    el.form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(el.form);
        const payload = Object.fromEntries(formData.entries());
        payload.action = 'save';
        payload.id = document.getElementById('provider-id').value;
        try {
            await request(API, { method: 'POST', body: JSON.stringify(payload) });
            el.dialog.close();
            await load();
            const providerFullName = [payload.nombres, payload.apellidos].filter(Boolean).join(' ');
            const isUpdate = Boolean(payload.id);
            message(isUpdate ? 'Proveedor actualizado correctamente.' : 'Proveedor guardado correctamente.', 'success', {
                title: isUpdate ? 'Proveedor actualizado' : 'Proveedor guardado',
                rows: [
                    { label: 'Proveedor', value: providerFullName },
                    { label: 'Contacto', value: [payload.celular, payload.correo].filter(Boolean).join(' · ') },
                    { label: 'Estado', value: 'Activo' },
                ],
            });
        } catch (error) { message(error.message); }
    });
    el.type.addEventListener('change', load);
    let searchTimer;
    el.search.addEventListener('input', () => { window.clearTimeout(searchTimer); searchTimer = window.setTimeout(load, 250); });
    el.province.addEventListener('change', () => populateCityAndCanton());
    el.city.addEventListener('change', () => populateCantons());
    el.canton.addEventListener('change', () => populateParishes());
    loadLocations()
        .then(() => {
            locationsReady = true;
            fillProvince(el.province);
            addProviderButton.disabled = false;
            drawProviders();
        })
        .catch((error) => message(error.message));
    load();
})();
