<?php
// Must include db.php first to start the session
include 'db.php';

// --- Security Check ---
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get user info from session
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$full_name = $_SESSION['full_name'];

// --- Data Fetching ---

// 1. Fetch Dashboard Summary Data
function fetchDashboardSummary($conn, $user_id, $user_role) {
    $output = "";
    if ($user_role == 'admin') {
        // --- ADMIN DASHBOARD ---
        $output .= "<h4>Quick Stats</h4><p>Welcome to the admin panel.</p>";
        
        // Fetch Available Products Summary
        $output .= "<h5>Available Products</h5>";
        $sql_available = "SELECT * FROM products WHERE status = 'available' ORDER BY name LIMIT 5";
        if ($result = $conn->query($sql_available)) {
            $output .= "<ul>";
            while ($row = $result->fetch_assoc()) {
                $output .= "<li>{$row['name']} - ₹{$row['price']}</li>";
            }
            $output .= "<li>...and more.</li></ul>";
        }

        // Fetch Upcoming Cameras Summary
        $output .= "<h5>Upcoming Cameras</h5>";
        $sql_upcoming = "SELECT * FROM products WHERE status = 'upcoming' ORDER BY name LIMIT 5";
        if ($result = $conn->query($sql_upcoming)) {
            $output .= "<ul>";
            while ($row = $result->fetch_assoc()) {
                $output .= "<li>{$row['name']}</li>";
            }
            $output .= "</ul>";
        }
        
    } else {
        // --- CUSTOMER DASHBOARD ---
        $output .= "<h4>Recent Activity</h4>";
        $output .= "<p>Here's a summary of your most recent transactions. For a full list, see the 'Order History' tab.</p>";
        
        $sql_history = "SELECT order_id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5";
        
        if ($stmt = $conn->prepare($sql_history)) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $output .= "<ul class='recent-orders'>";
                while ($row = $result->fetch_assoc()) {
                    $formatted_date = date("F j, Y, g:i a", strtotime($row['order_date']));
                    $output .= "<li>Order #{$row['order_id']} [{$formatted_date}] - <strong>₹{$row['total_amount']}</strong> ({$row['status']})</li>";
                }
                $output .= "</ul>";
            } else {
                $output .= "<p>You have no past transactions.</p>";
            }
            $stmt->close();
        } else {
            $output .= "<p>Error preparing statement: " . $conn->error . "</p>";
        }
    }
    return $output;
}

// 2. Fetch Full Order History (Customer Only)
function fetchFullOrderHistory($conn, $user_id) {
    $output = "";
    $sql = "SELECT order_id, order_date, total_amount, status, payment_id FROM orders WHERE user_id = ? ORDER BY order_date DESC";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $output .= "<table class='cart-table'>"; // Re-using cart table styles
            $output .= "<thead><tr><th>Order ID</th><th>Date</th><th>Total Amount</th><th>Status</th><th>Payment ID</th></tr></thead>";
            $output .= "<tbody>";
            while ($row = $result->fetch_assoc()) {
                $formatted_date = date("F j, Y, g:i a", strtotime($row['order_date']));
                $output .= "<tr>
                                <td>#{$row['order_id']}</td>
                                <td>{$formatted_date}</td>
                                <td>₹{$row['total_amount']}</td>
                                <td>{$row['status']}</td>
                                <td>{$row['payment_id']}</td>
                              </tr>";
            }
            $output .= "</tbody></table>";
        } else {
            $output .= "<p>You have no past transactions.</p>";
        }
        $stmt->close();
    } else {
         $output .= "<p>Error preparing statement: " . $conn->error . "</p>";
    }
    return $output;
}

// 3. Fetch User Profile Data
function fetchUserProfile($conn, $user_id) {
    $sql = "SELECT full_name, email, user_role FROM users WHERE user_id = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
    }
    return null;
}

// --- Execute Fetch Functions ---
$dashboard_summary_html = fetchDashboardSummary($conn, $user_id, $user_role);
$user_profile_data = fetchUserProfile($conn, $user_id);

