<?php
$memberTools = [
    'profile'=>['Sửa hồ sơ','M4 16 16 4l4 4L8 20H4zM13 7l4 4M12 20h8','Lưu thay đổi'],
    'password'=>['Đổi mật khẩu','M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3M12 14v3','Đổi mật khẩu'],
    'avatar'=>['Ảnh đại diện','M3 7h4l2-3h6l2 3h4v13H3zM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0','Lưu ảnh'],
];
?>
<div class="member-tools">
<?php foreach ($memberTools as $tool=>[$heading,$icon,$submit]): ?>
    <dialog id="ms-<?= $tool ?>" aria-labelledby="ms-title-<?= $tool ?>">
        <button class="ms-close" type="button" aria-label="Đóng">×</button>
        <h2 id="ms-title-<?= $tool ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icon ?>"/></svg><?= $heading ?></h2>
        <?php if ($settingsError !== '' && ($action === 'remove_avatar' ? 'avatar' : $action) === $tool): ?>
            <p role="alert"><?= e($settingsError) ?></p>
        <?php endif ?>
        <form method="post" action="/my-account" <?= $tool === 'avatar' ? 'enctype="multipart/form-data"' : '' ?>>
            <?= csrf() ?><input type="hidden" name="action" value="<?= $tool ?>">
            <?php if ($tool === 'profile'): ?>
                <label>Họ và tên<input name="name" autocomplete="name" required maxlength="120" value="<?= e($editName) ?>"></label>
                <label>Email<input name="email" type="email" required autocomplete="email" maxlength="190" value="<?= e($editEmail) ?>" data-original="<?= e($account['email']) ?>"></label>
                <label id="email-password">Mật khẩu hiện tại <small>Chỉ bắt buộc khi đổi email.</small>
                    <input name="current_password" type="password" autocomplete="current-password">
                </label>
                <fieldset class="delivery-defaults">
                    <legend>Thông tin giao hàng</legend>
                    <small>Các mục đã lưu sẽ tự điền khi thanh toán. Bạn có thể để trống.</small>
                    <label>Số điện thoại<input type="tel" name="phone" autocomplete="tel" maxlength="20" value="<?= e($delivery['phone']) ?>"></label>
                    <?php deliveryFields($delivery); ?>
                </fieldset>
            <?php elseif ($tool === 'password'): ?>
                <label>Mật khẩu hiện tại<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label>Mật khẩu mới <small>Ít nhất 8 ký tự.</small>
                    <input type="password" name="password" autocomplete="new-password" minlength="8" required>
                </label>
                <label>Nhập lại mật khẩu mới<input type="password" name="confirm" autocomplete="new-password" minlength="8" required></label>
            <?php else: ?>
                <img alt="Xem trước ảnh đại diện" <?= $avatarSrc !== '' ? 'src="'.e($avatarSrc).'"' : 'hidden' ?>>
                <label>Chọn ảnh <small>JPEG, PNG hoặc WebP, tối đa 2 MB.</small>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                </label>
            <?php endif ?>
            <button class="ms-save"><?= $submit ?></button>
        </form>
        <?php if ($tool === 'avatar' && $avatarSrc !== ''): ?>
            <form method="post" action="/my-account">
                <?= csrf() ?><input type="hidden" name="action" value="remove_avatar">
                <button class="ms-remove">Xóa ảnh đại diện</button>
            </form>
        <?php endif ?>
    </dialog>
<?php endforeach ?>
</div>
<script>
(() => {
    const tools = document.currentScript.previousElementSibling;
    const email = tools.querySelector('[name=email]');
    const syncPassword = () => {
        const changed = email.value.trim().toLowerCase() !== email.dataset.original.toLowerCase();
        email.form.elements.current_password.required = changed;
        tools.querySelector('#email-password').hidden = !changed;
    };
    email.addEventListener('input', syncPassword);
    email.addEventListener('change', syncPassword);
    syncPassword();

    const file = tools.querySelector('[name=avatar]');
    const preview = file.form.querySelector('img');
    const original = preview.getAttribute('src');
    let url;
    function refreshPreview() {
        if (url) URL.revokeObjectURL(url);
        const image = file.files[0];
        const error = !image ? '' : image.size > 2 * 1024 * 1024 ? 'Ảnh vượt quá 2 MB.'
            : !['image/jpeg','image/png','image/webp'].includes(image.type) ? 'Hãy chọn ảnh JPEG, PNG hoặc WebP.' : '';
        file.setCustomValidity(error);
        url = image && !error ? URL.createObjectURL(image) : null;
        preview.hidden = !url && !original;
        if (preview.hidden) preview.removeAttribute('src');
        else preview.src = url || original;
        if (error) file.reportValidity();
    }
    file.addEventListener('change', refreshPreview);
    tools.querySelectorAll('dialog').forEach(dialog => {
        tools.closest('.member').querySelectorAll('button[aria-controls="'+dialog.id+'"]').forEach(button => {
            button.onclick = () => {
                dialog.showModal();
                if (button.hasAttribute('data-delivery')) dialog.querySelector('[name=phone]').focus();
            };
        });
        dialog.querySelector('.ms-close').onclick = () => dialog.close();
        dialog.onclose = () => {
            dialog.querySelector('[role=alert]')?.remove();
            dialog.querySelectorAll('input[type=password]').forEach(input => input.value = '');
            if (dialog.contains(file)) {
                file.value = '';
                refreshPreview();
            }
        };
        if (dialog.querySelector('[role=alert]')) dialog.showModal();
    });
    const pageUrl = new URL(location.href);
    const edit = pageUrl.searchParams.get('edit');
    if (['profile','password','avatar'].includes(edit) && !tools.querySelector('dialog[open]')) {
        tools.querySelector('#ms-'+edit).showModal();
        pageUrl.searchParams.delete('edit');
        history.replaceState(history.state,'',pageUrl);
    }
})();
</script>
