<?php
require_once __DIR__ . '/../app/controllers/PermintaanKatalogKegiatan.php';
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/models/Domain.php';
require_once __DIR__ . '/../app/support/auth.php';

requireAccountRole($conn);

handle_activity($conn, $_SERVER['REQUEST_METHOD'], $_GET);
