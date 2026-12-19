<?php
declare(strict_types=1);

define('VV_STUDIO_STATELESS', true);
require __DIR__.'/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    db()->query('SELECT p.id, c.image, v.stock FROM products p
        JOIN product_colors c ON c.product_id = p.id
        JOIN variants v ON v.color_id = c.id LIMIT 1');
} catch (PDOException) {
    http_response_code(503);
    echo '{"status":"unavailable"}';
    exit;
}

$revision = getenv('RENDER_GIT_COMMIT');
echo json_encode([
    'status' => 'ok',
    'revision' => is_string($revision) && preg_match('/^[a-f0-9]{40}$/D', $revision) ? $revision : null,
]);
