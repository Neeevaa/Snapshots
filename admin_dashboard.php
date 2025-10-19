<?php
include 'db.php';

// --- Security Check ---
// Must be an admin to see this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$full_name = $_SESSION['full_name'];

// --- Data Fetching ---

// 1. Fetch All Customers
function fetchAllCustomers($conn) {
    $output = "";
    $sql = "SELECT user_id, full_name, email FROM users WHERE user_role = 'customer' ORDER BY full_name";
    if ($result = $conn->query($sql)) {
        if ($result->num_rows > 0) {
            $output .= "<table class='cart-table'>";
            $output .= "<thead><tr><th>User ID</th><th>Full Name</th><th>Email</th></tr></thead>";
            $output .= "<tbody>";
            while ($row = $result->fetch_assoc()) {
                $output .= "<tr>
                                <td>{$row['user_id']}</td>
                                <td>" . htmlspecialchars($row['full_name']) . "</td>
                                <td>" . htmlspecialchars($row['email']) . "</td>
                              </tr>";
            }
            $output .= "</tbody></table>";
        } else {
            $output .= "<p>No customers found.</p>";
        }
    }
    return $output;
}

// 2. Fetch Orders (with filtering)
function fetchAllOrders($conn) {
    $output = "";
    $filter = $_GET['filter'] ?? 'all'; // Get filter from URL, default to 'all'
    $where_clause = "";

    switch ($filter) {
        case 'day':
            $where_clause = "WHERE DATE(o.order_date) = CURDATE()";
            break;
        case 'week':
            $where_clause = "WHERE YEARWEEK(o.order_date) = YEARWEEK(CURDATE())";
            break;
        case 'month':
            $where_clause = "WHERE MONTH(o.order_date) = MONTH(CURDATE()) AND YEAR(o.order_date) = YEAR(CURDATE())";
            break;
    }

    $sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, o.payment_id, u.full_name, u.email
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            $where_clause
            ORDER BY o.order_date DESC";
            
    if ($result = $conn->query($sql)) {
        if ($result->num_rows > 0) {
            $output .= "<table class='cart-table'>";
            $output .= "<thead><tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Email</th><th>Total</th><th>Status</th><th>Payment ID</th></tr></thead>";
            $output .= "<tbody>";
            while ($row = $result->fetch_assoc()) {
                $formatted_date = date("F j, Y, g:i a", strtotime($row['order_date']));
                $output .= "<tr>
                                <td>#{$row['order_id']}</td>
                                <td>{$formatted_date}</td>
                                <td>" . htmlspecialchars($row['full_name']) . "</td>
                                <td>" . htmlspecialchars($row['email']) . "</td>
                                <td>₹{$row['total_amount']}</td>
                                <td>{$row['status']}</td>
                                <td>{$row['payment_id']}</td>
                              </tr>";
            }
            $output .= "</tbody></table>";
        } else {
            $output .= "<p>No orders found for this period.</p>";
        }
    } else {
        $output .= "<p>Error fetching orders: " . $conn->error . "</p>";
    }
    return $output;
}

// --- Execute Fetch Functions ---
$all_customers_html = fetchAllCustomers($conn);
$all_orders_html = fetchAllOrders($conn); // This now includes filter logic

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SnapShot</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-content section { display: none; }
        .dashboard-content section.active { display: block; }
        .filter-form {
            background: #f4f4f4;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        .filter-form label { font-weight: 600; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <nav class="sidebar">
            <h3>SnapShot Admin</h3>
            <p>Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong></p>
            <ul>
                <li><a href="#dashboard" class="nav-link active">Dashboard</a></li>
                <li><a href="#orders" class="nav-link">All Orders</a></li>
                <li><a href="#customers" class="nav-link">Customers</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <main class="dashboard-content">
            
            <section id="dashboard" class="active">
                <h2>Dashboard</h2>
                <div class="records-container">
                    <h4>Filter Orders</h4>
                    <form class="filter-form" method="GET" action="admin_dashboard.php#orders">
                        <label for="filter">Show orders from:</label>
                        <select name="filter" id="filter" onchange="this.form.submit()">
                            <option value="all" <?php echo ($_GET['filter'] ?? '') == 'all' ? 'selected' : ''; ?>>All Time</option>
                            <option value="day" <?php echo ($_GET['filter'] ?? '') == 'day' ? 'selected' : ''; ?>>Today</option>
                            <option value="week" <?php echo ($_GET['filter'] ?? '') == 'week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="month" <?php echo ($_GET['filter'] ?? '') == 'month' ? 'selected' : ''; ?>>This Month</option>
                        </select>
                        <input type="hidden" name="section" value="#orders">
                    </form>
                    <p>Select a filter above to view orders, or go to the "All Orders" tab to see all transactions.</p>
                </div>
            </section>
            
            <section id="orders">
                <h2>All Orders</h2>
                <div class="records-container">
                    <?php echo $all_orders_html; ?>
                </div>
            </section>

            <section id="customers">
                <h2>All Customers</h2>
                <div class="records-container">
                    <?php echo $all_customers_html; ?>
                </div>
            </section>

        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('.nav-link');
            const sections = document.querySelectorAll('.dashboard-content section');

            function showSectionFromHash() {
                // Check if URL has a filter query
                const urlParams = new URLSearchParams(window.location.search);
                const filterSection = urlParams.get('section'); // Check if our form was submitted

                const hash = filterSection || window.location.hash || '#dashboard';
                
                sections.forEach(section => section.classList.remove('active'));
                links.forEach(link => link.classList.remove('active'));

                const targetSection = document.querySelector(hash);
                if (targetSection) targetSection.classList.add('active');

                const targetLink = document.querySelector(`.nav-link[href="${hash}"]`);
                if (targetLink) targetLink.classList.add('active');
                
                // If we came from a filter, remove the query string to clean up the URL
                if (filterSection) {
                    window.history.replaceState({}, document.title, window.location.pathname + hash);
                }
            }

            showSectionFromHash();

            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    if (this.getAttribute('href').startsWith('#')) {
                        e.preventDefault();
                        const targetId = this.getAttribute('href');
                        window.location.hash = targetId;
                    }
                });
            });

            window.addEventListener('hashchange', showSectionFromHash);
        });
    </script>
</body>
</html>