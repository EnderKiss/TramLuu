(() => {
    const canvas = document.querySelector('.qr-payment canvas');
    if (!canvas || typeof qrcode !== 'function') return;
    const qr = qrcode(0, 'M');
    qr.addData(canvas.dataset.payload);
    qr.make();
    const size = qr.getModuleCount();
    const scale = 8;
    canvas.width = canvas.height = (size + 8) * scale;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#10221a';
    for (let y=0; y<size; y++) {
        for (let x=0; x<size; x++) {
            if (qr.isDark(y,x)) ctx.fillRect((x+4)*scale,(y+4)*scale,scale,scale);
        }
    }
    canvas.hidden = false;
})();
