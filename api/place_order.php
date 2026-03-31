<?php
// api/place_order.php
require_once '../config/config.php';
header('Content-Type: application/json');

if (!is_seller()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_POST['product_id'];
    $delivery_partner = sanitize($_POST['delivery_partner']);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
        exit();
    }

    // Fetch product details
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ? AND status = 'active'");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
        exit();
    }

    if ($product['stock'] <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Product is out of stock.']);
        exit();
    }

    // Fetch user balance
    $stmt = $db->prepare("SELECT balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_balance = $stmt->fetchColumn();

    if ($user_balance < $product['price']) {
        echo json_encode(['status' => 'error', 'message' => 'Insufficient balance. Please deposit funds.']);
        exit();
    }

    // Handle shipping label upload
    if (!isset($_FILES['shipping_label']) || $_FILES['shipping_label']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Shipping label is required.']);
        exit();
    }

    $upload_result = upload_file($_FILES['shipping_label'], UPLOADS_PATH . '/shipping_labels');
    if (!$upload_result['status']) {
        echo json_encode(['status' => 'error', 'message' => $upload_result['message']]);
        exit();
    }

    $shipping_label = $upload_result['file_name'];
    $order_number = 'ORD-' . strtoupper(uniqid());

    try {
        $db->beginTransaction();

        // Deduct balance
        $stmt = $db->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
        $stmt->execute([$product['price'], $user_id]);

        // Update stock
        $stmt = $db->prepare("UPDATE products SET stock = stock - 1 WHERE id = ?");
        $stmt->execute([$product_id]);

        // Create order
        $stmt = $db->prepare("INSERT INTO orders (order_number, product_id, seller_id, price, delivery_partner, shipping_label, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$order_number, $product_id, $user_id, $product['price'], $delivery_partner, $shipping_label]);

        // Create notification for admin
        create_notification($db, null, 'New Order', "New order #$order_number placed by " . $_SESSION['full_name'], 'info');

        // Log activity
        log_activity($db, $user_id, 'order_placed', "Placed order #$order_number for product ID: $product_id");

        $db->commit();
        echo json_encode(['status' => 'success', 'message' => 'Order placed successfully!']);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Failed to place order. Please try again.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
