<?php
$tab = query('tab') ?: 'products';
$isEdit = $page === 'admin-edit';
$navOrders = (int)(one('SELECT COUNT(*) n FROM orders')['n'] ?? 0);
$navOpen = (int)(one("SELECT COUNT(*) n FROM inquiries WHERE status NOT IN ('Replied','Closed')")['n'] ?? 0);
$section = $isEdit ? 'products' : ($tab === 'orders' ? 'orders' : ($tab === 'inquiries' ? 'inquiries' : 'products'));
function status_class(string $s): string {
    $s = strtolower($s);
    if (preg_match('/deliver|paid|active|replied|success|closed/', $s)) return 'ok';
    if (preg_match('/cancel|fail|hidden|refund/', $s)) return 'bad';
    if (preg_match('/review|pending|open|new|placed|unpaid/', $s)) return 'warn';
    return 'info';
}
function pill(string $s): void { echo '<span class="badge badge-'.status_class($s).'">'.e($s).'</span>'; }
function kpi(string $label, string $value, string $hint = '', string $tone = ''): void {
    echo '<div class="kpi '.e($tone).'"><span class="kpi-label">'.e($label).'</span><strong class="kpi-value">'.e($value).'</strong>';
    if ($hint !== '') echo '<span class="kpi-hint">'.e($hint).'</span>';
    echo '</div>';
}
function admin_head(string $crumb, string $title, string $sub, string $actions = ''): void {
    echo '<div class="admin-head"><div><nav class="admin-crumb" aria-label="Breadcrumb">'.$crumb.'</nav><h1>'.e($title).'</h1><p class="muted">'.e($sub).'</p></div>';
    if ($actions !== '') echo '<div class="admin-head-actions">'.$actions.'</div>';
    echo '</div>';
}
?>
<div class="admin-layout">
    <aside class="admin-side" aria-label="Admin navigation">
        <div class="side-label">Workspace</div>
        <nav class="side-nav">
            <a href="<?=url('admin')?>" class="<?=$section==='products'&&!$isEdit?'is-active':''?>" <?=$section==='products'&&!$isEdit?'aria-current="page"':''?>><span class="ico ico-box" aria-hidden="true"></span>Products</a>
            <a href="<?=url('admin-edit')?>" class="<?=$isEdit?'is-active':''?>" <?=$isEdit?'aria-current="page"':''?>><span class="ico ico-plus" aria-hidden="true"></span>Add product</a>
            <a href="<?=url('admin',['tab'=>'orders'])?>" class="<?=$section==='orders'?'is-active':''?>" <?=$section==='orders'?'aria-current="page"':''?>><span class="ico ico-bag" aria-hidden="true"></span>Orders<?php if($navOrders):?><span class="count"><?=$navOrders?></span><?php endif?></a>
            <a href="<?=url('admin',['tab'=>'inquiries'])?>" class="<?=$section==='inquiries'?'is-active':''?>" <?=$section==='inquiries'?'aria-current="page"':''?>><span class="ico ico-chat" aria-hidden="true"></span>Inquiries<?php if($navOpen):?><span class="count count-alert"><?=$navOpen?></span><?php endif?></a>
        </nav>
        <div class="side-foot">
            <a href="<?=url()?>"><span class="ico ico-back" aria-hidden="true"></span>Back to storefront</a>
            <p class="small muted">Restricted access</p>
        </div>
    </aside>
    <div class="admin-content">
