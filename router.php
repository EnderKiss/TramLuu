<?php
// The development server is rooted at public/. Serve only static assets directly.
$path = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if (preg_match('~^/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(css|js|jpg|jpeg|png|webp|svg|avif|woff2)$~iD', $path)
    && is_file(__DIR__.'/public'.$path)) return false;
require __DIR__.'/public/index.php';
