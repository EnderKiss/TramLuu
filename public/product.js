(() => {
    const root = document.querySelector('.tl-detail');
    if (!root) return;
    const preview = root.querySelector('.cover-preview');
    root.querySelector('.zoom-cover').onclick = () => preview.showModal();
    preview.onclick = event => { if (event.target === preview) preview.close(); };

    function showTab() {
        for (const link of root.querySelectorAll('.tl-tabs a')) {
            const active = link.hash === (['#reviews','#review-write'].includes(location.hash) ? '#reviews' : '#additional-information');
            link.setAttribute('aria-current', String(active));
            root.querySelector(link.hash).hidden = !active;
        }
    }
    window.addEventListener('hashchange', () => {
        showTab();
        if (['#reviews', '#additional-information'].includes(location.hash)) {
            root.querySelector(location.hash).scrollIntoView();
        }
    });
    showTab();
    if (location.hash === '#review-write') {
        (root.querySelector('#review-write') || root.querySelector('#reviews')).scrollIntoView();
    }
    const form = root.querySelector('.cart');
    if (!form) return;
    const price = root.querySelector('.price');
    const sale = root.querySelector('.sale-line');
    const original = sale?.querySelector('del');
    const status = root.querySelector('[role=status]');
    const quantity = form.elements.quantity;
    const [minus,plus] = form.querySelectorAll('.stepper button');
    const add = form.querySelector('[type=submit]');
    const editions = [...form.querySelectorAll('[name=variant_id]')];
    const format = value => Number(value).toLocaleString('vi-VN')+' ₫';
    const selected = () => editions.find(o=>o.checked && !o.disabled);
    function updateTotal() {
        const option = selected();
        const count = quantity.valueAsNumber;
        minus.disabled = !option || !(count>1);
        plus.disabled = !option || !(count<Number(quantity.max));
        add.disabled = !option || !quantity.validity.valid;
        if (!option) return;
        if (original) original.textContent = format(option.dataset.original);
        price.textContent = format(option.dataset.price);
        status.textContent = quantity.validity.valid && count>1
            ? 'Tạm tính '+format(count*option.dataset.price)
            : 'Có thể thêm '+option.dataset.max+' đĩa';
    }
    function setEdition() {
        const option = selected();
        quantity.value = '1';
        quantity.disabled = !option;
        quantity.max = option?.dataset.max || '';
        updateTotal();
    }
    function showSystem() {
        const system = form.elements.platform.value;
        const prices = [], originals = [];
        for (const option of editions) {
            const matches = option.dataset.system === system;
            option.parentElement.hidden = !matches;
            option.disabled = !matches || Number(option.dataset.max)===0;
            if (option.disabled) option.checked = false;
            if (matches && Number(option.dataset.stock)>0) {
                prices.push(Number(option.dataset.price));
                originals.push(Number(option.dataset.original));
            }
        }
        const range = values => {
            const low = Math.min(...values), high = Math.max(...values);
            return format(low)+(low!==high?' – '+format(high):'');
        };
        if (sale) {
            sale.hidden = !prices.length;
            original.textContent = prices.length ? range(originals) : '';
        }
        price.textContent = !prices.length ? 'Hết hàng' : range(prices);
        status.textContent = editions.some(o=>!o.disabled) ? 'Chọn tình trạng đĩa' : (prices.length?'Đã thêm hết vào giỏ':'');
        setEdition();
    }
    form.classList.add('enhanced');
    form.querySelector('.system-picker').hidden = false;
    minus.hidden = plus.hidden = false;
    form.querySelector('.system-picker').addEventListener('change',showSystem);
    form.querySelector('.edition-picker').addEventListener('change',setEdition);
    minus.onclick = () => {quantity.stepDown();updateTotal()};
    plus.onclick = () => {quantity.stepUp();updateTotal()};
    quantity.addEventListener('input',updateTotal);
    window.addEventListener('pageshow',showSystem);
    showSystem();
})();
