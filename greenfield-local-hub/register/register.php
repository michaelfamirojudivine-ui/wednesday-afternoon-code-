<?php
session_start();
require_once "../includes/db.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $role = trim($_POST["role"] ?? "");
    $farm_name = trim($_POST["farm_name"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $terms = isset($_POST["terms"]);

    if (
        $full_name === "" ||
        $email === "" ||
        $phone === "" ||
        $role === "" ||
        $password === "" ||
        $confirm_password === ""
    ) {
        $message = "Please fill in all fields.";
        $message_type = "error";
    } elseif (!preg_match("/^[a-zA-Z ]+$/", $full_name)) {
        $message = "Full name must contain only letters and spaces.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
        $message_type = "error";
    } elseif (!preg_match("/^[0-9]{11}$/", $phone)) {
        $message = "Phone number must be exactly 11 digits.";
        $message_type = "error";
    } elseif ($role === "farmer" && $farm_name === "") {
        $message = "Please enter the farm or producer name.";
        $message_type = "error";
    } elseif (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/", $password)) {
        $message = "Password must be at least 8 characters and include an uppercase letter, a lowercase letter, and a number.";
        $message_type = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_type = "error";
    } elseif (!$terms) {
        $message = "You must agree to the terms of service and privacy policy before creating an account.";
        $message_type = "error";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $username = $email;

        $stmt = $conn->prepare("
            INSERT INTO users (full_name, username, email, password_hash, user_role, phone_number)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        if ($stmt) {
            $stmt->bind_param("ssssss", $full_name, $username, $email, $password_hash, $role, $phone);

            try {
                if ($stmt->execute()) {
                    $message = "Registration successful. You can now log in to your account.";
                    $message_type = "success";
                    $_POST = [];
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1062) {
                    $message = "This email address is already registered. Please log in or use a different email.";
                } else {
                    $message = "Registration could not be completed. Please try again.";
                }
                $message_type = "error";
            }

            $stmt->close();
        } else {
            $message = "Database error. Please try again.";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Greenfield Local Hub | Register</title>
  <link rel="stylesheet" href="register.css" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
  />
  <style>
    .form-message {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      margin: 18px 0 20px;
      padding: 14px 16px;
      border-radius: 12px;
      font-weight: 600;
      line-height: 1.5;
      border: 1px solid transparent;
    }

    .form-message i {
      margin-top: 2px;
      font-size: 1rem;
    }

    .form-message.error {
      background: #fff1f2;
      color: #b42318;
      border-color: #fda29b;
      box-shadow: 0 0 0 3px rgba(217, 45, 32, 0.08);
    }

    .form-message.success {
      background: #ecfdf3;
      color: #027a48;
      border-color: #86efac;
      box-shadow: 0 0 0 3px rgba(2, 122, 72, 0.08);
    }

    .checkbox-row.error-highlight {
      padding: 10px 12px;
      border-radius: 10px;
      background: #fff1f2;
      border: 1px solid #fda29b;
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

      <div class="nav-actions">
        <a href="../login/login.php" class="login-nav-btn">Log in</a>
      </div>
    </nav>
  </header>

  <main class="register-main">
    <section class="register-card">
      <div class="register-image-panel">
        <img src="../images/register-produce.jpg" alt="Local farm goods" />
      </div>

      <div class="register-form-panel">
        <div class="form-wrapper">
          <h1>Create an Account</h1>
          <p class="intro-text">
            Register to browse produce, place orders, or manage produce records
            through Greenfield Local Hub.
          </p>

          <?php if ($message !== ""): ?>
            <div
              id="formMessage"
              class="form-message <?php echo htmlspecialchars($message_type); ?>"
              role="alert"
              aria-live="assertive"
            >
              <i class="fa-solid <?php echo $message_type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'; ?>"></i>
              <span><?php echo htmlspecialchars($message); ?></span>
            </div>
          <?php endif; ?>

          <form method="POST" action="">
            <div class="form-grid">
              <div class="input-group">
                <label for="fullName">Full Name</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                  <input
                    type="text"
                    id="fullName"
                    name="full_name"
                    placeholder="Enter full name"
                    value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
                    pattern="[A-Za-z ]+"
                    title="Full name must contain only letters and spaces."
                    required
                  />
                </div>
              </div>

              <div class="input-group">
                <label for="email">Email Address</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-regular fa-envelope"></i></span>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter email address"
                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                    required
                  />
                </div>
              </div>

              <div class="input-group">
                <label for="phone">Phone Number</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-solid fa-phone"></i></span>
                  <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="Enter 11-digit phone number"
                    value="<?php echo htmlspecialchars($_POST["phone"] ?? ""); ?>"
                    pattern="[0-9]{11}"
                    maxlength="11"
                    title="Phone number must be exactly 11 digits."
                    required
                  />
                </div>
              </div>

              <div class="input-group">
                <label for="role">Register As</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-solid fa-user-tag"></i></span>
                  <select id="role" name="role" required>
                    <option value="">Select account type</option>
                    <option value="customer" <?php echo (($_POST["role"] ?? "") === "customer") ? "selected" : ""; ?>>Customer</option>
                    <option value="farmer" <?php echo (($_POST["role"] ?? "") === "farmer") ? "selected" : ""; ?>>Farmer / Producer</option>
                  </select>
                </div>
              </div>

              <div class="input-group full-width <?php echo (($_POST["role"] ?? "") === "farmer") ? "" : "hidden"; ?>" id="farmNameGroup">
                <label for="farmName">Farm / Producer Name</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-solid fa-seedling"></i></span>
                  <input
                    type="text"
                    id="farmName"
                    name="farm_name"
                    placeholder="Enter farm or producer name"
                    value="<?php echo htmlspecialchars($_POST["farm_name"] ?? ""); ?>"
                  />
                </div>
              </div>

              <div class="input-group">
                <label for="password">Password</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Create password"
                    minlength="8"
                    title="Password must be at least 8 characters and include an uppercase letter, a lowercase letter, and a number."
                    required
                  />
                  <button type="button" id="togglePassword" class="toggle-password">Show</button>
                </div>
              </div>

              <div class="input-group">
                <label for="confirmPassword">Confirm Password</label>
                <div class="input-box">
                  <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                  <input
                    type="password"
                    id="confirmPassword"
                    name="confirm_password"
                    placeholder="Confirm password"
                    minlength="8"
                    required
                  />
                  <button type="button" id="toggleConfirmPassword" class="toggle-password">Show</button>
                </div>
              </div>
            </div>

            <label class="checkbox-row <?php echo ($message_type === 'error' && !isset($_POST['terms']) && $_SERVER['REQUEST_METHOD'] === 'POST') ? 'error-highlight' : ''; ?>">
              <input
                type="checkbox"
                id="termsCheck"
                name="terms"
                <?php echo isset($_POST["terms"]) ? "checked" : ""; ?>
                required
              />
              <span>I agree to the terms of service and privacy policy.</span>
            </label>

            <button type="submit" class="register-btn">Create Account</button>

            <p class="bottom-link">
              Already have an account? <a href="../login/login.php">Log in here</a>
            </p>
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
    const roleSelect = document.getElementById("role");
    const farmNameGroup = document.getElementById("farmNameGroup");

    function toggleFarmField() {
      if (roleSelect.value === "farmer") {
        farmNameGroup.classList.remove("hidden");
      } else {
        farmNameGroup.classList.add("hidden");
      }
    }

    toggleFarmField();
    roleSelect.addEventListener("change", toggleFarmField);

    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");

    togglePassword.addEventListener("click", function () {
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        togglePassword.textContent = "Hide";
      } else {
        passwordInput.type = "password";
        togglePassword.textContent = "Show";
      }
    });

    const confirmPasswordInput = document.getElementById("confirmPassword");
    const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");

    toggleConfirmPassword.addEventListener("click", function () {
      if (confirmPasswordInput.type === "password") {
        confirmPasswordInput.type = "text";
        toggleConfirmPassword.textContent = "Hide";
      } else {
        confirmPasswordInput.type = "password";
        toggleConfirmPassword.textContent = "Show";
      }
    });

    const formMessage = document.getElementById("formMessage");
    if (formMessage) {
      formMessage.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  </script>
</body>
</html>