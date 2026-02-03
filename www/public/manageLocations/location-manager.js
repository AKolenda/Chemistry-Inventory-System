import { DOMBuilder } from "../utils/domUtils.js";

// Move these function declarations to the top level scope so they're defined before being used
// Fetch available locations for move operation
async function fetchAvailableLocations() {
  const locationId = document.getElementById("delete_location_id").value;
  try {
    const response = await fetch(
      `./getAvailableLocations.php?exclude=${locationId}`,
    );
    const locations = await response.json();
    populateLocationDropdown(locations);
  } catch (error) {
    // Silently handle error
  }
}

// Populate location dropdown with DOMBuilder
function populateLocationDropdown(locations) {
  const select = document.getElementById("new_location_id");
  if (!select) return;

  DOMBuilder.clearElement(select);

  // First add a placeholder option
  select.appendChild(
    DOMBuilder.createElement(
      "option",
      {
        value: "",
        selected: true,
        disabled: true,
      },
      ["-- Select destination location --"],
    ),
  );

  // Then add all the location options
  locations.forEach((location) => {
    select.appendChild(
      DOMBuilder.createElement(
        "option",
        {
          value: location.id,
        },
        [
          `${location.lab_space} - Room ${location.room} - Cabinet ${location.cabinet}`,
        ],
      ),
    );
  });
}

document.addEventListener("DOMContentLoaded", function () {
  const editModal = document.getElementById("editModal");
  const deleteModal = document.getElementById("deleteModal");
  const moveOptions = document.getElementById("moveOptions");
  const confirmDeleteSection = document.getElementById("confirmDeleteSection");

  // Ensure modals start hidden (if they exist in HTML)
  if (editModal) editModal.style.display = "none";
  if (deleteModal) deleteModal.style.display = "none";

  // Close modals when clicking the X
  document.querySelectorAll(".close").forEach((closeBtn) => {
    closeBtn.onclick = function () {
      // Find the closest modal parent and hide it
      const modal = closeBtn.closest(
        "#editModal, #deleteModal, #newLocationModal",
      );
      if (modal) {
        modal.style.display = "none"; // Use display: none
      }
    };
  });

  // Close modals when clicking outside
  window.onclick = function (event) {
    const newLocationModal = document.getElementById("newLocationModal");
    if (event.target === editModal) {
      editModal.style.display = "none"; // Use display: none
    }
    if (event.target === deleteModal) {
      deleteModal.style.display = "none"; // Use display: none
    }
    if (newLocationModal && event.target === newLocationModal) {
      newLocationModal.style.display = "none"; // Use display: none
    }
  };

  // Toggle move options when selecting delete action
  document.querySelectorAll('input[name="delete_action"]').forEach((radio) => {
    radio.addEventListener("change", function () {
      moveOptions.style.display = this.value === "move" ? "block" : "none";
      if (this.value === "move") {
        fetchAvailableLocations();
      }
    });
  });

  // Add form submit handler to ensure proper data is sent for move operation
  const deleteForm = document.getElementById("deleteForm");
  if (deleteForm) {
    deleteForm.addEventListener("submit", function (event) {
      // Only intervene if the "move" option is selected
      const moveRadio = document.querySelector(
        'input[name="delete_action"][value="move"]',
      );
      if (moveRadio && moveRadio.checked) {
        const newLocationSelect = document.getElementById("new_location_id");
        if (!newLocationSelect || !newLocationSelect.value) {
          event.preventDefault();
          alert("Please select a destination location");
          return false;
        }

        // Add a hidden input to ensure the action and new location are properly submitted
        if (!document.getElementById("move_action_confirmed")) {
          const confirmInput = document.createElement("input");
          confirmInput.type = "hidden";
          confirmInput.id = "move_action_confirmed";
          confirmInput.name = "move_action_confirmed";
          confirmInput.value = "true";
          deleteForm.appendChild(confirmInput);
        }
      }
    });
  }
});

window.showEditForm = function (location) {
  // Check if the reconciliation modal is visible, which means we shouldn't proceed
  const reconciliationModal = document.getElementById("reconciliationModal");
  if (
    reconciliationModal &&
    !reconciliationModal.classList.contains("hidden")
  ) {
    return; // Don't proceed if reconciliation modal is visible
  }

  // Check if the edit modal elements exist before using them
  const editLocationId = document.getElementById("edit_location_id");
  const editModal = document.getElementById("editModal");

  // If any required elements are missing, don't proceed
  if (!editLocationId || !editModal) {
    console.error("Required edit form elements not found");
    return;
  }

  // Now safely set the values since we know elements exist
  document.getElementById("edit_location_id").value = location.id;
  document.getElementById("edit_lab_space").value = location.lab_space;
  document.getElementById("edit_room").value = location.room;
  document.getElementById("edit_shelf").value = location.shelf;
  document.getElementById("edit_cabinet").value = location.cabinet;
  document.getElementById("editModal").style.display = "flex"; // Use display: flex
};

