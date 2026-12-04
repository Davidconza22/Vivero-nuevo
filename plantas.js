(() => {
    'use strict';

    const API_URL = 'plantas_api.php';
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const elements = {
        addButton: document.getElementById('add-plant-button'),
        categoryFilter: document.getElementById('plant-category-filter'),
        filterDropdown: document.getElementById('plants-filter-dropdown'),
        filterTrigger: document.getElementById('plants-filter-trigger'),
        filterTriggerLabel: document.getElementById('plants-filter-trigger-label'),
        filterPopover: document.getElementById('plants-filter-popover'),
        count: document.getElementById('visible-count'),
        dialog: document.getElementById('plant-dialog'),
        emptyState: document.getElementById('plants-empty-state'),
        form: document.getElementById('plant-form'),
        formError: document.getElementById('plant-form-error'),
        image: document.getElementById('plant-image'),
        id: document.getElementById('plant-id'),
        name: document.getElementById('plant-common-name'),
        scientificName: document.getElementById('plant-scientific-name'),
        category: document.getElementById('plant-category'),
        subcategory: document.getElementById('plant-subcategory'),
        priceMode: document.getElementById('plant-price-mode'),
        cost: document.getElementById('plant-cost'),
        margin: document.getElementById('plant-margin'),
        price: document.getElementById('plant-price'),
        stock: document.getElementById('plant-stock'),
        notice: document.getElementById('plants-notice'),
        search: document.getElementById('plant-search'),
        cardGrid: document.getElementById('plants-card-grid'),
        categoryCreator: document.getElementById('category-creator'),
        newCategoryName: document.getElementById('new-category-name'),
        subcategoryCreator: document.getElementById('subcategory-creator'),
        newSubcategoryName: document.getElementById('new-subcategory-name'),
        showAddSubcategory: document.getElementById('show-add-subcategory'),
    };
    const canAdjustStock = elements.form.dataset.canAdjustStock === '1';

    let plants = [];
    let categories = [];
    let selectedCategory = '';
    let selectedSubcategory = '';
    let expandedFilterCategory = '';
    const categoryOrder = ['Plantas Ornamentales', 'Plantas de Sombra (Interior)', 'Plantas Frutales', 'Plantas Medicinales y Aromáticas'];
    const subcategoryOrder = ['Plantas de Exterior (Pleno Sol)', 'Plantas de Semisombra', 'Palmeras y Árboles de Jardín', 'Plantas de Hojas Grandes y Tropicales', 'Flores Llamativas de Sombra', 'Helechos', 'Cítricos', 'Frutales Tropicales', 'Hierbas Medicinales y Aromáticas'];

    function showNotice(message) {
        elements.notice.textContent = message;
        elements.notice.hidden = false;
        window.viveroNotify(message, 'error');
    }

    function showFormError(message) {
        elements.formError.textContent = message;
        elements.formError.hidden = !message;
        if (message) window.viveroNotify(message, 'error');
    }

    async function apiRequest(method, data = null, id = null) {
        const url = method === 'DELETE' ? `${API_URL}?id=${encodeURIComponent(id)}` : API_URL;
        const headers = { Accept: 'application/json' };
        const options = { method, headers, credentials: 'same-origin' };
        if (method !== 'GET') {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-Token'] = csrfToken;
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

    function compareCatalogNames(left, right, order) {
        const leftIndex = order.indexOf(left);
        const rightIndex = order.indexOf(right);
        if (leftIndex !== -1 || rightIndex !== -1) return (leftIndex === -1 ? order.length : leftIndex) - (rightIndex === -1 ? order.length : rightIndex);
        return left.localeCompare(right, 'es');
    }

    function makeFallbackImage(plant) {
        const label = plant.commonName.replace(/[<>&"']/g, '').slice(0, 22);
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100"><rect width="100" height="100" rx="18" fill="#eaf4e9"/><path d="M50 76V47M50 58C32 58 24 46 25 30c16-1 27 7 28 23M50 51c1-17 12-27 28-28 1 17-9 28-28 30M50 67c-12 0-19-7-19-18 11 0 19 6 19 17m0-4c0-11 7-18 18-19 0 11-7 18-18 19" fill="#63a875" stroke="#43835a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><text x="50" y="91" text-anchor="middle" font-family="Arial,sans-serif" font-size="8" fill="#365b40">${label}</text></svg>`;
        return `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(svg)}`;
    }

    function imageSource(plant) {
        if (!plant.image) return makeFallbackImage(plant);
        try {
            const imageUrl = new URL(plant.image, window.location.href);
            if (imageUrl.protocol === 'https:' || imageUrl.protocol === 'http:') return imageUrl.href;
        } catch (error) {
            return makeFallbackImage(plant);
        }
        return makeFallbackImage(plant);
    }

    function matchesFilter(plant) {
        const categoryMatches = !selectedCategory || String(plant.categoryId) === selectedCategory;
        const subcategoryMatches = !selectedSubcategory || String(plant.subcategoryId) === selectedSubcategory;
        const searchTerm = elements.search.value.trim().toLocaleLowerCase('es');
        const textMatches = !searchTerm || `${plant.commonName} ${plant.scientificName} ${plant.category} ${plant.subcategory}`.toLocaleLowerCase('es').includes(searchTerm);
        return categoryMatches && subcategoryMatches && textMatches;
    }

    function renderCategoryFilters() {
        elements.categoryFilter.replaceChildren();
        const allOption = createElement('option', '', 'Todas las plantas');
        allOption.value = 'all';
        allOption.dataset.label = 'Todas las plantas';
        elements.categoryFilter.append(allOption);

        categories.forEach((category) => {
            const categoryOption = createElement('option', '', category.name);
            categoryOption.value = `category:${category.id}`;
            categoryOption.dataset.label = category.name;
            categoryOption.dataset.categoryId = String(category.id);
            elements.categoryFilter.append(categoryOption);
            category.subcategories.forEach((subcategory) => {
                const subcategoryOption = createElement('option', '', `  - ${subcategory.name} (${category.name})`);
                subcategoryOption.value = `subcategory:${category.id}:${subcategory.id}`;
                subcategoryOption.dataset.label = `  - ${subcategory.name} (${category.name})`;
                subcategoryOption.dataset.categoryId = String(category.id);
                subcategoryOption.dataset.subcategoryId = String(subcategory.id);
                elements.categoryFilter.append(subcategoryOption);
            });
        });
        const selectedFilter = selectedSubcategory ? `subcategory:${selectedCategory}:${selectedSubcategory}` : selectedCategory ? `category:${selectedCategory}` : 'all';
        const selectedFilterExists = Array.from(elements.categoryFilter.options).some((option) => option.value === selectedFilter);
        if (!selectedFilterExists) {
            selectedCategory = '';
            selectedSubcategory = '';
        }
        elements.categoryFilter.value = selectedFilterExists ? selectedFilter : 'all';
        renderCounts();
    }

    function renderCounts() {
        Array.from(elements.categoryFilter.options).forEach((option) => {
            const categoryId = option.dataset.categoryId || '';
            const subcategoryId = option.dataset.subcategoryId || '';
            const amount = plants.filter((plant) => (!categoryId || String(plant.categoryId) === categoryId) && (!subcategoryId || String(plant.subcategoryId) === subcategoryId)).length;
            option.dataset.count = String(amount);
            option.textContent = `${option.dataset.label} (${amount})`;
        });
        updateFilterTrigger();
    }

    function filterCategoryName(name) {
        return name.replace(/^Plantas\s+(?:de\s+)?/i, '').replace(/\s+\(Interior\)$/i, '');
    }

    function filterSubcategoryName(name, categoryName) {
        const categorySuffix = ` (${categoryName})`;
        const cleaned = (name.endsWith(categorySuffix) ? name.slice(0, -categorySuffix.length) : name).replace(/^Plantas\s+de\s+/i, '').trim();
        return cleaned.charAt(0).toLocaleUpperCase('es') + cleaned.slice(1).toLocaleLowerCase('es').replace(/\(([^()]*)\)/g, (match, content) => `(${content.toLocaleLowerCase('es')})`);
    }

    function filterCategoryTheme(name) {
        const normalized = name.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
        if (normalized.includes('ornamental')) return 'ornamental';
        if (normalized.includes('sombra')) return 'sombra';
        if (normalized.includes('frutal')) return 'frutal';
        if (normalized.includes('medicinal') || normalized.includes('aromat')) return 'medicinal';
        return 'default';
    }

    function filterCategoryIcon(theme) {
        return { ornamental: 'fa-spa', sombra: 'fa-house', frutal: 'fa-apple-whole', medicinal: 'fa-leaf' }[theme] || 'fa-leaf';
    }

    function filterOptionButton(value, label, count, className, selected, iconName = '') {
        const button = createElement('button', className);
        button.type = 'button';
        button.setAttribute('role', 'option');
        button.setAttribute('aria-selected', String(selected));
        button.dataset.filterValue = value;
        button.tabIndex = selected ? 0 : -1;
        if (iconName) {
            const icon = createIcon(iconName);
            if (className.includes('plant-filter-subcategory')) icon.classList.add('plant-filter-check');
            button.append(icon);
        }
        button.append(createElement('span', 'plant-filter-option-label', label), createElement('span', 'plant-filter-option-count', count));
        return button;
    }

    function renderFilterPopover() {
        elements.filterPopover.replaceChildren();
        const selectedValue = elements.categoryFilter.value;
        const allOption = elements.categoryFilter.options[0];
        elements.filterPopover.append(filterOptionButton('all', 'Todas las plantas', allOption.dataset.count || '0', 'plant-filter-all plant-filter-option', selectedValue === 'all', 'fa-border-all'));

        categories.forEach((category) => {
            const categoryId = String(category.id);
            const categoryValue = `category:${categoryId}`;
            const theme = filterCategoryTheme(category.name);
            const group = createElement('section', 'plant-filter-category');
            group.dataset.theme = theme;
            group.dataset.categoryId = categoryId;
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', category.name);
            const heading = createElement('div', 'plant-filter-category-heading');
            const categoryOption = Array.from(elements.categoryFilter.options).find((option) => option.value === categoryValue);
            const categoryButton = filterOptionButton(categoryValue, category.name, categoryOption ? categoryOption.dataset.count : '0', 'plant-filter-category-option plant-filter-option', selectedValue === categoryValue, filterCategoryIcon(theme));
            const subcategoryListId = `plant-filter-subcategories-${categoryId}`;
            const expanded = expandedFilterCategory === categoryId;
            const expandButton = createElement('button', 'plant-filter-expand');
            expandButton.type = 'button';
            expandButton.dataset.expandCategory = categoryId;
            expandButton.hidden = category.subcategories.length === 0;
            expandButton.setAttribute('aria-label', `${expanded ? 'Colapsar' : 'Expandir'} subcategorías de ${category.name}`);
            expandButton.setAttribute('aria-expanded', String(expanded));
            expandButton.setAttribute('aria-controls', subcategoryListId);
            expandButton.append(createIcon('fa-chevron-down'));
            heading.append(categoryButton, expandButton);
            const subcategoryList = createElement('div', 'plant-filter-subcategories');
            subcategoryList.id = subcategoryListId;
            subcategoryList.hidden = !expanded;
            subcategoryList.setAttribute('role', 'group');
            subcategoryList.setAttribute('aria-label', `Subcategorías de ${category.name}`);
            category.subcategories.forEach((subcategory) => {
                const subcategoryValue = `subcategory:${categoryId}:${subcategory.id}`;
                const subcategoryOption = Array.from(elements.categoryFilter.options).find((option) => option.value === subcategoryValue);
                const label = filterSubcategoryName(subcategory.name, category.name);
                const option = filterOptionButton(subcategoryValue, label, subcategoryOption ? subcategoryOption.dataset.count : '0', 'plant-filter-subcategory plant-filter-option', selectedValue === subcategoryValue, 'fa-check');
                subcategoryList.append(option);
            });
            group.append(heading, subcategoryList);
            elements.filterPopover.append(group);
        });
    }

    function updateFilterTrigger() {
        const option = elements.categoryFilter.selectedOptions[0];
        if (!option) return;
        const count = option.dataset.count || '0';
        const [filterType, categoryId, subcategoryId] = option.value.split(':');
        if (filterType === 'category' || filterType === 'subcategory') {
            const category = categories.find((item) => String(item.id) === categoryId);
            if (category && filterType === 'subcategory') {
                const subcategory = category.subcategories.find((item) => String(item.id) === subcategoryId);
                elements.filterTriggerLabel.textContent = `${filterCategoryName(category.name)} › ${subcategory ? filterSubcategoryName(subcategory.name, category.name) : ''} (${count})`;
                return;
            }
            if (category) {
                elements.filterTriggerLabel.textContent = `${filterCategoryName(category.name)} (${count})`;
                return;
            }
        }
        elements.filterTriggerLabel.textContent = `Todas las plantas (${count})`;
    }

    function openFilterDropdown() {
        expandedFilterCategory = selectedCategory;
        renderFilterPopover();
        elements.filterPopover.hidden = false;
        elements.filterTrigger.setAttribute('aria-expanded', 'true');
    }

    function closeFilterDropdown(restoreFocus = false) {
        if (elements.filterPopover.hidden) return;
        elements.filterPopover.hidden = true;
        elements.filterTrigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) elements.filterTrigger.focus();
    }

    function toggleFilterCategory(categoryId) {
        expandedFilterCategory = expandedFilterCategory === categoryId ? '' : categoryId;
        renderFilterPopover();
        const expandButton = elements.filterPopover.querySelector(`[data-expand-category="${categoryId}"]`);
        if (expandButton) expandButton.focus();
    }

    function selectFilter(value) {
        const [filterType, categoryId] = value.split(':');
        elements.categoryFilter.value = value;
        elements.categoryFilter.dispatchEvent(new Event('change', { bubbles: true }));
        if (filterType === 'category') {
            expandedFilterCategory = categoryId;
            renderFilterPopover();
            const firstSubcategory = elements.filterPopover.querySelector(`#plant-filter-subcategories-${categoryId} [role="option"]`);
            const categoryOption = elements.filterPopover.querySelector(`[data-filter-value="category:${categoryId}"]`);
            const nextFocus = firstSubcategory || categoryOption;
            if (nextFocus) nextFocus.focus();
            return;
        }
        closeFilterDropdown(true);
    }

    function renderCards(filteredPlants) {
        elements.cardGrid.replaceChildren();
        filteredPlants.forEach((plant) => {
            const card = createElement('article', 'plant-card card h-100');
            const image = createElement('img', 'plant-card-image card-img-top');
            image.src = imageSource(plant);
            image.alt = `Imagen de ${plant.commonName}`;
            image.loading = 'lazy';
            image.addEventListener('error', () => { image.src = makeFallbackImage(plant); }, { once: true });
            const body = createElement('div', 'plant-card-body card-body');
            body.append(createElement('h3', 'plant-name card-title', plant.commonName));
            if (plant.scientificName && plant.scientificName !== plant.commonName) body.append(createElement('p', 'plant-scientific-name', plant.scientificName));
            const classification = createElement('div', 'plant-card-classification');
            classification.append(createElement('span', 'badge text-bg-success', plant.category), createElement('span', 'plant-card-subcategory', plant.subcategory));
            const details = createElement('div', 'plant-card-details');
            details.append(createElement('span', 'plant-price', formatPrice(plant.price)));
            details.append(createElement('span', `plant-stock-badge${plant.stock === 0 ? ' empty' : plant.stock <= 3 ? ' low' : ''}`, `${formatStock(plant.stock)} disponibles`));
            const actions = createElement('div', 'plant-card-actions');
            const editButton = createElement('button', 'plant-action-button');
            editButton.type = 'button';
            editButton.setAttribute('aria-label', `Editar o reubicar ${plant.commonName}`);
            editButton.title = 'Editar / Reubicar';
            editButton.dataset.action = 'edit';
            editButton.dataset.id = plant.id;
            editButton.append(createIcon('fa-pen'));
            const deleteButton = createElement('button', 'plant-action-button delete');
            deleteButton.type = 'button';
            deleteButton.setAttribute('aria-label', `Eliminar ${plant.commonName}`);
            deleteButton.title = 'Eliminar planta';
            deleteButton.dataset.action = 'delete';
            deleteButton.dataset.id = plant.id;
            deleteButton.append(createIcon('fa-trash'));
            actions.append(editButton, deleteButton);
            body.append(classification, details, actions);
            card.append(image, body);
            elements.cardGrid.append(card);
        });
    }

    function formatPrice(price) {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
    }

    function formatStock(stock) {
        return new Intl.NumberFormat('es', { maximumFractionDigits: 3 }).format(stock);
    }

    function render() {
        const filteredPlants = plants.filter(matchesFilter);
        renderCounts();
        renderCards(filteredPlants);
        elements.count.textContent = String(filteredPlants.length);
        elements.emptyState.hidden = filteredPlants.length > 0;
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

    function syncPriceMode() {
        const calculated = elements.priceMode.value === 'margin';
        elements.margin.disabled = !calculated;
        elements.price.readOnly = calculated;
        if (calculated) {
            const cost = Number(elements.cost.value);
            const margin = Number(elements.margin.value);
            elements.price.value = Number.isFinite(cost) && Number.isFinite(margin) ? (cost * (1 + margin / 100)).toFixed(2) : '';
        }
    }

    function toggleCreator(creator, input, visible) {
        creator.hidden = !visible;
        if (visible) input.focus();
        else input.value = '';
        showFormError('');
    }

    function openDialog(plant = null) {
        elements.form.reset();
        showFormError('');
        toggleCreator(elements.categoryCreator, elements.newCategoryName, false);
        toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false);
        elements.id.value = plant ? plant.id : '';
        elements.name.value = plant ? plant.commonName : '';
        elements.scientificName.value = plant ? plant.scientificName : '';
        elements.category.value = plant ? String(plant.categoryId) : (categories.length ? String(categories[0].id) : '');
        updateSubcategoryOptions(plant ? plant.subcategoryId : '');
        elements.priceMode.value = plant ? plant.priceMode : 'manual';
        elements.cost.value = plant ? plant.cost : '0';
        elements.margin.value = plant ? plant.margin : '0';
        elements.price.value = plant ? plant.price : '';
        elements.stock.value = plant ? plant.stock : (canAdjustStock ? '' : '0');
        elements.image.value = plant ? plant.image : '';
        syncPriceMode();
        elements.form.dataset.confirmTitle = plant ? 'Guardar cambios' : 'Registrar planta';
        elements.form.dataset.confirmLabel = 'Guardar';
        document.getElementById('plant-dialog-title').textContent = plant ? 'Editar / Reubicar planta' : 'Registrar nueva planta';
        elements.dialog.showModal();
        elements.name.focus();
    }

    function closeDialog() {
        elements.dialog.close();
        showFormError('');
    }

    async function addCategory() {
        const button = document.getElementById('save-category');
        button.disabled = true;
        try {
            const result = await apiRequest('POST', { action: 'createCategory', name: elements.newCategoryName.value.trim() });
            categories.push(result.category);
            categories.sort((left, right) => compareCatalogNames(left.name, right.name, categoryOrder));
            renderCategoryOptions(result.category.id);
            renderCategoryFilters();
            updateSubcategoryOptions();
            toggleCreator(elements.categoryCreator, elements.newCategoryName, false);
            render();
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

    function renderCategoryOptions(selectedId = '') {
        elements.category.replaceChildren();
        categories.forEach((category) => {
            const option = document.createElement('option');
            option.value = String(category.id);
            option.textContent = category.name;
            elements.category.append(option);
        });
        if (selectedId) elements.category.value = String(selectedId);
        if (!elements.category.value && categories.length) elements.category.value = String(categories[0].id);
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
            category.subcategories.sort((left, right) => compareCatalogNames(left.name, right.name, subcategoryOrder));
            updateSubcategoryOptions(result.subcategory.id);
            renderCategoryFilters();
            toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false);
            render();
            window.viveroNotify('La subcategoría se creó correctamente.', 'success', {
                title: 'Subcategoría creada',
                rows: [{ label: 'Categoría', value: category ? category.name : '' }, { label: 'Subcategoría', value: result.subcategory.name }],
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
        if (!elements.name.value.trim() && !elements.scientificName.value.trim()) {
            showFormError('Ingresa el nombre común, el nombre científico o ambos.');
            return;
        }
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
        const plant = {
            id: elements.id.value ? Number(elements.id.value) : null,
            commonName: elements.name.value.trim(),
            scientificName: elements.scientificName.value.trim(),
            categoryId: Number(elements.category.value),
            category: category ? category.name : '',
            subcategoryId: Number(elements.subcategory.value),
            subcategory: subcategory ? subcategory.name : '',
            priceMode: elements.priceMode.value,
            cost: Number(elements.cost.value),
            margin: Number(elements.margin.value),
            price: Number(elements.price.value),
            stock: Number(elements.stock.value),
            image,
        };
        const submitButton = elements.form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        try {
            const result = await apiRequest(plant.id === null ? 'POST' : 'PUT', plant);
            const savedPlant = { ...result.plant, category: plant.category };
            if (plant.id === null) plants.push(savedPlant);
            else plants = plants.map((item) => item.id === plant.id ? savedPlant : item);
            render();
            elements.notice.hidden = true;
            closeDialog();
            const isNewPlant = plant.id === null;
            window.viveroNotify(
                isNewPlant ? 'La planta se registró correctamente.' : 'La planta se actualizó correctamente.',
                'success',
                {
                    title: isNewPlant ? 'Planta registrada' : 'Planta actualizada',
                    rows: [
                        { label: 'Planta', value: plant.commonName || plant.scientificName },
                        { label: 'Categoría', value: plant.category },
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

    elements.addButton.addEventListener('click', () => openDialog());
    document.getElementById('close-plant-dialog').addEventListener('click', closeDialog);
    document.getElementById('cancel-plant-dialog').addEventListener('click', closeDialog);
    elements.form.addEventListener('submit', onFormSubmit);
    elements.category.addEventListener('change', () => updateSubcategoryOptions());
    elements.priceMode.addEventListener('change', syncPriceMode);
    elements.cost.addEventListener('input', syncPriceMode);
    elements.margin.addEventListener('input', syncPriceMode);
    elements.search.addEventListener('input', render);
    elements.filterTrigger.addEventListener('click', () => {
        if (elements.filterPopover.hidden) {
            openFilterDropdown();
            const selectedOption = elements.filterPopover.querySelector('[role="option"][aria-selected="true"]');
            if (selectedOption) selectedOption.focus();
        } else {
            closeFilterDropdown();
        }
    });
    elements.filterTrigger.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            openFilterDropdown();
            const selectedOption = elements.filterPopover.querySelector('[role="option"][aria-selected="true"]');
            if (selectedOption) selectedOption.focus();
        }
    });
    elements.filterPopover.addEventListener('click', (event) => {
        event.stopPropagation();
        const expandButton = event.target.closest('button[data-expand-category]');
        if (expandButton) {
            toggleFilterCategory(expandButton.dataset.expandCategory);
            return;
        }
        const option = event.target.closest('button[data-filter-value]');
        if (option) selectFilter(option.dataset.filterValue);
    });
    elements.filterPopover.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeFilterDropdown(true);
            return;
        }
        const optionButtons = Array.from(elements.filterPopover.querySelectorAll('[role="option"]')).filter((option) => !option.closest('[hidden]'));
        const currentOption = event.target.closest('[role="option"]');
        const currentIndex = optionButtons.indexOf(currentOption);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            const nextIndex = event.key === 'Home' ? 0 : event.key === 'End' ? optionButtons.length - 1 : (currentIndex + (event.key === 'ArrowDown' ? 1 : -1) + optionButtons.length) % optionButtons.length;
            if (optionButtons[nextIndex]) optionButtons[nextIndex].focus();
            return;
        }
        if (event.key === 'ArrowRight' && currentOption && currentOption.classList.contains('plant-filter-category-option')) {
            event.preventDefault();
            const categoryId = currentOption.closest('.plant-filter-category').dataset.categoryId;
            if (expandedFilterCategory !== categoryId) toggleFilterCategory(categoryId);
            const firstSubcategory = elements.filterPopover.querySelector(`#plant-filter-subcategories-${categoryId} [role="option"]`);
            if (firstSubcategory) firstSubcategory.focus();
        }
        if (event.key === 'ArrowLeft' && currentOption && currentOption.classList.contains('plant-filter-subcategory')) {
            event.preventDefault();
            const group = currentOption.closest('.plant-filter-category');
            const categoryId = group.dataset.categoryId;
            if (expandedFilterCategory === categoryId) toggleFilterCategory(categoryId);
            const categoryOption = elements.filterPopover.querySelector(`[data-filter-value="category:${categoryId}"]`);
            if (categoryOption) categoryOption.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!elements.filterDropdown.contains(event.target)) closeFilterDropdown();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !elements.filterPopover.hidden) {
            event.preventDefault();
            closeFilterDropdown(true);
        }
    });
    document.getElementById('show-add-category').addEventListener('click', () => toggleCreator(elements.categoryCreator, elements.newCategoryName, true));
    document.getElementById('cancel-category').addEventListener('click', () => toggleCreator(elements.categoryCreator, elements.newCategoryName, false));
    document.getElementById('save-category').addEventListener('click', addCategory);
    document.getElementById('show-add-subcategory').addEventListener('click', () => toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, true));
    document.getElementById('cancel-subcategory').addEventListener('click', () => toggleCreator(elements.subcategoryCreator, elements.newSubcategoryName, false));
    document.getElementById('save-subcategory').addEventListener('click', addSubcategory);
    elements.categoryFilter.addEventListener('change', () => {
        const [filterType, categoryId, subcategoryId] = elements.categoryFilter.value.split(':');
        selectedCategory = filterType === 'category' || filterType === 'subcategory' ? categoryId : '';
        selectedSubcategory = filterType === 'subcategory' ? subcategoryId : '';
        render();
    });
    elements.cardGrid.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        const plant = plants.find((item) => String(item.id) === button.dataset.id);
        if (!plant) return;
        if (button.dataset.action === 'edit') {
            openDialog(plant);
        } else if (button.dataset.action === 'delete') {
            const confirmed = await window.viveroConfirm(`¿Eliminar ${plant.commonName} del inventario?`, document.body, {
                title: 'Eliminar planta',
                confirmButtonText: 'Eliminar',
                rows: [
                    { label: 'Planta', value: plant.commonName || plant.scientificName },
                    { label: 'Categoría', value: plant.category },
                    { label: 'Estado', value: 'Activo' },
                ],
            });
            if (confirmed) {
                button.disabled = true;
                try {
                    await apiRequest('DELETE', null, plant.id);
                    plants = plants.filter((item) => item.id !== plant.id);
                    render();
                    elements.notice.hidden = true;
                    window.viveroNotify('La planta se eliminó correctamente.', 'success', {
                        title: 'Planta eliminada',
                        rows: [
                            { label: 'Planta', value: plant.commonName || plant.scientificName },
                            { label: 'Categoría', value: plant.category },
                        ],
                    });
                } catch (error) {
                    button.disabled = false;
                    showNotice(error.message);
                }
            }
        }
    });

    apiRequest('GET').then((result) => {
        if (!Array.isArray(result.plants) || !Array.isArray(result.categories)) throw new Error('El servidor devolvió un catálogo con formato inválido.');
        plants = result.plants;
        categories = result.categories;
        renderCategoryOptions();
        renderCategoryFilters();
        updateSubcategoryOptions();
        elements.addButton.disabled = false;
        render();
    }).catch((error) => {
        showNotice(`No se pudo consultar el catálogo MySQL: ${error.message}`);
    });
})();
