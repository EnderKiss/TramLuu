(() => {
    const token = document.querySelector('meta[name=favorites-token]').content;
    const list = document.querySelector('.wishlist');
    const toast = document.createElement('div');
    toast.className = 'fav-toast';
    toast.setAttribute('role','status');
    document.body.append(toast);
    let timer;
    function notify(message, link=false) {
        clearTimeout(timer);
        toast.textContent = message;
        if (link) {
            const a = document.createElement('a');
            a.href = '/favorites';
            a.textContent = 'Xem danh sách →';
            toast.append(a);
        }
        timer = setTimeout(()=>toast.replaceChildren(),3500);
    }
    function render(ids) {
        const active = new Set(ids);
        document.querySelectorAll('[data-fav-count]').forEach(el=>{
            el.textContent = active.size;
            el.hidden = !active.size && !!el.closest('.fav-link');
        });
        document.querySelector('.fav-link').setAttribute('aria-label','Game yêu thích, '+active.size+' game');
        document.querySelectorAll('.fav-heart').forEach(button=>{
            const on = active.has(Number(button.dataset.game));
            button.setAttribute('aria-pressed',String(on));
            button.title = on ? 'Bỏ yêu thích' : 'Thêm vào yêu thích';
            button.setAttribute('aria-label',button.title+' · '+button.dataset.name);
            if (list && !on) button.closest('.game-tile').remove();
        });
        if (list) list.querySelector('.wish-empty').hidden = !!active.size;
    }
    // Apply responses in click order even when several cards are toggled together.
    let queue = Promise.resolve();
    document.addEventListener('click',event=>{
        const button = event.target.closest('.fav-heart');
        if (!button || button.disabled) return;
        const save = button.getAttribute('aria-pressed')!=='true';
        button.disabled = true;
        queue = queue.then(async()=>{
            const body = new URLSearchParams({csrf:token,game_id:button.dataset.game,save:save?'1':'0'});
            const response = await fetch('/favorites',{method:'POST',body,redirect:'error'});
            if (response.status===403) return notify('Phiên đã thay đổi. Hãy tải lại trang.');
            const ids = await response.json();
            if (response.status===401) return location.assign(ids.login);
            if (!response.ok) return notify(ids.error || 'Chưa lưu được. Vui lòng thử lại.');
            render(ids);
            notify((save?'Đã lưu ':'Đã bỏ yêu thích ')+button.dataset.name,save);
        }).catch(()=>notify('Chưa cập nhật được danh sách. Vui lòng thử lại.'))
          .finally(()=>button.disabled=false);
    });
    window.addEventListener('pageshow',async event=>{
        if (!event.persisted) return;
        try {
            await queue;
            const response = await fetch('/favorites?sync=1',{cache:'no-store'});
            const ids = await response.json();
            if (response.status===401 && list) return location.replace('/login?next=favorites');
            if (list && ids.some(id=>!list.querySelector('[data-game="'+id+'"]'))) location.reload();
            else render(ids);
        } catch { notify('Hãy tải lại trang để cập nhật game yêu thích.'); }
    });
})();