<?php if ($isEdit):
    $id = (int)query('id');
    $p = $id ? one('SELECT * FROM products WHERE id=?', [$id]) : null;
    if ($id && !$p): ?>
        <div class="panel empty-state"><h2>Product not found</h2><p class="muted">It may have been removed.</p><a class="button" href="<?=url('admin')?>">Back to products</a></div>
    <?php else:
        admin_head('<a href="'.e(url('admin')).'">Products</a> <span>/</span> '.($p?'Edit':'New'), $p ? 'Edit product' : 'Add a product', 'Enter catalogue information. Required fields must be valid.'); ?>
        <form method="post" enctype="multipart/form-data" class="form-stack admin-form" id="product-form">
            <?=action('product_save','admin-edit',['product_id'=>$id])?>
            <section class="panel">
                <header class="panel-head"><h2>Product information</h2><p class="muted small">Name, pricing and the details shoppers see.</p></header>
                <label>Product name<input name="name" required maxlength="120" value="<?=e($p['name']??'')?>"></label>
                <div class="form-grid">
                    <label>Category<select name="category"><?php select_options(['Casual','Formal','Accessories'],$p['category']??'')?></select></label>
                    <label>Gender<select name="gender"><?php select_options(['Men','Women','Unisex'],$p['gender']??'')?></select></label>
                    <label>Price (LKR)<input name="price" type="number" min="1" step="0.01" required value="<?=e($p['price']??'')?>"></label>
                    <label>Size chart type<select name="size_type"><?php select_options(['top','women','trousers','bag'],$p['size_type']??'')?></select></label>
                </div>
                <label>Material<input name="material" required maxlength="160" value="<?=e($p['material']??'')?>"></label>
                <label>Description<textarea name="description" required maxlength="3000" rows="5"><?=e($p['description']??'')?></textarea></label>
            </section>
            <?php if(!$p): ?>
            <section class="panel">
                <header class="panel-head"><h2>First colour &amp; image</h2><p class="muted small">More colours can be added after saving.</p></header>
                <div class="form-grid">
                    <label>First colour<input name="color_name" required maxlength="30" placeholder="Charcoal"></label>
                    <label>Colour swatch<input type="color" name="hex" value="#454544"></label>
                    <label>Stock per size<input type="number" name="stock" min="0" max="100000" required value="5"></label>
                    <label>Product image<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
                </div>
            </section>
            <?php endif ?>
            <div class="action-bar">
                <a class="button secondary" href="<?=url('admin')?>">Cancel</a>
                <button class="button"><?=$p?'Save product':'Add product'?></button>
            </div>
        </form>
        <?php if($p): ?>
        <section class="panel">
            <header class="panel-head"><h2>Colour images &amp; inventory</h2><p class="muted small">Add a colour below or upload a photo directly from an existing colour.</p></header>
            <?php $colourRows = get_colors($id); $baseImg = $colourRows[0]['image'] ?? ($colourRows[0]['fallback'] ?? ''); ?>
            <form method="post" class="form-stack add-colour" enctype="multipart/form-data" data-base-image="<?=e($baseImg)?>">
                <?=action('color_save','admin-edit',['product_id'=>$id])?>
                <div class="form-grid">
                    <label>Colour name<input required name="color_name" maxlength="30"></label>
                    <label>Swatch<input type="color" name="hex" value="#454544"></label>
                    <label>Initial stock per size<input name="stock" type="number" min="0" max="100000" value="5"></label>
                    <label>Colour photograph<input name="image" type="file" accept="image/jpeg,image/png,image/webp"><span class="swatch-hint">Optional: leave empty to generate it from the first colour photo.</span></label>
                </div>
                <div class="colour-preview" hidden><canvas width="180" height="180" aria-label="Colour preview"></canvas><span class="swatch-hint">Preview of the generated photo</span></div>
                <div><button class="button">Save colour</button></div>
            </form>
            <div class="colour-list">
            <?php foreach(get_colors($id) as $c): ?>
                <article class="inventory-color">
                    <div class="inventory-photo">
                        <?=image_tag($c)?>
                        <strong><?=e($c['name'])?></strong>
                        <form method="post" enctype="multipart/form-data">
                            <?=action('color_photo','admin-edit',['product_id'=>$id,'color_id'=>$c['id']])?>
                            <label>Photo for <?=e($c['name'])?>
                                <input name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
                            </label>
                            <button class="button secondary small">Save photo</button>
                        </form>
                    </div>
                    <div class="inventory-sizes">
                    <?php foreach(all('SELECT * FROM variants WHERE color_id=? ORDER BY id',[$c['id']]) as $v): ?>
                        <form method="post" class="size-cell <?=(int)$v['stock']===0?'is-out':''?>">
                            <?=action('stock','admin-edit',['product_id'=>$id,'variant_id'=>$v['id']])?>
                            <label><?=e($v['size'])?><input type="number" name="stock" min="0" max="100000" value="<?=$v['stock']?>" required></label>
                            <button class="button secondary small">Save</button>
                        </form>
                    <?php endforeach ?>
                    </div>
                </article>
            <?php endforeach ?>
            </div>
        </section>
        <?php endif;
    endif;

