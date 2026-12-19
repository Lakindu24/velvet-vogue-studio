'use strict';
function showProductPhoto(img, source) {
    img.hidden = !source;
    img.nextElementSibling.hidden = Boolean(source);
    if (source) img.src = source;
    else img.removeAttribute('src');
}

function fallback(img) {
    const source = img.dataset.fallback;
    if (source && img.src !== new URL(source, document.baseURI).href) {
        img.src = source;
    } else if (img.hasAttribute('data-product-photo')) {
        showProductPhoto(img, '');
        if (img.id === 'product-image') {
            document.getElementById('photo-note').hidden = true;
            document.getElementById('photo-source').hidden = true;
        }
    }
}

document.addEventListener('error', event => {
    if (event.target.matches?.('img[data-fallback]')) fallback(event.target);
}, true);
document.querySelectorAll('img[data-fallback]:not([hidden])').forEach(img => {
    if (img.complete && img.naturalWidth === 0) fallback(img);
});

if (document.getElementById('help-topics')) {
    function openLinkedAnswer() {
        const answer = document.getElementById(location.hash.slice(1));
        if (answer?.matches('#help-topics details')) answer.open = true;
    }

    openLinkedAnswer();
    window.addEventListener('hashchange', openLinkedAnswer);
}

const sampleCardDetails = document.querySelector('[data-sample-card-details]');
if (sampleCardDetails) {
    const form = sampleCardDetails.form;
    const option = form.querySelector('[value="sample_card"]');
    const fixture = sampleCardDetails.dataset;
    const name = sampleCardDetails.querySelector('[data-sample-name]');
    const number = sampleCardDetails.querySelector('[data-sample-number]');
    const expiry = sampleCardDetails.querySelector('[data-sample-expiry]');
    const code = sampleCardDetails.querySelector('[data-sample-code]');
    const error = sampleCardDetails.querySelector('[data-sample-card-error]');

    function syncSampleFields() {
        sampleCardDetails.hidden = !option.checked;
        sampleCardDetails.disabled = !option.checked;
        error.hidden = true;
    }

    option.disabled = false;
    syncSampleFields();
    form.addEventListener('change', event => {
        if (event.target.name === 'payment_method') syncSampleFields();
    });
    expiry.addEventListener('input', () => {
        const digits = expiry.value.replace(/\D/g, '').slice(0, 4);
        expiry.value = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
    });
    sampleCardDetails.addEventListener('input', () => { error.hidden = true; });
    sampleCardDetails.querySelector('[data-fill-sample-card]').addEventListener('click', () => {
        name.value = fixture.fixtureName;
        number.value = fixture.fixtureNumber.replace(/(.{4})(?=.)/g, '$1 ');
        expiry.value = fixture.fixtureExpiry;
        code.value = fixture.fixtureCode;
        error.hidden = true;
    });

    form.addEventListener('submit', event => {
        if (!option.checked) return;
        const cardNumber = number.value.replace(/[ -]/g, '');
        const cardExpiry = expiry.value.replace(/\s/g, '');
        const invalidField = [
            [name, /^[^\p{C}]{1,80}$/u.test(name.value.trim()), 'Enter a sample cardholder name.'],
            [number, /^[0-9]{12,19}$/.test(cardNumber), 'Enter a dummy card number with 12 to 19 digits.'],
            [expiry, /^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(cardExpiry), 'Enter the expiry in MM/YY format.'],
            [code, /^[0-9]{3,4}$/.test(code.value.trim()), 'Enter a dummy security code with 3 or 4 digits.'],
        ].find(([, valid]) => !valid);
        if (invalidField) {
            event.preventDefault();
            error.textContent = invalidField[2];
            error.hidden = false;
            invalidField[0].focus();
            return;
        }
        form.elements.sample_card_name.value = name.value.trim();
        form.elements.sample_card_brand.value = cardNumber.startsWith('4') ? 'Visa' : 'Sample card';
        form.elements.sample_card_last_four.value = cardNumber.slice(-4);
        form.elements.sample_card_expiry.value = cardExpiry;
    });
}

