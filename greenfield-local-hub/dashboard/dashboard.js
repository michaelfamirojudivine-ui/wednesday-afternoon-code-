const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const searchBtn = document.getElementById("searchBtn");
const rows = document.querySelectorAll("#ordersTable tbody tr");

function filterTable() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const categoryValue = categoryFilter.value;

  rows.forEach((row) => {
    const rowName = row.getAttribute("data-name");
    const rowCategory = row.getAttribute("data-category");

    if (!rowName || !rowCategory) {
      return;
    }

    const matchesSearch = rowName.includes(searchValue);
    const matchesCategory = categoryValue === "all" || rowCategory === categoryValue;

    row.style.display = matchesSearch && matchesCategory ? "" : "none";
  });
}

if (searchBtn) {
  searchBtn.addEventListener("click", filterTable);
}

if (searchInput) {
  searchInput.addEventListener("keyup", filterTable);
}

if (categoryFilter) {
  categoryFilter.addEventListener("change", filterTable);
}