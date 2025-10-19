<?php
// We must include db.php to start the session and connect to the database
include 'db.php';

// --- Cart Logic ---

// 1. Initialize the cart if it doesn't exist
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = []; // Will store [product_id => quantity]
}

// 2. Get the current action (view products, view cart, checkout)
$action = $_GET['action'] ?? 'home'; // Default action is 'home' (show products)

// 3. Handle Cart Actions (Add, Remove, Empty)
if ($action === 'add' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    // If product is already in cart, increment quantity. Otherwise, add it.
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]++;
    } else {
        $_SESSION['cart'][$product_id] = 1;
    }
    
    // Redirect back to the home page after adding
    header('Location: index.php');
    exit;
}

if ($action === 'remove' && isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    // Redirect to the cart page
    header('Location: index.php?action=cart');
    exit;
}

if ($action === 'empty') {
    $_SESSION['cart'] = [];
    // Redirect to the cart page
    header('Location: index.php?action=cart');
    exit;
}

// 4. Calculate total cart items for the nav bar
$cart_item_count = 0;
foreach ($_SESSION['cart'] as $quantity) {
    $cart_item_count += $quantity;
}

// --- Page Data Logic ---

// These variables will hold the data to display
$products = [];
$cart_details = [];
$total_price = 0;

// 5. Fetch data based on the action
if ($action === 'home') {
    // Fetch all available products
    $sql = "SELECT * FROM products WHERE status = 'available'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
} elseif ($action === 'cart' || $action === 'checkout') {
    // Fetch details for items *in the cart*
    if (!empty($_SESSION['cart'])) {
        $product_ids = array_keys($_SESSION['cart']);
        $safe_ids = implode(',', array_map('intval', $product_ids)); // Sanitize IDs
        
        $sql = "SELECT * FROM products WHERE product_id IN ($safe_ids)";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $quantity = $_SESSION['cart'][$row['product_id']];
                $subtotal = $row['price'] * $quantity;
                $total_price += $subtotal;
                
                $cart_details[] = [
                    'id' => $row['product_id'],
                    'name' => $row['name'],
                    'price' => $row['price'],
                    'quantity' => $quantity,
                    'subtotal' => $subtotal
                ];
            }
        }
    }

    // 6. Security Check for Checkout
    if ($action === 'checkout' && !isset($_SESSION['user_id'])) {
        // User must be logged in to check out
        header('Location: login.php?redirect=checkout'); // Redirect to login
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SnapShot - Digital Camera Store</title>
    <link rel="stylesheet" href="style.css">
    <script>
            // 2. Define payment options
            var options = {
                "key": "rzp_test_RVEuIDUB4s3oJQ", // Replace with your key
                "amount": "<?php echo $total_price * 100; ?>", 
                "currency": "INR", 
                "name": "SnapShot Cameras",
                "description": "Payment for Camera Order",
                
                "image": "https://cdn.icon-icons.com/icons2/2248/PNG/512/camera_icon_138128.png",
                // --- THIS IS THE UPDATED HANDLER ---
                "handler": function (response) {
                    var payment_id = response.razorpay_payment_id;

                    // Send the payment_id to our new server script
                    fetch('save_order.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            payment_id: payment_id
                        })
                    })
                    // NEW: We check if the response is valid JSON
                    .then(response => {
                        // Get the text first, to check for errors
                        return response.text().then(text => {
                            try {
                                // Try to parse it as JSON
                                return JSON.parse(text);
                            } catch (e) {
                                // If it fails, it's an HTML error
                                // Throw an error with the HTML/text from the server
                                throw new Error("Server returned an invalid response (not JSON). Check the console for the full server response. Error: " + text);
                            }
                        });
                    })
                    .then(data => {
                        // This part now only runs if the JSON is valid
                        if (data.status === 'success') {
                            alert('Payment Successful! Your order has been saved.');
                            window.location.href = 'dashboard.php#history';
                        } else {
                            // This shows the error message from save_order.php
                            alert('Payment successful, but failed to save order. Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        // This will catch the error we threw above
                        console.error('Fetch Error:', error.message);
                        alert('CRITICAL ERROR: ' + error.message);
                    });
                },

                "prefill": {
                    "name": "<?php echo $_SESSION['full_name'] ?? 'Customer'; ?>",
                    "email": "<?php echo 'customer@example.com'; /* Replace with user's real email */ ?>",
                    "contact": "9999999999"
                },
                "theme": {
                    "color": "#007aff"
                }
            };

            // 3. Initialize Razorpay
            var rzp = new Razorpay(options);

            // 4. Attach click event to the button
            document.getElementById('rzp-button').onclick = function(e){
                rzp.open();
                e.preventDefault();
            }
        </script>
