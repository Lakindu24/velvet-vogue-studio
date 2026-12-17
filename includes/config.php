<?php
// XAMPP local defaults. Use environment variables on a public server.
return ['host'=>getenv('VV_STUDIO_DB_HOST')?:'127.0.0.1','port'=>getenv('VV_STUDIO_DB_PORT')?:'3306','database'=>getenv('VV_STUDIO_DB_NAME')?:'velvet_vogue_studio','username'=>getenv('VV_STUDIO_DB_USER')?:'root','password'=>getenv('VV_STUDIO_DB_PASSWORD')?:'',
'payment_mode'=>getenv('VV_STUDIO_PAYMENT_MODE')?:'demo', // demo or sandbox; never enter a real card in demo
'merchant_id'=>getenv('VV_STUDIO_MERCHANT_ID')?:'', 'merchant_secret'=>getenv('VV_STUDIO_MERCHANT_SECRET')?:'', 'public_url'=>getenv('VV_STUDIO_PUBLIC_URL')?:'',
'support_address'=>getenv('VV_STUDIO_SUPPORT_ADDRESS')?:'Velvet Vogue Studio, 123 Galle Road, Colombo 03, Sri Lanka',
'support_email'=>getenv('VV_STUDIO_SUPPORT_EMAIL')?:'care@velvetvogue.lk', 'support_phone'=>getenv('VV_STUDIO_SUPPORT_PHONE')?:'+94 11 234 5678', 'support_whatsapp'=>getenv('VV_STUDIO_SUPPORT_WHATSAPP')?:'94771234567'];
