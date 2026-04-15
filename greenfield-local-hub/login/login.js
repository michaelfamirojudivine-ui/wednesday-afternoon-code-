const loginForm = document.getElementById("loginForm");
const emailInput = document.getElementById("email");
const passwordInput = document.getElementById("password");
const togglePassword = document.getElementById("togglePassword");
const errorMessage = document.getElementById("errorMessage");

togglePassword.addEventListener("click", function () {
  if (passwordInput.type === "password") {
    passwordInput.type = "text";
    togglePassword.textContent = "Hide";
  } else {
    passwordInput.type = "password";
    togglePassword.textContent = "Show";
  }
});

loginForm.addEventListener("submit", function (event) {
  event.preventDefault();

  const email = emailInput.value.trim();
  const password = passwordInput.value.trim();

  errorMessage.style.color = "#c62828";
  errorMessage.textContent = "";

  if (email === "" || password === "") {
    errorMessage.textContent = "Please enter your email and password.";
    return;
  }

  if (!email.includes("@") || !email.includes(".")) {
    errorMessage.textContent = "Please enter a valid email address.";
    return;
  }

  if (password.length < 6) {
    errorMessage.textContent = "Password must be at least 6 characters long.";
    return;
  }

  errorMessage.style.color = "#2f6b3b";
  errorMessage.textContent = "Login successful. Redirecting...";

  /*
    Demo role recognition logic for front-end stage only.
    Later this will be replaced with PHP + SQL.
  */
  const demoUsers = [
    { email: "customer@glh.com", role: "customer" },
    { email: "farmer@glh.com", role: "farmer" },
    { email: "staff@glh.com", role: "staff" },
    { email: "manager@glh.com", role: "manager" },
    { email: "admin@glh.com", role: "admin" }
  ];

  const matchedUser = demoUsers.find(
    (user) => user.email.toLowerCase() === email.toLowerCase()
  );

  setTimeout(() => {
    if (!matchedUser) {
      window.location.href = "dashboard.html";
      return;
    }

    if (matchedUser.role === "customer") {
      window.location.href = "customer-dashboard.html";
    } else if (matchedUser.role === "farmer") {
      window.location.href = "farmer-dashboard.html";
    } else if (matchedUser.role === "staff") {
      window.location.href = "staff-dashboard.html";
    } else if (matchedUser.role === "manager") {
      window.location.href = "manager-dashboard.html";
    } else if (matchedUser.role === "admin") {
      window.location.href = "admin-dashboard.html";
    } else {
      window.location.href = "dashboard.html";
    }
  }, 1000);
});