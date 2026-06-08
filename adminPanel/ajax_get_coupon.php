<?php
// ============================================
// AJAX GET COUPON DETAIL - COFFEE CORNER
// ============================================

header('Content-Type: application/json');
include '../component/conect.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID tidak ditemukan']);
    exit();
}

$coupon_id = $_GET['id'];

$select = $conn->prepare("SELECT * FROM coupons WHERE id = ?");
$select->execute([$coupon_id]);
$coupon = $select->fetch(PDO::FETCH_ASSOC);

if ($coupon) {
    echo json_encode(['success' => true, 'data' => $coupon]);
} else {
    echo json_encode(['success' => false, 'message' => 'Kupon tidak ditemukan']);
}
?>