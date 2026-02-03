import { DOMBuilder } from "../utils/domUtils.js"; // Correct import path

function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

function escapeHtml(unsafe) {
  if (unsafe == null) return "";
  return unsafe
    .toString()
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;") // Fixed: removed extra spaces in regex
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

async function fetchLocationSuggestions(field, value) {
  try {
    const params = new URLSearchParams({
      field: field,
      value: value?.trim() ?? "",
    });

    const response = await fetch(`../api/getLocationSuggestions.php?${params}`);
    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    return await response.json();
  } catch (error) {
    console.error("Error fetching location suggestions:", error);
    return [];
  }
}

async function updateLocationSuggestions(field, value) {
  try {
    const suggestions = await fetchLocationSuggestions(field, value);
    const datalist = document.getElementById(`${field}-suggestions`);
    if (!datalist) return;

    DOMBuilder.clearElement(datalist);

    suggestions.forEach((suggestion) => {
      const option = DOMBuilder.createElement("option", {
        value: suggestion,
      });

      // Add click handler for immediate filtering
      option.addEventListener("click", () => {
        const input = document.getElementById(field);
        if (input) {
          input.value = suggestion;
          performSearch(); // Immediate search when selecting
        }
      });

      datalist.appendChild(option);
    });

    // Show suggestions in a dropdown
    const dropdown = document.getElementById(`${field}-autocomplete`);
    if (dropdown) {
      DOMBuilder.clearElement(dropdown);

      if (suggestions.length > 0) {
        suggestions.forEach((suggestion) => {
          const div = DOMBuilder.createElement(
            "div",
            {
              className: "px-4 py-2 hover:bg-gray-100 cursor-pointer",
            },
            [suggestion],
          );

          div.addEventListener("click", () => {
            const input = document.getElementById(field);
            if (input) {
              input.value = suggestion;
              dropdown.classList.add("hidden");
              performSearch(); // Immediate search when selecting
            }
          });

          dropdown.appendChild(div);
        });
        dropdown.classList.remove("hidden");
      } else {
        dropdown.classList.add("hidden");
      }
    }
  } catch (error) {
    console.error(`Error updating ${field} suggestions:`, error);
  }
}

async function performSearch() {
  const searchInputs = {
    query: document.getElementById("chemical_name")?.value || "",
    cas_number: document.getElementById("cas_number")?.value || "",
    barcode: document.getElementById("barcode")?.value || "",
    room: document.getElementById("room")?.value || "",
    cabinet: document.getElementById("cabinet")?.value || "",
    shelf: document.getElementById("shelf")?.value || "",
  };

  try {
    const params = new URLSearchParams();

    // Modified: Add all search parameters independently instead of using if/else
    if (searchInputs.query.trim()) {
      params.append("chemical_name", searchInputs.query.trim());
    }

    if (searchInputs.cas_number.trim()) {
      params.append("cas_number", searchInputs.cas_number.trim());
    }

    if (searchInputs.barcode.trim()) {
      params.append("barcode", searchInputs.barcode.trim());
    }

    // Add location filters (unchanged)
    if (searchInputs.room.trim())
      params.append("room", searchInputs.room.trim());
    if (searchInputs.cabinet.trim())
      params.append("cabinet", searchInputs.cabinet.trim());
    if (searchInputs.shelf.trim())
      params.append("shelf", searchInputs.shelf.trim());

    const response = await fetch(`./fetchChemicals.php?${params}`);
    if (!response.ok) throw new Error("Network response was not ok");

    const data = await response.json();

    // Call updateResults with the data (if it's an array) or an empty array
    updateResults(Array.isArray(data) ? data : []);

    // Update chemical suggestions if searching by chemical name
    if (searchInputs.query) {
      const suggResponse = await fetch(
        `../api/searchChemicals.php?term=${encodeURIComponent(
          searchInputs.query,
        )}`,
      );
      if (suggResponse.ok) {
        const suggestions = await suggResponse.json();
        updateChemicalSuggestions(suggestions);
      }
    }
  } catch (error) {
    console.error("Search error:", error);
  }
}

function updateChemicalSuggestions(suggestions) {
  const datalist = document.getElementById("chemical-suggestions");
  if (!datalist) return;

  DOMBuilder.clearElement(datalist);

  const debouncedSearch = debounce(() => performSearch(), 300); // 300ms debounce

  suggestions.forEach((suggestion) => {
    const option = DOMBuilder.createElement("option", {
      value: suggestion.chemical_name,
    });

    // Add click event listener with debounce
    option.addEventListener("click", () => {
      const input = document.getElementById("chemical_name");
      if (input) {
        input.value = suggestion.chemical_name;
        debouncedSearch(); // Use debounced search instead of immediate search
      }
    });

    datalist.appendChild(option);
  });
}

function updateResults(data) {
  // Check the current view mode (grid or table)
  const gridView = document.getElementById("gridView");
  const tableView = document.getElementById("tableView");

  // Update grid view
  if (gridView) {
    updateGridView(gridView, data);
  }

  // Update table view
  if (tableView) {
    updateTableView(tableView, data);
  }
}

function updateGridView(container, data) {
  // Clear existing content
  DOMBuilder.clearElement(container);

  if (data.length === 0) {
    // Show empty state for grid view
    container.appendChild(
      DOMBuilder.createElement(
        "div",
        {
          className:
            "col-span-full p-8 text-center bg-white dark:bg-gray-800 rounded-lg shadow",
        },
        [
          DOMBuilder.createElement(
            "p",
            { className: "text-gray-500 dark:text-gray-400" },
            ["No chemicals found matching your search criteria."],
          ),
        ],
      ),
    );
    return;
  }

  // Add new cards
  data.forEach((item) => {
    // Format the quantity for display
    const formattedQuantity = formatQuantity(
      item.quantity,
      item.quantity_unit || "g",
    );

    const card = DOMBuilder.createElement(
      "div",
      {
        className:
          "bg-white dark:bg-gray-800 rounded-lg shadow-lg p-6 hover:shadow-xl transition-shadow",
        dataset: {
          chemical: item.chemical_name,
          barcode: item.barcode,
          room: item.room,
          quantity: formattedQuantity,
        },
      },
      [createCardContent(item)],
    );

    container.appendChild(card);

    // Display hazards from cache immediately after card is added to DOM
    const hazardContainerId = `hazards-${item.id}`;
    displayHazardsFromCache(item.id, hazardContainerId);
  });
}

function updateTableView(container, data) {
  // Find the table body in the container
  const tbody = container.querySelector("tbody");
  if (!tbody) {
    return;
  }

  // Clear existing rows
  DOMBuilder.clearElement(tbody);

  if (data.length === 0) {
    // Show empty state for table view
    const emptyRow = DOMBuilder.createElement("tr", {}, [
      DOMBuilder.createElement(
        "td",
        {
          colSpan: "7",
          className: "px-6 py-4 text-center text-gray-500 dark:text-gray-400",
        },
        ["No chemicals found matching your search criteria."],
      ),
    ]);
    tbody.appendChild(emptyRow);
    return;
  }

  // Add new rows
  data.forEach((item) => {
    const row = DOMBuilder.createElement(
      "tr",
      {
        className: "hover:bg-gray-50 dark:hover:bg-gray-700",
      },
      [
        // Chemical name cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white",
          },
          [escapeHtml(item.chemical_name)],
        ),

        // CAS number cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400",
          },
          [escapeHtml(item.cas_number)],
        ),

        // Barcode cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400",
          },
          [escapeHtml(item.barcode)],
        ),

        // Quantity cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400",
          },
          [escapeHtml(`${item.quantity} ${item.quantity_unit || "g"}`)],
        ),

        // Room cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400",
          },
          [escapeHtml(item.room)],
        ),

        // Cabinet cell
        DOMBuilder.createElement(
          "td",
          {
            className:
              "px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400",
          },
          [escapeHtml(item.cabinet)],
        ),

        // Actions cell
        DOMBuilder.createElement(
          "td",
          {
            className: "px-6 py-4 whitespace-nowrap text-sm font-medium",
          },
          [
            DOMBuilder.createElement(
              "form",
              {
                method: "get",
                action: "../listChemicals/chemical.php",
                className: "inline",
              },
              [
                DOMBuilder.createElement("input", {
                  type: "hidden",
                  name: "id",
                  value: item.id,
                }),
                DOMBuilder.createElement(
                  "button",
                  {
                    type: "submit",
                    className:
                      "bg-blue-500 hover:bg-blue-600 text-white px-3 py-1.5 rounded-md cursor-pointer transition-colors duration-200 flex items-center justify-center",
                  },
                  ["View Details"],
                ),
              ],
            ),
          ],
        ),
      ],
    );

    tbody.appendChild(row);

    // After row is added to DOM, display hazards from cache immediately
    const hazardContainerId = `table-hazards-${item.id}`;
    displayHazardsFromCache(item.id, hazardContainerId);
  });
}

