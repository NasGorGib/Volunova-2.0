<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/controllers/ActivityController.php';
require_once __DIR__ . '/../app/support/auth.php';

requireAccountRole($conn);

(new ActivityController(new Activity($conn)))->handle($_SERVER['REQUEST_METHOD'], $_GET);
