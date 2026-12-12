<?php
define('APP_NAME', 'MyDreamHouse');
define('BASE_URL', '/mydreamhouse');
define('DB_HOST', 'localhost');
define('DB_NAME', 'mydreamhouse');
define('DB_USER', 'root');
define('DB_PASS', '');
$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$privateStorageRoot = $documentRoot ? dirname($documentRoot) : dirname(__DIR__, 2);
define('UPLOAD_DIR', $privateStorageRoot . DIRECTORY_SEPARATOR . 'mydreamhouse-private-uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);
