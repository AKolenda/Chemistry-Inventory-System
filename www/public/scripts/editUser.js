/* eslint-disable unicorn/filename-case */
document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector("#editUserForm");
  const passwordField = document.querySelector("#password");
  const confirmPasswordField = document.querySelector("#confirmPassword");

  // Create error message element with Tailwind classes
  const errorMessage = document.createElement("div");
  errorMessage.className = "mt-2 text-sm text-red-600 hidden";
  confirmPasswordField.parentNode.appendChild(errorMessage);

  function validatePasswords() {
    const password = passwordField.value;
    const confirmPassword = confirmPasswordField.value;

    if (password === confirmPassword) {
      errorMessage.classList.add("hidden");
      confirmPasswordField.classList.remove("border-red-500");
      confirmPasswordField.classList.add("border-gray-300");
    } else {
      errorMessage.textContent = "Passwords do not match";
      errorMessage.classList.remove("hidden");
      confirmPasswordField.classList.remove("border-gray-300");
      confirmPasswordField.classList.add("border-red-500");
    }
  }

  // Add input event listeners
  passwordField.addEventListener("input", validatePasswords);
  confirmPasswordField.addEventListener("input", validatePasswords);

  // Add username change warning
  const usernameField = document.querySelector("#username");
  const warningMessage = document.querySelector("#usernameWarning");

  if (usernameField && usernameField.getAttribute("data-self") === "true") {
    let originalUsername = usernameField.value;

    usernameField.addEventListener("input", function () {
      if (this.value !== originalUsername) {
        warningMessage.classList.remove("hidden");
      } else {
        warningMessage.classList.add("hidden");
      }
    });
  }

  // Form submission handler
  form.addEventListener("submit", function (event) {
    // Password validation
    if (passwordField.value !== confirmPasswordField.value) {
      event.preventDefault();

      // Add shake animation
      errorMessage.textContent = "Passwords must match";
      errorMessage.classList.remove("hidden");
      confirmPasswordField.classList.add("border-red-500");
      confirmPasswordField.classList.add("animate-shake");

      // Remove animation class after it completes
      setTimeout(() => {
        confirmPasswordField.classList.remove("animate-shake");
      }, 500);
      return;
    }

    // Username change handler
    const usernameField = document.querySelector("#username");
    if (usernameField && usernameField.getAttribute("data-self") === "true") {
      const originalUsername = usernameField.getAttribute("value");
      if (usernameField.value !== originalUsername) {
        const confirmed = confirm(
          "Changing your username will log you out immediately. You will need to log in again with your new username. Are you sure you want to continue?",
        );
        if (!confirmed) {
          event.preventDefault();
          return;
        }
      }
    }
  });
});
