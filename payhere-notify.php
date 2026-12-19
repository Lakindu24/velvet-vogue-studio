<?php
declare(strict_types=1);

define('VV_STUDIO_STATELESS', true);
require __DIR__.'/includes/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (!gateway_ready()) {
    http_response_code(503);
    exit('Sandbox unavailable');
}

$settings = config();
$merchant = post('merchant_id');
$reference = post('order_id');
$amount = post('payhere_amount');
$currency = post('payhere_currency');
$code = post('status_code');
$signature = strtoupper(post('md5sig'));
$paymentId = post('payment_id');
$outcomes = ['2' => 'success', '0' => 'pending', '-1' => 'cancel', '-2' => 'failure', '-3' => 'chargeback'];

if (!hash_equals($settings['merchant_id'], $merchant)
    || !preg_match('/^VV-[A-F0-9]{16}$/D', $reference)
    || $currency !== 'LKR'
    || !preg_match('/^\d{1,10}\.\d{2}$/D', $amount)
    || !isset($outcomes[$code])
    || (in_array($code, ['2', '-3'], true) && ($paymentId === '' || strlen($paymentId) > 120))
    || !hash_equals(notify_hash($merchant, $reference, $amount, $currency, $code, $settings['merchant_secret']), $signature)) {
    http_response_code(400);
    exit('Invalid notification');
}

try {
    $pdo = db();
    $pdo->beginTransaction();
    $order = one('SELECT * FROM orders WHERE reference=? FOR UPDATE', [$reference]);
    if (!$order || $order['payment_method'] !== 'payhere' || cents($order['total']) !== cents($amount)) {
        $pdo->rollBack();
        http_response_code(400);
        exit('Order mismatch');
    }
    record_payment_result($order, $outcomes[$code], $paymentId);
    $pdo->commit();
    echo 'OK';
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('PayHere sandbox notification failed: '.$error->getMessage());
    http_response_code(500);
}
