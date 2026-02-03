const logAmountSelect = document.querySelector("#logAmount");

// Retrieve the stored value from local storage
const storedValue = localStorage.getItem("logAmount");
// eslint-disable-next-line unicorn/prefer-ternary
if (storedValue) {
  logAmountSelect.value = storedValue;
} else {
  logAmountSelect.value = "10"; // Default value
}

if (logAmountSelect) {
  logAmountSelect.addEventListener("change", function () {
    // Store the selected value in local storage
    localStorage.setItem("logAmount", this.value);
    this.form.submit();
  });
}