function createCardContent(item) {
  // Get formatted quantity
  const formattedQuantity = formatQuantity(
    item.quantity,
    item.quantity_unit || "g",
  );

  // Create hazard container ID
  const hazardContainerId = `hazards-${item.id}`;

  return DOMBuilder.createElement("div", { className: "space-y-4" }, [
    // Header section with chemical name and hazard icons
    DOMBuilder.createElement("div", { className: "flex justify-between" }, [
      DOMBuilder.createElement("div", {}, [
        DOMBuilder.createElement(
          "h3",
          {
            className: "text-lg font-semibold text-gray-900 dark:text-white",
          },
          [escapeHtml(item.chemical_name)],
        ),
        DOMBuilder.createElement(
          "p",
          {
            className: "text-sm text-gray-500 dark:text-gray-400",
          },
          [`CAS: ${escapeHtml(item.cas_number)}`],
        ),
      ]),

      // Hazard icons container - will be populated immediately from cache
      DOMBuilder.createElement(
        "div",
        {
          className: "flex flex-wrap gap-1",
          id: hazardContainerId,
        },
        [],
      ),
    ]),

    // Details grid
    createDetailsGrid(item, formattedQuantity),

    // Action button - directly create the button here
    DOMBuilder.createElement("div", { className: "flex justify-end pt-4" }, [
      DOMBuilder.createElement(
        "form",
        {
          method: "get",
          action: "../listChemicals/chemical.php",
          className: "w-full",
        },
        [
          DOMBuilder.createElement("input", {
            type: "hidden",
            name: "id",
            value: item.id,
          }),
          DOMBuilder.createElement(
            "button",
            {
              type: "submit",
              className:
                "w-full bg-blue-500 text-white px-4 py-2 rounded-md cursor-pointer hover:bg-blue-600 transition-colors",
            },
            ["View Details"],
          ),
        ],
      ),
    ]),
  ]);
}

