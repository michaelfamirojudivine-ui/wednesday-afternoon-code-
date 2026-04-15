const registerForm = document.getElementById("registerForm");
const roleSelect = document.getElementById("role");
const farmNameGroup = document.getElementById("farmNameGroup");
const farmNameInput = document.getElementById("farmName");
const passwordInput = document.getElementById("password");
const confirmPasswordInput = document.getElementById("confirmPassword");
const togglePassword = document.getElementById("togglePassword");
const toggleConfirmPassword = document.getElementById("toggleConfirmPassword");
const formMessage = document.getElementById("formMessage");

roleSelect.addEventListener("change", function () {
  if (roleSelect.value === "farmer") {
    farmNameGroup.classList.remove("hidden");
  } else {
    farmNameGroup.classList.add("hidden");
    farmNameInput.value = "";
  }
});

togglePassword.addEventListener("click", function () {
  if (passwordInput.type === "password") {
    passwordInput.type = "text";
    togglePassword.textContent = "Hide";
  } else {
    passwordInput.type = "password";
    togglePassword.textContent = "Show";
  }
});

toggleConfirmPassword.addEventListener("click", function () {
  if (confirmPasswordInput.type === "password") {
    confirmPasswordInput.type = "text";
    toggleConfirmPassword.textContent = "Hide";
  } else {
    confirmPasswordInput.type = "password";
    toggleConfirmPassword.textContent = "Show";
  }
});

registerForm.addEventListener("submit", function (event) {
  event.preventDefault();

  const fullName = document.getElementById("fullName").value.trim();
  const email = document.getElementById("email").value.trim();
  const phone = document.getElementById("phone").value.trim();
  const role = roleSelect.value;
  const farmName = farmNameInput.value.trim();
  const password = passwordInput.value.trim();
  const confirmPassword = confirmPasswordInput.value.trim();
  const termsCheck = document.getElementById("termsCheck").checked;

  formMessage.style.color = "#c62828";
  formMessage.textContent = "";

  if (
    fullName === "" ||
    email === "" ||
    phone === "" ||
    role === "" ||
    password === "" ||
    confirmPassword === ""
  ) {
    formMessage.textContent = "Please complete all required fields.";
    return;
  }

  if (!email.includes("@") || !email.includes(".")) {
    formMessage.textContent = "Please enter a valid email address.";
    return;
  }

  if (phone.length < 10) {
    formMessage.textContent = "Please enter a valid phone number.";
    return;
  }

  if (role === "farmer" && farmName === "") {
    formMessage.textContent = "Please enter the farm or producer name.";
    return;
  }

  if (password.length < 6) {
    formMessage.textContent = "Password must be at least 6 characters long.";
    return;
  }

  if (password !== confirmPassword) {
    formMessage.textContent = "Passwords do not match.";
    return;
  }

  if (!termsCheck) {
    formMessage.textContent = "You must agree to the terms and privacy policy.";
    return;
  }

  formMessage.style.color = "#2f6b3b";
  formMessage.textContent = "Account created successfully. Redirecting to login...";

  setTimeout(() => {
    window.location.href = "login.html";
  }, 1200);
});