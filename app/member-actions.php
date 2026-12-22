<?php
function passwordProblem(string $password, string $confirm): string {
    return match (true) {
        mb_strlen($password)<8 => 'Mật khẩu phải có ít nhất 8 ký tự.',
        strlen($password)>72 => 'Mật khẩu quá dài, vui lòng nhập mật khẩu ngắn hơn.',
        str_contains($password,"\0") => 'Mật khẩu chứa ký tự không hợp lệ.',
        $password !== $confirm => 'Mật khẩu xác nhận không khớp.',
        default => ''
    };
}

function uploadedAvatar(): string {
    $file = $_FILES['avatar'] ?? [];
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($error,[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true) || ($file['size'] ?? 0)>2097152) {
        throw new DomainException('Ảnh quá lớn. Hãy chọn ảnh tối đa 2 MB.');
    }
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Chưa tải được ảnh. Vui lòng chọn lại.');
    }
    $data = file_get_contents($file['tmp_name']);
    $info = $data ? @getimagesizefromstring($data) : false;
    if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)
        || (new finfo(FILEINFO_MIME_TYPE))->buffer($data) !== $info['mime']) {
        throw new DomainException('Hãy chọn ảnh JPG, PNG hoặc WebP hợp lệ.');
    }
    if (!$info[0] || !$info[1] || $info[0]*$info[1]>25000000) {
        throw new DomainException('Hãy chọn ảnh có độ phân giải tối đa 25 megapixel.');
    }
    return $data;
}

function updateMember(array $account,string $action,string $name,string $email,array $delivery,Closure $field): string {
    $id = $account['id'];
    $version = $account['auth_version'];
    if ($action==='avatar' || $action==='remove_avatar') {
        $image = $action==='avatar' ? uploadedAvatar() : null;
        $result = queryDb('UPDATE customers SET avatar=? WHERE id=? AND auth_version=?',[$image,$id,$version]);
        return $image ? 'Đã cập nhật ảnh đại diện.' : 'Đã gỡ ảnh đại diện.';
    }

    $changeEmail = $email !== $account['email'];
    if ($action==='password' || $changeEmail) {
        $current = $field('current_password');
        $hash = one('SELECT password_hash FROM customers WHERE id=? AND auth_version=?',[$id,$version])['password_hash'] ?? '';
        if (strlen($current)>72 || str_contains($current,"\0") || !password_verify($current,$hash)) {
            throw new DomainException('Mật khẩu hiện tại không đúng.');
        }
    }

    if ($action==='profile') {
        if ($name==='' || mb_strlen($name)>120) throw new DomainException('Hãy nhập họ tên tối đa 120 ký tự.');
        if (strlen($email)>190 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Hãy nhập địa chỉ email hợp lệ.');
        }
        if ($delivery['phone'] !== '' && !validDeliveryPhone($delivery['phone'])) {
            throw new DomainException('Hãy nhập số điện thoại hợp lệ, bắt đầu bằng 0 hoặc +84.');
        }
        if (mb_strlen($delivery['address_1'])>170) {
            throw new DomainException('Số nhà và tên đường tối đa 170 ký tự.');
        }
        if ($delivery['city']!=='' && $delivery['city']!==$account['city'] && !isset(deliveryLocations()[$delivery['city']])) {
            throw new DomainException('Hãy chọn tỉnh/thành phố trong danh sách.');
        }
        if ($delivery['ward']!=='' && !validWard($delivery['city'],$delivery['ward'])) {
            throw new DomainException('Hãy chọn phường/xã thuộc tỉnh/thành phố đã chọn.');
        }
        try {
            $result = queryDb('UPDATE customers SET name=?,email=?,phone=?,address_1=?,city=?,ward=?,
                auth_version=auth_version+? WHERE id=? AND auth_version=?',
                [$name,$email,$delivery['phone'],$delivery['address_1'],$delivery['city'],$delivery['ward'],(int)$changeEmail,$id,$version]);
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? null)!==1062) throw $ex;
            throw new DomainException('Email này đã được sử dụng. Hãy chọn email khác.');
        }
        $message = 'Đã cập nhật thông tin cá nhân.';
    } elseif ($action==='password') {
        $password = $field('password');
        $problem = passwordProblem($password,$field('confirm'));
        if ($problem) throw new DomainException($problem);
        if ($password===$current) throw new DomainException('Mật khẩu mới cần khác mật khẩu hiện tại.');
        $result = queryDb('UPDATE customers SET password_hash=?,auth_version=auth_version+1 WHERE id=? AND auth_version=?',
            [password_hash($password,PASSWORD_DEFAULT),$id,$version]);
        $message = 'Đã đổi mật khẩu.';
    } else {
        throw new DomainException('Thao tác không hợp lệ.');
    }
    if ($changeEmail || $action==='password') {
        if ($result->rowCount() !== 1) throw new DomainException('Tài khoản đã thay đổi. Vui lòng tải lại trang.');
        session_regenerate_id(true);
        $_SESSION['customer']['auth_version'] = $version+1;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $message;
}
