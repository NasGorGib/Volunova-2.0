<?php
// Server pengembangan PHP dapat mengarahkan jalur turunan yang tidak dikenal melalui berkas indeks ini.
if (!empty($_SERVER['PATH_INFO']) && $_SERVER['PATH_INFO'] !== '/') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Halaman tidak ditemukan.';
    exit;
}
header('Location: volunova-landing.html', true, 302);
exit;
