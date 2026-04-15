const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const searchBtn = document.getElementById("searchBtn");
const rows = document.querySelectorAll("#stockTable tbody tr");

function filterStockTable() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const categoryValue = categoryFilter.value;

  rows.forEach((row) => {
    const productName = row.dataset.name.toLowerCase();
    const categoryName = row.dataset.category;

    const matchesSearch = productName.includes(searchValue);
    const matchesCategory =
      categoryValue === "all" || categoryName === categoryValue;

    if (matchesSearch && matchesCategory) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
}

searchInput.addEventListener("input", filterStockTable);
categoryFilter.addEventListener("change", filterStockTable);
searchBtn.addEventListener("click", filterStockTable);