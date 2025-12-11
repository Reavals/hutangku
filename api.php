<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if ($method === 'OPTIONS') { http_response_code(200); exit; }

if ($method === 'GET') {
  if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM hutang WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    echo json_encode($stmt->fetch() ?: []);
  } else {
    if (isset($_GET['status'])) {
      $stmt = $pdo->prepare("SELECT * FROM hutang WHERE status = ? ORDER BY created_at DESC");
      $stmt->execute([$_GET['status']]);
    } else {
      $stmt = $pdo->query("SELECT * FROM hutang ORDER BY created_at DESC");
    }
    echo json_encode($stmt->fetchAll());
  }
  exit;
}

if ($method === 'POST') {
  $nama = $input['nama'] ?? '';
  $jumlah = $input['jumlah'] ?? 0;
  $tanggal = $input['tanggal'] ?? date('Y-m-d');
  $keterangan = $input['keterangan'] ?? '';
  $stmt = $pdo->prepare("INSERT INTO hutang (nama,jumlah,tanggal,keterangan) VALUES (?,?,?,?)");
  $ok = $stmt->execute([$nama,$jumlah,$tanggal,$keterangan]);
  echo json_encode(['success'=>$ok,'id'=>$pdo->lastInsertId()]);
  exit;
}

if ($method === 'PUT' || $method === 'PATCH') {
  $id = $input['id'] ?? null;
  if (!$id) { echo json_encode(['success'=>false,'message'=>'id required']); exit; }
  if (isset($input['status'])) {
    $stmt = $pdo->prepare("UPDATE hutang SET status=? WHERE id=?");
    $ok = $stmt->execute([$input['status'],$id]);
  } else {
    $stmt = $pdo->prepare("UPDATE hutang SET nama=?, jumlah=?, tanggal=?, keterangan=? WHERE id=?");
    $ok = $stmt->execute([$input['nama'],$input['jumlah'],$input['tanggal'],$input['keterangan'],$id]);
  }
  echo json_encode(['success'=>$ok]);
  exit;
}

if ($method === 'DELETE') {
  $id = $_GET['id'] ?? ($input['id'] ?? null);
  if (!$id) { echo json_encode(['success'=>false,'message'=>'id required']); exit; }
  $stmt = $pdo->prepare("DELETE FROM hutang WHERE id=?");
  $ok = $stmt->execute([$id]);
  echo json_encode(['success'=>$ok]);
  exit;
}

http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Method not allowed']);
