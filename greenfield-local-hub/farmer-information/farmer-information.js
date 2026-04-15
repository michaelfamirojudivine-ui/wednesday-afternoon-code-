const searchInput = document.getElementById("searchInput");
const locationFilter = document.getElementById("locationFilter");
const searchBtn = document.getElementById("searchBtn");
const rows = document.querySelectorAll("#farmerTable tbody tr");

function filterFarmers() {
  const searchValue = searchInput.value.toLowerCase().trim();
  const locationValue = locationFilter.value;

  rows.forEach((row) => {
    const farmerName = row.dataset.name.toLowerCase();
    const farmerLocation = row.dataset.location;

    const matchesSearch = farmerName.includes(searchValue);
    const matchesLocation =
      locationValue === "all" || farmerLocation === locationValue;

    if (matchesSearch && matchesLocation) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  });
}

searchInput.addEventListener("input", filterFarmers);
locationFilter.addEventListener("change", filterFarmers);
searchBtn.addEventListener("click", filterFarmers);