<?php
// PHP's development server can route unknown child paths through this index.
if (!empty($_SERVER['PATH_INFO']) && $_SERVER['PATH_INFO'] !== '/') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Halaman tidak ditemukan.';
    exit;
}
header('Location: volunova-landing.html', true, 302);
exit;