window.showDeleteOptions = async function (locationId) {
  // Check if the reconciliation modal is visible, which means we shouldn't proceed
  const reconciliationModal = document.getElementById("reconciliationModal");
  if (
    reconciliationModal &&
    !reconciliationModal.classList.contains("hidden")
  ) {
    return; // Don't proceed if reconciliation modal is visible
  }

  // Check if the delete modal elements exist before using them
  const deleteLocationId = document.getElementById("delete_location_id");
  const deleteModal = document.getElementById("deleteModal");

  // If any required elements are missing, don't proceed
  if (!deleteLocationId || !deleteModal) {
    console.error("Required delete form elements not found");
    return;
  }

  // Now safely set the value since we know element exists
  document.getElementById("delete_location_id").value = locationId;

  try {
    const response = await fetch(
      `./getAvailableLocations.php?exclude=${locationId}`,
    );
    const locations = await response.json();

    const deleteForm = document.getElementById("deleteForm");
    const moveOptions = document.getElementById("moveOptions");
    const confirmDeleteSection = document.getElementById(
      "confirmDeleteSection",
    );

    // If location has chemicals (check chemical_count from the card)
    const locationCard = document.querySelector(
      `[data-location-id="${locationId}"]`,
    );
    if (!locationCard) {
      return;
    }

    const chemicalCount = parseInt(locationCard.dataset.chemicalCount);

    if (chemicalCount > 0) {
      // Show move/delete options if there are chemicals
      moveOptions.style.display = "block";
      confirmDeleteSection.style.display = "none";

      // Ensure none of the options are selected by default to force explicit selection
      document
        .querySelectorAll('input[name="delete_action"]')
        .forEach((radio) => {
          radio.checked = false;
        });

      // Reset any previous selection
      const moveRadio = document.querySelector(
        'input[name="delete_action"][value="move"]',
      );
      const deleteRadio = document.querySelector(
        'input[name="delete_action"][value="delete"]',
      );

      if (moveRadio) moveRadio.checked = false;
      if (deleteRadio) deleteRadio.checked = false;

      // Populate location dropdown for move option
      const select = document.getElementById("new_location_id");
      if (select) {
        // Use DOMBuilder to create options
        DOMBuilder.clearElement(select);

        // Add placeholder option
        select.appendChild(
          DOMBuilder.createElement(
            "option",
            {
              value: "",
              selected: true,
              disabled: true,
            },
            ["-- Select destination location --"],
          ),
        );

        // Add location options
        locations.forEach((location) => {
          select.appendChild(
            DOMBuilder.createElement(
              "option",
              {
                value: location.id,
              },
              [
                `${location.lab_space} - Room ${location.room} - Cabinet ${location.cabinet}`,
              ],
            ),
          );
        });

        // Clear the selection
        select.selectedIndex = 0;
      }
    } else {
      // Show simple confirm delete if no chemicals
      moveOptions.style.display = "none";
      confirmDeleteSection.style.display = "block";
    }

    document.getElementById("deleteModal").style.display = "flex"; // Use display: flex
  } catch (error) {
    alert("Error loading location options. Please try again.");
  }
};

window.validateDeleteForm = function () {
  const moveOptions = document.getElementById("moveOptions");
  const confirmDeleteSection = document.getElementById("confirmDeleteSection");
  const deleteForm = document.getElementById("deleteForm");

  // Make sure form exists
  if (!deleteForm) {
    return false;
  }

  // If move options are visible, ensure a radio is selected
  if (moveOptions.style.display === "block") {
    const radioButtons = document.querySelectorAll(
      'input[name="delete_action"]',
    );
    let isChecked = false;
    let selectedAction = null;

    radioButtons.forEach((radio) => {
      if (radio.checked) {
        isChecked = true;
        selectedAction = radio.value;

        // If "move" is selected, ensure a location is selected
        if (radio.value === "move") {
          const locationSelect = document.getElementById("new_location_id");
          if (!locationSelect || !locationSelect.value) {
            alert("Please select a destination location");
            return false;
          }

          // Create or update hidden field to ensure the server knows this is a move operation
          let moveActionInput = document.getElementById("move_action_field");
          if (!moveActionInput) {
            moveActionInput = document.createElement("input");
            moveActionInput.type = "hidden";
            moveActionInput.id = "move_action_field";
            moveActionInput.name = "move_action_field";
            deleteForm.appendChild(moveActionInput);
          }
          moveActionInput.value = "true";

          // Force the action value to be "move" to ensure it's set correctly
          const actionInput = document.querySelector(
            'input[name="delete_action"][value="move"]',
          );
          if (actionInput) actionInput.checked = true;
        }
      }
    });

    if (!isChecked) {
      alert("Please select an action (move or delete)");
      return false;
    }

    // Double check that if user selected move, we have a destination
    if (selectedAction === "move") {
      const locationSelect = document.getElementById("new_location_id");
      if (!locationSelect || !locationSelect.value) {
        alert("Please select a destination location");
        return false;
      }
    }
  }

  return true;
};

