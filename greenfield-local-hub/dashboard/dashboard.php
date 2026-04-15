<?php
session_start();
require_once "../includes/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "admin") {
    header("Location: ../login/login.php");
    exit;
}

$produce_count = 0;
$farmer_count = 0;
$order_count = 0;
$low_stock_count = 0;
$produce_items = [];

$items_per_page = 6;
$current_page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;

if ($current_page < 1) {
    $current_page = 1;
}

$offset = ($current_page - 1) * $items_per_page;

$produce_count_result = $conn->query("SELECT COUNT(*) AS total FROM produce");
if ($produce_count_result && $row = $produce_count_result->fetch_assoc()) {
    $produce_count = (int)$row["total"];
}

$total_pages = ($produce_count > 0) ? (int)ceil($produce_count / $items_per_page) : 1;

if ($current_page > $total_pages) {
    $current_page = $total_pages;
    $offset = ($current_page - 1) * $items_per_page;
}

$farmer_count_result = $conn->query("SELECT COUNT(*) AS total FROM farmers");
if ($farmer_count_result && $row = $farmer_count_result->fetch_assoc()) {
    $farmer_count = (int)$row["total"];
}

$order_count_result = $conn->query("SELECT COUNT(*) AS total FROM orders");
if ($order_count_result && $row = $order_count_result->fetch_assoc()) {
    $order_count = (int)$row["total"];
}

$low_stock_result = $conn->query("SELECT COUNT(*) AS total FROM produce WHERE quantity_available <= 20");
if ($low_stock_result && $row = $low_stock_result->fetch_assoc()) {
    $low_stock_count = (int)$row["total"];
}

$sql = "
    SELECT
        p.produce_id,
        p.produce_name,
        p.unit_price,
        p.quantity_available,
        p.harvest_date,
        p.expiry_date,
        p.storage_location,
        p.image_path,
        c.category_name,
        f.farmer_name,
        f.farm_name
    FROM produce p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN farmers f ON p.farmer_id = f.farmer_id
    ORDER BY p.produce_id ASC
    LIMIT $items_per_page OFFSET $offset
";

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $produce_items[] = $row;
    }
}

function formatDateValue($date)
{
    if (!$date || $date === "0000-00-00") {
        return "Not set";
    }

    return date("d/m/Y", strtotime($date));
}

