import { DOMBuilder } from "../utils/domUtils.js";

export function initSortHeaders() {
  // Find all sortable headers
  const sortHeaders = document.querySelectorAll(".sort-header");

  if (!sortHeaders || sortHeaders.length === 0) {
    console.warn("No sortable headers found on this page");
    return;
  }

  sortHeaders.forEach((header) => {
    // Get the sort key from the data attribute
    const key = header.dataset.sort;
    if (!key) return;

    // Make header clickable and add arrow space
    header.classList.add("cursor-pointer", "select-none");

    // Store original text content before modifying
    const originalText = header.textContent;

    // Clear existing content
    while (header.firstChild) {
      header.removeChild(header.firstChild);
    }

    // Create header container with flex layout
    const headerContainer = DOMBuilder.createElement(
      "div",
      { className: "flex items-center justify-between" },
      [
        // Original header text
        DOMBuilder.createElement("span", {}, [originalText]),
        // Arrow indicator (empty at first)
        DOMBuilder.createElement("span", { className: "sort-arrow ml-1" }, []),
      ],
    );

    // Add the container to the header
    header.appendChild(headerContainer);

    // Add click event
    header.addEventListener("click", () => handleSort(key));
  });
}

function handleSort(key) {
  // Find all sortable headers
  const sortHeaders = document.querySelectorAll(".sort-header");

  // Get current sort state or default to 'none'
  const currentHeader = document.querySelector(
    `.sort-header[data-sort="${key}"]`,
  );
  const currentState = currentHeader.dataset.sortState || "none";
  let newState = "asc";

  // Determine new sort state based on current state
  if (currentState === "asc") {
    newState = "desc";
  } else if (currentState === "desc") {
    newState = "none";
  }

  // Reset all headers
  sortHeaders.forEach((header) => {
    header.dataset.sortState = "none";

    // Find and clear arrow indicator
    const arrowElement = header.querySelector(".sort-arrow");
    if (arrowElement) {
      // Clear existing content
      while (arrowElement.firstChild) {
        arrowElement.removeChild(arrowElement.firstChild);
      }
    }
  });

  // Update current header state
  currentHeader.dataset.sortState = newState;

  // Get the arrow element for the current header
  const arrowElement = currentHeader.querySelector(".sort-arrow");

  // Update arrow based on state using DOMBuilder
  if (newState === "asc") {
    const upArrow = DOMBuilder.createElement(
      "span",
      {
        className: "text-indigo-600 dark:text-indigo-400",
        "aria-hidden": "true",
      },
      ["▲"],
    );
    arrowElement.appendChild(upArrow);
  } else if (newState === "desc") {
    const downArrow = DOMBuilder.createElement(
      "span",
      {
        className: "text-indigo-600 dark:text-indigo-400",
        "aria-hidden": "true",
      },
      ["▼"],
    );
    arrowElement.appendChild(downArrow);
  }

  // Sort the actual table data
  sortTableData(key, newState);
}

function sortTableData(key, direction) {
  const table = document.querySelector("table");
  if (!table) return;

  const tbody = table.querySelector("tbody");
  if (!tbody) return;

  const rows = Array.from(tbody.querySelectorAll("tr"));
  if (rows.length === 0) return;

  // If this is the first sort, store the original order
  if (!rows[0].dataset.originalIndex) {
    rows.forEach((row, index) => {
      row.dataset.originalIndex = index;
    });
  }

  // Sort rows based on the selected column
  rows.sort((rowA, rowB) => {
    // Find the index of the column to sort by
    const headerIndex = Array.from(
      document.querySelectorAll(".sort-header"),
    ).findIndex((header) => header.dataset.sort === key);

    if (headerIndex === -1) return 0;

    const cellA = rowA.cells[headerIndex]?.textContent.trim() || "";
    const cellB = rowB.cells[headerIndex]?.textContent.trim() || "";

    // Handle numeric sorting if content looks like a number
    if (!isNaN(parseFloat(cellA)) && !isNaN(parseFloat(cellB))) {
      return direction === "asc"
        ? parseFloat(cellA) - parseFloat(cellB)
        : direction === "desc"
        ? parseFloat(cellB) - parseFloat(cellA)
        : 0;
    }

    // Default to string comparison
    return direction === "asc"
      ? cellA.localeCompare(cellB)
      : direction === "desc"
      ? cellB.localeCompare(cellA)
      : 0;
  });

  // If no sort direction, restore original order
  if (direction === "none") {
    rows.sort((a, b) => {
      return (
        parseInt(a.dataset.originalIndex || 0) -
        parseInt(b.dataset.originalIndex || 0)
      );
    });
  }

  // Clear and re-append rows in the new order
  while (tbody.firstChild) {
    tbody.removeChild(tbody.firstChild);
  }

  rows.forEach((row) => tbody.appendChild(row));
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", initSortHeaders);