</head>
<body>

    <header class="main-header">
        <div class="container">
            <h1 class="logo">SnapShot</h1>
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="gallery.php">Gallery</a></li>
                    <li><a href="contact.php">Contact Us</a></li>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="dashboard.php">Profile</a></li>
                        <li><a href="logout.php">Logout</a></li>
                    <?php else: ?>
                        <li><a href="login.php">Login</a></li>
                    <?php endif; ?>
                    
                    <li><a href="index.php?action=cart" class="btn-cart">Cart (<?php echo $cart_item_count; ?>)</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container page-content">

        <?php // ------------------- VIEW 1: HOME (PRODUCT GRID) ------------------- ?>
        <?php if ($action === 'home'): ?>
            <h2>Our Cameras</h2>
            <div class="product-grid">
                <?php if (empty($products)): ?>
                    <p>No products are currently available.</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        
                        <div class="product-card product-card-clickable" 
                             data-id="<?php echo $product['product_id']; ?>"
                             data-name="<?php echo htmlspecialchars($product['name']); ?>"
                             data-description="<?php echo htmlspecialchars($product['description']); ?>"
                             data-price="$<?php echo number_format($product['price'], 2); ?>"
                             data-image="imgs/<?php echo htmlspecialchars($product['image_url'] ?? 'placeholder.jpg'); ?>">
                            
                            <img src="imgs/<?php echo htmlspecialchars($product['image_url'] ?? 'placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="product-desc"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></p>
                            <p class="product-price">$<?php echo number_format($product['price'], 2); ?></p>
                            </div>
                        
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>


        <?php // ------------------- VIEW 2: SHOPPING CART ------------------- ?>
        <?php if ($action === 'cart'): ?>
            <h2>Your Shopping Cart</h2>
            <?php if (empty($cart_details)): ?>
                <p>Your cart is empty.</p>
                <a href="index.php" class="btn">Continue Shopping</a>
            <?php else: ?>
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_details as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                <td><a href="index.php?action=remove&id=<?php echo $item['id']; ?>">Remove</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="cart-summary">
                    <h3>Grand Total: $<?php echo number_format($total_price, 2); ?></h3>
                    <div class="cart-actions">
                        <a href="index.php?action=empty" class="btn-secondary">Empty Cart</a>
                        <a href="index.php?action=checkout" class="btn">Proceed to Checkout</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>


        <?php // ------------------- VIEW 3: CHECKOUT (PAYMENT) ------------------- ?>
        <?php if ($action === 'checkout'): ?>
            <h2>Checkout</h2>
            <?php if (empty($cart_details)): ?>
                <p>Your cart is empty. Nothing to check out.</p>
                <a href="index.php" class="btn">Continue Shopping</a>
            <?php else: ?>
                <div class="bill-summary">
                    <h3>Order Summary</h3>
                    <?php foreach ($cart_details as $item): ?>
                        <div class="bill-item">
                            <span><?php echo htmlspecialchars($item['name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                            <strong>$<?php echo number_format($item['subtotal'], 2); ?></strong>
                        </div>
                    <?php endforeach; ?>
                    <div class="bill-total">
                        <span>Total Amount</span>
                        <span>$<?php echo number_format($total_price, 2); ?></span>
                    </div>

                    <button id="rzp-button" class="btn" style="margin-top: 2rem; width: 100%;">Pay with Razorpay</button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div> <?php if ($action === 'checkout' && !empty($cart_details)): ?>
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        
    <script>
            // 2. Define payment options
            var options = {
                "key": "rzp_test_RVEuIDUB4s3oJQ", // Replace with your key
                "amount": "<?php echo $total_price * 100; ?>", 
                "currency": "INR", 
                "name": "SnapShot Cameras",
                "description": "Payment for Camera Order",
                
                // --- THIS IS THE FIX ---
                // This is a valid, public URL for a camera icon.
                "image": "https://cdn.icon-icons.com/icons2/2248/PNG/512/camera_icon_138128.png",
                // --- END OF FIX ---

                "handler": function (response) {
                    var payment_id = response.razorpay_payment_id;

                    // Send the payment_id to our new server script
                    fetch('save_order.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            payment_id: payment_id
                        })
                    })
                    // NEW: We check if the response is valid JSON
                    .then(response => {
                        // Get the text first, to check for errors
                        return response.text().then(text => {
                            try {
                                // Try to parse it as JSON
                                return JSON.parse(text);
                            } catch (e) {
                                // If it fails, it's an HTML error
                                // Throw an error with the HTML/text from the server
                                throw new Error("Server returned an invalid response (not JSON). Check the console for the full server response. Error: " + text);
                            }
                        });
                    })
                    .then(data => {
                        // This part now only runs if the JSON is valid
                        if (data.status === 'success') {
                            alert('Payment Successful! Your order has been saved.');
                            window.location.href = 'dashboard.php#history';
                        } else {
                            // This shows the error message from save_order.php
                            alert('Payment successful, but failed to save order. Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        // This will catch the error we threw above
                        console.error('Fetch Error:', error.message);
                        alert('CRITICAL ERROR: ' + error.message);
                    });
                },

                "prefill": {
                    "name": "<?php echo $_SESSION['full_name'] ?? 'Customer'; ?>",
                    "email": "<?php echo 'customer@example.com'; /* Replace with user's real email */ ?>",
                    "contact": "9999999999"
                },
                "theme": {
                    "color": "#007aff"
                }
            };

            // 3. Initialize Razorpay
            var rzp = new Razorpay(options);

            // 4. Attach click event to the button
            document.getElementById('rzp-button').onclick = function(e){
                rzp.open();
                e.preventDefault();
            }
        </script>
    <?php endif; ?>


    <div id="product-modal" class="modal-overlay" style="display:none;">
        <div class="modal-content">
            <span class="modal-close">&times;</span>
            <div class="modal-body">
                <img id="modal-img" src="" alt="Product Image">
                <div class="modal-details">
                    <h2 id="modal-name"></h2>
                    <p id="modal-desc"></p>
                    <p class="modal-price" id="modal-price"></p>
                    <a id="modal-add-to-cart" href="#" class="btn">Add to Cart</a>
                </div>
            </div>
        </div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('product-modal');
            const modalClose = document.querySelector('.modal-close');
            
            // Get modal elements to populate
            const modalImg = document.getElementById('modal-img');
            const modalName = document.getElementById('modal-name');
            const modalDesc = document.getElementById('modal-desc');
            const modalPrice = document.getElementById('modal-price');
            const modalBtn = document.getElementById('modal-add-to-cart');

            // Get all clickable product cards
            const productCards = document.querySelectorAll('.product-card-clickable');

            productCards.forEach(card => {
                card.addEventListener('click', function() {
                    // Get data from data-* attributes
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    const description = this.dataset.description;
                    const price = this.dataset.price;
                    const image = this.dataset.image;

                    // Populate the modal
                    modalImg.src = image;
                    modalName.textContent = name;
                    modalDesc.textContent = description;
                    modalPrice.textContent = price;
                    modalBtn.href = `index.php?action=add&id=${id}`;

                    // Show the modal
                    modal.style.display = 'flex';
                });
            });

            // Function to close the modal
            function closeModal() {
                modal.style.display = 'none';
            }

            // Close modal when 'x' is clicked
            modalClose.addEventListener('click', closeModal);

            // Close modal when overlay is clicked
            modal.addEventListener('click', function(event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
        });
    </SCript>

</body>
</html>