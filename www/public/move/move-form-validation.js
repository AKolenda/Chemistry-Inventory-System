document.addEventListener("DOMContentLoaded", function () {
  initMoveForm();
});

/**
 * Initialize the move form validation
 */
function initMoveForm() {
  const moveForm = document.getElementById("moveForm");
  const loadingOverlay = document.getElementById("loading-overlay");

  if (!moveForm || !loadingOverlay) {
    return;
  }

  // Add form submission event listener
  moveForm.addEventListener("submit", function (e) {
    // Get form field values
    const labSpace = document.getElementById("lab_space").value;
    const room = document.getElementById("room").value;
    const cabinet = document.getElementById("cabinet").value;
    const shelf = document.getElementById("shelf").value;

    // Validate all required fields
    if (
      !labSpace ||
      !room ||
      !cabinet ||
      !shelf ||
      room === "Select Room" ||
      cabinet === "Select Cabinet" ||
      shelf === "Select Shelf"
    ) {
      e.preventDefault(); // Prevent form submission
      alert(
        "Please make a valid selection for all location fields (Lab Space, Room, Cabinet, and Shelf)",
      );
      return;
    }

    // Show loading overlay
    loadingOverlay.classList.remove("hidden");
    loadingOverlay.classList.add("flex");
  });
}