function createDetailsGrid(item, formattedQuantity) {
  return DOMBuilder.createElement(
    "div",
    { className: "grid grid-cols-2 gap-4 text-sm" },
    [
      // Left column
      DOMBuilder.createElement("div", {}, [
        createDetailRow("Barcode", item.barcode),
        createDetailRow("Room", item.room),
      ]),
      // Right column
      DOMBuilder.createElement("div", {}, [
        createDetailRow("Quantity", formattedQuantity),
        createDetailRow("Cabinet", item.cabinet),
      ]),
    ],
  );
}

// Add a function to format quantities to 4 decimal places
function formatQuantity(value, unit = "g") {
  if (value === null || value === undefined || value === "") return "N/A";

  // Convert to number and round to 4 decimal places
  const num = parseFloat(value);
  if (isNaN(num)) return "N/A";

  // Format to exactly 4 decimal places, then remove trailing zeros
  const rounded = num.toFixed(4).replace(/\.?0+$/, "") || "0";

  // Add decimal point if it's a whole number to indicate it's a decimal
  const formattedValue = rounded.includes(".") ? rounded : rounded + ".0";

  return `${formattedValue} ${unit}`;
}

function createDetailRow(label, value) {
  // Special handling for quantity to ensure consistent formatting
  if (
    label.toLowerCase() === "quantity" &&
    typeof value === "string" &&
    value.includes(" ")
  ) {
    const [numPart, unitPart] = value.split(" ");
    value = formatQuantity(numPart, unitPart);
  }

  return DOMBuilder.createElement(
    "p",
    {
      className: "text-gray-600 dark:text-gray-300",
    },
    [`${label}: ${escapeHtml(value)}`],
  );
}

// Global cache for WHMIS hazards
let hazardsCache = {};

// Function to preload all hazard data
async function preloadHazardData() {
  try {
    const response = await fetch("../api/getAllChemicalHazards.php");
    const data = await response.json();

    if (data.success && data.hazardsByChemical) {
      hazardsCache = data.hazardsByChemical;
      console.log("Hazards preloaded successfully");
    } else {
      console.error("Failed to preload hazards:", data.message);
    }
  } catch (error) {
    console.error("Error preloading hazards:", error);
  }
}

// Initialize the page with hazard data
document.addEventListener("DOMContentLoaded", function () {
  // Preload hazards when page loads
  preloadHazardData();

  // ...existing initialization code...
});

