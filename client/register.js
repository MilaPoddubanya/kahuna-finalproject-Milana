const BASE_URL = "http://localhost:8000/kahuna/api";

document.addEventListener("DOMContentLoaded", () => {
  document.getElementById("registerForm").addEventListener("submit", registerUser);
});

async function registerUser(e) {
  e.preventDefault();
  const email = document.getElementById("email").value.trim();
  const password = document.getElementById("password").value.trim();
  const role = document.getElementById("role").value;

  try {
    const res = await fetch(`${BASE_URL}/user`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ email, password, role }),
    });

    const data = await res.json();
    console.log("Register response:", data);

    if (data.error) {
      alert(`❌ ${data.error}`);
      return;
    }

    alert("✅ Account created successfully!");
    window.location.href = "login.html";
  } catch (err) {
    console.error("Register failed:", err);
    alert("Something went wrong. Please try again.");
  }
}
