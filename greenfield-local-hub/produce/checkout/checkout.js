const subtotalElement = document.getElementById("subtotal");
const serviceFeeElement = document.getElementById("serviceFee");
const deliveryFeeElement = document.getElementById("deliveryFee");
const totalAmountElement = document.getElementById("totalAmount");

function getMoneyValue(text) {
  return parseFloat(text.replace("£", "").trim()) || 0;
}

function updateSummary() {
  const subtotal = getMoneyValue(subtotalElement.textContent);
  const selectedMethod = document.querySelector('input[name="deliveryMethod"]:checked').value;
  const serviceFee = subtotal > 0 ? 1.5 : 0;
  const deliveryFee = selectedMethod === "delivery" && subtotal > 0 ? 2.5 : 0;
  const total = subtotal + serviceFee + deliveryFee;

  serviceFeeElement.textContent = `£${serviceFee.toFixed(2)}`;
  deliveryFeeElement.textContent = `£${deliveryFee.toFixed(2)}`;
  totalAmountElement.textContent = `£${total.toFixed(2)}`;
}

document.querySelectorAll('input[name="deliveryMethod"]').forEach((radio) => {
  radio.addEventListener("change", updateSummary);
});

updateSummary();