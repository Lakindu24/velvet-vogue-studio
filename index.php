<?php
require __DIR__.'/includes/bootstrap.php';
// A CLI-only fixture renderer exists separately; the web application always uses MySQL.
try{require __DIR__.'/includes/actions.php';$u=user();$page=query('page')?:'home';$allowed=['home','shop','product','cart','login','register','account','checkout','order','test-payment','card-payment','payment-status','support','admin','admin-edit'];if(!in_array($page,$allowed,true)){http_response_code(404);$page='home';}if(in_array($page,['account','checkout','order','test-payment','card-payment'],true)&&!$u){flash('Sign in to continue.');go('login');}if(str_starts_with($page,'admin')&&(!$u||$u['role']!=='admin')){http_response_code(403);$page='login';}if($page==='checkout'&&(!$u||$u['role']!=='customer'))go('admin');if($page==='checkout'&&!rows())go('cart');
if ($page === 'test-payment') go('order', ['id' => (int)query('id')]);
if ($page === 'payment-status') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $payment = $u ? one('SELECT payment_status FROM orders WHERE id=? AND user_id=?', [(int)query('id'), $u['id']]) : null;
    if (!$payment) http_response_code($u ? 404 : 401);
    echo json_encode($payment ?? ['error' => 'Order unavailable']);
    exit;
}

$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);$bag=array_sum($_SESSION['cart']??[]);
function card(array $product, string $colour = '', bool $showColours = false): void {
    $colours = get_colors($product['id']);
    if (!$colours) return;
    $selected = $colours[0];
    foreach ($colours as $option) {
        if (strcasecmp($option['name'], $colour) === 0) {
            $selected = $option;
            break;
        }
    }
    $params = ['id' => $product['id']];
    if ($colour !== '' || $showColours) $params['color_id'] = $selected['id'];
    ?>
    <article class="product-card<?=$showColours ? ' shop-card' : ''?>">
        <a class="product-card-link" href="<?=e(url('product', $params))?>">
            <div class="card-image"><?=image_tag(['name'=>$product['name'].' / '.$selected['name']]+$selected)?></div>
            <h3><?=e($product['name'])?></h3>
        </a>
        <div class="product-card-meta">
            <p class="muted"><?=e($product['category'].' / '.$product['gender'])?></p>
            <strong><?=money($product['price'])?></strong>
        </div>
        <?php if ($showColours): ?>
            <div class="shop-card-colours" role="group" aria-label="<?=e('Colours for '.$product['name'])?>">
                <?php foreach ($colours as $option): $photo = product_photo($option); ?>
                    <a href="<?=e(url('product', ['id' => $product['id'], 'color_id' => $option['id']]))?>"
                       data-card-colour="<?=e($option['name'])?>" data-image="<?=e($photo['image'])?>" data-fallback="<?=e($photo['fallback'])?>"
                       aria-label="<?=e($option['name'])?>" title="<?=e($option['name'])?>" <?=$option['id'] === $selected['id'] ? 'aria-current="true"' : ''?>>
                        <span style="--card-colour:<?=e($option['hex'])?>"></span>
                    </a>
                <?php endforeach; ?>
                <span class="shop-card-colour-name" aria-live="polite"><?=e($selected['name'])?></span>
            </div>
        <?php endif; ?>
    </article>
    <?php
}
function heading(string $k,string $title,string $sub=''):void{?><div class="page-heading"><div class="eyebrow"><?=e($k)?></div><h1><?=e($title)?></h1><?php if($sub):?><p class="muted"><?=e($sub)?></p><?php endif?></div><?php }
function summary(array $r):void{$sub=subtotal($r);$ship=shipping($sub);?><div class="summary-lines"><div><span>Subtotal</span><span><?=money($sub/100)?></span></div><div><span>Delivery</span><span><?=$ship?money($ship/100):'Free'?></span></div><div class="total"><strong>Total</strong><strong><?=money(($sub+$ship)/100)?></strong></div></div><p class="small muted">Islandwide delivery · free delivery over LKR 15,000.</p><?php }
function select_options(array $options,string $selected=''):void{foreach($options as $v):?><option value="<?=e($v)?>" <?=$selected===$v?'selected':''?>><?=e($v)?></option><?php endforeach;}
ob_start();require __DIR__.'/includes/views.php';$content=ob_get_clean();
}catch(Throwable $ex){while(ob_get_level())ob_end_clean();error_log((string)$ex);http_response_code(503);$content='<section class="panel"><h1>Store temporarily unavailable.</h1><p>Start MySQL, import database/schema.sql and check includes/config.php. See README.md for installation instructions.</p></section>';$page='home';$u=null;$bag=0;$flash=null;}
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="Velvet Vogue clothing studio - considered casualwear, formalwear and accessories.">
    <title><?=e(ucwords(str_replace('-', ' ', $page)))?> | Velvet Vogue</title>
    <script src="assets/theme.js?v=<?=filemtime(__DIR__.'/assets/theme.js')?>"></script>
    <link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/assets/style.css')?>">
    <?php if ($page === 'shop'): ?>
        <link rel="stylesheet" href="assets/shop.css?v=<?=filemtime(__DIR__.'/assets/shop.css')?>">
    <?php endif; ?>
    <?php if (str_starts_with($page, 'admin')): ?>
        <link rel="stylesheet" href="assets/admin.css?v=<?=filemtime(__DIR__.'/assets/admin.css')?>">
        <script defer src="assets/admin.js?v=<?=filemtime(__DIR__.'/assets/admin.js')?>"></script>
    <?php endif; ?>
    <?php if (!str_starts_with($page, 'admin')): ?>
        <link rel="stylesheet" href="assets/footer.css?v=<?=filemtime(__DIR__.'/assets/footer.css')?>">
    <?php endif; ?>
    <script defer src="assets/app.js?v=<?=filemtime(__DIR__.'/assets/app.js')?>"></script>
