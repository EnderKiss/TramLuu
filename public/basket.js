(() => {
    const form = document.querySelector('.basket-layout');
    const count = document.querySelector('.basket [data-count]');
    const rows = [...form.querySelectorAll('.basket-row')];
    const money = value => value.toLocaleString('vi-VN')+' ₫';
    const status = form.querySelector('.basket-sync');
    const retry = form.querySelector('[data-retry]');
    const bag = document.querySelector('.bag');
    let pending, dirty = false, submitting = false;

    function snapshot() {
        const data = new FormData(form);
        data.set('autosave','1');
        return data;
    }
    window.addEventListener('pagehide', () => {
        if (dirty) navigator.sendBeacon('/cart', snapshot());
    });

    // Serialize writes. During a request, keep only the latest form state.
    async function save() {
        while (dirty) {
            dirty = false;
            status.textContent = 'Đang lưu…';
            retry.hidden = true;
            try {
                const response = await fetch('/cart', {
                    method:'POST', body:snapshot(), keepalive:true, redirect:'error',
                    signal:AbortSignal.timeout?.(10000)
                });
                const result = await response.json();
                if (!dirty && !result.saved) {
                    status.textContent = result.error || 'Chưa lưu được giỏ hàng.';
                    retry.hidden = false;
                } else if (!dirty) status.textContent = result.priceChanged
                    ? 'Giá đã thay đổi. Tải lại giỏ để xem giá mới trước khi thanh toán.' : '✓ Đã lưu';
            } catch {
                if (!dirty) {
                    status.textContent = 'Chưa lưu được giỏ hàng.';
                    retry.hidden = false;
                }
            }
        }
    }
    function changed() {
        refresh();
        dirty = true;
        if (!pending) pending = save().finally(() => { pending = null; });
    }
    retry.onclick = changed;
    form.addEventListener('click', async event => {
        const link = event.target.closest('a[href]');
        if (!link || !pending || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        await pending;
        if (retry.hidden) location.assign(link.href);
    });
    form.addEventListener('submit', async event => {
        const button = event.submitter;
        if (!button?.name) {
            event.preventDefault();
            return;
        }
        if (!pending && button.name !== 'apply_coupon') return;
        event.preventDefault();
        if (submitting) return;
        submitting = true;
        await pending;
        submitting = false;
        if (button.name === 'apply_coupon') {
            if (!button.disabled) await applyCoupon(button);
            return;
        }
        if (!button.disabled) form.requestSubmit(button);
    });
    const couponCode = form.elements.coupon_code;
    const couponError = form.querySelector('#coupon-error');
    couponCode?.addEventListener('input', () => {
        couponError.textContent = '';
        couponCode.removeAttribute('aria-invalid');
    });
    async function applyCoupon(button) {
        const body = new FormData(form);
        body.set('apply_coupon','1');
        body.set('inline_coupon','1');
        button.disabled = true;
        couponCode.readOnly = true;
        try {
            const response = await fetch('/cart', {method:'POST', body, redirect:'error', signal:AbortSignal.timeout?.(10000)});
            const result = await response.json();
            if (result.applied) {
                location.assign('/cart');
                return;
            }
            couponError.textContent = result.error;
            couponCode.setAttribute('aria-invalid','true');
            couponCode.focus({preventScroll:true});
        } catch {
            couponError.textContent = 'Chưa kiểm tra được mã giảm giá. Vui lòng thử lại.';
        } finally {
            button.disabled = false;
            couponCode.readOnly = false;
        }
    }
    const proceed = form.elements.proceed;
    const all = form.querySelector('[data-all]');
    const choices = [...form.querySelectorAll('.basket-pick input:enabled')];
    all.hidden = false;
    all.disabled = !choices.length;
    all.addEventListener('change', () => {
        for (const choice of choices) choice.checked = all.checked;
        changed();
    });
    for (const choice of choices) choice.addEventListener('change',changed);
    function refresh() {
        const checked = choices.filter(choice => choice.checked).length;
        all.checked = checked > 0 && checked === choices.length;
        all.indeterminate = checked > 0 && checked < choices.length;
        let cartQty = 0;
        let subtotal = 0, qty = 0, valid = true;
        for (const row of rows) {
            const input = row.querySelector('.basket-step input');
            const [minus,plus] = row.querySelectorAll('.basket-step button');
            const n = input.valueAsNumber;
            if (input.validity.valid) input.dataset.last = input.value;
            const sum = n*Number(row.dataset.unit);
            minus.disabled = input.disabled || !(n>1);
            plus.disabled = !(n<Number(input.max));
            const pick = row.querySelector('.basket-pick input');
            cartQty += input.validity.valid ? n : Number(input.dataset.last || input.defaultValue);
            row.querySelector('.row-sum').textContent = !input.validity.valid ? '—' : money(sum);
            if (!pick.checked || pick.disabled) continue;
            valid &&= input.validity.valid;
            subtotal += sum;
            qty += n;
        }
        const fee = qty ? Number(form.dataset.shipping) : 0;
        const amount = Number(form.dataset.amount);
        const discount = Number(form.dataset.percent) ? Math.round(subtotal*amount/100) : Math.min(subtotal,amount);
        count.textContent = cartQty+' đĩa';
        form.querySelector('[data-chosen]').textContent = valid ? 'Đã chọn '+qty+' đĩa' : 'Kiểm tra số lượng';
        form.querySelector('[data-hint]').textContent = !valid ? 'Kiểm tra số lượng đã chọn.' :
            qty ? 'COD hoặc chuyển khoản QR mô phỏng' : 'Chọn ít nhất một sản phẩm để thanh toán.';
        form.querySelector('[data-subtotal]').textContent = valid ? money(subtotal) : '—';
        form.querySelector('[data-shipping-fee]').textContent = valid ? money(fee) : '—';
        const saving = form.querySelector('[data-discount]');
        if (saving) saving.textContent = valid ? '−'+money(discount) : '—';
        form.querySelector('[data-total]').textContent = valid ? money(subtotal-discount+fee) : '—';
        bag.querySelector('b').textContent = cartQty;
        bag.setAttribute('aria-label','Giỏ hàng, '+cartQty+' sản phẩm');
        if (proceed) proceed.disabled = !valid || !qty;
    }
    for (const row of rows) {
        const input = row.querySelector('.basket-step input');
        const [minus,plus] = row.querySelectorAll('.basket-step button');
        minus.hidden = plus.hidden = false;
        minus.onclick = () => { input.stepDown(); changed(); };
        plus.onclick = () => { input.stepUp(); changed(); };
        input.addEventListener('input', () => {
            if (input.validity.valid) changed();
            else refresh();
        });
        input.addEventListener('blur', () => {
            if (!input.validity.valid) {
                input.value = input.dataset.last || input.defaultValue;
                refresh();
            }
        });
    }
    couponCode?.addEventListener('keydown',event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit(form.elements.apply_coupon);
        }
    });
    window.addEventListener('pageshow',refresh);
    refresh();
})();
