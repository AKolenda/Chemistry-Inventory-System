import { DOMBuilder } from "../utils/domUtils.js";

// Track scanned items globally
let scannedItems = new Set();
let chemicals = [];
const POLL_INTERVAL = 2000; // Poll every 2 seconds to handle multiple users

document.addEventListener("DOMContentLoaded", function () {
  initializePage();
  initializeDialogs();
});

async function initializePage() {
  await checkActiveSessions();
  setupBarcodeScanner();
  setupFinishButton();
  loadChemicals();
  // Poll for updates
  setInterval(loadChemicals, POLL_INTERVAL);
}

async function checkActiveSessions() {
  try {
    const response = await fetch("./getActiveSessions.php");
    const data = await response.json();

    if (data.active_sessions && data.active_sessions.length > 0) {
      // Disable lab selection form
      disableLabSelection(data.active_sessions[0]);
    }
  } catch (error) {
    console.error("Error checking active sessions:", error);
  }
}

function disableLabSelection(activeSession) {
  const labSelect = document.getElementById("lab");
  const submitButton = document.querySelector(
    '#labSelectionForm button[type="submit"]',
  );

  if (labSelect && submitButton) {
    labSelect.disabled = true;
    submitButton.disabled = true;

    // Add visual feedback
    labSelect.classList.add("bg-gray-100", "cursor-not-allowed");
    submitButton.classList.add("opacity-50", "cursor-not-allowed");

    // Add message about active session - REPLACED innerHTML
    const messageDiv = document.createElement("div");
    messageDiv.className =
      "mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg";

    const messagePara = DOMBuilder.createElement(
      "p",
      { className: "text-yellow-800" },
      [
        `There is an active reconciliation session for ${activeSession.lab}.`,
        DOMBuilder.createElement("br"),
        `Started by: ${activeSession.started_by}`,
        DOMBuilder.createElement("br"),
        `Started at: ${new Date(activeSession.start_time).toLocaleString()}`,
      ],
    );

    messageDiv.appendChild(messagePara);

    const form = document.getElementById("labSelectionForm");
    form.appendChild(messageDiv);
  }
}

function setupBarcodeScanner() {
  const scanner = document.getElementById("barcodeScanner");
  if (scanner) {
    // Set focus on scanner when touched on mobile
    scanner.addEventListener("touchstart", function () {
      this.focus();
    });

    scanner.addEventListener(
      "input",
      debounce((e) => {
        const barcode = e.target.value.trim();
        if (barcode && chemicals.some((c) => c.barcode === barcode)) {
          processBarcodeScan(barcode);
          e.target.value = ""; // Clear input
        }
      }, 100),
    );
  }

  // Global keyboard listener for scanning anywhere on the page
  let buffer = "";
  document.addEventListener(
    "keypress",
    debounce((e) => {
      // Ignore if we're in an input field
      if (e.target.tagName === "INPUT") return;

      buffer += e.key;
      if (chemicals.some((c) => c.barcode === buffer)) {
        processBarcodeScan(buffer);
        buffer = ""; // Clear buffer after match
      }
    }, 100),
  );
}

function setupFinishButton() {
  const finishButton = document.getElementById("finishReconciliation");
  const cancelButton = document.getElementById("cancelReconciliation");

  // Finish reconciliation button
  if (finishButton) {
    finishButton.addEventListener("click", () => {
      document.getElementById("finishDialog").classList.remove("hidden");
      document.getElementById("finishDialog").classList.add("flex");
    });
  }

  // Cancel reconciliation button
  if (cancelButton) {
    cancelButton.addEventListener("click", () => {
      document.getElementById("cancelDialog").classList.remove("hidden");
      document.getElementById("cancelDialog").classList.add("flex");
    });
  }
}

