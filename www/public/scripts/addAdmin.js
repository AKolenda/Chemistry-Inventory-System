/* eslint-disable unicorn/filename-case */

document
  .querySelector("#addAdminForm")
  .addEventListener("submit", function (event) {
    const password = document.querySelector("#password").value;
    const confirmPassword = document.querySelector("#confirmPassword").value;

    if (password !== confirmPassword) {
      event.preventDefault();
      alert("Passwords do not match. Please try again.");
    }
  });

const passwordField = document.querySelector("#password");
const confirmPasswordField = document.querySelector("#confirmPassword");
const errorMessage = document.createElement("div");
errorMessage.style.color = "red";
errorMessage.style.display = "none";
confirmPasswordField.parentNode.append(errorMessage);

function validatePasswords() {
  const password = passwordField.value;
  const confirmPassword = confirmPasswordField.value;

  if (password === confirmPassword) {
    errorMessage.style.display = "none";
  } else {
    errorMessage.textContent = "Passwords do not match. Please try again.";
    errorMessage.style.display = "block";
  }
}

passwordField.addEventListener("input", validatePasswords);
confirmPasswordField.addEventListener("input", validatePasswords);

document
  .querySelector("#addAdminForm")
  .addEventListener("submit", function (event) {
    if (passwordField.value !== confirmPasswordField.value) {
      event.preventDefault();
      alert("Passwords do not match. Please try again.");
    }
  });