elseif ($tab === 'orders'):
    $orders = all('SELECT * FROM orders ORDER BY id DESC');
    $revenue = 0.0; $toShip = 0; $review = 0;
    foreach ($orders as $o) {
        if ($o['payment_status'] === 'Paid') $revenue += (float)$o['total'];
        if (in_array($o['status'], ['Placed','Processing'], true)) $toShip++;
        if ($o['status'] === 'Review') $review++;
    }
    admin_head('<a href="'.e(url('admin')).'">Admin</a> <span>/</span> Orders', 'Orders', 'Review order records and fulfilment.'); ?>
    <div class="kpis">
        <?php kpi('Total orders', (string)count($orders), 'All time');
              kpi('Awaiting fulfilment', (string)$toShip, 'Placed or processing', $toShip?'tone-warn':'');
              kpi('Needs review', (string)$review, 'Late payments to reconcile', $review?'tone-bad':'');
              kpi('Paid revenue', money($revenue), 'Orders marked paid', 'tone-ok'); ?>
    </div>
    <section class="panel">
        <div class="toolbar">
            <input type="search" class="search" data-filter-target="#orders-table" placeholder="Search reference, customer, city…" aria-label="Search orders">
            <div class="chips" role="group" aria-label="Filter by status" data-chips="#orders-table" data-col="status">
                <button type="button" class="chip is-active" data-value="">All</button>
                <?php foreach(['Placed','Processing','Shipped','Delivered','Cancelled','Review'] as $s): ?><button type="button" class="chip" data-value="<?=e($s)?>"><?=e($s)?></button><?php endforeach ?>
            </div>
        </div>
        <div class="table-scroll">
        <table class="data-table" id="orders-table">
            <thead><tr><th>Reference</th><th>Customer / Delivery</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($orders as $o): ?>
                <tr data-status="<?=e($o['status'])?>">
                    <td data-label="Reference"><strong><?=e($o['reference'])?></strong>
                        <details class="items"><summary>View items</summary>
                        <?php foreach(all('SELECT * FROM order_items WHERE order_id=?',[$o['id']]) as $i): ?>
                            <p><?=e($i['product_name'].' / '.$i['color'].' / '.$i['size'].' × '.$i['quantity'])?></p>
                        <?php endforeach ?>
                        </details></td>
                    <td data-label="Customer"><strong><?=e($o['recipient'])?></strong><p class="small muted"><?=e($o['address'].', '.$o['city'].' · '.$o['phone'])?></p></td>
                    <td data-label="Total" class="num"><?=money($o['total'])?></td>
                    <td data-label="Payment"><span class="small muted"><?=e($o['payment_method'])?></span><br><?php pill((string)$o['payment_status']) ?></td>
                    <td data-label="Status"><?php pill((string)$o['status']) ?></td>
                    <td data-label="Action">
                    <?php if(in_array($o['status'],['Placed','Processing','Shipped','Delivered'],true)): ?>
                        <form method="post" class="inline-form compact">
                            <?=action('order_status','admin',['order_id'=>$o['id']])?>
                            <select name="status" aria-label="Order status"><?php select_options(['Placed','Processing','Shipped','Delivered'],$o['status'])?></select>
                            <button class="button small">Update</button>
                        </form>
                    <?php else: ?><span class="muted small">No action</span><?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        </div>
        <p class="empty-row" hidden>No orders match your search.</p>
        <?php if(!$orders): ?><div class="empty-state"><h2>No orders yet</h2><p class="muted">Orders will appear here once customers check out.</p></div><?php endif ?>
    </section>

