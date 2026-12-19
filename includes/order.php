<?php
$order = one('SELECT * FROM orders WHERE id=? AND user_id=?', [(int)query('id'), $u['id']]);
if (!$order) {
    http_response_code(404);
    echo '<section class="empty"><h1>Order not found</h1></section>';
    return;
}

$status = $order['payment_status'];
$method = $order['payment_method'];
$pending = $status === 'pending' && $method !== 'cod';
$sandbox = $method === 'payhere';
$sampleDetails = $status === 'demo' && local_sample_card_ready()
    ? one('SELECT cardholder, brand, last_four, expiry_month, expiry_year FROM order_sample_cards WHERE order_id=?', [$order['id']])
    : null;
$title = match (true) {
    $order['status'] === 'Review' => 'Order under review',
    $status === 'failed' => 'Payment declined',
    $order['status'] === 'Cancelled' => 'Order cancelled',
    $pending && $sandbox => 'Payment confirmation pending',
    $pending => 'Complete your payment',
    $status === 'demo' || ($status === 'paid' && $sandbox) => 'Test payment confirmed',
    default => 'Order recorded',
};
$paymentLabel = match ($status) {
    'demo' => 'Test payment completed',
    'paid' => $sandbox ? 'Sandbox payment verified' : 'Paid',
    'pending' => $method === 'cod' ? 'Payment due on delivery' : 'Payment pending',
    'failed' => 'Payment failed',
    'cancelled' => 'Payment cancelled',
    'chargeback' => 'Payment charged back',
};
?>
<section class="confirmation panel">
    <h1><?=e($title)?></h1>
    <p class="muted"><?=e($order['reference'])?> · <?=e($paymentLabel)?></p>
    <p><?=money($order['total'])?> · <?=e($order['status'])?></p>

    <?php if ($status === 'demo' || ($status === 'paid' && $sandbox)): ?>
        <p>No money was collected.<?php if ($order['status'] === 'Review'): ?> Customer care needs to review this order.<?php endif; ?></p>
    <?php elseif ($order['stock_released'] && in_array($status, ['failed', 'cancelled'], true)): ?>
        <p>The reserved items have been released.</p>
    <?php endif; ?>

    <?php if ($sampleDetails): ?>
        <p class="small muted">
            <?=e($sampleDetails['cardholder'])?> · <?=e($sampleDetails['brand'].' ending in '.$sampleDetails['last_four'])?>
            · Expires <?=e(sprintf('%02d/%04d', $sampleDetails['expiry_month'], $sampleDetails['expiry_year']))?>
        </p>
    <?php endif; ?>

    <?php if ($pending && $sandbox): ?>
        <p data-payment-status-url="<?=e(url('payment-status', ['id' => $order['id']]))?>">
            <?=query('payment') === 'cancel' ? 'You left PayHere before a payment confirmation arrived. ' : ''?>Waiting for PayHere’s payment notification. Your order will update once it arrives.
        </p>
        <a class="button secondary" href="<?=e(url('order', ['id' => $order['id']]))?>">Check payment status</a>
    <?php elseif ($pending): ?>
        <p>Cancel this order and start a new checkout to pay by card.</p>
    <?php endif; ?>

    <?php if ($status === 'pending' && in_array($order['status'], ['Placed', 'Awaiting payment'], true)): ?>
        <form method="post">
            <?=action('cancel', 'order', ['product_id' => $order['id']])?>
            <button class="text-link" type="submit">Cancel order</button>
        </form>
    <?php endif; ?>
    <div class="inline-form">
        <a class="button secondary" href="<?=url('account')?>">View account</a>
        <a class="button" href="<?=url('shop')?>">Continue shopping</a>
    </div>
</section>