</head>
<body id="top">
<a class="skip" href="#main">Skip to content</a>
<?php
function theme_toggle(): void {
    ?>
    <button class="theme-toggle" type="button" hidden>
        <span class="theme-toggle-icon" aria-hidden="true"></span>
        <span class="theme-toggle-label">Light mode</span>
    </button>
    <?php
}
?>
<?php if (str_starts_with($page, 'admin')): ?>
    <header class="admin-header">
        <a class="brand" href="<?=url('admin')?>">VELVET VOGUE<small>CATALOGUE ADMINISTRATION</small></a>
        <div class="header-actions">
            <?php theme_toggle(); ?>
            <form method="post"><?=action('logout')?><button class="link">Administrator / Sign out</button></form>
        </div>
    </header>
<?php else: ?>
    <div class="announcement">THE EDIT / NEW SEASON COLLECTION</div>
    <header class="header">
        <button class="menu-toggle" aria-expanded="false" aria-controls="nav" aria-label="Open navigation">&#9776;</button>
        <a class="brand" href="<?=url()?>">VELVET VOGUE<small>C L O T H I N G / S T U D I O</small></a>
        <nav id="nav" aria-label="Main navigation">
            <?php foreach (['home'=>'Home','shop'=>'Shop','cart'=>'Bag ('.$bag.')','support'=>'Support','account'=>'Account'] as $item => $label): ?>
                <a class="<?=($page === $item || ($item === 'shop' && $page === 'product') || ($item === 'account' && in_array($page, ['login','register'], true))) ? 'active' : ''?>" href="<?=url($item)?>"><?=e($label)?></a>
            <?php endforeach; ?>
            <?php if (($u['role'] ?? '') === 'admin'): ?><a href="<?=url('admin')?>">Admin</a><?php endif; ?>
        </nav>
        <div class="header-actions">
            <?php theme_toggle(); ?>
            <a class="mobile-bag" href="<?=url('cart')?>">Bag <?=$bag?></a>
        </div>
    </header>
<?php endif; ?>
<main id="main" class="container <?=str_starts_with($page, 'admin') ? 'admin-main' : ''?>">
    <?php if ($flash): ?>
        <div role="status" class="notice <?=e($flash[1])?>"><?=e($flash[0])?></div>
    <?php endif; ?>
    <?=$content?>
</main>
<?php if (!str_starts_with($page, 'admin')) require __DIR__.'/includes/footer.php'; ?>
</body>
</html>