// Function to display hazards from cache
function displayHazardsFromCache(chemicalId, containerId) {
  const container = document.getElementById(containerId);
  if (!container) return;

  // Clear any existing content
  DOMBuilder.clearElement(container);

  // If we have cached hazards for this chemical, display them
  if (hazardsCache[chemicalId] && hazardsCache[chemicalId].length > 0) {
    hazardsCache[chemicalId].forEach((hazard) => {
      if (hazard.hazard_symbol_path) {
        // Image hazard icon
        const img = DOMBuilder.createElement("img", {
          src: hazard.hazard_symbol_path,
          alt: hazard.hazard_name,
          title: hazard.hazard_name,
          className: "h-6 w-6 object-contain",
        });
        container.appendChild(img);
      } else {
        // Text badge for hazard
        const span = DOMBuilder.createElement(
          "span",
          {
            className:
              "inline-flex items-center justify-center h-6 w-auto px-2 rounded-md bg-yellow-100 dark:bg-yellow-800 text-yellow-800 dark:text-yellow-200 text-xs font-bold whitespace-nowrap",
            title: hazard.hazard_name,
          },
          [hazard.hazard_code],
        );
        container.appendChild(span);
      }
    });
  }
}

// Add this function to fetch chemical suggestions
async function fetchChemicalSuggestions(term) {
  if (!term || term.trim().length < 2) return []; // Only search if at least 2 characters

  try {
    const response = await fetch(
      `../api/searchChemicals.php?term=${encodeURIComponent(term.trim())}`,
    );
    if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
    return await response.json();
  } catch (error) {
    console.error("Error fetching chemical suggestions:", error);
    return [];
  }
}

// Update this function to be called directly on input and use the correct import
async function updateChemicalNameSuggestions(term) {
  try {
    const suggestions = await fetchChemicalSuggestions(term);
    const datalist = document.getElementById("chemical-suggestions");
    if (!datalist) return;

    // Clear existing options
    DOMBuilder.clearElement(datalist);

    // Add new options
    suggestions.forEach((suggestion) => {
      const option = DOMBuilder.createElement("option", {
        value: suggestion.chemical_name,
      });
      datalist.appendChild(option);
    });
  } catch (error) {
    console.error("Error updating chemical suggestions:", error);
  }
}

// Initialize search fields with debounced search
const searchFields = [
  "chemical_name",
  "cas_number",
  "barcode",
  "room",
  "cabinet",
  "shelf",
];
searchFields.forEach((fieldId) => {
  const input = document.getElementById(fieldId);
  if (input) {
    input.addEventListener("input", debounce(performSearch, 25));

    // Add specific handler for chemical name with faster response
    if (fieldId === "chemical_name") {
      input.addEventListener(
        "input",
        debounce(function (e) {
          updateChemicalNameSuggestions(e.target.value);
        }, 100),
      ); // Faster debounce for suggestions
    }
  }
});

// Setup location field dependencies
const roomInput = document.getElementById("room");
const cabinetInput = document.getElementById("cabinet");
const shelfInput = document.getElementById("shelf");

if (roomInput) {
  roomInput.addEventListener(
    "input",
    debounce(async (e) => {
      await updateLocationSuggestions("room", e.target.value);
      performSearch();
    }, 100),
  ); // Quick response for typing

  roomInput.addEventListener("change", () => {
    if (cabinetInput) cabinetInput.value = "";
    if (shelfInput) shelfInput.value = "";
    updateLocationSuggestions("cabinet", "");
    performSearch();
  });
}

if (cabinetInput) {
  cabinetInput.addEventListener(
    "input",
    debounce(async (e) => {
      await updateLocationSuggestions("cabinet", e.target.value);
      performSearch();
    }, 100),
  );

  cabinetInput.addEventListener("change", () => {
    if (shelfInput) shelfInput.value = "";
    updateLocationSuggestions("shelf", "");
    performSearch();
  });
}

if (shelfInput) {
  shelfInput.addEventListener(
    "input",
    debounce(async (e) => {
      await updateLocationSuggestions("shelf", e.target.value);
      performSearch();
    }, 100),
  );
}

// Add click outside listener to hide dropdowns
document.addEventListener("click", (e) => {
  const dropdowns = document.querySelectorAll("[id$='-autocomplete']");
  dropdowns.forEach((dropdown) => {
    if (!dropdown.contains(e.target)) {
      dropdown.classList.add("hidden");
    }
  });
});

// Remove the DOMContentLoaded event with console logs
document.addEventListener("DOMContentLoaded", function () {
  // ...existing initialization code if any...
});

// updateLocationSuggestions("room", "");
