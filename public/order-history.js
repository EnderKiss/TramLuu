(() => {
    const orders = document.getElementById('orders');
    if (!orders || !window.fetch || !window.AbortController) return;

    let pending;
    let current = location.search;
    async function show(url, push, paging = false, refresh = false) {
        pending?.abort();
        orders.removeAttribute('aria-busy');
        if (!refresh && url.search === current) return;

        const request = new AbortController();
        pending = request;
        const focus = orders.contains(document.activeElement);
        const cards = orders.querySelectorAll('.order-link');
        const status = url.searchParams.get('status') || '';
        // Small histories fit on one page, so filtering needs no request.
        if (!refresh && cards.length === Number(orders.dataset.count)) {
            for (const card of cards) {
                card.hidden = !!status && card.querySelector('[data-state]').dataset.state !== status;
            }
            for (const tab of orders.querySelectorAll('.history-head a')) {
                if ((new URL(tab.href).searchParams.get('status') || '') === status) {
                    tab.setAttribute('aria-current', 'page');
                } else tab.removeAttribute('aria-current');
            }
        } else {
            orders.setAttribute('aria-busy', 'true');
            try {
                const endpoint = new URL(url);
                endpoint.searchParams.set('partial', 'orders');
                const response = await fetch(endpoint, {signal: request.signal, cache: 'no-store'});
                if (response.redirected) {
                    if (!request.signal.aborted) location.assign(response.url);
                    return;
                }
                if (!response.ok) throw new Error();
                const template = document.createElement('template');
                template.innerHTML = await response.text();
                if (request.signal.aborted) return;
                const next = template.content.querySelector('#orders');
                if (!next) throw new Error();
                orders.dataset.count = next.dataset.count;
                orders.replaceChildren(...next.children);
            } catch {
                if (request.signal.aborted) return;
                if (!push) history.replaceState(history.state, '', location.pathname + current + '#orders');
                const warning = document.createElement('p');
                warning.setAttribute('role', 'alert');
                warning.textContent = 'Chưa tải được đơn hàng. Bạn hãy thử lại.';
                orders.querySelector('[role=alert]')?.remove();
                orders.querySelector('header').after(warning);
                return;
            } finally {
                if (!request.signal.aborted) orders.removeAttribute('aria-busy');
            }
        }
        current = url.search;
        if (push) history.pushState(null, '', url);
        if (focus) orders.querySelector('[aria-current]')?.focus({preventScroll:true});
        if (paging) orders.scrollIntoView({block:'start'});
    }

    orders.addEventListener('click', event => {
        const link = event.target.closest('.history-head a, .order-pages a');
        if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show(new URL(link.href), true, !!link.closest('.order-pages'));
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted && orders.querySelector('.order-review')) show(new URL(location.href), false, false, true);
    });
    window.addEventListener('popstate', () => show(new URL(location.href), false));
})();