$order_history_html = ""; // Initialize for admin
if ($user_role == 'customer') {
    $order_history_html = fetchFullOrderHistory($conn, $user_id);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SnapShot</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Add some specific styles for the dashboard sections */
        .dashboard-content section {
            display: none; /* Hide all sections by default */
            animation: fadeIn 0.3s ease-in-out;
        }
        .dashboard-content section.active {
            display: block; /* Show the active section */
        }
        
        .profile-view {
            max-width: 500px;
        }
        .profile-view .form-group {
            margin-bottom: 1rem;
        }
        .profile-view .form-group label {
            font-weight: 600;
            color: #555;
            display: block;
        }
        .profile-view .form-group p {
            background: #f4f4f4;
            padding: 0.75rem;
            border-radius: 4px;
            border: 1px solid #ddd;
            margin: 0.5rem 0 0 0;
        }
        
        .recent-orders li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <nav class="sidebar">
            <h3>SnapShot</h3>
            <p>Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong></p>
            <ul>
                <li><a href="#dashboard" class="nav-link active">Dashboard</a></li>
                <li><a href="#profile" class="nav-link">My Profile</a></li>
                
                <?php if ($user_role == 'admin'): ?>
                    <li><a href="#products" class="nav-link">Manage Products</a></li>
                    <li><a href="#orders" class="nav-link">All Orders</a></li>
                <?php else: ?>
                    <li><a href="#history" class="nav-link">Order History</a></li>
                <?php endif; ?>
                
                <li><a href="index.php">Back to Store</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main class="dashboard-content">
            
            <section id="dashboard" class="active">
                <h2>Dashboard</h2>
                <div class="records-container">
                    <?php echo $dashboard_summary_html; ?>
                </div>
            </section>
            
            <section id="profile">
                <h2>My Profile</h2>
                <div class="records-container profile-view">
                    <?php if ($user_profile_data): ?>
                        <div class="form-group">
                            <label>Full Name</label>
                            <p><?php echo htmlspecialchars($user_profile_data['full_name']); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <p><?php echo htmlspecialchars($user_profile_data['email']); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Account Type</label>
                            <p><?php echo ucfirst(htmlspecialchars($user_profile_data['user_role'])); ?></p>
                        </div>
                    <?php else: ?>
                        <p class="error-message">Could not load profile data.</p>
                    <?php endif; ?>
                </div>
            </section>

             <?php if ($user_role == 'admin'): ?>
                <section id="products">
                    <h2>Manage Products</h2>
                    <div class="records-container">
                        <p>This section will contain forms to add, edit, and delete products.</p>
                    </div>
                </section>
                <section id="orders">
                    <h2>All Orders</h2>
                    <div class="records-container">
                        <p>This section will show a list of all transactions from all users.</p>
                    </div>
                </section>
            
             <?php else: ?>
                <section id="history">
                    <h2>Full Order History</h2>
                    <div class="records-container">
                         <?php echo $order_history_html; ?>
                    </div>
                </section>
            <?php endif; ?>

        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('.nav-link');
            const sections = document.querySelectorAll('.dashboard-content section');

            // Function to show section based on hash
            function showSectionFromHash() {
                const hash = window.location.hash || '#dashboard'; // Default to #dashboard
                
                // Hide all sections
                sections.forEach(section => {
                    section.classList.remove('active');
                });

                // Deactivate all links
                links.forEach(link => {
                    link.classList.remove('active');
                });

                // Show the target section
                const targetSection = document.querySelector(hash);
                if (targetSection) {
                    targetSection.classList.add('active');
                }

                // Activate the target link
                const targetLink = document.querySelector(`.nav-link[href="${hash}"]`);
                if (targetLink) {
                    targetLink.classList.add('active');
                }
            }

            // Show initial section on page load
            showSectionFromHash();

            // Handle link clicks
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    // Only prevent default for hash links
                    if (this.getAttribute('href').startsWith('#')) {
                        e.preventDefault();
                        const targetId = this.getAttribute('href');
                        
                        // Update URL hash
                        window.location.hash = targetId;

                        // Show the target section
                        showSectionFromHash();
                    }
                });
            });

            // Listen for hash changes (e.g., browser back/forward)
            window.addEventListener('hashchange', showSectionFromHash);
        });
    </script>
</body>
</html>