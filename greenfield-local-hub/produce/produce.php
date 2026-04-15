<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION["basket"])) {
    $_SESSION["basket"] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["produce_id"])) {
    $produce_id = (int)$_POST["produce_id"];

    if (isset($_SESSION["basket"][$produce_id])) {
        $_SESSION["basket"][$produce_id]["quantity"]++;
    } else {
        $_SESSION["basket"][$produce_id] = [
            "produce_id" => $produce_id,
            "quantity" => 1
        ];
    }
}
require_once "../includes/db.php";

$produce_items = [];
$category_options = [];

$is_logged_in = isset($_SESSION["user_id"]);
$user_role = $_SESSION["user_role"] ?? "";
$is_customer = ($user_role === "customer");
$is_admin = ($user_role === "admin" || $user_role === "staff");

date_default_timezone_set("Europe/London");

$hour = (int)date("H");

if ($hour >= 5 && $hour < 12) {
    $greeting = "Good morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good afternoon";
} else {
    $greeting = "Good evening";
}

$user_name = $_SESSION["full_name"] ?? "User";

$items_per_page = 6;
$current_page = isset($_GET["page"]) ? (int)$_GET["page"] : 1;

if ($current_page < 1) {
    $current_page = 1;
}

$count_sql = "SELECT COUNT(*) AS total FROM produce";
$count_result = $conn->query($count_sql);
$total_items = 0;

if ($count_result && $count_row = $count_result->fetch_assoc()) {
    $total_items = (int)$count_row["total"];
}

$total_pages = ($total_items > 0) ? (int)ceil($total_items / $items_per_page) : 1;

if ($current_page > $total_pages) {
    $current_page = $total_pages;
}

$offset = ($current_page - 1) * $items_per_page;

$sql = "
    SELECT 
        p.produce_id,
        p.produce_name,
        p.unit_price,
        p.quantity_available,
        p.farmer_id,
        p.category_id,
        c.category_name
    FROM produce p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.produce_name ASC
    LIMIT $items_per_page OFFSET $offset
";

$result = $conn->query($sql);

if (!$result) {
    die("SQL Error: " . $conn->error);
}

while ($row = $result->fetch_assoc()) {
    $quantity = isset($row["quantity_available"]) ? (int)$row["quantity_available"] : 0;

    if ($quantity <= 0) {
        $stock_status = "Out of Stock";
        $stock_class = "out-stock";
    } elseif ($quantity <= 20) {
        $stock_status = "Low Stock";
        $stock_class = "low-stock";
    } else {
        $stock_status = "In Stock";
        $stock_class = "in-stock";
    }

    $row["stock_status"] = $stock_status;
    $row["stock_class"] = $stock_class;
    $produce_items[] = $row;
}

$category_sql = "
    SELECT DISTINCT c.category_name
    FROM produce p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE c.category_name IS NOT NULL
    ORDER BY c.category_name ASC
";

$category_result = $conn->query($category_sql);

