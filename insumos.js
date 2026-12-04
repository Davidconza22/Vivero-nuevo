(() => {
    'use strict';

    const API_URL = 'insumos_api.php';
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const units = {
        unidad: 'Unidad', paquete: 'Paquete', saco: 'Saco', kg: 'Kilogramo (kg)', g: 'Gramo (g)',
        litro: 'Litro', ml: 'Mililitro', metro: 'Metro', m2: 'Metro cuadrado (m²)', rollo: 'Rollo', kit: 'Kit',
    };
    const unitSymbols = {
        unidad: 'uds.', paquete: 'paq.', saco: 'sacos', kg: 'kg', g: 'g', litro: 'L',
        ml: 'ml', metro: 'm', m2: 'm²', rollo: 'rollos', kit: 'kits',
    };
    const categoryOrder = ['Sustratos y Tierras', 'Fertilizantes y Abonos'];
    const subcategoryOrder = ['Tierras', 'Abonos'];
    const elements = {
        addButton: document.getElementById('add-supply-button'),
        categoryFilters: document.getElementById('supply-category-filters'),
        filterDropdown: document.getElementById('supplies-filter-dropdown'),
        filterTrigger: document.getElementById('supplies-filter-trigger'),
        filterTriggerLabel: document.getElementById('supplies-filter-trigger-label'),
        category: document.getElementById('supply-category'),
        subcategory: document.getElementById('supply-subcategory'),
        showAddSubcategory: document.getElementById('show-add-subcategory'),
        closeButton: document.getElementById('close-supply-dialog'),
        count: document.getElementById('visible-supply-count'),
        consumptionDialog: document.getElementById('consumption-dialog'),
        consumptionForm: document.getElementById('consumption-form'),
        consumptionId: document.getElementById('consumption-supply-id'),
        consumptionName: document.getElementById('consumption-supply-name'),
        consumptionQuantity: document.getElementById('consumption-quantity'),
        consumptionNote: document.getElementById('consumption-note'),
        consumptionError: document.getElementById('consumption-form-error'),
        name: document.getElementById('supply-name'),
        description: document.getElementById('supply-description'),
        dialog: document.getElementById('supply-dialog'),
        emptyState: document.getElementById('supplies-empty-state'),
        error: document.getElementById('supply-form-error'),
        form: document.getElementById('supply-form'),
        id: document.getElementById('supply-id'),
        image: document.getElementById('supply-image'),
        cost: document.getElementById('supply-cost'),
        minimum: document.getElementById('supply-minimum'),
        notice: document.getElementById('supplies-notice'),
        quantity: document.getElementById('supply-quantity'),
        search: document.getElementById('supply-search'),
        tableBody: document.getElementById('supplies-table-body'),
        title: document.getElementById('supply-dialog-title'),
        total: document.getElementById('total-supplies'),
        unit: document.getElementById('supply-unit'),
        lowStockCount: document.getElementById('low-stock-count'),
        categoryCount: document.getElementById('category-count'),
        categoryCreator: document.getElementById('category-creator'),
        newCategoryName: document.getElementById('new-category-name'),
        subcategoryCreator: document.getElementById('subcategory-creator'),
        newSubcategoryName: document.getElementById('new-subcategory-name'),
    };

    let categories = [];
    let supplies = [];
    let selectedCategory = '';
    let selectedSubcategory = '';
    let expandedSupplyFilterCategory = '';

    function showNotice(message, success = false, alertOptions = {}) {
        elements.notice.textContent = message;
        elements.notice.classList.toggle('success', success);
        elements.notice.hidden = false;
        window.viveroNotify(message, success ? 'success' : 'error', alertOptions);
    }

    function showFormError(message) {
        elements.error.textContent = message;
        elements.error.hidden = !message;
        if (message) window.viveroNotify(message, 'error');
    }

    async function apiRequest(method, data = null, id = null) {
        const url = method === 'DELETE' ? `${API_URL}?id=${encodeURIComponent(id)}` : API_URL;
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin' };
        if (method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfMeta.content;
        }
        if (data !== null) options.body = JSON.stringify(data);
        const response = await fetch(url, options);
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

    function compareNames(left, right, order) {
        const leftIndex = order.indexOf(left);
        const rightIndex = order.indexOf(right);
        if (leftIndex !== -1 || rightIndex !== -1) return (leftIndex < 0 ? order.length : leftIndex) - (rightIndex < 0 ? order.length : rightIndex);
        return left.localeCompare(right, 'es');
    }

    function formatQuantity(value) {
        return new Intl.NumberFormat('es', { maximumFractionDigits: 3 }).format(value);
    }

    function formatCost(value) {
        return new Intl.NumberFormat('es-EC', { style: 'currency', currency: 'USD' }).format(value);
    }

    function isLowStock(supply) {
        return supply.stock <= supply.minimumStock;
    }

    function matchesFilter(supply) {
        const categoryMatches = !selectedCategory || String(supply.categoryId) === selectedCategory;
        const subcategoryMatches = !selectedSubcategory || String(supply.subcategoryId) === selectedSubcategory;
        const searchTerm = elements.search.value.trim().toLocaleLowerCase('es');
        const textMatches = !searchTerm || `${supply.name} ${supply.description} ${supply.category} ${supply.subcategory} ${supply.unit}`.toLocaleLowerCase('es').includes(searchTerm);
        return categoryMatches && subcategoryMatches && textMatches;
    }

    function renderSummary() {
        elements.total.textContent = String(supplies.length);
        elements.lowStockCount.textContent = String(supplies.filter(isLowStock).length);
        elements.categoryCount.textContent = String(categories.length);
    }

    function renderCounts() {
        elements.categoryFilters.querySelectorAll('[data-count]').forEach((counter) => {
            const key = counter.dataset.count;
            const [categoryId, subcategoryId] = key === 'all' ? ['', ''] : key.split('|');
            const count = supplies.filter((supply) => (!categoryId || String(supply.categoryId) === categoryId) && (!subcategoryId || String(supply.subcategoryId) === subcategoryId)).length;
            counter.textContent = String(count);
        });
        updateSupplyFilterTrigger();
    }

    function createFilterButton(category, subcategory = null) {
        const button = createElement('button', `supply-filter-button${subcategory ? ' subcategory' : ' supply-filter-category-option'}`);
        button.type = 'button';
        button.dataset.category = String(category.id);
        if (subcategory) button.dataset.subcategory = String(subcategory.id);
        const selected = selectedCategory === String(category.id) && (subcategory ? selectedSubcategory === String(subcategory.id) : !selectedSubcategory);
        button.setAttribute('role', 'option');
        button.setAttribute('aria-selected', String(selected));
        button.tabIndex = selected ? 0 : -1;
        if (subcategory) {
            const check = createIcon('fa-check');
            check.classList.add('supply-filter-check');
            button.append(check);
        } else {
            const iconFrame = createElement('span', 'supply-filter-category-icon');
            iconFrame.append(createIcon(supplyCategoryIcon(category.name)));
            button.append(iconFrame);
        }
        button.append(createElement('span', 'supply-filter-label', subcategory ? supplySubcategoryLabel(subcategory.name, category.name) : category.name), createElement('span', 'supply-filter-count', '0'));
        button.lastElementChild.dataset.count = subcategory ? `${category.id}|${subcategory.id}` : String(category.id);
        return button;
    }

    function renderCategoryFilters() {
        elements.categoryFilters.replaceChildren();
        const allButton = createElement('button', 'supply-filter-button supply-filter-all');
        allButton.type = 'button';
        allButton.dataset.category = 'all';
        allButton.setAttribute('role', 'option');
        allButton.setAttribute('aria-selected', String(!selectedCategory));
        allButton.tabIndex = !selectedCategory ? 0 : -1;
        allButton.append(createIcon('fa-border-all'));
        allButton.append(createElement('span', '', 'Todos los insumos'), createElement('span', 'supply-filter-count', '0'));
        allButton.lastElementChild.dataset.count = 'all';
        elements.categoryFilters.append(allButton);
        categories.forEach((category) => {
            const group = createElement('section', 'supply-filter-group');
            group.dataset.theme = supplyFilterTheme(category.name);
            group.dataset.categoryId = String(category.id);
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', category.name);
            const heading = createElement('div', 'supply-filter-category-heading');
            const categoryButton = createFilterButton(category);
            const expanded = expandedSupplyFilterCategory === String(category.id);
            const expandButton = createElement('button', 'supply-filter-expand');
            expandButton.type = 'button';
            expandButton.dataset.expandCategory = String(category.id);
            expandButton.hidden = category.subcategories.length === 0;
            expandButton.setAttribute('aria-label', `${expanded ? 'Colapsar' : 'Expandir'} subcategorías de ${category.name}`);
            expandButton.setAttribute('aria-expanded', String(expanded));
            expandButton.setAttribute('aria-controls', `supply-filter-subcategories-${category.id}`);
            expandButton.append(createIcon('fa-chevron-down'));
            heading.append(categoryButton, expandButton);
            const subcategoryList = createElement('div', 'supply-filter-subcategories');
            subcategoryList.id = `supply-filter-subcategories-${category.id}`;
            subcategoryList.hidden = !expanded;
            subcategoryList.setAttribute('role', 'group');
            subcategoryList.setAttribute('aria-label', `Subcategorías de ${category.name}`);
            category.subcategories.forEach((subcategory) => {
                subcategoryList.append(createFilterButton(category, subcategory));
            });
            group.append(heading, subcategoryList);
            elements.categoryFilters.append(group);
        });
        renderCounts();
    }

    function supplySubcategoryLabel(name, categoryName) {
        const suffix = ` (${categoryName})`;
        const cleaned = (name.endsWith(suffix) ? name.slice(0, -suffix.length) : name).replace(/^Insumos?\s+de\s+/i, '').trim();
        return cleaned.charAt(0).toLocaleUpperCase('es') + cleaned.slice(1).toLocaleLowerCase('es');
    }

    function supplyFilterTheme(categoryName) {
        const normalized = categoryName.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
        if (normalized.includes('sustrat') || normalized.includes('tierra')) return 'substrate';
        if (normalized.includes('fertiliz') || normalized.includes('abono')) return 'fertilizer';
        return 'default';
    }

    function supplyCategoryIcon(categoryName) {
        const theme = supplyFilterTheme(categoryName);
        return theme === 'fertilizer' ? 'fa-droplet' : theme === 'substrate' ? 'fa-seedling' : 'fa-box-open';
    }

    function updateSupplyFilterTrigger() {
        const key = !selectedCategory ? 'all' : selectedSubcategory ? `${selectedCategory}|${selectedSubcategory}` : selectedCategory;
        const counter = Array.from(elements.categoryFilters.querySelectorAll('[data-count]')).find((item) => item.dataset.count === key);
        const count = counter ? counter.textContent : '0';
        const category = categories.find((item) => String(item.id) === selectedCategory);
        const subcategory = category && category.subcategories.find((item) => String(item.id) === selectedSubcategory);
        if (!category) elements.filterTriggerLabel.textContent = `Todos los insumos (${count})`;
        else if (subcategory) elements.filterTriggerLabel.textContent = `${category.name} › ${supplySubcategoryLabel(subcategory.name, category.name)} (${count})`;
        else elements.filterTriggerLabel.textContent = `${category.name} (${count})`;
    }

    function openSupplyFilter() {
        expandedSupplyFilterCategory = selectedCategory;
        renderCategoryFilters();
        elements.categoryFilters.hidden = false;
        elements.filterTrigger.setAttribute('aria-expanded', 'true');
    }

    function closeSupplyFilter(restoreFocus = false) {
        if (elements.categoryFilters.hidden) return;
        elements.categoryFilters.hidden = true;
        elements.filterTrigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) elements.filterTrigger.focus();
    }

    function toggleSupplyFilterCategory(categoryId) {
        expandedSupplyFilterCategory = expandedSupplyFilterCategory === categoryId ? '' : categoryId;
        renderCategoryFilters();
        const expandButton = elements.categoryFilters.querySelector(`[data-expand-category="${categoryId}"]`);
        if (expandButton) expandButton.focus();
    }

    function renderRows(filteredSupplies) {
        elements.tableBody.replaceChildren();
        filteredSupplies.forEach((supply) => {
            const row = document.createElement('tr');
            if (supply.stock === 0) row.classList.add('out-of-stock-row');
            else if (isLowStock(supply)) row.classList.add('low-stock-row');

            const identityCell = document.createElement('td');
            const identity = createElement('div', 'supply-identity');
            const imageFrame = createElement('span', `supply-image-frame${supply.image ? ' has-image' : ''}`);
            const fallbackIcon = createElement('i', 'fa-solid fa-box-open');
            fallbackIcon.setAttribute('aria-hidden', 'true');
            imageFrame.append(fallbackIcon);
            const image = document.createElement('img');
            image.className = 'supply-thumbnail';
            image.alt = `Imagen de ${supply.name}`;
            image.loading = 'eager';
            image.decoding = 'async';
            image.hidden = !supply.image;
            if (supply.image) {
                image.src = supply.image;
                image.addEventListener('error', () => {
                    imageFrame.classList.remove('has-image');
                    image.hidden = true;
                    imageFrame.append(createElement('span', 'supply-image-error', 'No se pudo cargar la imagen'));
                }, { once: true });
            }
            imageFrame.append(image);
            identity.append(imageFrame);
            identityCell.append(identity);

            const nameCell = document.createElement('td');
            const nameWrap = createElement('div', 'supply-information');
            nameWrap.append(createElement('span', 'supply-name', supply.name));
            if (supply.description) nameWrap.append(createElement('span', 'supply-description', supply.description));
            nameWrap.append(createElement('span', 'supply-unit', units[supply.unit] || supply.unit));
            nameCell.append(nameWrap);

            const classification = document.createElement('td');
            classification.append(createElement('span', 'supply-category', supply.category), createElement('span', 'supply-subcategory', supply.subcategory));
            const costCell = createElement('td', 'supply-cost', formatCost(supply.cost));
            const stockCell = document.createElement('td');
            const badgeClass = supply.stock === 0 ? ' empty' : isLowStock(supply) ? ' low' : '';
            const badgeText = supply.stock === 0 ? 'Agotado' : isLowStock(supply) ? 'Stock bajo' : 'Disponible';
            const stockWrap = createElement('div', 'supply-stock-wrap');
            stockWrap.append(createElement('span', `supply-stock-badge${badgeClass}`, `${formatQuantity(supply.stock)} ${unitSymbols[supply.unit] || supply.unit}`), createElement('span', `supply-stock-alert${badgeClass}`, badgeText));
            stockCell.append(stockWrap);
            const minimumCell = createElement('td', 'supply-minimum', `${formatQuantity(supply.minimumStock)} ${unitSymbols[supply.unit] || supply.unit}`);
            const actionsCell = document.createElement('td');
            const actions = createElement('div', 'supply-actions');
            actions.append(
                createActionButton('edit', supply, 'fa-pen', 'Editar / reubicar'),
                createActionButton('delete', supply, 'fa-trash', 'Eliminar'),
            );
            actionsCell.append(actions);
            row.append(identityCell, nameCell, classification, costCell, stockCell, minimumCell, actionsCell);
            elements.tableBody.append(row);
        });
    }

    function createActionButton(action, supply, icon, label) {
        const button = createElement('button', `supply-action-button${action === 'delete' ? ' delete' : ''}`);
        button.type = 'button';
        button.dataset.action = action;
        button.dataset.id = String(supply.id);
        button.setAttribute('aria-label', `${label} ${supply.name}`);
        button.title = `${label} insumo`;
        const iconElement = createElement('i', `fa-solid ${icon}`);
        iconElement.setAttribute('aria-hidden', 'true');
        button.append(iconElement);
        return button;
    }

    function render() {
        const filtered = supplies.filter(matchesFilter);
        renderSummary();
        renderCounts();
        renderRows(filtered);
        elements.count.textContent = String(filtered.length);
        elements.emptyState.hidden = filtered.length > 0;
    }

    function populateCategoryOptions(selectedId = '') {
        elements.category.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecciona una categoría';
        elements.category.append(placeholder);
        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = String(category.id);
            option.textContent = category.name;
            elements.category.append(option);
        });
        if (selectedId) elements.category.value = String(selectedId);
        if (!elements.category.value && categories.length) elements.category.value = String(categories[0].id);
    }

    function selectedCategoryData() {
        return categories.find((category) => String(category.id) === elements.category.value);
    }

    function updateSubcategoryOptions(selectedId = '') {
        const category = selectedCategoryData();
        elements.subcategory.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = category && category.subcategories.length ? 'Selecciona una subcategoría' : 'Crea una subcategoría';
        elements.subcategory.append(placeholder);
        (category ? category.subcategories : []).forEach((subcategory) => {
            const option = document.createElement('option');
            option.value = String(subcategory.id);
            option.textContent = subcategory.name;
            elements.subcategory.append(option);
        });
        elements.subcategory.value = selectedId && category && category.subcategories.some((item) => String(item.id) === String(selectedId)) ? String(selectedId) : '';
        elements.showAddSubcategory.disabled = !category;
    }

    function toggleCreator(creator, input, visible) {
        creator.hidden = !visible;
        if (visible) input.focus();
        else input.value = '';
        showFormError('');
    }

    function openDialog(supply = null) {
        elements.form.reset();
        showFormError('');
        toggleCreator(elements.categoryCreator, elements.newCategoryName, false);
        toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false);
        elements.id.value = supply ? String(supply.id) : '';
        elements.name.value = supply ? supply.name : '';
        elements.description.value = supply ? supply.description : '';
        elements.image.value = supply ? supply.image : '';
        populateCategoryOptions(supply ? supply.categoryId : (categories.length ? categories[0].id : ''));
        updateSubcategoryOptions(supply ? supply.subcategoryId : '');
        elements.unit.value = supply ? supply.unit : 'unidad';
        elements.cost.value = supply ? String(supply.cost) : '0';
        elements.quantity.value = supply ? String(supply.stock) : '0';
        elements.minimum.value = supply ? String(supply.minimumStock) : '0';
        elements.form.dataset.confirmTitle = supply ? 'Guardar cambios' : 'Registrar insumo';
        elements.form.dataset.confirmLabel = 'Guardar';
        elements.title.textContent = supply ? 'Editar / reubicar insumo' : 'Registrar nuevo insumo';
        elements.dialog.showModal();
        elements.name.focus();
    }

    function closeDialog() {
        elements.dialog.close();
        showFormError('');
    }

    function openConsumptionDialog(supply) {
        elements.consumptionForm.reset();
        elements.consumptionForm.dataset.alertName = supply.name;
        elements.consumptionId.value = String(supply.id);
        elements.consumptionName.textContent = `${supply.name} · Disponible: ${formatQuantity(supply.stock)} ${unitSymbols[supply.unit] || supply.unit}`;
        elements.consumptionQuantity.max = String(supply.stock);
        elements.consumptionQuantity.value = '';
        elements.consumptionError.textContent = '';
        elements.consumptionError.hidden = true;
        elements.consumptionDialog.showModal();
        elements.consumptionQuantity.focus();
    }

    function closeConsumptionDialog() {
        elements.consumptionDialog.close();
        elements.consumptionError.textContent = '';
        elements.consumptionError.hidden = true;
    }

    async function addCategory() {
        const button = document.getElementById('save-category');
        button.disabled = true;
        try {
            const result = await apiRequest('POST', { action: 'createCategory', name: elements.newCategoryName.value.trim() });
            categories.push(result.category);
            categories.sort((left, right) => compareNames(left.name, right.name, categoryOrder));
            populateCategoryOptions(result.category.id);
            updateSubcategoryOptions();
            renderCategoryFilters();
            toggleCreator(elements.categoryCreator, elements.newCategoryName, false);
            window.viveroNotify('La categoría se creó correctamente.', 'success', {
                title: 'Categoría creada',
                rows: [{ label: 'Categoría', value: result.category.name }, { label: 'Estado', value: 'Activa' }],
            });
        } catch (error) {
            showFormError(error.message);
        } finally {
            button.disabled = false;
        }
    }

    async function addSubcategory() {
        const button = document.getElementById('save-subcategory');
        button.disabled = true;
        try {
            const categoryId = Number(elements.category.value);
            const result = await apiRequest('POST', { action: 'createSubcategory', categoryId, name: elements.newSubcategoryName.value.trim() });
            const category = categories.find((item) => item.id === categoryId);
            if (!category) throw new Error('No se encontró la categoría seleccionada.');
            category.subcategories.push({ id: result.subcategory.id, name: result.subcategory.name });
            category.subcategories.sort((left, right) => compareNames(left.name, right.name, subcategoryOrder));
            updateSubcategoryOptions(result.subcategory.id);
            renderCategoryFilters();
            toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false);
            window.viveroNotify('La subcategoría se creó correctamente.', 'success', {
                title: 'Subcategoría creada',
                rows: [{ label: 'Categoría', value: category.name }, { label: 'Subcategoría', value: result.subcategory.name }],
            });
        } catch (error) {
            showFormError(error.message);
        } finally {
            button.disabled = false;
        }
    }

    async function onFormSubmit(event) {
        event.preventDefault();
        if (!elements.form.reportValidity()) return;
        const image = elements.image.value.trim();
        if (image) {
            try {
                const imageUrl = new URL(image, window.location.href);
                if (imageUrl.protocol !== 'https:' && imageUrl.protocol !== 'http:') {
                    showFormError('La imagen debe usar una dirección web HTTP o HTTPS.');
                    return;
                }
            } catch (error) {
                showFormError('Ingresa una URL de imagen válida.');
                return;
            }
        }
        const category = selectedCategoryData();
        const subcategory = category && category.subcategories.find((item) => String(item.id) === elements.subcategory.value);
        const supply = {
            id: elements.id.value ? Number(elements.id.value) : null,
            name: elements.name.value.trim(),
            description: elements.description.value.trim(),
            image,
            categoryId: Number(elements.category.value),
            subcategoryId: Number(elements.subcategory.value),
            unit: elements.unit.value,
            cost: Number(elements.cost.value),
            stock: Number(elements.quantity.value),
            minimumStock: Number(elements.minimum.value),
        };
        const isNewSupply = supply.id === null;
        const submitButton = elements.form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        try {
            const result = await apiRequest(supply.id === null ? 'POST' : 'PUT', supply);
            if (supply.id === null) supplies.push(result.supply);
            else supplies = supplies.map((item) => item.id === supply.id ? result.supply : item);
            selectedCategory = '';
            selectedSubcategory = '';
            renderCategoryFilters();
            render();
            elements.notice.hidden = true;
            closeDialog();
            window.viveroNotify(
                isNewSupply ? 'El insumo se registró correctamente.' : 'El insumo se actualizó correctamente.',
                'success',
                {
                    title: isNewSupply ? 'Insumo registrado' : 'Insumo actualizado',
                    rows: [
                        { label: 'Insumo', value: result.supply.name },
                        { label: 'Categoría', value: result.supply.category },
                        { label: 'Cantidad', value: `${formatQuantity(result.supply.stock)} ${unitSymbols[result.supply.unit] || result.supply.unit}` },
                        { label: 'Estado', value: 'Activo' },
                    ],
                }
            );
        } catch (error) {
            showFormError(error.message);
        } finally {
            submitButton.disabled = false;
        }
    }

    async function onConsumptionSubmit(event) {
        event.preventDefault();
        if (!elements.consumptionForm.reportValidity()) return;
        const supplyId = Number(elements.consumptionId.value);
        const quantity = Number(elements.consumptionQuantity.value);
        const supply = supplies.find((item) => item.id === supplyId);
        const submitButton = elements.consumptionForm.querySelector('[type="submit"]');
        submitButton.disabled = true;
        elements.consumptionError.hidden = true;
        try {
            const result = await apiRequest('POST', { action: 'consume', id: supplyId, quantity, note: elements.consumptionNote.value.trim() });
            supplies = supplies.map((item) => item.id === supplyId ? { ...item, stock: result.stock } : item);
            render();
            closeConsumptionDialog();
            showNotice(`Consumo registrado${supply ? ` para ${supply.name}` : ''}.`, true, {
                title: 'Consumo registrado',
                rows: [
                    { label: 'Insumo', value: supply ? supply.name : '' },
                    { label: 'Cantidad', value: `${quantity} ${supply ? (unitSymbols[supply.unit] || supply.unit) : ''}`.trim() },
                    { label: 'Existencia', value: `${result.stock} ${supply ? (unitSymbols[supply.unit] || supply.unit) : ''}`.trim() },
                ],
            });
        } catch (error) {
            elements.consumptionError.textContent = error.message;
            elements.consumptionError.hidden = false;
            window.viveroNotify(error.message, 'error');
        } finally {
            submitButton.disabled = false;
        }
    }

    elements.addButton.addEventListener('click', () => openDialog());
    elements.closeButton.addEventListener('click', closeDialog);
    document.getElementById('cancel-supply-dialog').addEventListener('click', closeDialog);
    document.getElementById('close-consumption-dialog').addEventListener('click', closeConsumptionDialog);
    document.getElementById('cancel-consumption-dialog').addEventListener('click', closeConsumptionDialog);
    elements.form.addEventListener('submit', onFormSubmit);
    elements.consumptionForm.addEventListener('submit', onConsumptionSubmit);
    elements.category.addEventListener('change', () => updateSubcategoryOptions());
    elements.search.addEventListener('input', render);
    document.getElementById('show-add-category').addEventListener('click', () => toggleCreator(elements.categoryCreator, elements.newCategoryName, true));
    document.getElementById('cancel-category').addEventListener('click', () => toggleCreator(elements.categoryCreator, elements.newCategoryName, false));
    document.getElementById('save-category').addEventListener('click', addCategory);
    elements.showAddSubcategory.addEventListener('click', () => toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, true));
    document.getElementById('cancel-subcategory').addEventListener('click', () => toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false));
    document.getElementById('save-subcategory').addEventListener('click', addSubcategory);
    elements.filterTrigger.addEventListener('click', () => {
        if (elements.categoryFilters.hidden) {
            openSupplyFilter();
            const selectedOption = elements.categoryFilters.querySelector('[role="option"][aria-selected="true"]');
            if (selectedOption) selectedOption.focus();
        } else {
            closeSupplyFilter();
        }
    });
    elements.filterTrigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            openSupplyFilter();
            const selectedOption = elements.categoryFilters.querySelector('[role="option"][aria-selected="true"]');
            if (selectedOption) selectedOption.focus();
        }
    });
    elements.categoryFilters.addEventListener('click', (event) => {
        event.stopPropagation();
        const expandButton = event.target.closest('button[data-expand-category]');
        if (expandButton) {
            toggleSupplyFilterCategory(expandButton.dataset.expandCategory);
            return;
        }
        const button = event.target.closest('button[data-category]');
        if (!button) return;
        selectedCategory = button.dataset.category === 'all' ? '' : button.dataset.category;
        selectedSubcategory = button.dataset.subcategory || '';
        const selectingCategory = Boolean(selectedCategory && !selectedSubcategory);
        expandedSupplyFilterCategory = selectingCategory ? selectedCategory : '';
        renderCategoryFilters();
        render();
        if (selectingCategory) {
            const firstSubcategory = elements.categoryFilters.querySelector(`#supply-filter-subcategories-${selectedCategory} [role="option"]`);
            const categoryOption = elements.categoryFilters.querySelector(`button[data-category="${selectedCategory}"]:not([data-subcategory])`);
            const nextFocus = firstSubcategory || categoryOption;
            if (nextFocus) nextFocus.focus();
            return;
        }
        closeSupplyFilter(true);
    });
    elements.categoryFilters.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeSupplyFilter(true);
            return;
        }
        const options = Array.from(elements.categoryFilters.querySelectorAll('[role="option"]')).filter((option) => !option.closest('[hidden]'));
        const currentOption = event.target.closest('[role="option"]');
        const currentIndex = options.indexOf(currentOption);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            const nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? options.length - 1 : (currentIndex + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
            if (options[nextIndex]) options[nextIndex].focus();
            return;
        }
        if (event.key === 'ArrowRight' && currentOption && currentOption.classList.contains('supply-filter-category-option')) {
            event.preventDefault();
            const categoryId = currentOption.closest('.supply-filter-group').dataset.categoryId;
            if (expandedSupplyFilterCategory !== categoryId) toggleSupplyFilterCategory(categoryId);
            const firstSubcategory = elements.categoryFilters.querySelector(`#supply-filter-subcategories-${categoryId} [role="option"]`);
            if (firstSubcategory) firstSubcategory.focus();
        }
        if (event.key === 'ArrowLeft' && currentOption && currentOption.classList.contains('subcategory')) {
            event.preventDefault();
            const group = currentOption.closest('.supply-filter-group');
            const categoryId = group.dataset.categoryId;
            if (expandedSupplyFilterCategory === categoryId) toggleSupplyFilterCategory(categoryId);
            const categoryOption = elements.categoryFilters.querySelector(`button[data-category="${categoryId}"]:not([data-subcategory])`);
            if (categoryOption) categoryOption.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!elements.filterDropdown.contains(event.target)) closeSupplyFilter();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !elements.categoryFilters.hidden) {
            event.preventDefault();
            closeSupplyFilter(true);
        }
    });
    elements.tableBody.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const supply = supplies.find((item) => String(item.id) === button.dataset.id);
        if (!supply) return;
        if (button.dataset.action === 'edit') {
            openDialog(supply);
            return;
        }
        if (button.dataset.action === 'consume') {
            if (supply.stock <= 0) {
                showNotice('Este insumo no tiene existencias para registrar un consumo.');
                return;
            }
            openConsumptionDialog(supply);
            return;
        }
        if (button.dataset.action === 'delete' && await window.viveroConfirm(`¿Eliminar ${supply.name} del inventario? Se conservará su historial de movimientos.`, document.body, {
            title: 'Eliminar insumo',
            confirmButtonText: 'Eliminar',
            rows: [
                { label: 'Insumo', value: supply.name },
                { label: 'Categoría', value: supply.category },
                { label: 'Estado', value: 'Activo' },
            ],
        })) {
            button.disabled = true;
            try {
                await apiRequest('DELETE', null, supply.id);
                supplies = supplies.filter((item) => item.id !== supply.id);
                render();
                elements.notice.hidden = true;
                window.viveroNotify('El insumo se eliminó correctamente.', 'success', {
                    title: 'Insumo eliminado',
                    rows: [
                        { label: 'Insumo', value: supply.name },
                        { label: 'Categoría', value: supply.category },
                    ],
                });
            } catch (error) {
                button.disabled = false;
                showNotice(error.message);
            }
        }
    });

    apiRequest('GET').then((result) => {
        if (!Array.isArray(result.categories) || !Array.isArray(result.supplies)) throw new Error('El servidor devolvió un inventario con formato inválido.');
        categories = result.categories;
        supplies = result.supplies;
        categories.sort((left, right) => compareNames(left.name, right.name, categoryOrder));
        categories.forEach((category) => category.subcategories.sort((left, right) => compareNames(left.name, right.name, subcategoryOrder)));
        populateCategoryOptions();
        updateSubcategoryOptions();
        renderCategoryFilters();
        elements.addButton.disabled = false;
        render();
    }).catch((error) => {
        showNotice(`No se pudo consultar el inventario MySQL: ${error.message}`);
    });
})();
