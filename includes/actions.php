<?php
if($_SERVER['REQUEST_METHOD']!=='POST')return;
$a=post('action');$back=post('back');if(!in_array($back,['home','shop','product','cart','login','register','account','checkout','support','admin','admin-edit','order'],true))$back='home';$params=in_array($back,['product','admin-edit','order'],true)?['id'=>(int)post('product_id')]:[];
try{if(!hash_equals(csrf(),post('csrf'))){http_response_code(403);exit('Invalid security token.');}
switch($a){
case 'register':$name=field('name',100);$email=emailfield();$password=password_value();if(one('SELECT id FROM users WHERE email=?',[$email]))throw new DomainException('Email already registered.');try{run('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);}catch(PDOException $ex){if($ex->getCode()==='23000')throw new DomainException('Email already registered.');throw $ex;}session_regenerate_id(true);$_SESSION['uid']=(int)db()->lastInsertId();flash('Your account is ready.');go('account');
case 'login':if(($_SESSION['login_wait']??0)>time())throw new DomainException('Too many attempts. Try again in one minute.');$u=one('SELECT * FROM users WHERE email=?',[emailfield()]);if(!$u||!password_verify(raw('password'),$u['password_hash'])){$_SESSION['login_fails']=($_SESSION['login_fails']??0)+1;if($_SESSION['login_fails']>=5){$_SESSION['login_wait']=time()+60;$_SESSION['login_fails']=0;}throw new DomainException('Email or password is incorrect. Try again.');}session_regenerate_id(true);$_SESSION['uid']=(int)$u['id'];unset($_SESSION['login_fails'],$_SESSION['login_wait']);go($u['role']==='admin'?'admin':(empty($_SESSION['cart'])?'account':'checkout'));
case 'logout':unset($_SESSION['uid'],$_SESSION['cart'],$_SESSION['csrf'],$_SESSION['payhere_handoff']);session_regenerate_id(true);go();
case 'profile':$u=require_user();run('UPDATE users SET name=? WHERE id=?',[field('name',100),$u['id']]);flash('Profile updated.');go('account');
case 'password':$u=require_user();$p=one('SELECT password_hash FROM users WHERE id=?',[$u['id']]);if(!password_verify(raw('current'),$p['password_hash']))throw new DomainException('Current password is incorrect.');run('UPDATE users SET password_hash=? WHERE id=?',[password_hash(password_value(),PASSWORD_DEFAULT),$u['id']]);session_regenerate_id(true);flash('Password updated.');go('account');
case 'add':$pid=integer('product_id',1,2147483647);$v=one('SELECT v.id,v.stock,p.active FROM variants v JOIN product_colors c ON c.id=v.color_id JOIN products p ON p.id=c.product_id WHERE p.id=? AND c.id=? AND v.size=?',[$pid,integer('color_id',1,2147483647),field('size',16)]);$qty=integer('quantity',1,99);if(!$v||!$v['active']||$qty+($_SESSION['cart'][$v['id']]??0)>min(99,$v['stock']))throw new DomainException('This colour or size is unavailable in that quantity.');$_SESSION['cart'][$v['id']]=($_SESSION['cart'][$v['id']]??0)+$qty;flash('Added to your shopping bag.');go('cart');
case 'update':$id=integer('variant_id',1,2147483647);$qty=integer('quantity',1,99);$v=one('SELECT v.stock,p.active FROM variants v JOIN product_colors c ON c.id=v.color_id JOIN products p ON p.id=c.product_id WHERE v.id=?',[$id]);if(!isset($_SESSION['cart'][$id])||!$v||!$v['active']||$qty>$v['stock'])throw new DomainException('Requested quantity is unavailable.');$_SESSION['cart'][$id]=$qty;flash('Bag updated.');go('cart');
case 'remove':unset($_SESSION['cart'][integer('variant_id',1,2147483647)]);go('cart');
case 'checkout':
    $customer = require_user();
    if ($customer['role'] !== 'customer') throw new DomainException('Use a customer account.');

    $selection = choice('payment_method', ['cod', 'card', 'sample_card']);
    if ($selection === 'card' && !gateway_checkout_ready()) {
        throw new DomainException('Card payment is unavailable on this site.');
    }
    $sample = null;
    if ($selection === 'sample_card') {
        if (!local_sample_card_ready()) throw new DomainException('The sample card is available only for local testing.');
        $sample = sample_card_summary();
    }

    $method = match ($selection) {
        'card' => 'payhere',
        'sample_card' => 'card_demo',
        default => 'cod',
    };
    $paymentStatus = $method === 'card_demo' ? 'demo' : 'pending';
    $orderStatus = $method === 'payhere' ? 'Awaiting payment' : 'Placed';
    $recipient = field('recipient', 100);
    $email = emailfield();
    $phone = field('phone', 30, 7);
    if (!preg_match('/^[+0-9 ()-]+$/', $phone)) throw new DomainException('Enter a valid telephone number.');
    $address = field('address', 500, 8);
    $city = field('city', 80);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $items = rows(true);
        if (!$items || count($items) !== count($_SESSION['cart'] ?? [])) {
            throw new DomainException('Your bag is empty or contains unavailable items.');
        }
        foreach ($items as $item) {
            if (!$item['active'] || $item['quantity'] < 1 || $item['quantity'] > $item['stock']) {
                throw new DomainException('Stock changed for '.$item['name'].'. Please update your bag.');
            }
        }
        $subtotal = subtotal($items);
        $delivery = shipping($subtotal);
        run('INSERT INTO orders(reference,user_id,recipient,email,phone,address,city,subtotal,delivery,total,payment_method,payment_status,status)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)', [
            reference('VV'), $customer['id'], $recipient, $email, $phone, $address, $city,
            $subtotal / 100, $delivery / 100, ($subtotal + $delivery) / 100,
            $method, $paymentStatus, $orderStatus,
        ]);
        $orderId = (int)$pdo->lastInsertId();
        if ($sample) {
            run('INSERT INTO order_sample_cards(order_id,cardholder,brand,last_four,expiry_month,expiry_year)
                 VALUES(?,?,?,?,?,?)', [$orderId, ...$sample]);
        }
        foreach ($items as $item) {
            run('INSERT INTO order_items(order_id,variant_id,product_name,color,size,unit_price,quantity) VALUES(?,?,?,?,?,?,?)',
                [$orderId, $item['id'], $item['name'], $item['color'], $item['size'], $item['price'], $item['quantity']]);
            run('UPDATE variants SET stock=stock-? WHERE id=?', [$item['quantity'], $item['id']]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    unset($_SESSION['cart']);
    if ($method === 'payhere') {
        $_SESSION['payhere_handoff'][$orderId] = true;
        go('card-payment', ['id' => $orderId]);
    }
    go('order', ['id' => $orderId]);
case 'cancel':$u=require_user();$id=integer('product_id',1,2147483647);$pdo=db();$pdo->beginTransaction();try{$o=one('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE',[$id,$u['id']]);if(!$o||$o['payment_status']!=='pending'||!in_array($o['status'],['Placed','Awaiting payment'],true))throw new DomainException('This order cannot be cancelled here.');release_stock($o);run("UPDATE orders SET payment_status='cancelled',status='Cancelled' WHERE id=?",[$id]);$pdo->commit();}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}go('order',['id'=>$id]);
case 'inquiry':$u=user();$email=emailfield();$ref=reference('SUP');run('INSERT INTO inquiries(reference,user_id,name,email,category,order_ref,message) VALUES(?,?,?,?,?,?,?)',[$ref,$u['id']??null,field('name',100),$email,choice('category',['Product','Sizing','Order','Delivery','Returns','Other']),field('order_ref',40,0),field('message',3000,5)]);flash('Inquiry saved. Your reference is '.$ref.'. Use your account or the inquiry lookup to view replies.');go('support');
case 'lookup':$ref=strtoupper(field('reference',40));$email=emailfield();$ticket=one('SELECT id FROM inquiries WHERE reference=? AND email=?',[$ref,$email]);if(!$ticket)throw new DomainException('No matching inquiry found.');$_SESSION['ticket_id']=(int)$ticket['id'];go('support');
case 'toggle':require_user(true);run('UPDATE products SET active=1-active WHERE id=?',[integer('product_id',1,2147483647)]);go('admin');
case 'product_save':require_user(true);$id=(int)post('product_id');$name=field('name',120);$cat=choice('category',['Casual','Formal','Accessories']);$gender=choice('gender',['Men','Women','Unisex']);$type=choice('size_type',['top','women','trousers','bag']);$desc=field('description',3000);$material=field('material',160);$price=post('price');if(!preg_match('/^\d{1,7}(\.\d{1,2})?$/',$price)||(float)$price<=0)throw new DomainException('Enter a positive price.');if($id){$old=one('SELECT * FROM products WHERE id=?',[$id]);if(!$old)throw new DomainException('Product not found.');if($old['size_type']!==$type)throw new DomainException('Size chart type cannot change after creation.');run('UPDATE products SET name=?,category=?,gender=?,price=?,description=?,material=? WHERE id=?',[$name,$cat,$gender,$price,$desc,$material,$id]);}else{$pdo=db();$pdo->beginTransaction();try{$col=field('color_name',30);$hex=field('hex',7);if(!preg_match('/^#[0-9a-fA-F]{6}$/',$hex))throw new DomainException('Invalid colour.');$stock=integer('stock',0,100000);$image=upload_photo('image');if(!$image)throw new DomainException('Upload the first colour photo.');run('INSERT INTO products(name,category,gender,price,description,material,size_type) VALUES(?,?,?,?,?,?,?)',[$name,$cat,$gender,$price,$desc,$material,$type]);$id=(int)$pdo->lastInsertId();run('INSERT INTO product_colors(product_id,name,hex,image,fallback) VALUES(?,?,?,?,?)',[$id,$col,$hex,$image,$image]);$cid=(int)$pdo->lastInsertId();foreach(sizes($type) as $s)run('INSERT INTO variants(color_id,size,stock) VALUES(?,?,?)',[$cid,$s,$stock]);$pdo->commit();}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if(!empty($image))@unlink(__DIR__.'/../'.$image);throw $ex;}}flash('Product saved.');go('admin-edit',['id'=>$id]);
case 'color_photo':
    require_user(true);
    $productId = integer('product_id', 1, 2147483647);
    $colourId = integer('color_id', 1, 2147483647);
    if (!one('SELECT id FROM product_colors WHERE id=? AND product_id=?', [$colourId, $productId])) {
        throw new DomainException('Colour not found.');
    }
    $photo = upload_photo('image');
    if ($photo === null) {
        throw new DomainException('Choose a photograph to upload.');
    }
    try {
        run("UPDATE product_colors SET image=?, fallback=?, source_url='' WHERE id=? AND product_id=?",
            [$photo, $photo, $colourId, $productId]);
    } catch (Throwable $ex) {
        @unlink(dirname(__DIR__).'/'.$photo);
        throw $ex;
    }
    flash('Colour photo saved.');
    go('admin-edit', ['id' => $productId]);
case 'color_save':require_user(true);$pid=integer('product_id',1,2147483647);$p=one('SELECT * FROM products WHERE id=?',[$pid]);if(!$p)throw new DomainException('Product not found.');$col=field('color_name',30);$hex=field('hex',7);if(!preg_match('/^#[0-9a-fA-F]{6}$/',$hex))throw new DomainException('Invalid colour.');$old=one('SELECT * FROM product_colors WHERE product_id=? AND name=?',[$pid,$col]);$image=upload_photo('image');if(!$old&&!$image)throw new DomainException('Upload a photo for the new colour.');$pdo=db();$pdo->beginTransaction();try{if($old){run('UPDATE product_colors SET hex=?,image=?,fallback=?,source_url=? WHERE id=?',[$hex,$image??$old['image'],$image??$old['fallback'],$image?'':$old['source_url'],$old['id']]);}else{$stock=integer('stock',0,100000);run('INSERT INTO product_colors(product_id,name,hex,image,fallback) VALUES(?,?,?,?,?)',[$pid,$col,$hex,$image,$image]);$cid=(int)$pdo->lastInsertId();foreach(sizes($p['size_type']) as $s)run('INSERT INTO variants(color_id,size,stock) VALUES(?,?,?)',[$cid,$s,$stock]);}$pdo->commit();}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if($image)@unlink(__DIR__.'/../'.$image);throw $ex;}flash('Colour saved.');go('admin-edit',['id'=>$pid]);
case 'stock':require_user(true);$pid=integer('product_id',1,2147483647);run('UPDATE variants v JOIN product_colors c ON c.id=v.color_id SET v.stock=? WHERE v.id=? AND c.product_id=?',[integer('stock',0,100000),integer('variant_id',1,2147483647),$pid]);flash('Stock saved.');go('admin-edit',['id'=>$pid]);
case 'order_status':require_user(true);$id=integer('order_id',1,2147483647);$status=choice('status',['Placed','Processing','Shipped','Delivered']);$pdo=db();$pdo->beginTransaction();try{$o=one('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id]);if(!$o||$o['stock_released']||!in_array($o['status'],['Placed','Processing','Shipped','Delivered'],true)||($o['payment_method']==='payhere'&&$o['payment_status']!=='paid')||($o['payment_method']==='card_demo'&&$o['payment_status']!=='demo'))throw new DomainException('Order cannot be fulfilled.');$progress=['Placed'=>0,'Processing'=>1,'Shipped'=>2,'Delivered'=>3];if($progress[$status]<$progress[$o['status']])throw new DomainException('Order status cannot move backwards.');run('UPDATE orders SET status=? WHERE id=?',[$status,$id]);if($status==='Delivered'&&$o['payment_method']==='cod')run("UPDATE orders SET payment_status='paid' WHERE id=?",[$id]);$pdo->commit();}catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}flash('Order updated.');go('admin',['tab'=>'orders']);
case 'reply':require_user(true);run('UPDATE inquiries SET reply=?,status=? WHERE id=?',[field('reply',3000,1),choice('status',['Replied','Closed']),integer('inquiry_id',1,2147483647)]);flash('Reply saved in the customer support portal.');go('admin',['tab'=>'inquiries']);
default:throw new DomainException('Unknown action.');
}}catch(DomainException $ex){flash($ex->getMessage(),'error');go($back,$params);}catch(Throwable $ex){error_log((string)$ex);flash('Unable to complete the request. Check the database or try again.','error');go($back,$params);}
