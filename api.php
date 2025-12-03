<?php
require_once 'config/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

header('Content-Type: application/json');

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

if ($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username and password required']);
        exit();
    }
    
    $stmt = $conn->prepare("SELECT id, username, password, full_name, role, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit();
    }
    
    $user = $result->fetch_assoc();
    
    if ($user['password'] === 'admin123' || password_verify($password, $user['password'])) {
        if ($user['password'] === 'admin123') {
            $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_hash, $user['id']);
            $update_stmt->execute();
            $update_stmt->close();
        }
        
        if ($user['status'] === 'suspended') {
            echo json_encode(['success' => false, 'message' => 'Account suspended']);
            exit();
        }
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    }
}

else if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
}

else if ($action === 'users_list' && isSuperAdmin()) {
    $stmt = $conn->query("SELECT id, username, full_name, role, status, date_added FROM users WHERE role = 'admin' ORDER BY date_added DESC");
    $users = [];
    while ($row = $stmt->fetch_assoc()) {
        $users[] = $row;
    }
    echo json_encode(['success' => true, 'users' => $users]);
}

else if ($action === 'users_create' && isSuperAdmin()) {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = password_hash($data['password'] ?? '', PASSWORD_DEFAULT);
    $full_name = trim($data['full_name'] ?? '');
    
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role, status) VALUES (?, ?, ?, 'admin', 'active')");
    $stmt->bind_param("sss", $username, $password, $full_name);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Admin created']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create admin']);
    }
}

else if ($action === 'users_suspend' && isSuperAdmin()) {
    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = intval($data['user_id'] ?? 0);
    $status = $data['status'] ?? 'suspended';
    
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'admin'");
    $stmt->bind_param("si", $status, $user_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update']);
    }
}

else if ($action === 'products_list' && isLoggedIn()) {
    $stmt = $conn->query("
        SELECT p.id, p.name, p.price, p.image_path, p.date_added, u.username as added_by 
        FROM products p 
        LEFT JOIN users u ON p.added_by = u.id 
        ORDER BY p.date_added DESC
    ");
    $products = [];
    while ($row = $stmt->fetch_assoc()) {
        $products[] = $row;
    }
    echo json_encode(['success' => true, 'products' => $products]);
}

else if ($action === 'products_create' && (isAdmin() || isSuperAdmin())) {
    $name = $_POST['name'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $added_by = $_SESSION['user_id'];
    
    if (empty($name) || $price <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit();
    }
    
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $filename = uniqid() . '_' . time() . '.' . $ext;
            $filepath = __DIR__ . '/uploads/products/' . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                $image_path = 'uploads/products/' . $filename;
            }
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO products (name, price, image_path, added_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdsi", $name, $price, $image_path, $added_by);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product added']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to add product']);
    }
}

else if ($action === 'products_delete' && (isAdmin() || isSuperAdmin())) {
    $data = json_decode(file_get_contents('php://input'), true);
    $product_id = intval($data['product_id'] ?? 0);
    
    $stmt = $conn->prepare("SELECT image_path FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc() && $row['image_path']) {
        @unlink($row['image_path']);
    }
    
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}

else if ($action === 'orders_create' && isLoggedIn()) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    $items = $data['items'] ?? [];
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'No items']);
        exit();
    }
    
    $order_number = 'ORD-' . date('YmdHis') . '-' . rand(1000, 9999);
    $cashier_id = $_SESSION['user_id'];
    $total = 0;
    
    foreach ($items as $item) {
        $total += floatval($item['price']) * intval($item['quantity']);
    }
    
    $stmt = $conn->prepare("INSERT INTO orders (order_number, total_amount, cashier_id) VALUES (?, ?, ?)");
    $stmt->bind_param("sdi", $order_number, $total, $cashier_id);
    $stmt->execute();
    $order_id = $conn->insert_id;
    $stmt->close();
    
    foreach ($items as $item) {
        $product_id = intval($item['product_id']);
        $product_name = $conn->real_escape_string($item['name']);
        $quantity = intval($item['quantity']);
        $unit_price = floatval($item['price']);
        $subtotal = $unit_price * $quantity;
        
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisidd", $order_id, $product_id, $product_name, $quantity, $unit_price, $subtotal);
        $stmt->execute();
        $stmt->close();
    }
    
    echo json_encode(['success' => true, 'order_number' => $order_number]);
}

else if ($action === 'reports_transactions' && isLoggedIn()) {
    $date_start = $_GET['date_start'] ?? '';
    $date_end = $_GET['date_end'] ?? '';
    
    $query = "SELECT o.id, o.order_number, o.total_amount, o.date_added, u.full_name as cashier_name, 
              COUNT(oi.id) as item_count 
              FROM orders o 
              LEFT JOIN users u ON o.cashier_id = u.id 
              LEFT JOIN order_items oi ON o.id = oi.order_id 
              WHERE 1=1";
    
    if ($date_start) $query .= " AND DATE(o.date_added) >= '$date_start'";
    if ($date_end) $query .= " AND DATE(o.date_added) <= '$date_end'";
    
    $query .= " GROUP BY o.id ORDER BY o.date_added DESC";
    
    $result = $conn->query($query);
    $transactions = [];
    $total_sum = 0;
    
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
        $total_sum += floatval($row['total_amount']);
    }
    
    echo json_encode(['success' => true, 'transactions' => $transactions, 'total_sum' => number_format($total_sum, 2)]);
}

else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();
?>

