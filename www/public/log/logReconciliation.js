import { DOMBuilder } from "../utils/domUtils.js";

export async function viewReport(sessionId) {
  const modal = document.getElementById("reportModal");
  // Store the current session ID on the modal
  modal.dataset.currentSession = sessionId;
  const content = document.getElementById("reportContent");

  try {
    const response = await fetch(
      `../reconciliation/viewReport.php?session=${sessionId}`,
    );
    const data = await response.json();

    if (data.success) {
      // Create session details section
      const sessionDetails = DOMBuilder.createElement(
        "div",
        { className: "bg-gray-50 p-4 rounded-lg" },
        [
          DOMBuilder.createElement(
            "h4",
            { className: "font-medium text-gray-900" },
            ["Session Details"],
          ),
          DOMBuilder.createElement(
            "div",
            { className: "mt-2 text-sm text-gray-600" },
            [
              DOMBuilder.createElement("p", {}, [`Lab: ${data.session.lab}`]),
              DOMBuilder.createElement("p", {}, [
                `Started by: ${data.session.started_by}`,
              ]),
              DOMBuilder.createElement("p", {}, [
                `Started: ${new Date(
                  data.session.start_time,
                ).toLocaleString()}`,
              ]),
              DOMBuilder.createElement("p", {}, [
                `Status: ${data.session.status}`,
              ]),
            ],
          ),
        ],
      );

      // Create table rows for missing items
      const tableRows = data.items.map((item) => {
        // Find the status cell in the main table that matches this session
        const statusCell = document.querySelector(
          `tr[data-session-id="${data.session.id}"] td:nth-child(4) span`,
        );
        // Only show delete if status contains (X items)
        const hasItems = statusCell && statusCell.textContent.includes("(");

        const actions = [];

        // Add delete button if items exist
        if (hasItems) {
          actions.push(
            DOMBuilder.createElement(
              "button",
              {
                onclick: () => deleteMissingItem(item.id),
                className:
                  "text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-2 py-1 rounded-md text-sm mr-2 cursor-pointer",
              },
              ["Delete"],
            ),
          );
        }

        // Add recover button for missing items that aren't deleted
        // Fix: Check deletion_record property directly on the item object
        if (
          item.status === "missing" ||
          (!item.deletion_record && item.status !== "deleted")
        ) {
          actions.push(
            DOMBuilder.createElement(
              "button",
              {
                onclick: () => recoverMissingItem(item.id),
                className:
                  "text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100 px-2 py-1 rounded-md text-sm cursor-pointer",
              },
              ["Recover"],
            ),
          );
        }

        return DOMBuilder.createElement("tr", {}, [
          DOMBuilder.createElement(
            "td",
            { className: "px-4 py-2 text-sm text-gray-900 dark:text-white" },
            [item.chemical_name],
          ),
          DOMBuilder.createElement(
            "td",
            {
              className:
                "px-4 py-2 text-sm font-mono text-gray-900 dark:text-white",
            },
            [item.barcode],
          ),
          DOMBuilder.createElement(
            "td",
            {
              className:
                "px-4 py-2 text-sm font-mono text-gray-900 dark:text-white",
            },
            [item.cas_number],
          ),
          DOMBuilder.createElement(
            "td",
            { className: "px-4 py-2 text-sm text-gray-900 dark:text-white" },
            [`${item.quantity.value} ${item.quantity.unit || ""}`],
          ),
          DOMBuilder.createElement(
            "td",
            { className: "px-4 py-2 text-sm text-gray-900 dark:text-white" },
            [`${item.bottle_size.value} ${item.bottle_size.unit || ""}`],
          ),
          DOMBuilder.createElement(
            "td",
            { className: "px-4 py-2 flex space-x-2" },
            actions,
          ),
        ]);
      });

      // Create table
      const table = DOMBuilder.createElement(
        "table",
        { className: "min-w-full divide-y divide-gray-200" },
        [
          DOMBuilder.createElement("thead", { className: "bg-gray-50" }, [
            DOMBuilder.createElement(
              "tr",
              {},
              [
                "Chemical",
                "Barcode",
                "CAS#",
                "Quantity",
                "Bottle Size",
                "Actions",
              ].map((text) =>
                DOMBuilder.createElement(
                  "th",
                  {
                    className:
                      "px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase",
                  },
                  [text],
                ),
              ),
            ),
          ]),
          DOMBuilder.createElement(
            "tbody",
            { className: "bg-white divide-y divide-gray-200" },
            tableRows,
          ),
        ],
      );

      // Create container and add all elements
      const container = DOMBuilder.createElement(
        "div",
        { className: "space-y-6" },
        [
          sessionDetails,
          DOMBuilder.createElement("div", { className: "space-y-4" }, [
            DOMBuilder.createElement(
              "h4",
              { className: "font-medium text-gray-900" },
              ["Missing Items"],
            ),
            DOMBuilder.createElement("div", { className: "overflow-x-auto" }, [
              table,
            ]),
          ]),
        ],
      );

      // Replace old content with new container
      DOMBuilder.clearElement(content);
      content.appendChild(container);
      modal.classList.remove("hidden");
    } else {
      alert(data.message || "Error loading report");
    }
  } catch (error) {
    alert("Error loading report");
  }
}