function showNewLocationForm() {
  // Check if the modal exists
  let modal = document.getElementById("newLocationModal");

  // If modal doesn't exist, create it using DOMBuilder
  if (!modal) {
    modal = createNewLocationModal();
    document.body.appendChild(modal);

    // Add close functionality after creation
    const closeButtons = modal.querySelectorAll(".close");
    closeButtons.forEach((button) => {
      button.onclick = () => (modal.style.display = "none"); // Use display: none
    });

    // Close on outside click after creation
    modal.onclick = (e) => {
      if (e.target === modal) {
        modal.style.display = "none"; // Use display: none
      }
    };
  }

  // Show the modal
  modal.style.display = "flex"; // Use display: flex
}

// Function to create the new location modal using DOMBuilder
function createNewLocationModal() {
  return DOMBuilder.createElement(
    "div",
    {
      id: "newLocationModal",
      // Remove 'hidden' class, add flexbox classes
      className:
        "fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-70 backdrop-blur-sm z-50 overflow-y-auto flex items-center justify-center",
      style: "display: none;", // Start hidden using inline style
    },
    [
      DOMBuilder.createElement(
        "div",
        {
          // Remove m-4 if present, keep other styles
          className:
            "bg-white dark:bg-gray-800 w-full max-w-md sm:max-w-xl rounded-xl shadow-2xl overflow-hidden transform transition-all",
        },
        [
          DOMBuilder.createElement("div", { className: "p-5 sm:p-8" }, [
            // Header
            DOMBuilder.createElement(
              "div",
              { className: "flex justify-between items-center mb-4 sm:mb-6" },
              [
                DOMBuilder.createElement(
                  "h2",
                  {
                    className:
                      "text-xl sm:text-2xl font-bold text-gray-900 dark:text-white",
                  },
                  ["Add New Location"],
                ),
                DOMBuilder.createElement(
                  "button",
                  {
                    // Add 'close' class for consistency
                    className:
                      "close text-gray-400 hover:text-gray-500 focus:outline-none cursor-pointer",
                  },
                  [
                    DOMBuilder.createElement(
                      "span",
                      { className: "text-2xl sm:text-3xl" },
                      ["×"],
                    ),
                  ],
                ),
              ],
            ),

            // Form
            DOMBuilder.createElement(
              "form",
              {
                id: "newLocationForm",
                action: "processLocation.php",
                method: "POST",
                className: "space-y-4 sm:space-y-6",
              },
              [
                DOMBuilder.createElement("input", {
                  type: "hidden",
                  name: "action",
                  value: "new",
                }),

                // Lab Space field
                DOMBuilder.createElement("div", { className: "space-y-2" }, [
                  DOMBuilder.createElement(
                    "label",
                    {
                      for: "new_lab_space",
                      className:
                        "block text-sm font-medium text-gray-700 dark:text-gray-400",
                    },
                    ["Lab Space"],
                  ),
                  DOMBuilder.createElement("input", {
                    type: "text",
                    id: "new_lab_space",
                    name: "lab_space",
                    required: true,
                    className:
                      "w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm",
                  }),
                ]),

                // Room field
                DOMBuilder.createElement("div", { className: "space-y-2" }, [
                  DOMBuilder.createElement(
                    "label",
                    {
                      for: "new_room",
                      className:
                        "block text-sm font-medium text-gray-700 dark:text-gray-400",
                    },
                    ["Room"],
                  ),
                  DOMBuilder.createElement("input", {
                    type: "text",
                    id: "new_room",
                    name: "room",
                    required: true,
                    className:
                      "w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm",
                  }),
                ]),

                // Cabinet field
                DOMBuilder.createElement("div", { className: "space-y-2" }, [
                  DOMBuilder.createElement(
                    "label",
                    {
                      for: "new_cabinet",
                      className:
                        "block text-sm font-medium text-gray-700 dark:text-gray-400",
                    },
                    ["Cabinet"],
                  ),
                  DOMBuilder.createElement("input", {
                    type: "text",
                    id: "new_cabinet",
                    name: "cabinet",
                    required: true,
                    className:
                      "w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm",
                  }),
                ]),

                // Shelf field
                DOMBuilder.createElement("div", { className: "space-y-2" }, [
                  DOMBuilder.createElement(
                    "label",
                    {
                      for: "new_shelf",
                      className:
                        "block text-sm font-medium text-gray-700 dark:text-gray-400",
                    },
                    ["Shelf"],
                  ),
                  DOMBuilder.createElement("input", {
                    type: "text",
                    id: "new_shelf",
                    name: "shelf",
                    required: true,
                    className:
                      "w-full px-4 py-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-gray-100 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm",
                  }),
                ]),

                // Submit button
                DOMBuilder.createElement(
                  "button",
                  {
                    type: "submit",
                    className:
                      "w-full bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 text-sm sm:text-base font-medium cursor-pointer",
                  },
                  ["Create Location"],
                ),
              ],
            ),
          ]),
        ],
      ),
    ],
  );
}

// Make the function available globally
window.showNewLocationForm = showNewLocationForm;
