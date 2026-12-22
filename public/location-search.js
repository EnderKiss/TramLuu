(() => {
    const normalize = value => value.toLowerCase().normalize('NFD')
        .replace(/\p{M}/gu, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();

    function enhance(select) {
        const label = select.parentElement;
        const box = document.createElement('div');
        box.className = 'location-search';
        label.before(box);
        const input = document.createElement('input');
        input.type = 'text';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.enterKeyHint = 'search';
        input.required = select.required;
        input.setAttribute('role','combobox');
        input.setAttribute('aria-autocomplete','list');
        const menu = document.createElement('div');
        menu.id = select.name+'-results';
        menu.className = 'location-results';
        menu.setAttribute('role','listbox');
        menu.setAttribute('aria-label',label.textContent.split('\n')[0].trim());
        input.setAttribute('aria-controls',menu.id);
        select.replaceWith(input);
        select.required = false;
        select.hidden = true;
        box.append(label,menu,select);
        const hint = select.name.endsWith('city') ? 'Tìm tỉnh/thành phố' : 'Tìm phường/xã';
        let items = [], active = -1, editing = false;

        function close() {
            menu.hidden = true;
            input.setAttribute('aria-expanded','false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        }
        function sync() {
            close();
            editing = false;
            input.value = select.value;
            input.disabled = select.disabled;
            input.placeholder = select.disabled ? select.options[0].text : hint;
            input.setCustomValidity('');
        }
        function highlight(index) {
            if (!items.length) return;
            menu.children[active]?.classList.remove('is-active');
            active = (index + items.length) % items.length;
            const row = menu.children[active];
            row.classList.add('is-active');
            input.setAttribute('aria-activedescendant',row.id);
            if (row.offsetTop < menu.scrollTop) menu.scrollTop = row.offsetTop;
            else if (row.offsetTop + row.offsetHeight > menu.scrollTop + menu.clientHeight)
                menu.scrollTop = row.offsetTop + row.offsetHeight - menu.clientHeight;
        }
        function position() {
            if (menu.hidden) return;
            const rect = input.getBoundingClientRect();
            const dialog = box.closest('dialog')?.getBoundingClientRect();
            const viewport = window.visualViewport;
            const top = viewport?.offsetTop || 0;
            const above = rect.top - Math.max(top,dialog?.top ?? 0);
            const below = Math.min(top+(viewport?.height || innerHeight),dialog?.bottom ?? Infinity) - rect.bottom;
            const up = below < 220 && above > below;
            menu.classList.toggle('above',up);
            menu.style.maxHeight = Math.max(88,Math.min(246,(up ? above : below)-12))+'px';
            menu.style.setProperty('--input-height',input.offsetHeight+'px');
        }
        function show() {
            const term = editing ? normalize(input.value) : '';
            items = Array.from(select.options).filter(o => o.value && normalize(o.text).includes(term));
            const first = items[0];
            if (!input.required && select.value && !term) items.unshift(new Option('Bỏ lựa chọn',''));
            menu.replaceChildren();
            active = -1;
            input.removeAttribute('aria-activedescendant');
            items.forEach((option,index) => {
                const row = document.createElement('div');
                row.id = menu.id+'-'+index;
                row.dataset.index = index;
                row.textContent = option.text;
                row.setAttribute('role','option');
                row.setAttribute('aria-selected',String(select.value===option.value));
                menu.append(row);
            });
            if (!items.length) {
                const empty = document.createElement('div');
                empty.setAttribute('role','status');
                empty.textContent = 'Không tìm thấy kết quả';
                menu.append(empty);
            }
            menu.hidden = false;
            input.setAttribute('aria-expanded','true');
            position();
            menu.scrollTop = 0;
            if (first) highlight(items.indexOf(!editing && select.value ? select.selectedOptions[0] : first));
        }
        function choose(index) {
            if (!items[index]) return;
            select.value = items[index].value;
            select.dispatchEvent(new Event('change',{bubbles:true}));
            input.blur();
        }
        input.addEventListener('focus',() => { input.select(); show(); });
        input.addEventListener('click',() => {
            if (!editing) input.select();
            if (menu.hidden) show();
        });
        input.addEventListener('input',() => {
            editing = true;
            input.setCustomValidity('Vui lòng chọn một mục trong danh sách.');
            show();
        });
        input.addEventListener('blur',() => {
            close();
            if (!editing) return;
            const exact = items.filter(o => o.value && normalize(o.value)===normalize(input.value));
            if (exact.length===1 || !input.value.trim()) {
                select.value = exact[0]?.value || '';
                select.dispatchEvent(new Event('change',{bubbles:true}));
            }
        });
        input.addEventListener('keydown',event => {
            if (event.isComposing) return;
            if (event.key==='Escape' && !menu.hidden) {
                event.preventDefault();
                event.stopPropagation();
                sync();
            } else if (['ArrowDown','ArrowUp'].includes(event.key)) {
                event.preventDefault();
                if (menu.hidden) show();
                else highlight(active+(event.key==='ArrowDown'?1:-1));
            } else if (event.key==='Enter' && !menu.hidden) {
                event.preventDefault();
                choose(active);
            }
        });
        menu.addEventListener('mousedown',event => event.preventDefault());
        menu.addEventListener('click',event => choose(Number(event.target.dataset.index)));
        select.addEventListener('change',sync);
        window.addEventListener('pageshow',sync);
        window.addEventListener('resize',position);
        window.visualViewport?.addEventListener('resize',position);
        box.closest('dialog')?.addEventListener('close',sync);
        sync();
    }
    document.querySelectorAll('.delivery-location > label > select').forEach(enhance);
})();