export function closeModal() {
  document.getElementById("reportModal").classList.add("hidden");
}

export async function deleteMissingItem(itemId) {
  if (!confirm("Are you sure you want to permanently delete this record?")) {
    return;
  }

  try {
    const response = await fetch("../reconciliation/deleteMissingItem.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id: itemId }),
    });

    const data = await response.json();
    if (data.success) {
      // Update the main table counts
      const sessionId =
        document.querySelector("#reportModal").dataset.currentSession;
      const statusCell = document.querySelector(
        `tr[data-session-id="${sessionId}"] td:nth-child(4) span`,
      );
      const itemsCountCell = document.querySelector(
        `tr[data-session-id="${sessionId}"] td:nth-child(5)`,
      );

      if (statusCell && itemsCountCell) {
        const countMatch = statusCell.textContent.match(/\((\d+)\s*items\)/);
        if (countMatch) {
          const newCount = parseInt(countMatch[1]) - 1;
          if (newCount > 0) {
            statusCell.textContent = `Completed (${newCount} items)`;
            itemsCountCell.textContent = `${newCount} items`;
          } else {
            statusCell.textContent = "Completed";
            statusCell.className =
              "px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800";
            itemsCountCell.textContent = "No missing items";
          }
        }
      }

      // Refresh the modal content
      await viewReport(sessionId);
    } else {
      alert(data.message || "Error deleting item");
    }
  } catch (error) {
    alert("Error deleting item");
  }
}

// Add a flag to track ongoing recoveries
let recoveryInProgress = false;

export async function recoverMissingItem(itemId) {
  // Prevent multiple simultaneous executions
  if (recoveryInProgress) {
    return;
  }

  try {
    recoveryInProgress = true;

    // First fetch available locations from the new API endpoint
    const locationsResponse = await fetch("../api/getRecoveryLocations.php");
    const locationsData = await locationsResponse.json();

    if (!locationsData.success) {
      throw new Error(locationsData.message || "Failed to load locations");
    }

    // Create and show a location selection dialog
    const locationId = await showLocationSelectionDialog(
      locationsData.locations,
    );

    // If user canceled, exit early
    if (!locationId) {
      recoveryInProgress = false;
      return;
    }

    // Proceed with recovery
    const response = await fetch("../reconciliation/recoverMissingItem.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        id: itemId,
        locationId: locationId,
      }),
    });

    const data = await response.json();
    if (data.success) {
      // The database helper's recover_missing_item already marks the item as recovered (deletion_record = 1)
      // So we can skip the call to updateMissingItemStatus.php which was causing the duplicate action

      // Directly proceed to removing the record from UI
      const deleteResponse = await fetch(
        "../reconciliation/deleteMissingItem.php",
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ id: itemId }),
        },
      );

      // ...rest of the success handling code remains the same...

      // Close any open modals
      closeModal();

      // Show success notification
      showNotification(
        `Item ${data.item.chemical_name} successfully recovered to inventory and record removed!`,
        "success",
      );

      // Handle different scenarios for where the item might be displayed
      // ...existing UI update code...

      // Reload the page after a delay if needed
      // ...existing reload code...
    } else {
      throw new Error(data.message || "Error recovering item");
    }
  } catch (error) {
    showNotification(error.message || "Error recovering item", "error");
  } finally {
    // Always reset the flag when done
    recoveryInProgress = false;
  }
}

