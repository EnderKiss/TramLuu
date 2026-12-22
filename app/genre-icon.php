<?php
function genreIcon(string $slug): string
{
    $path = match ($slug) {
        'hanh-dong-phieu-luu' => 'M8 13 18 3h3v3L11 16M5 10l9 9M8 16l-5 5m-1-3 4 4',
        'nhap-vai' => 'M12 2c3 2 6 3 9 3v6q0 6-9 11-9-5-9-11V5q5 0 9-3Zm0 5 3 4-3 5-3-5Z',
        'kinh-di' => 'M4 21V10a8 8 0 0 1 16 0v11l-4-3-4 3-4-3Zm5-12v3m6-3v3',
        'di-canh' => 'M2 19h6v3H2zM16 12h6v3h-6zM5 15q1-10 10-10m-3-3 3 3-3 3',
        'roguelike' => 'M6 3h12q3 0 3 3v12q0 3-3 3H6q-3 0-3-3V6q0-3 3-3ZM7.5 7.5h.2m8.6 0h.2M12 12h.2m-4.7 4.5h.2m8.6 0h.2',
        'doi-khang' => 'M6 16c-3-2-4-5-4-8a6 6 0 0 1 6-6h5a5 5 0 0 1 5 5v3m-6 2 5-3c4-2 6 3 3 5l-3 2M6 16h11v6H6zM9 19h2',
        'ban-sung' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM12 1v6m0 10v6M1 12h6m10 0h6M12 12h.1',
        'kham-pha-va-sinh-ton' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0Zm-5-5-3 7-7 3 3-7Zm-7 3 4 4',
        'mo-phong' => 'M3 6h4m4 0h10M3 12h10m4 0h4M3 18h5m4 0h9M7 4h4v4H7zm6 6h4v4h-4zm-5 6h4v4H8z',
        'the-thao' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM2 12h20M12 2v20M5 5q7 7 0 14M19 5q-7 7 0 14',
        'phieu-luu-ke-chuyen' => 'M12 6Q8 3 2 4v15q6-1 10 2 4-3 10-2V4q-6-1-10 2v15M5 9l4 1m6 0 4-1',
        default => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    };

    return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" class="genre-icon" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . $path . '"/></svg>';
}
