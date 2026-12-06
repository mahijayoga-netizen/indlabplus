<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$_SESSION = [];
session_regenerate_id(true);
session_destroy();

header('Location: index.html');
exit;
