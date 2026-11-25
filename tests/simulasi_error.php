<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli-server') {
    http_response_code(403);
    exit('Script simulasi hanya untuk PHP built-in server.');
}

$_ENV['DB_PASS'] = 'password_salah';
$_SERVER['DB_PASS'] = 'password_salah';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (str_starts_with($path, '/API/')) {
    return false;
}

if ($path === '/simulasi') {
    require_once dirname(__DIR__) . '/config/database.php';
    $total = db()->query('SELECT COUNT(*) FROM alat')->fetchColumn();
    header('Content-Type: text/plain; charset=utf-8');
    echo "Jumlah alat: {$total}\n";
    exit();
}

http_response_code(404);
echo "Buka /simulasi atau /API/alat.php\n";
