<?php
// Địa Chỉ Việt, CC BY 4.0. Local subset grouped by province, sorted by name.
function deliveryLocations(): array {
    static $cities;
    return $cities ??= json_decode(file_get_contents(__DIR__.'/../database/locations.json'),true,512,JSON_THROW_ON_ERROR)['cities'];
}

function validWard(string $city,string $ward): bool {
    return in_array($ward,deliveryLocations()[$city] ?? [],true);
}

// Only split legacy free text when the final component matches a known ward exactly.
function savedDelivery(array $member): array {
    $city = $member['city'] ?? '';
    $address = $member['address_1'] ?? '';
    $ward = $member['ward'] ?? '';
    if ($city !== '' && $ward === '') {
        $normalize = static fn($name) => preg_replace('/^(tỉnh|thành phố|tp\.?)\s+/u','',mb_strtolower(trim($name)));
        foreach (deliveryLocations() as $candidate=>$wards) {
            if ($normalize($city) !== $normalize($candidate)) continue;
            $city = $candidate;
            $pos = strrpos($address,',');
            if ($pos !== false) {
                $last = mb_strtolower(trim(substr($address,$pos+1)));
                foreach ($wards as $name) {
                    if ($last === mb_strtolower($name)) {
                        $ward = $name;
                        $address = trim(substr($address,0,$pos));
                        break;
                    }
                }
            }
            break;
        }
    }
    return ['address_1'=>$address,'city'=>$city,'ward'=>$ward,'phone'=>$member['phone'] ?? ''];
}

function deliveryFields(array $values,bool $checkout=false): void {
    $cities = deliveryLocations();
    $city = $values['city'] ?? '';
    $ward = $values['ward'] ?? '';
    $prefix = $checkout ? 'billing_' : '';
    $mark = $checkout ? ' *' : '';
    $required = $checkout ? 'required' : '';
    ?>
    <div class="delivery-location">
        <label>Tỉnh / Thành phố<?= $mark ?>
            <select name="<?= $prefix ?>city" <?= $required ?> autocomplete="address-level1">
                <option value="">Chọn tỉnh/thành phố</option>
                <?php if (!$checkout && $city!=='' && !isset($cities[$city])): ?>
                <option selected value="<?= e($city) ?>"><?= e($city) ?> (đã lưu)</option>
                <?php endif ?>
                <?php foreach (array_keys($cities) as $name): ?>
                <option <?= $city===$name?'selected':'' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Phường / Xã / Đặc khu<?= $mark ?>
            <select name="<?= $prefix ?>ward" <?= $required ?> autocomplete="address-level2" <?= isset($cities[$city])?'':'disabled' ?>>
                <option value=""><?= isset($cities[$city])?'Chọn phường/xã':'Chọn tỉnh/thành trước' ?></option>
                <?php foreach ($cities[$city] ?? [] as $name): ?>
                <option <?= $ward===$name?'selected':'' ?>><?= e($name) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Số nhà, tên đường<?= $mark ?>
            <input name="<?= $prefix ?>address_1" autocomplete="address-line1" maxlength="170" <?= $required ?> value="<?= e($values['address_1'] ?? '') ?>">
        </label>
        <?php if ($city!=='' && !isset($cities[$city])): ?>
            <small>Địa chỉ cũ ghi “<?= e($city) ?>”. Hãy chọn lại tỉnh/thành và phường/xã hiện nay.</small>
        <?php endif ?>
    </div>
    <script>
    (() => {
        const cities = <?= json_encode($cities,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_THROW_ON_ERROR) ?>;
        const [city,ward] = document.currentScript.previousElementSibling.querySelectorAll('select');
        let previous = city.value;
        function updateWards() {
            if (previous === city.value) return;
            previous = city.value;
            const names = cities[previous] || [];
            ward.disabled = !names.length;
            ward.replaceChildren(new Option(names.length ? 'Chọn phường/xã' : 'Chọn tỉnh/thành trước',''),
                ...names.map(name => new Option(name,name)));
            ward.value = '';
            ward.dispatchEvent(new Event('change', {bubbles:true}));
        }
        city.addEventListener('change',updateWards);
        city.addEventListener('input',updateWards);
        window.addEventListener('pageshow',updateWards);
    })();
    </script>
    <script defer src="/location-search.js?v=<?= filemtime(__DIR__.'/../public/location-search.js') ?>"></script>
    <?php
}
