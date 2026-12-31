<?php
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
(new Akun($conn))->registrasi(input());
