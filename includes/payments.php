<?php
declare(strict_types=1);

function gateway_ready(): bool {
    $settings = config();
    if ($settings['payment_mode'] !== 'sandbox' || trim($settings['merchant_id']) === '' || trim($settings['merchant_secret']) === '') {
        return false;
    }
    $url = $settings['public_url'];
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $parts = parse_url($url);
    return $parts['scheme'] === 'https'
        && !in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true)
        && !array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts));
}

function gateway_checkout_ready(): bool {
    if (!gateway_ready()) return false;
    $configured = parse_url(config()['public_url']);
    $port = $configured['port'] ?? 443;
    $expected = $configured['host'].($port === 443 ? '' : ':'.$port);
    $requestHost = preg_replace('/:443$/D', '', $_SERVER['HTTP_HOST'] ?? '');
    return strcasecmp($expected, $requestHost) === 0;
}

function local_sample_card_ready(): bool {
    $setting = getenv('VV_STUDIO_LOCAL_SAMPLE_CARD');
    if ($setting !== false && !filter_var($setting, FILTER_VALIDATE_BOOLEAN)) return false;

    return config()['payment_mode'] === 'disabled'
        && getenv('RENDER') === false
        && !isset($_SERVER['HTTP_FORWARDED'])
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR'])
        && !isset($_SERVER['HTTP_X_FORWARDED_HOST'])
        && !isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
        && preg_match('/^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '') === 1;
}

function local_sample_card(): array {
    return [
        'cardholder' => 'Sample Shopper',
        'brand' => 'Visa',
        'number' => '4242424242424242',
        'expiry_month' => 12,
        'expiry_year' => 2030,
        'security_code' => '123',
    ];
}

function sample_card_summary(): array {
    $name = post('sample_card_name');
    $brand = post('sample_card_brand');
    $lastFour = post('sample_card_last_four');
    $expiry = post('sample_card_expiry');
    if (!preg_match('/^[^\p{C}]{1,80}$/uD', $name)
        || !in_array($brand, ['Visa', 'Sample card'], true)
        || !preg_match('/^[0-9]{4}$/D', $lastFour)
        || !preg_match('~^(0[1-9]|1[0-2])/([0-9]{2})$~D', $expiry, $date)) {
        throw new DomainException('Enter valid sample card details before continuing.');
    }
    return [$name, $brand, $lastFour, (int)$date[1], 2000 + (int)$date[2]];
}

function checkout_hash(string $merchant, string $ref, string $amount, string $secret): string {
    return strtoupper(md5($merchant.$ref.$amount.'LKR'.strtoupper(md5($secret))));
}

function notify_hash(string $merchant, string $ref, string $amount, string $currency, string $status, string $secret): string {
    return strtoupper(md5($merchant.$ref.$amount.$currency.$status.strtoupper(md5($secret))));
}

function payhere_checkout_fields(array $order): array {
    $settings = config();
    $base = rtrim($settings['public_url'], '/');
    $amount = number_format((float)$order['total'], 2, '.', '');
    $names = preg_split('/\s+/u', $order['recipient'], 2);

    return [
        'merchant_id' => $settings['merchant_id'],
        'return_url' => $base.'/'.url('order', ['id' => $order['id'], 'payment' => 'return']),
        'cancel_url' => $base.'/'.url('order', ['id' => $order['id'], 'payment' => 'cancel']),
        'notify_url' => $base.'/payhere-notify.php',
        'order_id' => $order['reference'],
        'items' => 'Velvet Vogue order '.$order['reference'],
        'currency' => 'LKR',
        'amount' => $amount,
        'first_name' => $names[0],
        'last_name' => $names[1] ?? $names[0],
        'email' => $order['email'],
        'phone' => $order['phone'],
        'address' => $order['address'],
        'city' => $order['city'],
        'country' => 'Sri Lanka',
        'hash' => checkout_hash($settings['merchant_id'], $order['reference'], $amount, $settings['merchant_secret']),
    ];
}

// The notification handler holds a database transaction and has locked the order row.
function record_payment_result(array $order, string $result, string $paymentId): void {
    $status = $order['payment_status'];
    $id = $order['id'];

    if ($result === 'success') {
        if (in_array($status, ['pending', 'failed', 'cancelled'], true)) {
            $orderStatus = $order['stock_released'] ? 'Review' : 'Placed';
            run("UPDATE orders SET payment_status='paid', status=?, gateway_id=? WHERE id=?", [$orderStatus, $paymentId, $id]);
        } elseif ($status === 'paid' && $order['gateway_id'] && $order['gateway_id'] !== $paymentId) {
            run("UPDATE orders SET status='Review' WHERE id=?", [$id]);
        }
    } elseif (in_array($result, ['failure', 'cancel'], true) && $status === 'pending') {
        release_stock($order);
        run("UPDATE orders SET payment_status=?, status='Cancelled' WHERE id=?",
            [$result === 'cancel' ? 'cancelled' : 'failed', $id]);
    } elseif ($result === 'chargeback' && $status === 'paid' && $order['gateway_id'] === $paymentId) {
        run("UPDATE orders SET payment_status='chargeback', status='Review' WHERE id=?", [$id]);
    }
}