const payhereHandoff = document.querySelector('[data-payhere-handoff]');
if (payhereHandoff) {
    payhereHandoff.addEventListener('submit', () => {
        payhereHandoff.querySelector('button[type="submit"]').disabled = true;
    }, {once: true});
    payhereHandoff.requestSubmit();
}

const paymentStatus = document.querySelector('[data-payment-status-url]');
if (paymentStatus) {
    let remainingChecks = 10;

    async function checkPayment() {
        try {
            const response = await fetch(paymentStatus.dataset.paymentStatusUrl, {cache: 'no-store'});
            if (response.status === 401 || response.status === 404) return;
            if (response.ok) {
                const result = await response.json();
                if (result.payment_status !== 'pending') {
                    location.reload();
                    return;
                }
            }
        } catch {
            // The manual status link remains available after a network error.
        }
        if (--remainingChecks > 0) setTimeout(checkPayment, 2500);
    }

    setTimeout(checkPayment, 2500);
}
const menu=document.querySelector('.menu-toggle'),nav=document.querySelector('#nav');if(menu&&nav)menu.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});
const shopFilters = document.querySelector('.shop-filters');
if (shopFilters) {
    const search = shopFilters.elements.q;
    const price = shopFilters.elements.max;
    const panel = shopFilters.querySelector('details');
    const results = document.getElementById('shop-results');
    const count = document.getElementById('shop-count');
    const filterCount = document.getElementById('shop-filter-count');
    const error = document.getElementById('shop-error');
    let pending;
    let timer;

    if (matchMedia('(max-width: 820px)').matches) panel.open = false;

    function scheduleSearch(delay = 0) {
        clearTimeout(timer);
        pending?.abort();
        results.removeAttribute('aria-busy');
        if (!price.validity.valid) return;
        error.hidden = true;
        timer = setTimeout(updateResults, delay);
    }

    async function updateResults() {
        const request = new AbortController();
        pending = request;
        const target = new URL(shopFilters.action);
        for (const [key, value] of new FormData(shopFilters)) {
            if (value.trim()) target.searchParams.set(key, value.trim());
        }
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(target, {signal: request.signal});
            if (!response.ok) throw new Error('Catalogue request failed');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const newResults = html.getElementById('shop-results');
            const newCount = html.getElementById('shop-count');
            const newFilterCount = html.getElementById('shop-filter-count');
            if (!newResults || !newCount || !newFilterCount) throw new Error('Catalogue results missing');
            if (request.signal.aborted) return;
            results.replaceChildren(...newResults.childNodes);
            count.textContent = newCount.textContent;
            filterCount.textContent = newFilterCount.textContent;
            filterCount.hidden = newFilterCount.hidden;
            history.replaceState(history.state, '', target);
        } catch (failure) {
            if (!request.signal.aborted) error.hidden = false;
        } finally {
            if (pending === request) {
                results.removeAttribute('aria-busy');
                pending = undefined;
            }
        }
    }

    search.addEventListener('input', event => {
        if (!event.isComposing) scheduleSearch(180);
    });
    search.addEventListener('compositionend', () => scheduleSearch(180));
    price.addEventListener('input', () => scheduleSearch(300));
    shopFilters.addEventListener('change', event => {
        if (event.target !== search) scheduleSearch();
    });
    shopFilters.addEventListener('submit', event => {
        if (!error.hidden) return;
        event.preventDefault();
        scheduleSearch();
    });

    results.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const chip = event.target.closest('[data-remove-filter]');
        if (chip && error.hidden) {
            event.preventDefault();
            const remove = chip.dataset.removeFilter;
            const fields = remove === 'all' ? ['q', 'category', 'gender', 'size', 'color', 'max'] : [remove];
            fields.forEach(field => {
                if (field === 'category') shopFilters.querySelector('input[name="category"][value=""]').checked = true;
                else shopFilters.elements[field].value = '';
            });
            search.focus({preventScroll: true});
            scheduleSearch();
            return;
        }
        const swatch = event.target.closest('[data-card-colour]');
        if (!swatch) return;
        event.preventDefault();
        const card = swatch.closest('.shop-card');
        const picture = card.querySelector('[data-product-photo]');
        const productLink = card.querySelector('.product-card-link');
        card.querySelector('[data-card-colour][aria-current]')?.removeAttribute('aria-current');
        swatch.setAttribute('aria-current', 'true');
        const colour = swatch.dataset.cardColour;
        card.querySelector('.shop-card-colour-name').textContent = colour;
        productLink.href = swatch.href;
        picture.alt = card.querySelector('h3').textContent + ' / ' + colour;
        picture.dataset.fallback = swatch.dataset.fallback;
        showProductPhoto(picture, swatch.dataset.image);
    });
}
document.querySelectorAll('[data-step]').forEach(button=>button.addEventListener('click',()=>{const input=button.parentElement.querySelector('input');if(input.disabled)return;input.value=Math.max(Number(input.min)||1,Math.min(Number(input.max)||99,(Number(input.value)||1)+Number(button.dataset.step)));input.dispatchEvent(new Event('change',{bubbles:true}));}));
const productForm = document.getElementById('product-form');
if (productForm) {
    const variants = JSON.parse(document.getElementById('variant-data').textContent);
    const picture = document.getElementById('product-image');
    const title = document.querySelector('.product-info h1').textContent;
    const sizes = [...productForm.querySelectorAll('input[name=size]')];
    const quantity = productForm.elements.quantity;
    const addButton = document.getElementById('add-button');
    const stockLabel = document.getElementById('stock');
    const colourLabel = document.getElementById('selected-colour');
    const photoSource = document.getElementById('photo-source');
    const photoNote = document.getElementById('photo-note');

    function refreshProduct(changePhoto) {
        const colour = productForm.querySelector('input[name=color_id]:checked');
        if (!colour) return;

        const stockBySize = new Map(variants
            .filter(variant => String(variant.color_id) === colour.value)
            .map(variant => [variant.size, Number(variant.stock)]));
        sizes.forEach(size => {
            size.disabled = !(stockBySize.get(size.value) > 0);
        });
        let size = sizes.find(option => option.checked && !option.disabled);
        if (!size) {
            sizes.forEach(option => { option.checked = false; });
            size = sizes.find(option => !option.disabled);
            if (size) size.checked = true;
        }

        const stock = stockBySize.get(size?.value) ?? 0;
        quantity.max = String(Math.min(99, stock || 1));
        quantity.value = String(Math.min(Number(quantity.max), Math.max(1, Number(quantity.value) || 1)));
        quantity.disabled = !stock;
        addButton.disabled = !stock;
        stockLabel.textContent = stock ? `${stock} available in this colour / size` : 'Out of stock';
        colourLabel.textContent = colour.dataset.name;

        if (!changePhoto) return;
        picture.dataset.fallback = colour.dataset.fallback;
        picture.alt = title + ' / ' + colour.dataset.name;
        photoSource.hidden = !colour.dataset.reference;
        if (colour.dataset.reference) photoSource.href = colour.dataset.reference;
        else photoSource.removeAttribute('href');
        photoNote.textContent = colour.dataset.caption;
        photoNote.hidden = !colour.dataset.caption;
        showProductPhoto(picture, colour.dataset.image);
    }

    productForm.addEventListener('change', event => refreshProduct(event.target.name === 'color_id'));
    refreshProduct(false);
}

const dialog=document.getElementById('size-dialog');if(dialog){document.querySelectorAll('.size-open').forEach(b=>b.addEventListener('click',()=>dialog.showModal()));dialog.querySelector('.close-dialog').addEventListener('click',()=>dialog.close());dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});}
