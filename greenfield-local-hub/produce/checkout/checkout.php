<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../../includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login/login.php");
    exit;
}

$basket = $_SESSION["basket"] ?? [];
$basket_items = [];
$subtotal = 0.00;
$service_fee = 1.50;
$delivery_fee = 0.00;
$order_message = "";

$user_id = (int)$_SESSION["user_id"];
$user_name = $_SESSION["full_name"] ?? "";
$user_email = $_SESSION["email"] ?? "";
$user_role = $_SESSION["user_role"] ?? "";

// greeting
date_default_timezone_set("Europe/London");
$hour = (int)date("H");
$greeting = ($hour < 12) ? "Good morning" : (($hour < 17) ? "Good afternoon" : "Good evening");

// basket build
foreach ($basket as $item) {
    $produce_id = (int)$item["produce_id"];
    $quantity = (int)$item["quantity"];

    $result = $conn->query("SELECT * FROM produce WHERE produce_id = $produce_id");

    if ($row = $result->fetch_assoc()) {
        $row["quantity"] = $quantity;
        $row["total"] = $quantity * $row["unit_price"];
        $subtotal += $row["total"];
        $basket_items[] = $row;
    }
}

// ORDER LOGIC
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["place_order"])) {

    $delivery_method = $_POST["deliveryMethod"] ?? "collection";
    $collection_point = trim($_POST["collectionPoint"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if (empty($basket_items)) {
        $order_message = "Basket empty.";
    } else {

        $total_amount = $subtotal + $service_fee + $delivery_fee;

        // dynamic status
        $status = (rand(1,3) === 1) ? "Completed" : "Pending";

        $collection_sql = $collection_point !== "" 
            ? "'" . $conn->real_escape_string($collection_point) . "'" 
            : "NULL";

        $save_order = $conn->query("
            INSERT INTO orders (user_id, collection_point, status, total_amount)
            VALUES ($user_id, $collection_sql, '$status', $total_amount)
        ");

        if ($save_order) {
            $order_id = $conn->insert_id;

            foreach ($basket_items as $item) {

                $pid = $item["produce_id"];
                $qty = $item["quantity"];
                $price = $item["unit_price"];
                $sub = $qty * $price;

                $conn->query("
                    INSERT INTO order_items (order_id, produce_id, quantity, unit_price, subtotal)
                    VALUES ($order_id, $pid, $qty, $price, $sub)
                ");

                $conn->query("
                    UPDATE produce
                    SET quantity_available = quantity_available - $qty
                    WHERE produce_id = $pid
                ");
            }

            unset($_SESSION["basket"]);
            header("Location: ../../customer-dashboard/customer%20dash.php");
            exit;
        } else {
            $order_message = "Order failed.";
        }
    }
}

$total_amount = $subtotal + $service_fee + $delivery_fee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Checkout</title>
  <link rel="stylesheet" href="checkout.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
  />
</head>
<body>
  <header class="site-header">
    <nav class="navbar">
      <div class="logo">
        <img src="../../images/logo.png" alt="Greenfield Local Hub logo" />
        <span class="logo-text">Greenfield Local Hub</span>
      </div>

      <ul class="nav-links">
        <li><a href="../../home/index.html">Home</a></li>
        <li><a href="../../produce/produce.php">Produce</a></li>

        <?php if ($user_role === "customer"): ?>
         <li><a href="../../customer-dashboard/customer%20dash.php">My Account</a></li>
        <?php elseif (in_array($user_role, ["farmer", "staff", "manager", "admin"])): ?>
          <li><a href="../dashboard/dashboard.php">Dashboard</a></li>
        <?php endif; ?>

        <li><a href="../about/about.html">About</a></li>
        <li><a href="../contact/contact.html">Contact</a></li>
        <li><a href="../faq/faq.html">FAQ</a></li>
      </ul>

      <div class="nav-actions">
        <a href="../home/index.html" class="login-nav-btn">Log out</a>
        <a href="..produce/checkout.php" class="basket-btn active-basket">
          <i class="fa-solid fa-basket-shopping"></i>
          <span id="basketCount"><?php echo count($basket_items); ?></span>
        </a>
      </div>
    </nav>
  </header>

  <main class="checkout-main">
    <section class="checkout-hero">
      <p class="section-tag">Customer checkout</p>
      <h1>Review Basket and Place Your Order</h1>
      <p>
        Check your selected produce, update quantities, choose collection or delivery,
        and complete your order through Greenfield Local Hub.
      </p>
      <p class="checkout-greeting">
        <?php echo $greeting . ", " . htmlspecialchars($user_name); ?> 👋
      </p>
    </section>

    <section class="checkout-layout">
      <div class="basket-column">
        <div class="panel">
          <div class="panel-header">
            <h2>Basket Items</h2>
            <p>Review the items before placing your order.</p>
          </div>

          <div class="basket-list">
            <?php if (!empty($basket_items)): ?>
              <?php foreach ($basket_items as $item): ?>
                <article class="basket-item">
                  <div class="basket-info">
                    <h3><?php echo htmlspecialchars($item["produce_name"]); ?></h3>
                    <span class="item-price">£<?php echo number_format((float)$item["unit_price"], 2); ?> each</span>
                    <p>Quantity: <?php echo (int)$item["quantity"]; ?></p>
                    <p>Item total: £<?php echo number_format((float)$item["total"], 2); ?></p>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php else: ?>
              <p>Your basket is empty.</p>
            <?php endif; ?>
          </div>
        </div>

        <div class="panel">
          <div class="panel-header">
            <h2>Collection or Delivery</h2>
            <p>Select how you want to receive your order.</p>
          </div>

          <form id="checkoutForm" class="checkout-form" method="POST" action="">
            <div class="radio-group">
              <label class="radio-option">
                <input type="radio" name="deliveryMethod" value="collection" checked />
                <span>Collection</span>
              </label>

              <label class="radio-option">
                <input type="radio" name="deliveryMethod" value="delivery" />
                <span>Delivery</span>
              </label>
            </div>

            <div class="form-grid">
              <div class="form-group">
                <label for="fullName">Full Name</label>
                <input
                  type="text"
                  id="fullName"
                  name="fullName"
                  placeholder="Enter your full name"
                  value="<?php echo htmlspecialchars($user_name); ?>"
                />
              </div>

              <div class="form-group">
                <label for="email">Email Address</label>
                <input
                  type="email"
                  id="email"
                  name="email"
                  placeholder="Enter your email address"
                  value="<?php echo htmlspecialchars($user_email); ?>"
                />
              </div>

              <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" />
              </div>

              <div class="form-group">
                <label for="collectionPoint">Collection Point</label>
                <select id="collectionPoint" name="collectionPoint">
                  <option value="">Select collection point</option>
                  <option value="Greenfield Main Hub">Greenfield Main Hub</option>
                  <option value="North Collection Point">North Collection Point</option>
                  <option value="Community Market Stand">Community Market Stand</option>
                </select>
              </div>

              <div class="form-group full-width">
                <label for="address">Delivery Address</label>
                <input
                  type="text"
                  id="address"
                  name="address"
                  placeholder="Enter delivery address if delivery is selected"
                />
              </div>

              <div class="form-group">
                <label for="scheduleDate">Preferred Date</label>
                <input type="date" id="scheduleDate" name="scheduleDate" />
              </div>

              <div class="form-group">
                <label for="notes">Order Notes</label>
                <input type="text" id="notes" name="notes" placeholder="Any delivery or collection notes" />
              </div>
            </div>

            <p id="formMessage" class="form-message">
              <?php echo htmlspecialchars($order_message); ?>
            </p>
          </form>
        </div>
      </div>

      <aside class="summary-column">
        <div class="summary-card">
          <h2>Order Summary</h2>

          <div class="summary-row">
            <span>Subtotal</span>
            <span id="subtotal">£<?php echo number_format($subtotal, 2); ?></span>
          </div>

          <div class="summary-row">
            <span>Service fee</span>
            <span id="serviceFee">£<?php echo number_format($service_fee, 2); ?></span>
          </div>

          <div class="summary-row">
            <span>Delivery fee</span>
            <span id="deliveryFee">£<?php echo number_format($delivery_fee, 2); ?></span>
          </div>

          <div class="summary-row total-row">
            <span>Total</span>
            <span id="totalAmount">£<?php echo number_format($total_amount, 2); ?></span>
          </div>

          <button type="submit" name="place_order" form="checkoutForm" class="place-order-btn">
            Place Order
          </button>

          <a href="../../produce/produce.php" class="continue-link">Continue shopping</a>
        </div>

        <div class="summary-card info-card">
          <h3>Order Information</h3>
          <p>
            Customers can place orders for collection or delivery and manage their
            purchases through the Greenfield Local Hub system.
          </p>
        </div>
      </aside>
    </section>
  </main>

  <footer class="site-footer">
    <div class="footer-top-links">
      <a href="../../about/about.html">Support</a>
      <a href="../../contact/contact.html">Contact us</a>
      <a href="../../privacy/privacy.html">Privacy policy</a>
      <a href="../../terms/terms.html">Terms of service</a>
    </div>

    <div class="footer-bottom">
      <div class="footer-item">
        <i class="fa-solid fa-phone"></i>
        <span>1223 455 7890</span>
      </div>
      <div class="footer-item">
        <i class="fa-solid fa-location-dot"></i>
        <span>19 Greenfield Lane, Countryside CF12 4JA</span>
      </div>
      <div class="footer-item">
        <i class="fa-regular fa-envelope"></i>
        <span>support@glhmail.com</span>
      </div>
    </div>
  </footer>

  <script src="checkout.js?v=2"></script>
</body>
</html>