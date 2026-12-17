<?php
// Run only from the command line. Never create an admin via public registration.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/includes/bootstrap.php';
$command=$argv[1]??'';$email=strtolower(trim($argv[2]??''));$name=trim($argv[3]??'Store Administrator');
if(!in_array($command,['create-admin','reset-password'],true)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||strlen($name)>100){fwrite(STDERR,"Usage: php scripts/manage-user.php create-admin admin@example.test \"Store Administrator\"\n       php scripts/manage-user.php reset-password user@example.test\n");exit(1);}
try{
 $existing=one('SELECT id FROM users WHERE email=?',[$email]);
 if($command==='create-admin'&&$existing)throw new RuntimeException('Email already exists. Use a distinct admin email.');
 if($command==='reset-password'&&!$existing)throw new RuntimeException('No such account.');
 fwrite(STDOUT,"Enter a new password (8–72 bytes; input is visible): ");$password=rtrim((string)fgets(STDIN),"\r\n");
 if(strlen($password)<8||strlen($password)>72)throw new RuntimeException('Password must be 8–72 bytes.');
 $hash=password_hash($password,PASSWORD_DEFAULT);
 if($command==='create-admin')run("INSERT INTO users(name,email,password_hash,role) VALUES(?,?,?,'admin')",[$name,$email,$hash]);else run('UPDATE users SET password_hash=? WHERE id=?',[$hash,$existing['id']]);
 echo "Account saved. Sign in on the Account page.\n";
}catch(Throwable $ex){fwrite(STDERR,$ex->getMessage()."\n");exit(1);}
