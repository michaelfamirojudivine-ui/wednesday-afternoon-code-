const searchInput = document.getElementById("searchInput");
const statusFilter = document.getElementById("statusFilter");
const searchBtn = document.getElementById("searchBtn");
const rows = document.querySelectorAll("#orderTable tbody tr");

function filterOrders() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const statusValue = statusFilter.value;

  rows.forEach((row) => {
    const orderText = row.dataset.name.toLowerCase();
    const orderStatus = row.dataset.status;

    const matchesSearch = orderText.includes(searchValue);
    const matchesStatus =
      statusValue === "all" || orderStatus === statusValue;

    if (matchesSearch && matchesStatus) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
}

searchInput.addEventListener("input", filterOrders);
statusFilter.addEventListener("change", filterOrders);
searchBtn.addEventListener("click", filterOrders);