async function processBarcodeScan(barcode) {
  const lab = new URLSearchParams(window.location.search).get("lab");
  if (!lab || !barcode) return;

  try {
    const response = await fetch("./reconcileBarcode.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: `barcode=${encodeURIComponent(barcode)}&lab=${encodeURIComponent(
        lab,
      )}`,
    });

    const data = await response.json();

    if (data.success) {
      // Check if the item was found in the current list
      const itemExists = chemicals.some((c) => c.barcode === barcode);

      if (!itemExists) {
        showScanFeedback(false, "Item already removed by another user");
        return;
      }

      scannedItems.add(barcode);
      chemicals = chemicals.filter((c) => c.barcode !== barcode);
      renderChemicals();
      showScanFeedback(true, "Item successfully scanned and removed");
    } else {
      showScanFeedback(false, data.message || "Item not found");
    }
  } catch (error) {
    console.error("Scan error:", error);
    showScanFeedback(false, "Error processing scan");
  }
}

async function loadChemicals() {
  const lab = new URLSearchParams(window.location.search).get("lab");
  if (!lab) return;

  try {
    const response = await fetch(
      `./getChemicals.php?lab=${encodeURIComponent(lab)}`,
    );
    const data = await response.json();

    if (data.success) {
      chemicals = data.chemicals;

      // Make sure the shelf data is properly populated
      chemicals.forEach((chemical) => {
        // If the shelf data is null or undefined, make it an empty string
        if (chemical.shelf === null || chemical.shelf === undefined) {
          chemical.shelf = "";
        }
      });

      renderChemicals();
    }
  } catch (error) {
    console.error("Error loading chemicals:", error);
  }
}

function renderChemicals() {
  const container = document.getElementById("chemicals-container");
  if (!container) return;

  // Clear existing content
  container.innerHTML = "";

  // Sort chemicals by cabinet, then shelf, then chemical name
  chemicals
    .sort((a, b) => {
      // First compare cabinets
      const cabinetComparison = (a.cabinet || "").localeCompare(
        b.cabinet || "",
      );
      if (cabinetComparison !== 0) return cabinetComparison;

      // Then compare shelves if cabinets are the same
      const aShelf = a.shelf || "";
      const bShelf = b.shelf || "";
      const shelfComparison = aShelf.localeCompare(bShelf);
      if (shelfComparison !== 0) return shelfComparison;

      // Finally compare chemical names if both cabinet and shelf are the same
      return a.chemical_name.localeCompare(b.chemical_name);
    })
    .forEach((chemical) => {
      displayChemical(chemical);
    });
}

// Helper function to round numeric values to 3 decimal places for display
function roundToThreeDecimals(value) {
  if (value === null || value === undefined || isNaN(parseFloat(value))) {
    return "N/A";
  }
  return parseFloat(value).toFixed(3);
}

function displayChemical(chemical) {
  const chemicalContainer = DOMBuilder.createElement(
    "div",
    {
      className:
        "grid grid-cols-1 lg:grid-cols-6 gap-1 lg:gap-4 p-2 lg:p-4 bg-white hover:bg-gray-50 transition-colors border border-gray-200 rounded-md mb-2 w-full",
      "data-barcode": chemical.barcode,
      "data-cas": chemical.cas_number,
      "data-bottle-size": chemical.bottle_size,
    },
    [
      // Mobile view (single column card layout) - Show until lg breakpoint (1024px)
      DOMBuilder.createElement(
        "div",
        {
          className: "block lg:hidden space-y-1",
        },
        [
          // Chemical name with barcode
          DOMBuilder.createElement(
            "div",
            {
              className: "font-medium text-gray-900 flex justify-between",
            },
            [
              DOMBuilder.createElement("span", { className: "truncate mr-2" }, [
                chemical.chemical_name,
              ]),
              DOMBuilder.createElement(
                "span",
                {
                  className:
                    "text-xs bg-gray-100 rounded px-1 py-0.5 font-mono",
                },
                [chemical.barcode],
              ),
            ],
          ),
          // Location & CAS# - Restored to the Cabinet A • Shelf 1 format
          DOMBuilder.createElement(
            "div",
            {
              className: "flex justify-between text-sm",
            },
            [
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                chemical.cabinet || "N/A",
                chemical.shelf ? ` • Shelf ${chemical.shelf}` : "",
              ]),
              DOMBuilder.createElement(
                "span",
                { className: "font-mono text-gray-500" },
                [`CAS: ${chemical.cas_number || "N/A"}`],
              ),
            ],
          ),
          // Size & Quantity - UPDATED to round to 3 decimal places
          DOMBuilder.createElement(
            "div",
            {
              className: "flex justify-between text-sm",
            },
            [
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                `Size: ${roundToThreeDecimals(chemical.bottle_size)} ${
                  chemical.bottle_size_unit || "ml"
                }`,
              ]),
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                `Qty: ${roundToThreeDecimals(chemical.quantity)} ${
                  chemical.quantity_unit || "g"
                }`,
              ]),
            ],
          ),
        ],
      ),

      // Desktop view - Only show at lg breakpoint (1024px) and above
      // Column 1: Chemical Name
      DOMBuilder.createElement(
        "div",
        {
          className:
            "hidden lg:flex lg:col-span-2 items-center font-medium text-gray-900 truncate",
        },
        [chemical.chemical_name],
      ),

      // Column 2: Location info - Updated to show Cabinet and Shelf on separate lines
      DOMBuilder.createElement(
        "div",
        {
          className: "hidden lg:block text-gray-600",
        },
        [
          DOMBuilder.createElement("div", { className: "space-y-1" }, [
            DOMBuilder.createElement("div", {}, [
              DOMBuilder.createElement(
                "span",
                { className: "font-medium text-xs text-gray-500" },
                ["Cabinet: "],
              ),
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                chemical.cabinet || "N/A",
              ]),
            ]),
            DOMBuilder.createElement("div", {}, [
              DOMBuilder.createElement(
                "span",
                { className: "font-medium text-xs text-gray-500" },
                ["Shelf: "],
              ),
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                chemical.shelf || "N/A",
              ]),
            ]),
          ]),
        ],
      ),

      // Column 3: Barcode
      DOMBuilder.createElement(
        "div",
        {
          className: "hidden lg:block font-mono text-gray-600 truncate",
        },
        [chemical.barcode],
      ),

      // Column 4: CAS#
      DOMBuilder.createElement(
        "div",
        {
          className: "hidden lg:block font-mono text-gray-600 truncate",
        },
        [chemical.cas_number || "N/A"],
      ),

      // Column 5: Size & Quantity combined
      DOMBuilder.createElement(
        "div",
        {
          className: "hidden lg:block text-right",
        },
        [
          DOMBuilder.createElement("div", { className: "space-y-1" }, [
            DOMBuilder.createElement("div", {}, [
              DOMBuilder.createElement(
                "span",
                { className: "font-medium text-xs text-gray-500" },
                ["Size: "],
              ),
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                `${roundToThreeDecimals(chemical.bottle_size)} ${
                  chemical.bottle_size_unit || "ml"
                }`,
              ]),
            ]),
            DOMBuilder.createElement("div", {}, [
              DOMBuilder.createElement(
                "span",
                { className: "font-medium text-xs text-gray-500" },
                ["Qty: "],
              ),
              DOMBuilder.createElement("span", { className: "text-gray-600" }, [
                `${roundToThreeDecimals(chemical.quantity)} ${
                  chemical.quantity_unit || "g"
                }`,
              ]),
            ]),
          ]),
        ],
      ),
    ],
  );

  const container = document.getElementById("chemicals-container");
  if (!container.querySelector(".chemicals-header")) {
    const header = DOMBuilder.createElement(
      "div",
      {
        className:
          "chemicals-header hidden lg:grid grid-cols-6 lg:grid-cols-6 gap-1 lg:gap-4 p-2 lg:p-4 bg-gray-100 font-semibold text-gray-700 border border-gray-200 rounded-md mb-2 sticky top-0 w-full",
      },
      [
        DOMBuilder.createElement("div", { className: "col-span-2" }, [
          "Chemical Name",
        ]),
        DOMBuilder.createElement("div", {}, ["Location"]),
        DOMBuilder.createElement("div", {}, ["Barcode"]),
        DOMBuilder.createElement("div", {}, ["CAS#"]),
        DOMBuilder.createElement("div", { className: "text-right" }, [
          "Size & Quantity",
        ]),
      ],
    );
    container.insertBefore(header, container.firstChild);
  }

  container.appendChild(chemicalContainer);
}

// Update the containing element's styles
document.addEventListener("DOMContentLoaded", () => {
  const chemicalsSection = document.getElementById("chemicals-list");
  if (chemicalsSection) {
    chemicalsSection.className = "bg-transparent rounded-lg mt-4 sm:mt-8";
  }

  const chemicalsContainer = document.getElementById("chemicals-container");
  if (chemicalsContainer) {
    chemicalsContainer.className = "space-y-0 shadow-sm overflow-hidden w-full";
  }

  // Add responsive padding to dialog modals
  const dialogs = document.querySelectorAll(
    "#finishDialog, #cancelDialog, #missingDialog",
  );
  dialogs.forEach((dialog) => {
    const dialogContent = dialog.querySelector("div");
    if (dialogContent) {
      dialogContent.classList.add("mx-4");
    }
  });
});

function debounce(func, wait) {
  let timeout;
  return function (...args) {
    clearTimeout(timeout);
    timeout = setTimeout(() => func.apply(this, args), wait);
  };
}

function escapeHtml(unsafe) {
  if (unsafe == null) return "";
  return unsafe
    .toString()
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function showMessage(message, type = "info") {
  const messageEl = document.getElementById("message");
  if (!messageEl) return;

  // Clear any existing classes and timeouts
  messageEl.className = "";
  clearTimeout(messageEl.timeout);

  // Clear existing content
  while (messageEl.firstChild) {
    messageEl.removeChild(messageEl.firstChild);
  }

  // Create and append new message content
  const messageContent = DOMBuilder.createElement("p", {}, [message]);
  messageEl.appendChild(messageContent);

  // Add classes and show message
  messageEl.classList.add(type, "fade-in");
  messageEl.style.display = "block";

  // Set timeout to hide message
  messageEl.timeout = setTimeout(() => {
    messageEl.classList.remove("fade-in");
    messageEl.classList.add("fade-out");

    // Wait for animation to finish before hiding
    setTimeout(() => {
      messageEl.style.display = "none";
      messageEl.classList.remove("fade-out");
    }, 300);
  }, 3000);
}

async function finishReconciliation() {
  const session = new URLSearchParams(window.location.search).get("session");

  try {
    // First check session ownership
    const checkResponse = await fetch(
      `./checkSessionOwnership.php?session=${session}`,
    );
    const checkData = await checkResponse.json();

    if (!checkData.success && !checkData.isAdmin) {
      const permissionModal = createModal({
        title: "Permission Required",
        content: `
                    <div class="space-y-4">
                        <p class="text-gray-600">${checkData.message}</p>
                        <p class="text-gray-600">Started by: ${checkData.startedBy}</p>
                        <p class="text-gray-600">Started on: ${checkData.startTime}</p>
                    </div>
                `,
        buttons: [
          {
            text: "Close",
            class: "bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600",
          },
        ],
      });
      return;
    }

    // Get unscanned items
    const unscannedItems = chemicals.filter(
      (item) => !scannedItems.has(item.barcode),
    );

    if (unscannedItems.length === 0) {
      // All items accounted for
      const completeResponse = await fetch(
        `./completeReconciliation.php?session=${session}`,
        {
          method: "POST",
        },
      );
      const completeData = await completeResponse.json();

      if (completeData.success) {
        showMessage("Reconciliation completed successfully!", "success");
        setTimeout(
          () => (window.location.href = "../landing/landing.php"),
          2000,
        );
      } else {
        showMessage(
          completeData.message || "Error completing reconciliation",
          "error",
        );
      }
      return;
    }

    // Create modal for unscanned items
    const modal = createModal({
      title: "Unscanned Items Found",
      content: `
                <div class="space-y-4">
                    <p class="text-gray-600">There are ${
                      unscannedItems.length
                    } items that were not found during reconciliation:</p>
                    <div class="max-h-60 overflow-y-auto">
                        <ul class="space-y-2">
                            ${unscannedItems
                              .map(
                                (item) => `
                                <li class="flex items-center space-x-2">
                                    <span class="text-gray-700">${item.chemical_name}</span>
                                    <span class="text-gray-500 text-sm">(${item.barcode})</span>
                                </li>
                            `,
                              )
                              .join("")}
                        </ul>
                    </div>
                    <p class="text-gray-600 mt-4">Please choose how to handle these items:</p>
                </div>
            `,
      buttons: [
        {
          text: "Mark as Missing",
          class:
            "bg-yellow-500 text-white px-4 py-2 rounded hover:bg-yellow-600 cursor-pointer",
          onClick: () =>
            processReconciliationChoice(unscannedItems, "mark_missing"),
        },
        {
          text: "Delete from Inventory",
          class:
            "bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 cursor-pointer",
          onClick: () => processReconciliationChoice(unscannedItems, "delete"),
        },
        {
          text: "Cancel",
          class:
            "bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 cursor-pointer",
        },
      ],
    });
  } catch (error) {
    console.error("Error:", error);
    showMessage("Error processing reconciliation", "error");
  }
}

function createModal({ title, content, buttons }) {
  // REPLACED innerHTML with DOMBuilder
  const modal = DOMBuilder.createElement("div", {
    className:
      "fixed inset-0 bg-gray-600/75 dark:bg-gray-900/90 backdrop-blur-sm flex items-center justify-center z-50 transition-opacity duration-300 p-4",
  });

  const modalContainer = DOMBuilder.createElement("div", {
    className:
      "bg-white dark:bg-gray-800 rounded-2xl shadow-xl w-full max-w-md mx-auto transform transition-all duration-300",
  });

  // Modal header
  const modalHeader = DOMBuilder.createElement(
    "div",
    {
      className: "px-6 py-4 border-b border-gray-200 dark:border-gray-700",
    },
    [
      DOMBuilder.createElement(
        "h3",
        {
          className: "text-lg font-medium text-gray-900 dark:text-white",
        },
        [title],
      ),
    ],
  );

  // Modal body - content could be a string or DOM element
  const modalBody = DOMBuilder.createElement("div", {
    className: "px-6 py-4 text-gray-700 dark:text-gray-300",
  });

  if (typeof content === "string") {
    // Parse content HTML safely
    const tempDiv = document.createElement("div");
    tempDiv.innerHTML = content; // We're only using innerHTML here as a parser for our own trusted content

    // Extract nodes and add them properly
    while (tempDiv.firstChild) {
      modalBody.appendChild(tempDiv.firstChild);
    }
  } else if (content instanceof Node) {
    modalBody.appendChild(content);
  }

  // Modal footer with buttons
  const modalFooter = DOMBuilder.createElement("div", {
    className:
      "px-6 py-4 bg-gray-50 dark:bg-gray-700/50 flex justify-end space-x-3 rounded-b-2xl",
  });

  // Add buttons
  buttons.forEach((button) => {
    const buttonEl = DOMBuilder.createElement(
      "button",
      {
        className: button.class,
      },
      [button.text],
    );

    if (button.onClick) {
      buttonEl.addEventListener("click", button.onClick);
    }

    modalFooter.appendChild(buttonEl);
  });

  // Assemble the modal
  modalContainer.appendChild(modalHeader);
  modalContainer.appendChild(modalBody);
  modalContainer.appendChild(modalFooter);
  modal.appendChild(modalContainer);

  // Add click handler to close on backdrop click
  modal.addEventListener("click", (e) => {
    if (e.target === modal) {
      modal.remove();
    }
  });

  document.body.appendChild(modal);
  return modal;
}

async function processReconciliationChoice(items, action) {
  const session = new URLSearchParams(window.location.search).get("session");
  if (!session) {
    showMessage("No active session found", "error");
    return;
  }

  try {
    const response = await fetch(
      `./finishReconciliation.php?session=${session}`,
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          items: items.map((item) => ({
            barcode: item.barcode,
            quantity: parseInt(item.quantity) || 1,
            chemical_name: item.chemical_name,
            cas: item.cas,
            reconciliation_id: item.reconciliation_id,
          })),
          action: action,
        }),
      },
    );

    const data = await response.json();
    if (data.success) {
      // Show success message and offer report download
      const downloadReport = confirm(
        "Reconciliation completed successfully. Would you like to download the report?",
      );

      if (downloadReport) {
        window.open(data.reportUrl, "_blank");
      }

      showMessage(
        data.message || "Reconciliation completed successfully",
        "success",
      );
      setTimeout(() => {
        window.location.href = "../landing/landing.php";
      }, 2000);
    } else {
      showMessage(data.message || "Error completing reconciliation", "error");
    }
  } catch (error) {
    console.error("Error:", error);
    showMessage("Error completing reconciliation", "error");
  }
}

async function cancelReconciliation() {
  const session = new URLSearchParams(window.location.search).get("session");
  try {
    const response = await fetch(
      `./cancelReconciliation.php?session=${session}`,
    );
    const data = await response.json();

    if (data.success) {
      showMessage(data.message, "success");
      setTimeout(() => {
        window.location.href = "../landing/landing.php";
      }, 2000);
    } else {
      showMessage(data.message || "Failed to cancel reconciliation", "error");
    }
  } catch (error) {
    console.error("Error:", error);
    showMessage("Error cancelling reconciliation", "error");
  }
}

function showScanFeedback(success, message) {
  const feedbackDiv = document.getElementById("scanFeedback");
  const icon = feedbackDiv.querySelector("svg");
  const text = feedbackDiv.querySelector("p");

  // Update classes and styles
  feedbackDiv.className = `max-w-xl mx-auto mt-4 ${
    success ? "bg-green-50" : "bg-red-50"
  } rounded-lg p-3 sm:p-4 flex items-center`;

  icon.setAttribute(
    "class",
    `h-5 w-5 ${success ? "text-green-500" : "text-red-500"}`,
  );

  text.className = `ml-3 text-sm font-medium ${
    success ? "text-green-800" : "text-red-800"
  }`;

  // Set correct SVG paths - REPLACED innerHTML
  DOMBuilder.clearElement(icon);

  if (success) {
    const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
    path.setAttribute("fill-rule", "evenodd");
    path.setAttribute(
      "d",
      "M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm3.707-9.293a1 1 0 0 0-1.414-1.414L9 10.586 7.707 9.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4z",
    );
    path.setAttribute("clip-rule", "evenodd");
    icon.appendChild(path);
  } else {
    const path = document.createElementNS("http://www.w3.org/2000/svg", "path");
    path.setAttribute("fill-rule", "evenodd");
    path.setAttribute(
      "d",
      "M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM8.707 7.293a1 1 0 0 0-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 1 0 1.414 1.414L10 11.414l1.293 1.293a1 1 0 0 0 1.414-1.414L11.414 10l1.293-1.293a1 1 0 0 0-1.414-1.414L10 8.586 8.707 7.293z",
    );
    path.setAttribute("clip-rule", "evenodd");
    icon.appendChild(path);
  }

  text.textContent = message;
  feedbackDiv.classList.remove("hidden");

  // Hide after 3 seconds
  setTimeout(() => {
    feedbackDiv.classList.add("hidden");
  }, 3000);
}

function showScanStatus(success, message) {
  const statusDiv = document.getElementById("scanStatus");
  const icon = statusDiv.querySelector("svg");
  const text = statusDiv.querySelector("p");

  // Update classes based on status
  statusDiv.className = `max-w-xl mx-auto mt-4 ${
    success ? "bg-green-50" : "bg-red-50"
  } rounded-lg p-4 flex items-center`;

  icon.className = `h-5 w-5 ${success ? "text-green-400" : "text-red-400"}`;

  text.className = `ml-3 text-sm font-medium ${
    success ? "text-green-800" : "text-red-800"
  }`;

  // Set correct SVG paths
  if (success) {
    icon.innerHTML = `
      <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm3.707-9.293a1 1 0 0 0-1.414-1.414L9 10.586 7.707 9.293a1 1 0 0 0-1.414 1.414l2 2a1 1 0 0 0 1.414 0l4-4z" clip-rule="evenodd"/>
    `;
  } else {
    icon.innerHTML = `
      <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16zM8.707 7.293a1 1 0 0 0-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 1 0 1.414 1.414L10 11.414l1.293 1.293a1 1 0 0 0 1.414-1.414L11.414 10l1.293-1.293a1 1 0 0 0-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
    `;
  }

  text.textContent = message;
  statusDiv.classList.remove("hidden");

  // Hide after 3 seconds
  setTimeout(() => {
    statusDiv.classList.add("hidden");
  }, 3000);
}

function showMissingDialog(chemical) {
  const dialog = document.getElementById("missingDialog");
  const detailsDiv = dialog.querySelector(".chemical-details");

  // REPLACED innerHTML with DOMBuilder
  DOMBuilder.clearElement(detailsDiv);

  const elements = [
    DOMBuilder.createElement("p", { className: "mb-2" }, [
      DOMBuilder.createElement("span", { className: "font-medium" }, [
        "Chemical: ",
      ]),
      chemical.chemical_name,
    ]),
    DOMBuilder.createElement("p", { className: "mb-2" }, [
      DOMBuilder.createElement("span", { className: "font-medium" }, [
        "Barcode: ",
      ]),
      chemical.barcode,
    ]),
    DOMBuilder.createElement("p", {}, [
      DOMBuilder.createElement("span", { className: "font-medium" }, [
        "Current Location: ",
      ]),
      chemical.room,
    ]),
  ];

  elements.forEach((el) => detailsDiv.appendChild(el));

  dialog.classList.remove("hidden");
  document.getElementById("missingQuantity").value = "1";
  document.getElementById("missingQuantity").focus();
}

// Get dialog elements
const finishDialog = document.getElementById("finishDialog");
const cancelDialog = document.getElementById("cancelDialog");

// Finish reconciliation flow
document
  .getElementById("finishReconciliation")
  ?.addEventListener("click", function () {
    finishDialog.classList.remove("hidden");
  });

document
  .getElementById("cancelFinishDialog")
  ?.addEventListener("click", function () {
    finishDialog.classList.add("hidden");
  });

// Cancel reconciliation flow
document
  .getElementById("cancelReconciliation")
  ?.addEventListener("click", function () {
    cancelDialog.classList.remove("hidden");
  });

document
  .getElementById("cancelCancelDialog")
  ?.addEventListener("click", function () {
    cancelDialog.classList.add("hidden");
  });

document
  .getElementById("confirmCancel")
  ?.addEventListener("click", async function () {
    const sessionId = new URLSearchParams(window.location.search).get(
      "session",
    );
    try {
      const response = await fetch(
        `cancelReconciliation.php?session=${sessionId}`,
      );
      const result = await response.json();
      if (result.success) {
        window.location.href = "reconcile.php";
      } else {
        showError(result.message);
      }
    } catch (error) {
      showError("Error canceling reconciliation");
    }
  });

// Close dialogs when clicking outside
window.addEventListener("click", function (event) {
  if (event.target === finishDialog) {
    finishDialog.classList.add("hidden");
  }
  if (event.target === cancelDialog) {
    cancelDialog.classList.add("hidden");
  }
});

// Replace alert-based confirmation with modal dialogs
document
  .getElementById("finishReconciliation")
  ?.addEventListener("click", function (e) {
    e.preventDefault();
    document.getElementById("finishDialog").classList.remove("hidden");
  });

document
  .getElementById("cancelFinishDialog")
  ?.addEventListener("click", function () {
    document.getElementById("finishDialog").classList.add("hidden");
  });

document
  .getElementById("cancelReconciliation")
  ?.addEventListener("click", function (e) {
    e.preventDefault();
    document.getElementById("cancelDialog").classList.remove("hidden");
  });

document
  .getElementById("cancelCancelDialog")
  ?.addEventListener("click", function () {
    document.getElementById("cancelDialog").classList.add("hidden");
  });

document
  .getElementById("confirmCancel")
  ?.addEventListener("click", async function () {
    try {
      const response = await fetch(
        "cancelReconciliation.php" + window.location.search,
      );
      const result = await response.json();
      if (result.success) {
        window.location.href = "reconcile.php";
      } else {
        showError(result.message || "Error canceling reconciliation");
      }
    } catch (error) {
      showError("Error canceling reconciliation");
    }
  });

// Close modals when clicking outside
window.addEventListener("click", function (event) {
  const finishDialog = document.getElementById("finishDialog");
  const cancelDialog = document.getElementById("cancelDialog");
  if (event.target === finishDialog) {
    finishDialog.classList.add("hidden");
  }
  if (event.target === cancelDialog) {
    cancelDialog.classList.add("hidden");
  }
});

// Add cursor-pointer to all interactive elements
document
  .querySelectorAll(
    'button, a, .hover\\:bg-gray-50, input[type="radio"], select',
  )
  .forEach((element) => element.classList.add("cursor-pointer"));

// Remove all existing finish/cancel handlers and replace with these unified versions
function initializeDialogs() {
  // Finish Dialog
  const finishDialog = document.getElementById("finishDialog");
  const finishBtn = document.getElementById("finishReconciliation");
  const cancelFinishBtn = document.getElementById("cancelFinishDialog");
  const confirmFinishBtn = document.getElementById("confirmFinish");

  if (finishBtn) {
    finishBtn.addEventListener("click", () => {
      finishDialog?.classList.remove("hidden");
    });
  }

  if (cancelFinishBtn) {
    cancelFinishBtn.addEventListener("click", () => {
      finishDialog?.classList.add("hidden");
    });
  }

  if (confirmFinishBtn) {
    confirmFinishBtn.addEventListener("click", handleFinishReconciliation);
  }

  // Cancel Dialog
  const cancelDialog = document.getElementById("cancelDialog");
  const cancelBtn = document.getElementById("cancelReconciliation");
  const cancelCancelBtn = document.getElementById("cancelCancelDialog");
  const confirmCancelBtn = document.getElementById("confirmCancel");

  if (cancelBtn) {
    cancelBtn.addEventListener("click", () => {
      cancelDialog?.classList.remove("hidden");
    });
  }

  if (cancelCancelBtn) {
    cancelCancelBtn.addEventListener("click", () => {
      cancelDialog?.classList.add("hidden");
    });
  }

  if (confirmCancelBtn) {
    confirmCancelBtn.addEventListener("click", handleCancelReconciliation);
  }
}

// Add these error handling functions
function showError(message) {
  showMessage(message, "error");
}

function showSuccess(message) {
  showMessage(message, "success");
}

async function handleFinishReconciliation() {
  try {
    const sessionId = new URLSearchParams(window.location.search).get(
      "session",
    );
    if (!sessionId) {
      throw new Error("No session ID found");
    }

    const unscannedItems = chemicals.filter(
      (item) => !scannedItems.has(item.barcode),
    );

    const response = await fetch(
      `./finishReconciliation.php?session=${sessionId}`,
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          session: sessionId, // Include session ID in the body as well
          items: unscannedItems.map((item) => ({
            barcode: item.barcode,
            quantity: parseFloat(item.quantity) || 1,
            chemical_name: item.chemical_name,
            cas_number: item.cas_number,
          })),
          action: await confirmAction(),
        }),
      },
    );

    const result = await response.json();
    if (result.success) {
      showSuccess("Reconciliation completed successfully");
      document.getElementById("finishDialog")?.classList.add("hidden");
      setTimeout(() => (window.location.href = "../landing/landing.php"), 2000);
    } else {
      throw new Error(result.message || "Failed to complete reconciliation");
    }
  } catch (error) {
    console.error("Error:", error);
    showError(error.message || "Error completing reconciliation");
  }
}

async function handleCancelReconciliation() {
  try {
    const sessionId = new URLSearchParams(window.location.search).get(
      "session",
    );
    if (!sessionId) {
      throw new Error("No session ID found");
    }

    const response = await fetch(
      `cancelReconciliation.php?session=${sessionId}`,
    );
    const result = await response.json();

    if (result.success) {
      showSuccess("Reconciliation cancelled successfully");
      setTimeout(() => (window.location.href = "reconcile.php"), 1500);
    } else {
      throw new Error(result.message || "Failed to cancel reconciliation");
    }
  } catch (error) {
    console.error("Error:", error);
    showError(error.message || "Error cancelling reconciliation");
  }
}

async function confirmAction() {
  return new Promise((resolve) => {
    // REPLACED innerHTML with DOMBuilder to create modal content
    const modalContent = DOMBuilder.createElement(
      "div",
      {
        className: "space-y-6 px-2",
      },
      [
        DOMBuilder.createElement(
          "p",
          {
            className: "text-gray-700 dark:text-gray-300 text-lg",
          },
          ["Please choose how to handle unscanned items:"],
        ),

        DOMBuilder.createElement(
          "div",
          {
            className: "space-y-4",
          },
          [
            // Missing option
            DOMBuilder.createElement(
              "div",
              {
                className:
                  "p-6 border rounded-xl bg-yellow-50 dark:bg-yellow-900/30 border-yellow-200 dark:border-yellow-700 shadow-sm hover:shadow-md transition-shadow",
              },
              [
                DOMBuilder.createElement(
                  "h4",
                  {
                    className:
                      "font-medium text-yellow-800 dark:text-yellow-200 mb-2",
                  },
                  ["Mark as Missing"],
                ),
                DOMBuilder.createElement(
                  "p",
                  {
                    className: "text-sm text-yellow-700 dark:text-yellow-300",
                  },
                  [
                    "Items will be tracked as missing in the system. This allows for future tracking and inventory reconciliation.",
                  ],
                ),
              ],
            ),

            // Delete option
            DOMBuilder.createElement(
              "div",
              {
                className:
                  "p-6 border rounded-xl bg-red-50 dark:bg-red-900/30 border-red-200 dark:border-red-700 shadow-sm hover:shadow-md transition-shadow",
              },
              [
                DOMBuilder.createElement(
                  "h4",
                  {
                    className:
                      "font-medium text-red-800 dark:text-red-200 mb-2",
                  },
                  ["Delete from Inventory"],
                ),
                DOMBuilder.createElement(
                  "p",
                  {
                    className: "text-sm text-red-700 dark:text-red-300",
                  },
                  [
                    "Items will be permanently removed from the inventory. This action cannot be undone.",
                  ],
                ),
              ],
            ),
          ],
        ),
      ],
    );

    const modal = createModal({
      title: "Handle Unscanned Items",
      content: modalContent,
      buttons: [
        {
          text: "Mark as Missing",
          class: `
            bg-yellow-500 dark:bg-yellow-600 text-white px-6 py-3 rounded-lg
            hover:bg-yellow-600 dark:hover:bg-yellow-700 
            focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800
            transition-all duration-200 font-medium cursor-pointer
          `,
          onClick: () => resolve("mark_missing"),
        },
        {
          text: "Delete Items",
          class: `
            bg-red-500 dark:bg-red-600 text-white px-6 py-3 rounded-lg
            hover:bg-red-600 dark:hover:bg-red-700
            focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800
            transition-all duration-200 font-medium cursor-pointer
          `,
          onClick: () => resolve("delete"),
        },
        {
          text: "Cancel",
          class: `
            bg-gray-500 dark:bg-gray-600 text-white px-6 py-3 rounded-lg
            hover:bg-gray-600 dark:hover:bg-gray-700
            focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800
            transition-all duration-200 font-medium cursor-pointer
          `,
          onClick: () => resolve(null),
        },
      ],
    });

    // Add dark mode support to the modal backdrop
    modal.className = `
      fixed inset-0 bg-gray-600/75 dark:bg-gray-900/90 
      backdrop-blur-sm flex items-center justify-center z-50
      transition-opacity duration-300
    `;

    // Style the modal container
    const modalContainer = modal.querySelector(".bg-white");
    if (modalContainer) {
      modalContainer.className = `
        bg-white dark:bg-gray-800 rounded-xl shadow-xl 
        max-w-xl w-full mx-4 transform transition-all duration-300
        border border-gray-200 dark:border-gray-700
      `;
    }
  });
}
