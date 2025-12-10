<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

logout();
setFlash('success', 'You have been signed out.');
header('Location: /backend/dashboard/login.php');
exit;

