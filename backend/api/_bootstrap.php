<?php
header('Content-Type: application/json; charset=utf-8');
$allowedOrigin=getenv('STOCKX_ALLOWED_ORIGIN') ?: ''; $requestOrigin=$_SERVER['HTTP_ORIGIN'] ?? '';
if($allowedOrigin!=='' && hash_equals($allowedOrigin,$requestOrigin)){header('Access-Control-Allow-Origin: '.$allowedOrigin);header('Vary: Origin');} elseif($allowedOrigin===''){header('Access-Control-Allow-Origin: *');}
header('X-Content-Type-Options: nosniff');header('Cache-Control: no-store');header('Access-Control-Allow-Headers: Content-Type, Authorization');header('Access-Control-Allow-Methods: GET, POST, OPTIONS');if($_SERVER['REQUEST_METHOD']==='OPTIONS'){exit;}
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../middleware/Auth.php';
function body(): array {$v=json_decode(file_get_contents('php://input'),true);return is_array($v)?$v:[];}
function respond($data,int $status=200): never {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE);exit;}
try{$pdo=db();}catch(Throwable $e){respond(['success'=>false,'error'=>'Database connection failed'],500);}