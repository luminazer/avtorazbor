'use strict';

const form = document.querySelector('#catalog-form');
const search = document.querySelector('#query');
const suggestions = document.querySelector('#suggestions');
const results = document.querySelector('#results');
const status = document.querySelector('#catalog-status');
const brand = form.elements.namedItem('brand');
const model = form.elements.namedItem('model');
const modification = form.elements.namedItem('modification');

let timer;
let controller;

function restrictOptions(select, parentKey, parentValue) {
    for (const option of select.options) {
        option.hidden = Boolean(option.value && parentValue && option.dataset[parentKey] !== parentValue);
        option.disabled = option.hidden;
    }
    if (select.selectedOptions[0]?.disabled) {
        select.value = '';
    }
}

function updateVehicleFilters() {
    restrictOptions(model, 'brand', brand.value);

    for (const option of modification.options) {
        const matchingModel = Array.from(model.options).find(item => item.value === option.dataset.model);
        option.hidden = Boolean(option.value && (
            (model.value && option.dataset.model !== model.value) ||
            (brand.value && matchingModel?.dataset.brand !== brand.value)
        ));
        option.disabled = option.hidden;
    }
    if (modification.selectedOptions[0]?.disabled) {
        modification.value = '';
    }
}

function hideSuggestions() {
    suggestions.hidden = true;
    suggestions.replaceChildren();
}

function renderSuggestions(items) {
    hideSuggestions();
    if (document.activeElement !== search) {
        return;
    }
    for (const item of items) {
        const link = document.createElement('a');
        link.href = '#part-' + item.id;
        link.textContent = item.label;
        const row = document.createElement('li');
        row.append(link);
        suggestions.append(row);
    }
    suggestions.hidden = items.length === 0;
}

async function refreshCatalog() {
    const request = new AbortController();
    controller = request;
    results.setAttribute('aria-busy', 'true');

    const params = new URLSearchParams();
    for (const [name, value] of new FormData(form)) {
        if (value.trim()) {
            params.set(name, value.trim());
        }
    }
    const url = new URL(form.action);
    url.search = params.toString();
    history.replaceState(null, '', url);

    url.searchParams.set('format', 'json');
    try {
        const response = await fetch(url, { signal: request.signal });
        if (!response.ok) {
            throw new Error('Catalog HTTP ' + response.status);
        }

        const data = await response.json();
        if (request.signal.aborted) {
            return;
        }

        results.innerHTML = data.html;
        status.textContent = 'Найдено деталей: ' + data.count;
        renderSuggestions(data.suggestions);
    } catch (error) {
        if (!request.signal.aborted) {
            status.textContent = 'Не удалось обновить каталог. Нажми «Показать», чтобы повторить.';
        }
    } finally {
        if (controller === request) {
            results.removeAttribute('aria-busy');
        }
    }
}

function scheduleRefresh(delay = 0) {
    clearTimeout(timer);
    controller?.abort();
    hideSuggestions();
    timer = setTimeout(refreshCatalog, delay);
}

form.addEventListener('input', event => {
    if (event.target.tagName !== 'SELECT' && !event.isComposing) {
        scheduleRefresh(200);
    }
});

form.addEventListener('change', event => {
    if (event.target.tagName === 'SELECT') {
        updateVehicleFilters();
        scheduleRefresh();
    }
});

form.addEventListener('submit', event => {
    event.preventDefault();
    scheduleRefresh();
});

document.querySelector('#clear').addEventListener('click', event => {
    event.preventDefault();
    for (const field of form.querySelectorAll('input, select')) {
        field.value = '';
    }
    updateVehicleFilters();
    scheduleRefresh();
});

suggestions.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link) {
        return;
    }
    event.preventDefault();
    const card = document.getElementById(link.hash.slice(1));
    hideSuggestions();
    if (card) {
        card.focus({ preventScroll: true });
        card.scrollIntoView({ block: 'nearest' });
    }
});

search.addEventListener('focus', () => {
    if (search.value.trim()) {
        scheduleRefresh();
    }
});

search.addEventListener('keydown', event => {
    if (event.key === 'ArrowDown' && !suggestions.hidden) {
        event.preventDefault();
        suggestions.querySelector('a').focus();
    }
});

form.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !suggestions.hidden) {
        event.preventDefault();
        hideSuggestions();
        search.focus();
        clearTimeout(timer);
    }
});

document.addEventListener('focusin', event => {
    if (!event.target.closest('.search')) {
        hideSuggestions();
    }
});
document.addEventListener('pointerdown', event => {
    if (!event.target.closest('.search')) {
        hideSuggestions();
    }
});

updateVehicleFilters();
