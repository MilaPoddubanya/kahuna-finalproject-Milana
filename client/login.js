const BASE_URL = "http://localhost:8000/kahuna/api";

document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("loginForm").addEventListener("submit", loginUser);
});

async function loginUser(e) {
  e.preventDefault();
  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();

  try {
    const res = await fetch(`${BASE_URL}/login`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password }),
    });

    const data = await res.json();
    console.log("Login response:", data);

    if (data.error) {
      alert(`❌ ${data.error}`);
      return;
    }

    // Store user info in localStorage
    const user = data.data;
    localStorage.setItem("userId", user.id);
    localStorage.setItem("userEmail", user.email);
    localStorage.setItem("userRole", user.role);

    alert("✅ Login successful!");

    if (user.role === "admin") {
      window.location.href = "index.html";   // admin
    } else {
      window.location.href = "dashBoard.html"; // client
    }

  } catch (err) {
    console.error("Login failed:", err);
    alert("Something went asdasdasdasdaswrong. Please try again.");
  }
}