if ($category_result) {
    while ($category_row = $category_result->fetch_assoc()) {
        $category_options[] = $category_row["category_name"];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Produce</title>
  <link rel="stylesheet" href="produce.css" />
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
      <li><a href="produce.php" class="active-link">Produce</a></li>

      <?php if ($is_logged_in): ?>
        <li><a href="../produce/checkout/checkout.php">Checkout</a></li>

        <?php if ($is_customer): ?>
          <li><a href="../customer-dashboard/customer dash.php">My Account</a></li>
        <?php elseif ($is_admin): ?>
          <li><a href="../dashboard/dashboard.php">Dashboard</a></li>
        <?php endif; ?>
      <?php endif; ?>

      <li><a href="../about/about.html">About</a></li>
      <li><a href="../contact/contact.html">Contact</a></li>
    </ul>

    <div class="nav-actions">
      <?php if ($is_logged_in): ?>
        <a href="checkout/checkout.php" class="basket-btn">
          <i class="fa-solid fa-basket-shopping"></i>
         <span id="basketCount">
        <?php
        $basket_count = 0;
        if (!empty($_SESSION["basket"])) {
        foreach ($_SESSION["basket"] as $basket_item) {
         $basket_count += (int)$basket_item["quantity"];
          }
          }
        echo $basket_count;
        ?>
      </span>
        </a>

        <a href="../home/index.html" class="login-nav-btn">Log out</a>
      <?php else: ?>
        <a href="../home/index.html" class="login-nav-btn">Log in</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<main>
  <section class="hero-section">
  <div class="hero-text">
    <p class="section-tag">Fresh local produce</p>
    <h1>Browse Fresh Produce from Local Farmers</h1>
    <p>
      Explore seasonal fruit, vegetables, dairy products and other farm goods
      available through Greenfield Local Hub. Customers can check prices,
      availability and add produce to their basket.
    </p>

    <?php if ($is_logged_in): ?>
      <p class="greeting-text">
        <?php echo $greeting . ", " . htmlspecialchars($user_name); ?> 
      </p>
    <?php endif; ?>
  </div>
</section>

  

  <section class="filter-section">
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input
          type="text"
          id="searchInput"
          placeholder="Search produce by name..."
        />
      </div>

      <select id="categoryFilter">
        <option value="all">All Categories</option>
        <?php foreach ($category_options as $category): ?>
          <option value="<?php echo htmlspecialchars($category); ?>">
            <?php echo htmlspecialchars($category); ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select id="stockFilter">
        <option value="all">All Stock Status</option>
        <option value="In Stock">In Stock</option>
        <option value="Low Stock">Low Stock</option>
        <option value="Out of Stock">Out of Stock</option>
      </select>
    </div>
  </section>

  <section class="produce-section">
    <div class="section-header">
      <h2>Available Produce</h2>
      <p id="resultsText">Showing <?php echo count($produce_items); ?> of <?php echo $total_items; ?> produce item(s)</p>
    </div>

    <div class="produce-grid" id="produceGrid">
      <?php if (!empty($produce_items)): ?>
        <?php foreach ($produce_items as $item): ?>
          <?php
            $raw_name = $item["produce_name"] ?? "Produce Item";
            $produce_name = htmlspecialchars($raw_name);
            $category_name = htmlspecialchars($item["category_name"] ?? "Uncategorised");
            $quantity = isset($item["quantity_available"]) ? (int)$item["quantity_available"] : 0;
            $price = isset($item["unit_price"]) ? number_format((float)$item["unit_price"], 2) : "0.00";
            $stock_status = htmlspecialchars($item["stock_status"]);
            $stock_class = htmlspecialchars($item["stock_class"]);
            $is_out_of_stock = ($quantity <= 0);

            $description = "Fresh produce available for customers.";
            $image_path = "../images/logo.png";

            if ($raw_name === "Carrots") {
                $description = "Fresh locally grown carrots, ideal for cooking, salads and daily use.";
                $image_path = "../images/carrot.png";
            } elseif ($raw_name === "Strawberries") {
                $description = "Sweet seasonal strawberries, freshly picked and packed for customers.";
                $image_path = "../images/strawberries.jpg";
            } elseif ($raw_name === "Milk") {
                $description = "Fresh dairy milk supplied by trusted local producers in the area.";
                $image_path = "../images/milk.jpg";
            } elseif ($raw_name === "Pumpkin") {
                $description = "Seasonal pumpkin produce available for collection and local delivery.";
                $image_path = "../images/pumpkin.jpg";
            } elseif ($raw_name === "Spinach") {
                $description = "Leafy spinach harvested recently and stored under chilled conditions.";
                $image_path = "../images/spinach.jpg";
            } elseif ($raw_name === "Apples") {
                $description = "Crisp local apples packed in fresh batches and ready for purchase.";
                $image_path = "../images/apple.jpg";
            }
          ?>
          <article
            class="produce-card"
            data-name="<?php echo htmlspecialchars(strtolower($raw_name)); ?>"
            data-category="<?php echo $category_name; ?>"
            data-stock="<?php echo $stock_status; ?>"
          >
            <img src="<?php echo $image_path; ?>" alt="<?php echo $produce_name; ?>" />

            <div class="card-content">
              <span class="category-badge"><?php echo $category_name; ?></span>
              <h3><?php echo $produce_name; ?></h3>
              <p class="card-description"><?php echo htmlspecialchars($description); ?></p>

              <div class="product-meta">
                <p><strong>Status:</strong> <span class="status <?php echo $stock_class; ?>"><?php echo $stock_status; ?></span></p>
              </div>

              <div class="card-footer">
                <div>
                  <p class="price">£<?php echo $price; ?></p>
                  <p class="quantity"><?php echo $quantity; ?> available</p>
                </div>

                <?php if ($is_out_of_stock): ?>
              <button class="add-btn disabled-btn" disabled>Out of Stock</button>
              <?php else: ?>
            <form method="POST">
            <input type="hidden" name="produce_id" value="<?php echo $item["produce_id"]; ?>">
            <button type="submit" class="add-btn">Add to Basket</button>
            </form>
            <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <p>No produce items found.</p>
      <?php endif; ?>
    </div>
        <div class="pagination">
  <?php if ($current_page > 1): ?>
    <a href="?page=<?php echo $current_page - 1; ?>" class="page-btn">Previous</a>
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
    <p class="empty-message" id="emptyMessage">
      No produce items match your search or filter.
    </p>
  </section>
</main>

<footer class="site-footer">
  <div class="footer-top-links">
    <a href="../contact/contact.html">Support</a>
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
      <span>19 Greenfield Lane, Countryside CF12 4JA</span>
    </div>
    <div class="footer-item">
      <i class="fa-regular fa-envelope"></i>
      <span>support@glhmail.com</span>
    </div>
  </div>
</footer>

<script src="produce.js"></script>
</body>
</html>