<?php
function require_user(PDO $pdo): int {
  $header=$_SERVER['HTTP_AUTHORIZATION'] ?? '';
  if(!preg_match('/Bearer\s+(.+)/i',$header,$m)) { http_response_code(401); echo json_encode(['success'=>false,'error'=>'Unauthorized']); exit; }
  $stmt=$pdo->prepare('SELECT user_id FROM api_tokens WHERE token_hash=? AND expires_at>NOW()');
  $stmt->execute([hash('sha256',$m[1])]); $row=$stmt->fetch();
  if(!$row){http_response_code(401);echo json_encode(['success'=>false,'error'=>'Invalid token']);exit;}
  return (int)$row['user_id'];
}