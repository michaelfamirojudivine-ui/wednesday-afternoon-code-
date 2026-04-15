const searchInput = document.getElementById("searchInput");
const methodFilter = document.getElementById("methodFilter");
const searchBtn = document.getElementById("searchBtn");
const rows = document.querySelectorAll("#scheduleTable tbody tr");

function filterSchedule() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const methodValue = methodFilter.value;

  rows.forEach((row) => {
    const rowText = row.dataset.name.toLowerCase();
    const rowMethod = row.dataset.method;

    const matchesSearch = rowText.includes(searchValue);
    const matchesMethod = methodValue === "all" || rowMethod === methodValue;

    if (matchesSearch && matchesMethod) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
}

searchInput.addEventListener("input", filterSchedule);
methodFilter.addEventListener("change", filterSchedule);
searchBtn.addEventListener("click", filterSchedule);