<?php elseif ($tab === 'inquiries'):
    $tickets = all('SELECT * FROM inquiries ORDER BY id DESC');
    $open = count(array_filter($tickets, fn($t) => !in_array($t['status'], ['Replied','Closed'], true)));
    $replied = count(array_filter($tickets, fn($t) => $t['status'] === 'Replied'));
    admin_head('<a href="'.e(url('admin')).'">Admin</a> <span>/</span> Support', 'Customer inquiries', 'Review and respond to customer tickets.'); ?>
    <div class="kpis kpis-3">
        <?php kpi('Total tickets', (string)count($tickets));
              kpi('Awaiting reply', (string)$open, 'Open tickets', $open?'tone-warn':'');
              kpi('Replied', (string)$replied, '', 'tone-ok'); ?>
    </div>
    <section class="panel">
        <div class="toolbar">
            <input type="search" class="search" data-filter-target="#tickets" placeholder="Search reference, name, email, message…" aria-label="Search inquiries">
            <div class="chips" role="group" aria-label="Filter by status" data-chips="#tickets" data-col="status">
                <button type="button" class="chip is-active" data-value="">All</button>
                <?php foreach(['Open','Replied','Closed'] as $s): ?><button type="button" class="chip" data-value="<?=e($s)?>"><?=e($s)?></button><?php endforeach ?>
            </div>
        </div>
        <div id="tickets" class="ticket-list">
        <?php foreach($tickets as $t): ?>
            <details class="ticket-card" data-status="<?=e($t['status'])?>" <?=!in_array($t['status'],['Replied','Closed'],true)?'open':''?>>
                <summary>
                    <span class="ticket-ref"><?=e($t['reference'])?></span>
                    <span class="ticket-cat"><?=e($t['category'])?></span>
                    <span class="ticket-who"><?=e($t['name'])?> <span class="muted">· <?=e($t['email'])?></span></span>
                    <?php pill((string)$t['status']) ?>
                </summary>
                <div class="ticket-body">
                    <dl class="meta"><div><dt>Order</dt><dd><?=e($t['order_ref']?:'Not supplied')?></dd></div><div><dt>Customer</dt><dd><?=e($t['name'])?></dd></div><div><dt>Email</dt><dd><?=e($t['email'])?></dd></div></dl>
                    <blockquote class="message"><?=nl2br(e($t['message']), false)?></blockquote>
                    <form method="post" class="form-stack">
                        <?=action('reply','admin',['inquiry_id'=>$t['id']])?>
                        <label>Reply<textarea name="reply" required maxlength="3000" rows="4"><?=e($t['reply']??'')?></textarea></label>
                        <div class="inline-form">
                            <label class="inline-label">Status<select name="status"><?php select_options(['Replied','Closed'],$t['status'])?></select></label>
                            <button class="button">Save reply</button>
                        </div>
                    </form>
                </div>
            </details>
        <?php endforeach ?>
        </div>
        <p class="empty-row" hidden>No inquiries match your search.</p>
        <?php if(!$tickets): ?><div class="empty-state"><h2>No inquiries</h2><p class="muted">Customer tickets will show up here.</p></div><?php endif ?>
    </section>

<?php else:
    $products = all('SELECT p.*,COALESCE((SELECT SUM(v.stock) FROM product_colors c JOIN variants v ON v.color_id=c.id WHERE c.product_id=p.id),0) stock FROM products p ORDER BY p.id');
    $active = count(array_filter($products, fn($p) => $p['active']));
    $outVariants = (int)(one('SELECT COUNT(*) n FROM variants WHERE stock=0')['n'] ?? 0);
    admin_head('Admin <span>/</span> Products', 'Product catalogue', 'Manage visibility and add new catalogue items.', '<a class="button" href="'.e(url('admin-edit')).'">+ Add product</a>'); ?>
    <div class="kpis">
        <?php kpi('Catalogue items', (string)count($products));
              kpi('Active products', (string)$active, 'Visible in the shop', 'tone-ok');
              kpi('Hidden products', (string)(count($products)-$active), 'Not visible to shoppers');
              kpi('Sold-out variants', (string)$outVariants, 'Colour / size at 0 stock', $outVariants?'tone-warn':''); ?>
    </div>
    <section class="panel">
        <div class="toolbar">
            <input type="search" class="search" data-filter-target="#products-table" placeholder="Search products…" aria-label="Search products">
            <div class="chips" role="group" aria-label="Filter by status" data-chips="#products-table" data-col="status">
                <button type="button" class="chip is-active" data-value="">All</button>
                <button type="button" class="chip" data-value="Active">Active</button>
                <button type="button" class="chip" data-value="Hidden">Hidden</button>
            </div>
        </div>
        <div class="table-scroll">
        <table class="data-table" id="products-table">
            <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach($products as $p): $label = $p['active'] ? 'Active' : 'Hidden'; ?>
                <tr data-status="<?=$label?>">
                    <td data-label="Product"><a class="row-title" href="<?=url('admin-edit',['id'=>$p['id']])?>"><?=e($p['name'])?></a></td>
                    <td data-label="Category"><?=e($p['category'])?></td>
                    <td data-label="Price" class="num"><?=money($p['price'])?></td>
                    <td data-label="Stock" class="num"><?=(int)$p['stock']?><?php if((int)$p['stock']<=0): ?> <span class="badge badge-bad">Out</span><?php endif ?></td>
                    <td data-label="Status"><?php pill($label) ?></td>
                    <td data-label="Action">
                        <div class="row-actions">
                            <a class="button secondary small" href="<?=url('admin-edit',['id'=>$p['id']])?>">Edit</a>
                            <form method="post"><?=action('toggle','admin',['product_id'=>$p['id']])?><button class="button secondary small"><?=$p['active']?'Hide':'Show'?></button></form>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        </div>
        <p class="empty-row" hidden>No products match your search.</p>
    </section>
<?php endif ?>
    </div>
</div>
