/* eslint-disable unicorn/filename-case */
/* eslint-disable unicorn/no-array-for-each */
/* eslint-disable unicorn/filename-case */
document.querySelectorAll(".delete-button").forEach((button) => {
  button.addEventListener("click", function (event) {
    if (!confirm("Are you sure you want to delete this user?")) {
      event.preventDefault();
    }
  });
});
