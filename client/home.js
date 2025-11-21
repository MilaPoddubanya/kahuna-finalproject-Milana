const BASE_URL = "http://localhost:8000/kahuna/api";

document.addEventListener("DOMContentLoaded", loadProducts);

async function loadProducts() {
  const div = document.getElementById("product-list");
  try {
    const res = await fetch(`${BASE_URL}/product`);
    const data = await res.json();

    if (!data.data || data.data.length === 0) {
      div.innerHTML = "<p>No products found.</p>";
      return;
    }

    let html = `<table class="table table-bordered mt-3">
                  <thead><tr><th>Serial</th><th>Name</th><th>Warranty</th></tr></thead><tbody>`;
    data.data.forEach(p => {
      html += `<tr><td>${p.serial}</td><td>${p.name}</td><td>${p.warranty} year(s)</td></tr>`;
    });
    html += "</tbody></table>";
    div.innerHTML = html;

  } catch (err) {
    div.innerHTML = `<p class="text-danger">Failed to load products.</p>`;
    console.error(err);
  }
}
