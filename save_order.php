<?php
// We will catch every possible error
try {
    // 1. Start session and connect to DB
    // This will throw an error if db.php is missing or crashes
    if (!@include 'db.php') {
        throw new Exception("CRITICAL ERROR: 'db.php' file not found. Check file name and path.");
    }

    // 2. Security: Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("User not logged in. Session ID: " . session_id());
    }
    
    // 3. Security: Check if cart exists
    if (empty($_SESSION['cart'])) {
        throw new Exception("Cart is empty.");
    }

    // 4. Get data from the client-side (the fetch request)
    $data = json_decode(file_get_contents('php://input'), true);
    $payment_id = $data['payment_id'] ?? null;

    if (empty($payment_id)) {
        throw new Exception("Payment ID not provided from JavaScript.");
    }

    $user_id = $_SESSION['user_id'];
    $total_price = 0;

    // 5. Securely calculate total price on the SERVER
    $product_ids = array_keys($_SESSION['cart']);
    if (empty($product_ids)) {
         throw new Exception("Cart is empty (no product IDs).");
    }
    
    $safe_ids = implode(',', array_map('intval', $product_ids));
    $sql = "SELECT product_id, price FROM products WHERE product_id IN ($safe_ids)";
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("Failed to query products: " . $conn->error);
    }

    $product_prices = [];
    while ($row = $result->fetch_assoc()) {
        $product_prices[$row['product_id']] = $row['price'];
    }

    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        if (!isset($product_prices[$product_id])) {
            throw new Exception("A product in your cart (ID: $product_id) was not found in the database.");
        }
        $total_price += ($product_prices[$product_id]) * $quantity;
    }

    if ($total_price <= 0) {
        throw new Exception("Calculated total is zero.");
    }

    // 6. Insert the order into the database
    $sql_insert = "INSERT INTO orders (user_id, total_amount, status, payment_id) VALUES (?, ?, 'Confirmed', ?)";
    
    if ($stmt = $conn->prepare($sql_insert)) {
        // "ids" = integer, double, string
        $stmt->bind_param("ids", $user_id, $total_price, $payment_id);
        
        if ($stmt->execute() === false) {
            // This catches errors like "Unknown column" or "Data too long"
            throw new Exception("Statement execute failed: " . $stmt->error);
        }
        
        // 7. Clear the cart from the session
        unset($_SESSION['cart']);
        
        // 8. Send success response back to JavaScript
        echo json_encode(['status' => 'success', 'order_id' => $stmt->insert_id]);
        $stmt->close();

    } else {
        throw new Exception("Failed to prepare statement: " . $conn->error);
    }

} catch (Exception $e) {
    // 7. Handle any and all errors and send them as JSON
    // This will now show up in your 'alert()' box
    // We explicitly set the content type so the JS knows it's JSON
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage(),
        'line' => $e->getLine() // Helps with debugging
    ]);
}

// 8. Check if $conn exists before closing
if (isset($conn) && $conn) {
    $conn->close();
}
?>