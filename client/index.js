const BASE_URL = "http://localhost:8000/kahuna/api";
let products = [];

document.addEventListener("DOMContentLoaded", init);

function init() {
  loadProducts();
  bindAddProduct();
}


// ---------------- LOAD PRODUCTS (with debug logging) ----------------
function loadProducts() {
  console.log("🔹 loadProducts() called");
  console.log("Fetching from:", `${BASE_URL}/product`);

  fetch(`${BASE_URL}/product`, {
    method: 'GET',
    mode: 'cors'
  })
    .then(async (res) => {
      console.log("🔹 Response status:", res.status);
      const text = await res.text();
      console.log("🔹 Raw response:", text);

      try {
        const data = JSON.parse(text);
        products = data.data || [];
        console.log("✅ Parsed products:", products);
        displayProducts();
      } catch (err) {
        console.error("❌ JSON parse error:", err);
        document.getElementById('product-list').innerHTML =
          '<p class="text-danger">Error parsing API response.</p>';
      }
    })
    .catch(err => {
      console.error('❌ Fetch failed:', err);
      document.getElementById('product-list').innerHTML =
        '<p class="text-danger">Failed to load products.</p>';
    });
}


// ---------------- DISPLAY PRODUCTS ----------------
function displayProducts() {
  let html = '';

  if (!products.length) {
    html = '<p class="text-muted">No products found.</p>';
  } else {
    html = `
      <table class="table table-dark table-striped table-bordered mt-3">
        <thead>
          <tr>
            <th>Serial</th>
            <th>Name</th>
            <th>Warranty (Years)</th>
          </tr>
        </thead>
        <tbody>
    `;
    for (const p of products) {
      html += `
        <tr>
          <td>${p.serial}</td>
          <td>${p.name}</td>
          <td>${p.warranty}</td>
        </tr>`;
    }
    html += `</tbody></table>`;
  }

  document.getElementById('product-list').innerHTML = html;
}

// ---------------- ADD PRODUCT ----------------
function bindAddProduct() {
  document.getElementById('productForm').addEventListener('submit', (evt) => {
    evt.preventDefault();
    const form = evt.target;

    const productData = new FormData(form);

    fetch(`${BASE_URL}/product`, {
      method: 'POST',
      mode: 'cors',
      body: productData
    })
      .then(res => res.json())
      .then(res => {
        if (res.error) {
          alert(`❌ ${res.error}`);
        } else {
          alert('✅ Product added successfully!');
          loadProducts();
          form.reset();
        }
      })
      .catch(err => {
        console.error('Error adding product:', err);
        alert('Something went wrong while adding the product.');
      });
  });
}
