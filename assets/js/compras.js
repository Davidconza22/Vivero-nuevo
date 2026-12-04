(() => {
    'use strict';

    const API = 'controllers/compras_api.php';
    const PROVIDER_API = 'controllers/proveedores_api.php';
    const LOCATIONS_API = 'assets/data/ecuador_ubicaciones.json?v=2';
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const byId = (id) => document.getElementById(id);
    const el = {
        body: byId('purchases-body'), empty: byId('purchases-empty'), providerFilter: byId('filter-provider'),
        purchaseProvider: byId('purchase-provider'), purchaseForm: byId('purchase-form'), purchaseDialog: byId('purchase-dialog'),
        quickProviderForm: byId('quick-provider-form'), quickProviderDialog: byId('quick-provider-dialog'), quickProviderOpen: byId('quick-provider-open'),
        categoryForm: byId('size-category-form'), categoryDialog: byId('size-category-dialog'),
        detailDialog: byId('purchase-detail-dialog'), detailContent: byId('purchase-detail-content'),
        rows: byId('purchase-items'), total: byId('purchase-total'),
    };
    let catalog = { providers: [], plants: [], supplies: [], sizes: [] };
    let locations = [];
    let currentSizeRow = null;

    async function request(url, options = {}) {
        const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
        if (options.body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrf;
        }
        const response = await fetch(url, Object.assign({ credentials: 'same-origin', headers }, options));
        let data;
        try { data = await response.json(); } catch (error) { throw new Error('El servidor devolvió una respuesta inválida. Recarga la página e inténtalo de nuevo.'); }
        if (!response.ok) throw new Error(data.error || 'No se pudo completar la solicitud.');
        return data;
    }

    function notify(text, icon = 'error', options = {}) {
        return window.viveroNotify(text, icon, options);
    }

    function node(tag, value = '', className = '') {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (value !== '') element.textContent = String(value);
        return element;
    }

    function fillSelect(select, options, placeholder, selected = '') {
        select.replaceChildren(new Option(placeholder, ''));
        options.forEach((item) => select.add(new Option(item.label, item.value)));
        select.value = String(selected || '');
    }

    function fillProviders() {
        const options = catalog.providers.map((provider) => ({ value: provider.id, label: provider.nombre }));
        fillSelect(el.providerFilter, options, 'Todos los proveedores', el.providerFilter.value);
        fillSelect(el.purchaseProvider, options, 'Selecciona proveedor activo', el.purchaseProvider.value);
    }

    async function loadCatalogs() {
        catalog = await request(`${API}?action=catalogs`);
        catalog.providers.forEach((provider) => { provider.id = Number(provider.id); });
        catalog.plants.forEach((plant) => { plant.id = Number(plant.id); });
        catalog.supplies.forEach((supply) => { supply.id = Number(supply.id); supply.precio = Number(supply.precio); });
        catalog.sizes.forEach((size) => { size.id = Number(size.id); size.precio = Number(size.precio); });
        fillProviders();
    }

    async function loadPurchases() {
        const params = new URLSearchParams({
            desde: byId('filter-from').value,
            hasta: byId('filter-to').value,
            proveedor: el.providerFilter.value,
            tipo: byId('filter-item-type').value,
        });
        const data = await request(`${API}?${params.toString()}`);
        el.body.replaceChildren();
        (data.purchases || []).forEach((purchase) => {
            const row = document.createElement('tr');
            row.append(
                node('td', purchase.fecha_compra),
                node('td', purchase.proveedor),
                node('td', purchase.numero_comprobante || '—'),
                node('td', purchase.cantidad_items),
                node('td', `$${Number(purchase.total_compra).toFixed(2)}`),
                node('td', purchase.usuario)
            );
            const actionCell = document.createElement('td');
            const detail = node('button');
            detail.type = 'button'; detail.className = 'commerce-icon-button'; detail.title = 'Ver detalle'; detail.setAttribute('aria-label', `Ver detalle de compra ${purchase.id_compra}`);
            detail.innerHTML = '<i class="fa-solid fa-eye"></i>';
            detail.addEventListener('click', () => showDetail(purchase.id_compra));
            actionCell.append(detail);
            row.append(actionCell);
            el.body.append(row);
        });
        el.empty.hidden = el.body.children.length > 0;
    }

    function addRow() {
        const row = node('div', '', 'purchase-item');
        const type = node('select');
        type.setAttribute('aria-label', 'Tipo de ítem');
        fillSelect(type, [{ value: 'Planta', label: 'Planta' }, { value: 'Material', label: 'Material' }, { value: 'Insumo', label: 'Insumo' }], 'Tipo');
        const product = node('select');
        product.setAttribute('aria-label', 'Planta o insumo');
        const size = node('select');
        size.setAttribute('aria-label', 'Categoría de tamaño');
        const quantity = node('input');
        quantity.type = 'number'; quantity.min = '1'; quantity.step = '1'; quantity.value = '1'; quantity.required = true; quantity.setAttribute('aria-label', 'Cantidad');
        const price = node('input');
        price.type = 'number'; price.min = '0'; price.max = '99999999.99'; price.step = '0.01'; price.value = '0'; price.required = true; price.setAttribute('aria-label', 'Precio unitario');
        const subtotal = node('strong', '$0.00', 'item-subtotal');
        const remove = node('button');
        remove.type = 'button'; remove.className = 'commerce-icon-button danger'; remove.title = 'Eliminar ítem'; remove.setAttribute('aria-label', 'Eliminar ítem');
        remove.innerHTML = '<i class="fa-solid fa-trash"></i>';
        const wrap = (label, input) => { const outer = node('label', label); outer.append(input); return outer; };
        row.append(wrap('Tipo', type), wrap('Producto', product), wrap('Tamaño', size), wrap('Cantidad', quantity), wrap('Precio unitario', price), wrap('Subtotal', subtotal), remove);
        row.dataset.itemType = '';
        row.dataset.productId = '';
        row.dataset.sizeId = '';
        function updateOptions() {
            const isPlant = type.value === 'Planta';
            const products = isPlant ? catalog.plants : catalog.supplies;
            fillSelect(product, products.map((item) => ({ value: item.id, label: item.nombre })), isPlant ? 'Selecciona planta' : 'Selecciona material/insumo');
            fillSelect(size, catalog.sizes.map((item) => ({ value: item.id, label: `${item.nombre} · ${item.rango}` })), 'Tamaño');
            size.disabled = !isPlant;
            row.dataset.itemType = type.value;
            row.dataset.productId = '';
            row.dataset.sizeId = '';
            price.value = '0';
            calculate();
        }
        function calculate() {
            const subtotalValue = Math.max(0, Number(quantity.value || 0) * Number(price.value || 0));
            subtotal.textContent = `$${subtotalValue.toFixed(2)}`;
            row.dataset.quantity = quantity.value;
            row.dataset.price = price.value;
            updateTotal();
        }
        type.addEventListener('change', updateOptions);
        product.addEventListener('change', () => {
            row.dataset.productId = product.value;
            if (type.value !== 'Planta') {
                const found = catalog.supplies.find((item) => String(item.id) === product.value);
                price.value = found ? found.precio.toFixed(2) : '0';
            }
            calculate();
        });
        size.addEventListener('change', () => {
            row.dataset.sizeId = size.value;
            const found = catalog.sizes.find((item) => String(item.id) === size.value);
            if (found) price.value = found.precio.toFixed(2);
            calculate();
        });
        quantity.addEventListener('input', calculate);
        price.addEventListener('input', calculate);
        remove.addEventListener('click', () => { row.remove(); updateTotal(); });
        el.rows.append(row);
        type.value = 'Planta';
        updateOptions();
        return row;
    }

    function updateTotal() {
        const total = Array.from(el.rows.querySelectorAll('.purchase-item')).reduce((sum, row) => {
            return sum + Number(row.querySelector('.item-subtotal').textContent.replace('$', '') || 0);
        }, 0);
        el.total.textContent = `$${total.toFixed(2)}`;
    }

    function resetPurchaseForm() {
        el.purchaseForm.reset();
        el.rows.replaceChildren();
        el.total.textContent = '$0.00';
        byId('purchase-date').value = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        addRow();
    }

    async function showDetail(id) {
        el.detailContent.replaceChildren(node('p', 'Cargando detalle...'));
        el.detailDialog.showModal();
        try {
            const data = await request(`${API}?action=detail&id=${encodeURIComponent(id)}`);
            const purchase = data.purchase;
            const top = node('p', `${purchase.fecha_compra} · ${purchase.proveedor} · ${purchase.numero_comprobante || 'Sin comprobante'}`);
            el.detailContent.replaceChildren(top);
            const list = node('div', '', 'history-list');
            purchase.items.forEach((item) => {
                const size = item.nombre_categoria ? ` · ${item.nombre_categoria} (${item.rango_centimetros})` : '';
                const card = node('div', `${item.tipo_item}: ${item.nombre_item}${size} × ${item.cantidad} · $${Number(item.precio_unitario).toFixed(2)} c/u = $${Number(item.subtotal).toFixed(2)}`, 'history-card');
                list.append(card);
            });
            el.detailContent.append(list);
            if (purchase.observaciones) el.detailContent.append(node('p', `Observaciones: ${purchase.observaciones}`));
            el.detailContent.append(node('div', `Total invertido: $${Number(purchase.total_compra).toFixed(2)}`, 'detail-total'));
        } catch (error) {
            el.detailContent.replaceChildren(node('p', error.message));
        }
    }

    async function loadLocations() {
        const response = await fetch(LOCATIONS_API, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error('No se pudo cargar el catálogo de ciudades y cantones.');
        const data = await response.json();
        if (!Array.isArray(data.provincias)) throw new Error('El catálogo geográfico no tiene un formato válido.');
        locations = data.provincias;
    }

    function fillProvince(select) {
        select.replaceChildren(new Option('Selecciona una provincia', ''));
        locations.forEach((province) => select.add(new Option(province.nombre, province.codigo)));
    }

    function updateLocationSelects(form) {
        const provinceSelect = form.querySelector('.province-select');
        const citySelect = form.querySelector('.city-select');
        const cantonSelect = form.querySelector('.canton-select');
        const parishSelect = form.querySelector('.parish-select');
        const province = locations.find((item) => item.codigo === provinceSelect.value);
        const selectedCity = citySelect.value;
        const selectedCanton = cantonSelect.value;
        const selectedParish = parishSelect.value;
        citySelect.replaceChildren(new Option(province ? 'Selecciona una ciudad' : 'Selecciona primero una provincia', ''));
        citySelect.disabled = !province;
        if (!province) {
            cantonSelect.replaceChildren(new Option('Selecciona primero una ciudad', ''));
            cantonSelect.disabled = true;
            parishSelect.replaceChildren(new Option('Selecciona primero un cantón', ''));
            parishSelect.disabled = true;
            return;
        }
        province.ciudades.forEach((city) => citySelect.add(new Option(city.nombre, city.codigo)));
        if (province.ciudades.some((city) => city.codigo === selectedCity)) citySelect.value = selectedCity;
        const city = province.ciudades.find((item) => item.codigo === citySelect.value);
        const cantons = city ? province.cantones.filter((item) => item.codigo === city.canton_codigo) : [];
        cantonSelect.replaceChildren(new Option(city ? 'Selecciona un cantón' : 'Selecciona primero una ciudad', ''));
        cantonSelect.disabled = !city;
        cantons.forEach((canton) => cantonSelect.add(new Option(canton.nombre, canton.codigo)));
        if (cantons.some((canton) => canton.codigo === selectedCanton)) cantonSelect.value = selectedCanton;
        else if (cantons.length === 1) cantonSelect.value = cantons[0].codigo;
        const canton = cantons.find((item) => item.codigo === cantonSelect.value);
        parishSelect.replaceChildren(new Option(canton ? 'Selecciona una parroquia' : 'Selecciona primero un cantón', ''));
        parishSelect.disabled = !canton;
        if (canton) {
            canton.parroquias.forEach((parish) => parishSelect.add(new Option(parish.nombre, parish.codigo)));
            if (canton.parroquias.some((parish) => parish.codigo === selectedParish)) parishSelect.value = selectedParish;
        }
    }

    function configureLocationFields(form) {
        const provinceSelect = form.querySelector('.province-select');
        fillProvince(provinceSelect);
        provinceSelect.addEventListener('change', () => updateLocationSelects(form));
        form.querySelector('.city-select').addEventListener('change', () => updateLocationSelects(form));
        form.querySelector('.canton-select').addEventListener('change', () => updateLocationSelects(form));
        updateLocationSelects(form);
    }

    async function saveQuickProvider(event) {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(el.quickProviderForm).entries());
        payload.action = 'save';
        payload.id = '';
        try {
            const data = await request(PROVIDER_API, { method: 'POST', body: JSON.stringify(payload) });
            await loadCatalogs();
            el.purchaseProvider.value = String(data.provider.id_proveedor);
            el.quickProviderDialog.close();
            el.quickProviderForm.reset();
            updateLocationSelects(el.quickProviderForm);
            notify('Proveedor creado y seleccionado.', 'success', {
                title: 'Proveedor guardado',
                rows: [
                    { label: 'Proveedor', value: [payload.nombres, payload.apellidos].filter(Boolean).join(' ') },
                    { label: 'Contacto', value: [payload.celular, payload.correo].filter(Boolean).join(' · ') },
                    { label: 'Estado', value: 'Activo' },
                ],
            });
        } catch (error) { notify(error.message); }
    }

    async function saveSize(event) {
        event.preventDefault();
        const payload = Object.fromEntries(new FormData(el.categoryForm).entries());
        payload.id = byId('size-existing').value;
        payload.action = payload.id ? 'update_category' : 'create_category';
        payload.precio = Number(payload.precio);
        try {
            const data = await request(API, { method: 'POST', body: JSON.stringify(payload) });
            const updated = { id: Number(data.size.id), nombre: data.size.nombre, rango: data.size.rango, precio: Number(data.size.precio), descripcion: data.size.descripcion };
            const existingIndex = catalog.sizes.findIndex((size) => size.id === updated.id);
            if (existingIndex < 0) catalog.sizes.push(updated);
            else catalog.sizes[existingIndex] = updated;
            catalog.sizes.sort((a, b) => a.id - b.id);
            refreshSizeSelectors(currentSizeRow ? updated.id : '');
            el.categoryDialog.close();
            el.categoryForm.reset();
            byId('size-existing').value = '';
            const isUpdate = payload.action === 'update_category';
            notify(isUpdate ? 'Categoría de tamaño actualizada.' : 'Categoría de tamaño creada.', 'success', {
                title: isUpdate ? 'Categoría actualizada' : 'Categoría creada',
                rows: [
                    { label: 'Categoría', value: updated.nombre },
                    { label: 'Rango', value: updated.rango },
                ],
            });
        } catch (error) { notify(error.message); }
    }

    function refreshSizeSelectors(selectedId = '') {
        el.rows.querySelectorAll('.purchase-item').forEach((row) => {
            const select = row.querySelector('select[aria-label="Categoría de tamaño"]');
            const value = row === currentSizeRow && selectedId ? selectedId : select.value;
            fillSelect(select, catalog.sizes.map((item) => ({ value: item.id, label: `${item.nombre} · ${item.rango}` })), 'Tamaño', value);
            if (row === currentSizeRow && selectedId) select.dispatchEvent(new Event('change'));
        });
    }

    function clearSizeForm() {
        el.categoryForm.reset();
        byId('size-existing').value = '';
        byId('size-category-dialog').querySelector('h2').textContent = 'Nueva categoría de planta';
    }

    async function savePurchase(event) {
        event.preventDefault();
        const rows = Array.from(el.rows.querySelectorAll('.purchase-item'));
        const items = rows.map((row) => ({
            tipo: row.dataset.itemType,
            producto: Number(row.dataset.productId),
            tamano: row.dataset.itemType === 'Planta' ? Number(row.dataset.sizeId) : null,
            cantidad: Number(row.dataset.quantity),
            precio: Number(row.dataset.price),
        }));
        if (items.some((item) => !item.tipo || !item.producto || !Number.isInteger(item.cantidad) || item.cantidad < 1 || (item.tipo === 'Planta' && !item.tamano))) {
            notify('Completa el tipo, producto, tamaño y cantidad de cada ítem.');
            return;
        }
        const payload = {
            action: 'create',
            proveedor: el.purchaseProvider.value,
            fecha: byId('purchase-date').value,
            comprobante: byId('purchase-receipt').value.trim(),
            observaciones: byId('purchase-notes').value.trim(),
            items,
        };
        try {
            const result = await request(API, { method: 'POST', body: JSON.stringify(payload) });
            const selectedProvider = catalog.providers.find((provider) => String(provider.id) === String(payload.proveedor));
            el.purchaseDialog.close();
            await loadPurchases();
            notify(`Compra #${result.id} registrada. Total: $${Number(result.total).toFixed(2)}`, 'success', {
                title: 'Compra registrada',
                rows: [
                    { label: 'Proveedor', value: selectedProvider ? selectedProvider.nombre : '' },
                    { label: 'Total', value: `$${Number(result.total).toFixed(2)}` },
                    { label: 'Estado', value: 'Registrada' },
                ],
            });
        } catch (error) { notify(error.message); }
    }

    byId('purchase-add').addEventListener('click', () => {
        resetPurchaseForm();
        el.purchaseDialog.showModal();
    });
    byId('add-item').addEventListener('click', addRow);
    el.quickProviderOpen.disabled = true;
    el.quickProviderOpen.addEventListener('click', () => el.quickProviderDialog.showModal());
    byId('manage-sizes').addEventListener('click', () => {
        currentSizeRow = Array.from(el.rows.querySelectorAll('.purchase-item')).find((row) => row.dataset.itemType === 'Planta') || null;
        const existing = byId('size-existing');
        fillSelect(existing, catalog.sizes.map((item) => ({ value: item.id, label: `${item.nombre} · ${item.rango}` })), 'Crear una categoría nueva');
        clearSizeForm();
        el.categoryDialog.showModal();
    });
    byId('size-existing').addEventListener('change', () => {
        const size = catalog.sizes.find((item) => String(item.id) === byId('size-existing').value);
        if (!size) {
            clearSizeForm();
            return;
        }
        const fields = el.categoryForm.elements;
        fields.namedItem('nombre').value = size.nombre;
        fields.namedItem('rango').value = size.rango;
        fields.namedItem('precio').value = size.precio.toFixed(2);
        fields.namedItem('descripcion').value = size.descripcion || '';
        byId('size-category-dialog').querySelector('h2').textContent = 'Editar categoría de planta';
    });
    byId('size-new').addEventListener('click', clearSizeForm);
    document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
    el.quickProviderForm.addEventListener('submit', saveQuickProvider);
    el.categoryForm.addEventListener('submit', saveSize);
    el.purchaseForm.addEventListener('submit', savePurchase);
    [byId('filter-from'), byId('filter-to'), el.providerFilter, byId('filter-item-type')].forEach((input) => input.addEventListener('change', () => loadPurchases().catch((error) => notify(error.message))));
    byId('clear-filters').addEventListener('click', () => {
        byId('filter-from').value = ''; byId('filter-to').value = ''; el.providerFilter.value = ''; byId('filter-item-type').value = '';
        loadPurchases().catch((error) => notify(error.message));
    });
    loadLocations()
        .then(() => {
            configureLocationFields(el.quickProviderForm);
            el.quickProviderOpen.disabled = false;
        })
        .catch((error) => notify(error.message));
    Promise.all([loadCatalogs(), loadPurchases()]).catch((error) => notify(error.message));
})();
