const API_BASE = "http://localhost:8000/kahuna/api";

// ---------------- INITIALIZE ----------------
document.addEventListener("DOMContentLoaded", () => {
  const userId = localStorage.getItem("userId");
  const userEmail = localStorage.getItem("userEmail");
  const userRole = localStorage.getItem("userRole");

  // Redirect if not logged in
  if (!userId) {
    alert("Please log in first.");
    window.location.href = "login.html";
    return;
  }

  // Show welcome message
  document.getElementById("welcomeUser").textContent = `${userEmail} (${userRole})`;

  // Admin button logic
  document.addEventListener("DOMContentLoaded", () => {
    const userRole = localStorage.getItem("userRole");
    const adminButton = document.getElementById("adminButton");
  
    if (adminButton && String(userRole).toLowerCase() === "admin") {
      adminButton.style.display = "inline-block";
      adminButton.onclick = goToAdminPage; // just like logout()
    }
  });
  
  function goToAdminPage() {
    window.location.href = "index.html";
  }
  
  


  // Load products and user data
  loadProducts();
  loadMyProducts();

  // Register product form
  document.getElementById("registerProductForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const serial = document.getElementById("serial").value.trim();
    if (!serial) return alert("Please enter a product serial.");

    registerProduct(serial, userId);
  });
});

// ---------------- LOAD PRODUCTS ----------------
async function loadProducts() {
  const res = await fetch(`${API_BASE}/product`);
  const data = await res.json();
  const tbody = document.getElementById("productList");
  tbody.innerHTML = "";

  if (!data.data || data.data.length === 0) {
    tbody.innerHTML = "<tr><td colspan='4' class='text-center'>No products available.</td></tr>";
    return;
  }

  data.data.forEach((p) => {
    const row = `
      <tr>
        <td>${p.serial}</td>
        <td>${p.name}</td>
        <td>${p.warranty} year(s)</td>
        <td><button class="btn btn-sm btn-success" onclick="registerProduct('${p.serial}')">Register</button></td>
      </tr>`;
    tbody.innerHTML += row;
  });
}

// ---------------- REGISTER PRODUCT ----------------
async function registerProduct(serial, userId = localStorage.getItem("userId")) {
  try {
    const res = await fetch(`${API_BASE}/register`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ user: userId, serial }),
    });
    const data = await res.json();

    if (data.error) {
      alert(`❌ ${data.error}`);
    } else {
      alert("✅ Product registered successfully!");
      loadMyProducts();
    }
  } catch (err) {
    console.error("Error registering product:", err);
    alert("Failed to register product.");
  }
}

// ---------------- LOAD USER'S PRODUCTS ----------------
async function loadMyProducts() {
  const userId = localStorage.getItem("userId");
  const res = await fetch(`${API_BASE}/myproducts?user=${userId}`);
  const data = await res.json();
  const tbody = document.getElementById("myProducts");
  tbody.innerHTML = "";

  if (!data.data || data.data.length === 0) {
    tbody.innerHTML = "<tr><td colspan='4' class='text-center'>You have no registered products.</td></tr>";
    return;
  }

  data.data.forEach((p) => {
    const row = `
      <tr>
        <td>${p.serial}</td>
        <td>${p.name}</td>
        <td>${p.purchase_date || "-"}</td>
        <td>${p.warranty || "-"} year(s)</td>
      </tr>`;
    tbody.innerHTML += row;
  });
}

// ---------------- LOGOUT ----------------
function logout() {
  localStorage.clear();
  alert("You have been logged out.");
  window.location.href = "login.html";
}
