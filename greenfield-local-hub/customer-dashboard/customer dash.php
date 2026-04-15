<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login/login.php");
    exit;
}

$user_id = (int)($_SESSION["user_id"] ?? 0);
$user_name = $_SESSION["full_name"] ?? "Customer";
$user_role = $_SESSION["user_role"] ?? "";

date_default_timezone_set("Europe/London");
$hour = (int)date("H");

if ($hour >= 5 && $hour < 12) {
    $greeting = "Good morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

$total_orders = 0;
$pending_orders = 0;
$completed_orders = 0;
$total_spent = 0.00;
$recent_orders = [];
$basket_count = 0;

if (!empty($_SESSION["basket"])) {
    foreach ($_SESSION["basket"] as $basket_item) {
        $basket_count += (int)$basket_item["quantity"];
    }
}

$count_result = $conn->query("
    SELECT COUNT(*) AS total_orders
    FROM orders
    WHERE user_id = $user_id
");

if ($count_result && $row = $count_result->fetch_assoc()) {
    $total_orders = (int)$row["total_orders"];
}

$pending_result = $conn->query("
    SELECT COUNT(*) AS pending_orders
    FROM orders
    WHERE user_id = $user_id
    AND status = 'Pending'
");

if ($pending_result && $row = $pending_result->fetch_assoc()) {
    $pending_orders = (int)$row["pending_orders"];
}

$completed_result = $conn->query("
    SELECT COUNT(*) AS completed_orders
    FROM orders
    WHERE user_id = $user_id
    AND status = 'Completed'
");

if ($completed_result && $row = $completed_result->fetch_assoc()) {
    $completed_orders = (int)$row["completed_orders"];
}

$spent_result = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total_spent
    FROM orders
    WHERE user_id = $user_id
");

if ($spent_result && $row = $spent_result->fetch_assoc()) {
    $total_spent = (float)$row["total_spent"];
}

$orders_result = $conn->query("
    SELECT order_id, order_date, collection_point, status, total_amount
    FROM orders
    WHERE user_id = $user_id
    ORDER BY order_date DESC
    LIMIT 5
");

if ($orders_result) {
    while ($row = $orders_result->fetch_assoc()) {
        $recent_orders[] = $row;
    }
}

function formatOrderDate($date) {
    if (!$date) {
        return "Not set";
    }
    return date("d/m/Y", strtotime($date));
}

function getMethodLabel($collection_point) {
    return !empty($collection_point) ? "Collection" : "Delivery";
}

function getStatusClass($status) {
    $status = strtolower(trim($status));

    if ($status === "pending") {
        return "pending";
    }

    if ($status === "completed") {
        return "done";
    }

    return "delivery";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Customer Dashboard</title>
  <link rel="stylesheet" href="customer dash.css?v=2" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
  />
</head>
<body>

  <header class="site-header">
    <nav class="navbar">

      <div class="logo">
        <img src="../images/logo.png" alt="Greenfield Local Hub logo" />
        <span class="logo-text">Greenfield Local Hub</span>
      </div>

      <ul class="nav-links">
        <li><a href="../produce/produce.php">Produce</a></li>
        <li><a href="../produce/checkout/checkout.php">Checkout</a></li>
        <li><a href="../customer-dashboard/customer%20dash.php" class="active-link">My Account</a></li>
        <li><a href="../about/about.html">About</a></li>
        <li><a href="../contact/contact.html">Contact</a></li>
      </ul>

      <div class="nav-actions">
        <a href="../produce/checkout/checkout.php" class="basket-btn active-basket">
          <i class="fa-solid fa-basket-shopping"></i>
          <span id="basketCount"><?php echo $basket_count; ?></span>
        </a>

        <a href="../home/index.html" class="login-nav-btn">Log out</a>
      </div>

    </nav>
  </header>

  <main class="dashboard-main">

    <section class="welcome-box">
      <h1><?php echo $greeting . ", " . htmlspecialchars($user_name); ?> 👋</h1>
      <p>
        You can view your recent orders, check order status, and continue shopping
        through the Greenfield Local Hub system.
      </p>
    </section>

    <section class="stats-grid">

      <div class="stat-card">
        <i class="fa-solid fa-cart-shopping"></i>
        <h2><?php echo $total_orders; ?></h2>
        <p>Total Orders</p>
      </div>

      <div class="stat-card">
        <i class="fa-solid fa-clock"></i>
        <h2><?php echo $pending_orders; ?></h2>
        <p>Pending</p>
      </div>

      <div class="stat-card">
        <i class="fa-solid fa-check"></i>
        <h2><?php echo $completed_orders; ?></h2>
        <p>Completed</p>
      </div>

      <div class="stat-card">
        <i class="fa-solid fa-pound-sign"></i>
        <h2>£<?php echo number_format($total_spent, 2); ?></h2>
        <p>Total Spent</p>
      </div>

    </section>

    <section class="orders-section">
      <div class="section-header">
        <h2>Recent Orders</h2>
        <a href="../produce/checkout/checkout.php">Back to checkout</a>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Date</th>
              <th>Method</th>
              <th>Status</th>
              <th>Total</th>
            </tr>
          </thead>

          <tbody>
            <?php if (!empty($recent_orders)): ?>
              <?php foreach ($recent_orders as $order): ?>
                <tr>
                  <td>#<?php echo (int)$order["order_id"]; ?></td>
                  <td><?php echo htmlspecialchars(formatOrderDate($order["order_date"])); ?></td>
                  <td><?php echo htmlspecialchars(getMethodLabel($order["collection_point"])); ?></td>
                  <td class="<?php echo htmlspecialchars(getStatusClass($order["status"])); ?>">
                    <?php echo htmlspecialchars($order["status"]); ?>
                  </td>
                  <td>£<?php echo number_format((float)$order["total_amount"], 2); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5">No orders found yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="quick-links">
      <a href="../produce/produce.php" class="quick-btn">
        <i class="fa-solid fa-basket-shopping"></i>
        Shop Produce
      </a>

      <a href="../produce/checkout/checkout.php" class="quick-btn">
        <i class="fa-solid fa-cart-arrow-down"></i>
        View Basket
      </a>

      <a href="../login/logout.php" class="quick-btn">
        <i class="fa-solid fa-right-from-bracket"></i>
        Logout
      </a>
    </section>

  </main>

  <footer class="site-footer">
    <div class="footer-content">
      <p>&copy; 2026 Greenfield Local Hub. All rights reserved.</p>

      <div class="footer-links">
        <a href="../contact/contact.html">Support</a>
        <a href="../privacy/privacy.html">Privacy</a>
        <a href="../terms/terms.html">Terms</a>
      </div>
    </div>
  </footer>

</body>
</html>