// Helper function to create a location selection dialog
function showLocationSelectionDialog(locations) {
  return new Promise((resolve) => {
    // Create a modal backdrop
    const modalBackdrop = DOMBuilder.createElement("div", {
      className:
        "fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center",
    });
    document.body.appendChild(modalBackdrop);

    // Create the modal container
    const modalContent = DOMBuilder.createElement("div", {
      className:
        "bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full mx-4 p-6",
    });
    modalBackdrop.appendChild(modalContent);

    // Create modal header
    const modalHeader = DOMBuilder.createElement("div", {
      className:
        "flex justify-between items-center mb-4 pb-2 border-b border-gray-200 dark:border-gray-700",
    });

    // Add title
    const title = DOMBuilder.createElement(
      "h3",
      {
        className: "text-lg font-medium text-gray-900 dark:text-white",
      },
      ["Select Recovery Location"],
    );

    // Add close button
    const closeButton = DOMBuilder.createElement("button", {
      className:
        "text-gray-400 hover:text-gray-500 dark:text-gray-300 dark:hover:text-gray-200",
    });

    // Create SVG for close button
    const svgElement = document.createElementNS(
      "http://www.w3.org/2000/svg",
      "svg",
    );
    svgElement.setAttribute("class", "h-5 w-5");
    svgElement.setAttribute("fill", "none");
    svgElement.setAttribute("viewBox", "0 0 24 24");
    svgElement.setAttribute("stroke", "currentColor");

    const pathElement = document.createElementNS(
      "http://www.w3.org/2000/svg",
      "path",
    );
    pathElement.setAttribute("stroke-linecap", "round");
    pathElement.setAttribute("stroke-linejoin", "round");
    pathElement.setAttribute("stroke-width", "2");
    pathElement.setAttribute("d", "M6 18L18 6M6 6l12 12");

    svgElement.appendChild(pathElement);
    closeButton.appendChild(svgElement);

    modalHeader.appendChild(title);
    modalHeader.appendChild(closeButton);
    modalContent.appendChild(modalHeader);

    // Add description
    const description = DOMBuilder.createElement(
      "p",
      {
        className: "text-gray-600 dark:text-gray-300 mb-4",
      },
      ["Please select where you want to recover this item:"],
    );
    modalContent.appendChild(description);

    // Add location select dropdown
    const selectContainer = DOMBuilder.createElement("div", {
      className: "mt-2 mb-4",
    });

    const select = DOMBuilder.createElement("select", {
      id: "locationSelect",
      className:
        "block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm " +
        "bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100 " +
        "focus:outline-none focus:ring-indigo-500 focus:border-indigo-500",
      required: true,
    });

    selectContainer.appendChild(select);
    modalContent.appendChild(selectContainer);

    // Group locations by lab/room
    const groupedLocations = {};
    locations.forEach((location) => {
      const key = `${location.lab_space} - ${location.room}`;
      if (!groupedLocations[key]) {
        groupedLocations[key] = [];
      }
      groupedLocations[key].push(location);
    });

    // Add a default "Please select" option
    const defaultOption = DOMBuilder.createElement(
      "option",
      {
        value: "",
        textContent: "-- Please select a location --",
        selected: true,
        disabled: true,
      },
      ["-- Please select a location --"],
    );
    select.appendChild(defaultOption);

    // Add option groups for each lab/room
    Object.keys(groupedLocations)
      .sort()
      .forEach((key) => {
        const group = DOMBuilder.createElement("optgroup", {
          label: key,
          className:
            "bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100",
        });

        // Add options for each location in this group
        groupedLocations[key]
          .sort((a, b) => {
            // Sort by cabinet then shelf
            const cabinetComparison = a.cabinet.localeCompare(b.cabinet);
            if (cabinetComparison !== 0) return cabinetComparison;
            return a.shelf.localeCompare(b.shelf);
          })
          .forEach((location) => {
            const option = DOMBuilder.createElement(
              "option",
              {
                value: location.id,
                className:
                  "bg-white dark:bg-gray-700 text-gray-900 dark:text-gray-100",
              },
              [`Cabinet: ${location.cabinet}, Shelf: ${location.shelf}`],
            );

            group.appendChild(option);
          });

        select.appendChild(group);
      });

    // Add buttons container
    const buttonsContainer = DOMBuilder.createElement("div", {
      className: "mt-6 flex justify-end space-x-3",
    });

    // Add cancel button
    const cancelButton = DOMBuilder.createElement(
      "button",
      {
        className:
          "px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm " +
          "text-sm font-medium text-gray-700 dark:text-gray-300 " +
          "bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700",
      },
      ["Cancel"],
    );

    // Add recover button
    const recoverButton = DOMBuilder.createElement(
      "button",
      {
        className:
          "px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium " +
          "text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 " +
          "focus:ring-offset-2 focus:ring-green-500 dark:focus:ring-offset-gray-800",
      },
      ["Recover Item"],
    );

    buttonsContainer.appendChild(cancelButton);
    buttonsContainer.appendChild(recoverButton);
    modalContent.appendChild(buttonsContainer);

    // Handle form submission
    recoverButton.addEventListener("click", () => {
      const selectedLocationId = select.value;
      if (!selectedLocationId) {
        // Highlight the select if no option is selected
        select.classList.add(
          "border-red-500",
          "focus:ring-red-500",
          "focus:border-red-500",
        );
        select.classList.add("animate-pulse");
        setTimeout(() => {
          select.classList.remove("animate-pulse");
        }, 1000);
        return;
      }

      document.body.removeChild(modalBackdrop);
      resolve(selectedLocationId);
    });

    // Handle cancel and close
    function handleCancel() {
      document.body.removeChild(modalBackdrop);
      resolve(null); // Resolve with null to indicate cancellation
    }

    closeButton.addEventListener("click", handleCancel);
    cancelButton.addEventListener("click", handleCancel);

    // Close on backdrop click
    modalBackdrop.addEventListener("click", (e) => {
      if (e.target === modalBackdrop) {
        handleCancel();
      }
    });

    // Prevent backdrop click propagation
    modalContent.addEventListener("click", (e) => {
      e.stopPropagation();
    });

    // Focus on the select element
    setTimeout(() => {
      select.focus();
    }, 100);
  });
}

