<?php
declare(strict_types=1);
function config():array{static $c;return $c??=require __DIR__.'/config.php';}
function support_contacts(): array {
    $settings = config();
    $contacts = [];
    if (filter_var($settings['support_email'], FILTER_VALIDATE_EMAIL)) {
        $email = $settings['support_email'];
        $contacts['Email'] = ['label' => $email, 'href' => 'mailto:'.$email];
    }
    $phone = $settings['support_phone'];
    if (preg_match('/^\+?[0-9 ()-]{7,29}$/D', $phone)) {
        $number = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($number) >= 7 && strlen($number) <= 15) {
            $contacts['Phone'] = ['label' => $phone, 'href' => 'tel:'.(str_starts_with($phone, '+') ? '+' : '').$number];
        }
    }
    $whatsapp = $settings['support_whatsapp'];
    if (preg_match('/^[0-9]{8,15}$/D', $whatsapp)) {
        $contacts['WhatsApp'] = ['label' => '+'.$whatsapp, 'href' => 'https://wa.me/'.$whatsapp];
    }
    return $contacts;
}
if(PHP_SAPI!=='cli'&&!defined('VV_STUDIO_STATELESS')){ini_set('session.use_strict_mode','1');session_name('VVSTUDIO');session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);session_start();header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: no-referrer');header("Content-Security-Policy: default-src 'self'; img-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self' https://sandbox.payhere.lk; base-uri 'self'; frame-ancestors 'none'");}
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;

    $settings = config();
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    if (filter_var(getenv('VV_STUDIO_DB_SSL'), FILTER_VALIDATE_BOOLEAN)) {
        $ca = defined(Pdo\Mysql::class.'::ATTR_SSL_CA') ? Pdo\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA;
        $verify = defined(Pdo\Mysql::class.'::ATTR_SSL_VERIFY_SERVER_CERT')
            ? Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;
        $options[$ca] = getenv('VV_STUDIO_DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
        $options[$verify] = true;
    }
    $dsn = 'mysql:host='.$settings['host'].';port='.$settings['port'].';dbname='.$settings['database'].';charset=utf8mb4';
    return $pdo = new PDO($dsn, $settings['username'], $settings['password'], $options);
}
function all(string $sql,array $args=[]):array{$s=db()->prepare($sql);$s->execute($args);return $s->fetchAll();}
function one(string $sql,array $args=[]):?array{return all($sql,$args)[0]??null;}
function run(string $sql,array $args=[]):void{$s=db()->prepare($sql);$s->execute($args);}
function e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money($v):string{return 'LKR '.number_format((float)$v,((float)$v===(float)(int)$v)?0:2);}
function cents($v):int{return (int)round((float)$v*100);}
function url(string $page='home',array $params=[]):string{return 'index.php?'.http_build_query(['page'=>$page]+$params);}
function go(string $page='home',array $params=[]):never{header('Location: '.url($page,$params),true,303);exit;}
function flash(string $m,string $type='success'):void{$_SESSION['flash']=[$m,$type];}
function csrf():string{return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function h(string $name,$v):string{return '<input type="hidden" name="'.e($name).'" value="'.e($v).'">';}
function action(string $a,string $back='home',array $extra=[]):string{$out=h('csrf',csrf()).h('action',$a).h('back',$back);foreach($extra as $k=>$v)$out.=h($k,$v);return $out;}
function post(string $k):string{return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function raw(string $k):string{return is_string($_POST[$k]??null)?$_POST[$k]:'';}
function query(string $k):string{return is_string($_GET[$k]??null)?trim($_GET[$k]):'';}
function field(string $k,int $max,int $min=1):string{$v=post($k);if(strlen($v)<$min||strlen($v)>$max)throw new DomainException('Enter a valid '.str_replace('_',' ',$k).'.');return $v;}
function emailfield():string{$v=strtolower(field('email',190));if(!filter_var($v,FILTER_VALIDATE_EMAIL))throw new DomainException('Enter a valid email address.');return $v;}
function integer(string $k,int $min,int $max):int{$v=filter_var(post($k),FILTER_VALIDATE_INT);if($v===false||$v<$min||$v>$max)throw new DomainException('Invalid '.str_replace('_',' ',$k).'.');return $v;}
function choice(string $k,array $values):string{$v=post($k);if(!in_array($v,$values,true))throw new DomainException('Invalid '.str_replace('_',' ',$k).'.');return $v;}
function user():?array{return isset($_SESSION['uid'])?one('SELECT id,name,email,role FROM users WHERE id=?',[(int)$_SESSION['uid']]):null;}
function require_user(bool $admin=false):array{$u=user();if(!$u||($admin&&$u['role']!=='admin'))throw new DomainException($admin?'Administrator access required.':'Please sign in first.');return $u;}
function password_value():string{$p=raw('password');if(strlen($p)<8||strlen($p)>72||!preg_match('/[0-9]/',$p))throw new DomainException('Use 8–72 characters and at least one number.');return $p;}
function reference(string $prefix):string{return $prefix.'-'.strtoupper(bin2hex(random_bytes(8)));}
function shipping(int $sub):int{return $sub===0||$sub>=1500000?0:45000;}
function rows(bool $lock=false):array{$cart=$_SESSION['cart']??[];ksort($cart,SORT_NUMERIC);$r=[];foreach($cart as $id=>$qty){$v=one('SELECT v.id,v.size,v.stock,c.name color,c.image,c.fallback,c.source_url,p.id product_id,p.name,p.price,p.active FROM variants v JOIN product_colors c ON c.id=v.color_id JOIN products p ON p.id=c.product_id WHERE v.id=?'.($lock?' FOR UPDATE':''),[(int)$id]);if($v){$v['quantity']=(int)$qty;$v['line']=cents($v['price'])*$v['quantity'];$r[]=$v;}}return $r;}
function subtotal(array $r):int{return array_sum(array_column($r,'line'));}
function get_colors($id):array{return all('SELECT * FROM product_colors WHERE product_id=? ORDER BY id',[$id]);}
function sizes(string $type):array{return $type==='bag'?['One size']:['XS','S','M','L','XL'];}
function chart(string $type):array{if($type==='bag')return [['One size','One size','One size','36 × 40 × 10 cm (sample dimensions)']];$out=[];foreach(sizes($type) as $i=>$s){if($type==='women')$out[]=[$s,(string)(6+2*$i),$s.' / '.(6+2*$i),(76+5*$i).'–'.(80+5*$i).' bust; '.(60+5*$i).'–'.(64+5*$i).' waist'];elseif($type==='trousers')$out[]=[$s,(string)(28+2*$i).' in',(string)(28+2*$i).' in / '.$s,(71+5*$i).'–'.(75+5*$i).' waist'];else $out[]=[$s,(string)(34+2*$i).' in',$s,(86+5*$i).'–'.(91+5*$i).' chest'];}return $out;}
function product_photo_path(string $path): string {
    return str_ends_with(strtolower((string)parse_url($path, PHP_URL_PATH)), '.svg') ? '' : $path;
}
function product_photo(array $product): array {
    $image = product_photo_path($product['image']);
    $fallback = product_photo_path($product['fallback']);
    $reference = $product['source_url'] ?? '';
    $caption = $reference !== '' ? 'Illustrative reference photograph. Actual stock may differ.' : '';

    // The sample rows use the same legacy illustration key in existing and new databases.
    if (preg_match('~^assets/images/([1-8]-[a-z]+)\.svg$~D', $product['fallback'], $match)) {
        $cataloguePhoto = 'assets/images/catalogue/'.$match[1].'.webp';
        if (is_file(dirname(__DIR__).'/'.$cataloguePhoto)) {
            if ($image === '') {
                $image = $cataloguePhoto;
                $caption = 'Digitally recoloured preview. Actual fabric colour may differ.';
                $reference = '';
            } elseif ($reference !== '' && str_starts_with($image, 'https://')) {
                $fallback = $image;
                $image = $cataloguePhoto;
            }
        }
    }

    return ['image' => $image ?: $fallback, 'fallback' => $fallback, 'caption' => $caption, 'reference' => $reference];
}
function image_tag(array $product, string $class = '', string $id = ''): string {
    $photo = product_photo($product);
    return '<img class="'.e($class).'"'.($id !== '' ? ' id="'.e($id).'"' : ' loading="lazy"')
        .' data-product-photo data-fallback="'.e($photo['fallback']).'" alt="'.e($product['name']).'"'
        .($photo['image'] !== '' ? ' src="'.e($photo['image']).'"' : ' hidden').'>
        <span class="product-photo-missing"'.($photo['image'] !== '' ? ' hidden' : '').'>Photo unavailable</span>';
}
function upload_photo(string $key):?string{if(!isset($_FILES[$key])||$_FILES[$key]['error']===UPLOAD_ERR_NO_FILE)return null;$f=$_FILES[$key];if($f['error']!==UPLOAD_ERR_OK||$f['size']>5000000)throw new DomainException('Choose an image under 5 MB.');$i=@getimagesize($f['tmp_name']);$types=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];if(!$i||!isset($types[$i[2]])||$i[0]>6000||$i[1]>6000)throw new DomainException('Choose a valid JPEG, PNG or WebP image.');$path='assets/uploads/'.bin2hex(random_bytes(16)).'.'.$types[$i[2]];if(!move_uploaded_file($f['tmp_name'],dirname(__DIR__).'/'.$path))throw new DomainException('Upload failed.');return $path;}
require_once __DIR__.'/payments.php';
function release_stock(array $order):void{if($order['stock_released'])return;foreach(all('SELECT variant_id,quantity FROM order_items WHERE order_id=? ORDER BY variant_id',[$order['id']]) as $i)run('UPDATE variants SET stock=stock+? WHERE id=?',[$i['quantity'],$i['variant_id']]);run('UPDATE orders SET stock_released=1 WHERE id=?',[$order['id']]);}
