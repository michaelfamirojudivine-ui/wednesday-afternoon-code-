<?php
session_start();
require_once "../includes/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($email === "" || $password === "") {
        $message = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } else {
        $stmt = $conn->prepare("
            SELECT user_id, full_name, username, email, password_hash, user_role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows === 1) {
                $stmt->bind_result($user_id, $full_name, $username, $user_email, $password_hash, $user_role);
                $stmt->fetch();

                if (password_verify($password, $password_hash)) {
                    $_SESSION["user_id"] = $user_id;
                    $_SESSION["full_name"] = $full_name;
                    $_SESSION["username"] = $username;
                    $_SESSION["email"] = $user_email;
                    $_SESSION["user_role"] = $user_role;

                    if ($user_role === "customer") {
                        header("Location: ../produce/produce.php");
                        exit;
                    } elseif ($user_role === "farmer" || $user_role === "staff" || $user_role === "manager" || $user_role === "admin") {
                        header("Location: ../dashboard/dashboard.php");
                        exit;
                    } else {
                        header("Location: ../home/index.html");
                        exit;
                    }
                } else {
                    $message = "Incorrect email or password.";
                }
            } else {
                $message = "Incorrect email or password.";
            }

            $stmt->close();
        } else {
            $message = "Database error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Log In</title>
  <link rel="stylesheet" href="login.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    .error-message {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      margin: 16px 0 18px;
      padding: 14px 16px;
      border-radius: 12px;
      background: #fff1f2;
      color: #b42318;
      border: 1px solid #fda29b;
      box-shadow: 0 0 0 3px rgba(217, 45, 32, 0.08);
      font-weight: 600;
      line-height: 1.5;
    }

    .error-message i {
      margin-top: 2px;
    }
  </style>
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
      <li><a href="../produce/produce.html">Produce</a></li>
      <li><a href="../about/about.html">About</a></li>
      <li><a href="../contact/contact.html">Contact</a></li>
      <li><a href="../faq/faq.html">FAQ</a></li>
    </ul>

    <a href="../login/login.php" class="login-nav-btn active">Log in</a>
  </nav>
</header>

<main class="login-main">
  <section class="login-card">

    <div class="login-image-panel">
      <img src="../images/lailieeeee-woman-6914029_1920.jpg" alt="Fresh produce">
    </div>

    <div class="login-form-panel">
      <div class="form-wrapper">
        <h1>Login to Greenfield Local Hub</h1>
        <p>Enter your credentials to access the produce management system.</p>

        <?php if ($message !== ""): ?>
          <div class="error-message" role="alert" aria-live="assertive">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" action="">
          <div class="input-group">
            <div class="input-box">
              <span class="input-icon">
                <i class="fa-regular fa-envelope"></i>
              </span>
              <input
                type="email"
                id="email"
                name="email"
                placeholder="Email"
                value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                autocomplete="off"
                required
              />
            </div>
          </div>

          <div class="input-group">
            <div class="input-box">
              <span class="input-icon">
                <i class="fa-solid fa-lock"></i>
              </span>
              <input
                type="password"
                id="password"
                name="password"
                placeholder="Password"
                autocomplete="off"
                required
              />
              <button type="button" id="togglePassword" class="toggle-password">Show</button>
            </div>
          </div>

          <button type="submit" class="login-btn">Log in</button>

          <a href="#" class="forgot-link">Forgot your password?</a>

          <div class="register-box">
            <span>Don't have an account?</span>
            <a href="../register/register.php" class="register-link">Create account</a>
          </div>
        </form>
      </div>
    </div>

  </section>
</main>

<footer class="site-footer">
  <div class="footer-top-links">
    <a href="../contact/contact.html">Contact us</a>
    <a href="../privacy/privacy.html">Privacy policy</a>
    <a href="../terms/terms.html">Terms of service</a>
    <a href="../faq/faq.html">FAQ</a>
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

<script>
const passwordInput = document.getElementById("password");
const toggleBtn = document.getElementById("togglePassword");

toggleBtn.addEventListener("click", function () {
  if (passwordInput.type === "password") {
    passwordInput.type = "text";
    toggleBtn.textContent = "Hide";
  } else {
    passwordInput.type = "password";
    toggleBtn.textContent = "Show";
  }
});
</script>

</body>
</html>