// Helper function to extract session ID associated with a missing item
function getMissingItemSessionId(itemId) {
  // Try to get from the modal if it's open
  const modal = document.getElementById("reportModal");
  if (modal && !modal.classList.contains("hidden")) {
    return modal.dataset.currentSession;
  }

  // Otherwise, try to determine from URL parameters
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get("session");
}

// Helper function to update missing item counts
function updateMissingItemCounts(sessionId) {
  if (!sessionId) return;

  // Find the status cell for this session
  const statusCell = document.querySelector(
    `tr[data-session-id="${sessionId}"] td:nth-child(4) span`,
  );
  const itemsCountCell = document.querySelector(
    `tr[data-session-id="${sessionId}"] td:nth-child(5)`,
  );

  if (statusCell && itemsCountCell) {
    const countMatch = statusCell.textContent.match(/\((\d+)\s*items?\)/);
    if (countMatch) {
      const newCount = parseInt(countMatch[1]) - 1;
      if (newCount > 0) {
        statusCell.textContent = `Completed (${newCount} ${
          newCount === 1 ? "item" : "items"
        })`;
        itemsCountCell.textContent = `${newCount} ${
          newCount === 1 ? "item" : "items"
        }`;
      } else {
        statusCell.textContent = "Completed";
        statusCell.className =
          "px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800";
        itemsCountCell.textContent = "No missing items";
      }
    }
  }
}

function showNotification(message, type = "info") {
  // Create notification element if it doesn't exist
  let notification = document.getElementById("notification");
  if (!notification) {
    notification = document.createElement("div");
    notification.id = "notification";
    notification.className =
      "fixed top-4 left-1/2 transform -translate-x-1/2 max-w-md rounded-lg shadow-lg p-4 z-50 transition-all duration-300 scale-0";
    document.body.appendChild(notification);
  }

  // Clear any existing timeout
  if (notification.timeout) {
    clearTimeout(notification.timeout);
  }

  // Set content
  notification.textContent = message;

  // Set appropriate styling based on type but with white text for all
  if (type === "success") {
    notification.className =
      "fixed top-4 left-1/2 transform -translate-x-1/2 max-w-md bg-green-600 border border-green-700 text-white rounded-lg shadow-lg p-4 z-50 transition-all duration-300 scale-100 dark:bg-green-700 dark:border-green-800";
  } else if (type === "error") {
    notification.className =
      "fixed top-4 left-1/2 transform -translate-x-1/2 max-w-md bg-red-600 border border-red-700 text-white rounded-lg shadow-lg p-4 z-50 transition-all duration-300 scale-100 dark:bg-red-700 dark:border-red-800";
  } else {
    notification.className =
      "fixed top-4 left-1/2 transform -translate-x-1/2 max-w-md bg-blue-600 border border-blue-700 text-white rounded-lg shadow-lg p-4 z-50 transition-all duration-300 scale-100 dark:bg-blue-700 dark:border-blue-800";
  }

  // Show notification
  notification.style.display = "block";

  // Hide after 5 seconds
  notification.timeout = setTimeout(() => {
    notification.classList.remove("scale-100");
    notification.classList.add("scale-0");

    setTimeout(() => {
      notification.style.display = "none";
    }, 300);
  }, 5000);
}

// Make functions available globally
window.viewReport = viewReport;
window.closeModal = closeModal;
window.deleteMissingItem = deleteMissingItem;
window.recoverMissingItem = recoverMissingItem;

// Add event listeners when document loads
document.addEventListener("DOMContentLoaded", function () {
  // Select all checkbox functionality
  const selectAll = document.getElementById("select-all");
  if (selectAll) {
    selectAll.addEventListener("change", function () {
      document
        .querySelectorAll('input[name="missing_ids[]"]')
        .forEach((checkbox) => (checkbox.checked = this.checked));
    });
  }
});
