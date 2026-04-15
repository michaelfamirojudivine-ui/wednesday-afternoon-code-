const searchInput = document.getElementById("searchInput");
const categoryFilter = document.getElementById("categoryFilter");
const stockFilter = document.getElementById("stockFilter");
const produceCards = document.querySelectorAll(".produce-card");
const emptyMessage = document.getElementById("emptyMessage");
const resultsText = document.getElementById("resultsText");

function filterProduce() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const selectedCategory = categoryFilter.value;
  const selectedStock = stockFilter.value;

  let visibleCount = 0;

  produceCards.forEach((card) => {
    const productName = card.dataset.name.toLowerCase();
    const productCategory = card.dataset.category;
    const productStock = card.dataset.stock;

    const matchesSearch = productName.includes(searchValue);
    const matchesCategory =
      selectedCategory === "all" || productCategory === selectedCategory;
    const matchesStock =
      selectedStock === "all" || productStock === selectedStock;

    if (matchesSearch && matchesCategory && matchesStock) {
      card.style.display = "block";
      visibleCount++;
    } else {
      card.style.display = "none";
    }
  });

  if (visibleCount === 0) {
    emptyMessage.style.display = "block";
    resultsText.textContent = "No matching produce found";
  } else {
    emptyMessage.style.display = "none";
    resultsText.textContent = `Showing ${visibleCount} produce item(s)`;
  }
}

if (searchInput) {
  searchInput.addEventListener("input", filterProduce);
}

if (categoryFilter) {
  categoryFilter.addEventListener("change", filterProduce);
}

if (stockFilter) {
  stockFilter.addEventListener("change", filterProduce);
}