function getDatabaseImagePath($imagePath)
{
    if (!empty($imagePath)) {
        return "../" . ltrim($imagePath, "/");
    }

    return "../images/logo.png";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Admin Dashboard</title>
  <link rel="stylesheet" href="dashboard.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
</head>
<body>
  <header class="site-header">
    <nav class="navbar">
      <div class="logo">
        <img src="../images/logo.png" alt="Greenfield Local Hub logo" />
        <span class="logo-text">Greenfield Local Hub</span>
      </div>

      <ul class="nav-links">
        <li><a href="../home/index.html">Home</a></li>
        <li><a href="../dashboard/dashboard.php" class="active-link">Dashboard</a></li>
        <li><a href="../produce/produce.php">Produce</a></li>
        <li><a href="../stock-monitoring/stock-monitoring.php">Stock</a></li>
        <li><a href="../order-info/order-information.php">Orders</a></li>
        <li><a href="../farmer-information/farmer-information.php">Farmers</a></li>
        <li><a href="../delivery-schedule/delivery-schedule.php">Schedule</a></li>
      </ul>

      <div class="nav-actions">
        <a href="../logout.php" class="login-nav-btn">Log out</a>
      </div>
    </nav>
  </header>

  <main class="dashboard-main">
    <section class="dashboard-top">
      <div>
        <h1>Admin Dashboard</h1>
        <p>Monitor produce records, stock levels, orders, farmers, and overall Greenfield Local Hub activity.</p>
      </div>

      <a href="../produce/add-produce.php" class="add-produce-btn">Add Produce</a>
    </section>

    <section class="stats-grid">
      <article class="stat-card">
        <i class="fa-solid fa-box-open"></i>
        <div>
          <h3>Produce Items</h3>
          <p><?php echo $produce_count; ?> Items</p>
        </div>
      </article>

      <article class="stat-card">
        <i class="fa-solid fa-warehouse"></i>
        <div>
          <h3>Stock Alerts</h3>
          <p><?php echo $low_stock_count; ?> Low Stock</p>
        </div>
      </article>

      <article class="stat-card">
        <i class="fa-solid fa-users"></i>
        <div>
          <h3>Registered Farmers</h3>
          <p><?php echo $farmer_count; ?> Farmers</p>
        </div>
      </article>

      <article class="stat-card">
        <i class="fa-solid fa-file-lines"></i>
        <div>
          <h3>Orders</h3>
          <p><?php echo $order_count; ?> Orders</p>
        </div>
      </article>
    </section>

    <section class="filter-section">
      <div class="filter-bar">
        <div class="filter-select">
          <i class="fa-solid fa-bars"></i>
          <select id="categoryFilter">
            <option value="all">All Categories</option>
            <option value="Vegetables">Vegetables</option>
            <option value="Fruits">Fruits</option>
            <option value="Dairy">Dairy</option>
            <option value="Seasonal">Seasonal</option>
          </select>
        </div>

        <div class="search-box">
          <input type="text" id="searchInput" placeholder="Search produce..." />
        </div>

        <button class="search-btn" id="searchBtn">Search</button>
      </div>
    </section>

    <section class="table-section">
      <div class="table-header">
        <h2>Produce Overview</h2>
        <div class="table-actions">
          <a href="../produce/produce.php">View all produce</a>
          <span>·</span>
          <a href="../stock-monitoring/stock-monitoring.php">Check stock</a>
        </div>
      </div>

      <div class="table-wrapper">
        <table id="ordersTable">
          <thead>
            <tr>
              <th>Produce ID</th>
              <th>Produce Name</th>
              <th>Category</th>
              <th>Quantity</th>
              <th>Harvest Date</th>
              <th>Expiry Date</th>
            </tr>
          </thead>

          <tbody>
            <?php if (!empty($produce_items)): ?>
              <?php foreach ($produce_items as $item): ?>
                <tr
                  data-name="<?php echo htmlspecialchars(strtolower($item["produce_name"])); ?>"
                  data-category="<?php echo htmlspecialchars($item["category_name"] ?? "Uncategorised"); ?>"
                >
                  <td>#<?php echo htmlspecialchars($item["produce_id"]); ?></td>
                  <td class="product-cell">
                    <img
                      src="<?php echo htmlspecialchars(getDatabaseImagePath($item["image_path"])); ?>"
                      alt="<?php echo htmlspecialchars($item["produce_name"]); ?>"
                    />
                    <?php echo htmlspecialchars($item["produce_name"]); ?>
                  </td>
                  <td><?php echo htmlspecialchars($item["category_name"] ?? "Not set"); ?></td>
                  <td>
                    <span class="qty-badge <?php echo ((int)$item["quantity_available"] <= 20) ? 'low-qty' : ''; ?>">
                      <?php echo htmlspecialchars($item["quantity_available"]); ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars(formatDateValue($item["harvest_date"])); ?></td>
                  <td><?php echo htmlspecialchars(formatDateValue($item["expiry_date"])); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6">No produce records found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="pagination">
        <?php if ($current_page > 1): ?>
          <a href="?page=<?php echo $current_page - 1; ?>" class="page-btn">&lt;</a>
        <?php endif; ?>

        <?php for ($page = 1; $page <= $total_pages; $page++): ?>
          <a href="?page=<?php echo $page; ?>" class="page-btn <?php echo ($page === $current_page) ? 'active-page' : ''; ?>">
            <?php echo $page; ?>
          </a>
        <?php endfor; ?>

        <?php if ($current_page < $total_pages): ?>
          <a href="?page=<?php echo $current_page + 1; ?>" class="page-btn">Next</a>
        <?php endif; ?>
      </div>
    </section>

    <section class="quick-links-section">
      <h2>Quick Links</h2>

      <div class="quick-links-grid">
        <a href="../produce/produce.php" class="quick-link-card quick-btn">
          <i class="fa-solid fa-box-open"></i>
          <span>Produce Information</span>
        </a>

        <a href="../stock-monitoring/stock-monitoring.php" class="quick-link-card quick-btn">
          <i class="fa-solid fa-magnifying-glass-chart"></i>
          <span>Stock Monitoring</span>
        </a>

        <a href="../order-info/order-information.php" class="quick-link-card quick-btn">
          <i class="fa-solid fa-file-lines"></i>
          <span>Order Information</span>
        </a>

        <a href="../farmer-information/farmer-information.php" class="quick-link-card quick-btn">
          <i class="fa-solid fa-users"></i>
          <span>Farmer Information</span>
        </a>

        <a href="../delivery-schedule/delivery-schedule.php" class="quick-link-card quick-btn">
          <i class="fa-solid fa-truck"></i>
          <span>Delivery Schedule</span>
        </a>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="footer-top-links">
      <a href="../about/about.html">Support</a>
      <a href="../contact/contact.html">Contact us</a>
      <a href="../privacy/privacy.html">Privacy policy</a>
      <a href="../terms/terms.html">Terms of service</a>
    </div>

    <div class="footer-bottom">
      <div class="footer-item">
        <i class="fa-solid fa-phone"></i>
        <span>1223 455 7890</span>
      </div>
      <div class="footer-item">
        <i class="fa-solid fa-location-dot"></i>
        <span>19 Greenfield Lane Countryside CF12 4JA</span>
      </div>
      <div class="footer-item">
        <i class="fa-regular fa-envelope"></i>
        <span>support@glhmail.com</span>
      </div>
    </div>
  </footer>

  <script src="dashboard.js"></script>
</body>
</html>