<?php
$id = (int)query('id');
$order = one('SELECT * FROM orders WHERE id=? AND user_id=? AND payment_method=?', [$id, $u['id'], 'payhere']);
if (!$order) {
    http_response_code(404);
    echo '<section class="empty"><h1>Card payment not found</h1></section>';
    return;
}
if (empty($_SESSION['payhere_handoff'][$id]) || !gateway_checkout_ready() || $order['payment_status'] !== 'pending') {
    go('order', ['id' => $id]);
}

unset($_SESSION['payhere_handoff'][$id]);
// PayHere checks the registered origin. Send the origin without the order URL or query.
header('Referrer-Policy: strict-origin');
?>
<section class="panel confirmation">
    <h1>Continue to PayHere</h1>
    <p class="muted"><?=e($order['reference'])?> · <?=money($order['total'])?></p>
    <p>PayHere will open its hosted checkout so you can enter your test card details.</p>
    <form method="post" action="https://sandbox.payhere.lk/pay/checkout" data-payhere-handoff>
        <?php foreach (payhere_checkout_fields($order) as $field => $value) echo h($field, $value); ?>
        <button class="button" type="submit">Continue to PayHere</button>
    </form>
    <a class="text-link" href="<?=e(url('order', ['id' => $id]))?>">View order status</a>
</section>
