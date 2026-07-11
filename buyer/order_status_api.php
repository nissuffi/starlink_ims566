<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

require_role('buyer');

if (!isset($_GET['order_id'])) {
    echo json_encode(['error' => 'No order ID provided']);
    exit;
}

$order_id = (int)$_GET['order_id'];
$buyer_id = $_SESSION['buyer_id'];

$stmt = $conn->prepare("SELECT order_status, delivery_method FROM orders WHERE order_id = ? AND buyer_id = ?");
$stmt->bind_param("ii", $order_id, $buyer_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo json_encode(['error' => 'Order not found']);
    exit;
}

$order = $res->fetch_assoc();
header('Content-Type: application/json');
echo json_encode([
    'order_status' => $order['order_status'],
    'delivery_method' => $order['delivery_method']
]);
?>
