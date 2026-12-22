(() => {
    const root = document.getElementById('sales-report');
    if (!root) return;
    const money = n => n.toLocaleString('vi-VN')+' ₫';
    function chart(mode) {
        const buttons = [...root.querySelectorAll('.bars button')];
        if (!buttons.length) return;
        const points = buttons.map(b=>JSON.parse(b.dataset.point));
        const metric = root.querySelector('[data-metric]');
        const readout = root.querySelector('.sales-readout');
        const axis = root.querySelector('.axis');
        metric.hidden = false;
        metric.value = mode;
        function select(index) {
            buttons.forEach((b,i) => {
                b.setAttribute('aria-pressed',i===index);
                b.tabIndex = i===index ? 0 : -1;
            });
            const p = points[index];
            const amount = document.createElement('strong');
            amount.textContent = money(p.revenue);
            readout.replaceChildren(p.label+' · ',amount,' · '+p.orders+' đơn · '+p.units+' đĩa');
        }
        function draw() {
            const key = metric.value;
            root.querySelector('.plot').dataset.mode = key;
            const values = points.map(p=>p[key]);
            const peak = Math.max(...values);
            const unit = 10 ** Math.max(0,Math.floor(Math.log10(peak/4))-1);
            const step = Math.ceil(peak/4/unit)*unit;
            const scale = step>=1e9 ? 1e9 : step>=1e6 ? 1e6 : step>=1e3 ? 1e3 : 1;
            const suffix = {1:'',1000:'k',1000000:' tr',1000000000:' tỷ'}[scale];
            axis.replaceChildren();
            for (let i=4;i>=0;i--) {
                const tick = document.createElement('span');
                tick.textContent = i ? (i*step/scale).toLocaleString('vi-VN')+suffix : '0';
                axis.append(tick);
            }
            buttons.forEach((b,i)=>b.querySelector('i').style.height=100*values[i]/(4*step)+'%');
            select(values.indexOf(peak));
        }
        buttons.forEach((b,i)=>{
            b.onpointerenter = e=>{if(e.pointerType==='mouse' && !b.parentElement.contains(document.activeElement)) select(i)};
            b.onfocus = b.onclick = ()=>select(i);
            b.onkeydown = e=>{
                const next = {ArrowRight:i+1,ArrowLeft:i-1,Home:0,End:buttons.length-1}[e.key];
                if (next===undefined) return;
                e.preventDefault();
                buttons[Math.max(0,Math.min(next,buttons.length-1))].focus();
            };
        });
        metric.onchange = draw;
        draw();
    }
    chart('revenue');
    let request;
    async function load(url,push) {
        request?.abort();
        const ctrl = request = new AbortController();
        root.setAttribute('aria-busy','true');
        try {
            const resp = await fetch(url,{signal:ctrl.signal,cache:'no-store'});
            if (resp.redirected) return location.assign(resp.url);
            if (!resp.ok) throw new Error();
            const page = new DOMParser().parseFromString(await resp.text(),'text/html');
            const next = page.getElementById('sales-report');
            if (!next) throw new Error();
            if (ctrl.signal.aborted) return;
            const mode = root.querySelector('[data-metric]').value;
            root.replaceChildren(...next.children);
            if (push) history.pushState(null,'',url);
            chart(mode);
        } catch {
            if (!ctrl.signal.aborted) location.assign(url);
        } finally {
            if (!ctrl.signal.aborted) root.removeAttribute('aria-busy');
        }
    }
    root.addEventListener('submit',e=>{
        e.preventDefault();
        load('/admin/sales?'+new URLSearchParams(new FormData(e.target)),true);
    });
    root.addEventListener('click',e=>{
        const a = e.target.closest('.sales-switch a,.sales-table a');
        if (!a || e.ctrlKey || e.metaKey || e.altKey || e.shiftKey || e.button) return;
        e.preventDefault();
        load(a.href,true);
    });
    window.addEventListener('popstate',()=>load(location.href,false));
})();
