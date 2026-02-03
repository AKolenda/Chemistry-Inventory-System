import { DOMBuilder } from "../utils/domUtils.js";

function initializeSearch() {
  const searchInput = document.getElementById("search-input");
  const searchResults = document.getElementById("search-results");

  if (!searchInput || !searchResults) {
    // Try again in 100ms if elements aren't found
    setTimeout(initializeSearch, 100);
    return;
  }

  // Adjust search results positioning and size
  function positionSearchResults() {
    if (!searchResults.classList.contains("hidden")) {
      // Get the input's position and dimensions
      const inputRect = searchInput.getBoundingClientRect();
      const windowHeight = window.innerHeight;

      // Calculate available height below the search input
      const availableHeight = windowHeight - (inputRect.bottom + 16); // 16px for margin

      // Update search results styles
      searchResults.style.top = `${inputRect.bottom + window.scrollY}px`;
      searchResults.style.maxHeight = `${availableHeight}px`;

      // On mobile (sm breakpoint), keep full width
      if (window.innerWidth < 640) {
        searchResults.style.width = "100%";
        searchResults.style.left = "0";
      } else {
        // On larger screens, use 3/4 of viewport width centered
        const width = Math.min(window.innerWidth * 0.75, 1200); // Maximum width of 1200px
        const leftOffset = (window.innerWidth - width) / 2;
        searchResults.style.width = `${width}px`;
        searchResults.style.left = `${leftOffset}px`;
      }
    }
  }

  const debounce = (func, wait) => {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  };

  async function searchChemicals(term) {
    try {
      // Show loading indicator
      DOMBuilder.clearElement(searchResults);
      searchResults.className =
        "fixed z-50 bg-white dark:bg-gray-800 rounded-lg " +
        "shadow-lg overflow-hidden max-h-96 overflow-y-auto flex items-center justify-center p-4";
      searchResults.classList.remove("hidden");

      // Position the search results
      positionSearchResults();

      const loadingSpinner = document.createElement("div");
      loadingSpinner.className =
        "animate-spin rounded-full h-6 w-6 border-b-2 border-indigo-600";
      searchResults.appendChild(loadingSpinner);

      // Use the searchChemicalsMove endpoint we created previously
      const response = await fetch(
        `../api/searchChemicalsMove.php?term=${encodeURIComponent(term)}`,
      );
      if (!response.ok) throw new Error("Network response was not ok");

      const data = await response.json();

      // Clear the search results container
      DOMBuilder.clearElement(searchResults);

      // Set appropriate class based on results
      if (data.length > 0) {
        // Updated class for fixed positioning and better sizing
        searchResults.className =
          "fixed z-50 bg-white dark:bg-gray-800 rounded-lg " +
          "shadow-lg overflow-hidden divide-y divide-gray-200 dark:divide-gray-700 " +
          "overflow-y-auto";

        // Position the search results
        positionSearchResults();
      } else {
        // Add a "no results" message when appropriate
        searchResults.className =
          "fixed z-50 bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden";

        // Position the search results
        positionSearchResults();

        const noResults = DOMBuilder.createElement(
          "div",
          {
            className: "p-4 text-center text-gray-500 dark:text-gray-400",
          },
          ["No chemicals found matching your search"],
        );
        searchResults.appendChild(noResults);
        return;
      }

      // Create and append result items with improved styling
      data.forEach((item) => {
        // Create container for this result with better spacing and styling
        const resultDiv = document.createElement("div");
        resultDiv.className =
          "group flex items-start p-4 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer " +
          "transition-colors border-b border-gray-200 dark:border-gray-700 last:border-0";

        resultDiv.addEventListener("click", () => {
          window.location.href = `moveChemical.php?id=${item.id}`;
        });

        // Chemical icon/avatar
        const iconDiv = document.createElement("div");
        iconDiv.className =
          "flex-shrink-0 w-12 h-12 rounded-full bg-indigo-100 dark:bg-indigo-800/50 flex items-center justify-center mr-4";

        const icon = document.createElement("span");
        icon.className =
          "text-indigo-600 dark:text-indigo-300 text-lg font-medium";
        icon.textContent = item.chemical_name.charAt(0).toUpperCase();

        iconDiv.appendChild(icon);

        // Content container with flex layout
        const contentDiv = document.createElement("div");
        contentDiv.className = "flex-1 min-w-0"; // min-width prevents flex item from shrinking too much

        // Chemical name with bolder styling and truncation
        const nameDiv = DOMBuilder.createElement(
          "div",
          {
            className:
              "text-base font-medium text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors",
          },
          [item.chemical_name || "Unknown Chemical"],
        );

        // Details with better spacing and organization
        const detailsDiv = document.createElement("div");
        detailsDiv.className = "mt-1 flex flex-wrap gap-3 text-sm";

        // CAS number with icon
        const casDiv = document.createElement("div");
        casDiv.className = "text-gray-500 dark:text-gray-400 flex items-center";

        const casIcon = document.createElementNS(
          "http://www.w3.org/2000/svg",
          "svg",
        );
        casIcon.setAttribute(
          "class",
          "w-3.5 h-3.5 mr-1.5 text-gray-400 dark:text-gray-500",
        );
        casIcon.setAttribute("viewBox", "0 0 24 24");
        casIcon.setAttribute("fill", "none");
        casIcon.setAttribute("stroke", "currentColor");

        const casIconPath = document.createElementNS(
          "http://www.w3.org/2000/svg",
          "path",
        );
        casIconPath.setAttribute("stroke-linecap", "round");
        casIconPath.setAttribute("stroke-linejoin", "round");
        casIconPath.setAttribute("stroke-width", "2");
        casIconPath.setAttribute(
          "d",
          "M9 12h6m-6-4h6m2 8H7a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v8a2 2 0 01-2 2z",
        );

        casIcon.appendChild(casIconPath);

        const casText = document.createElement("span");
        casText.textContent = `CAS: ${item.cas_number || "N/A"}`;

        casDiv.appendChild(casIcon);
        casDiv.appendChild(casText);

        // Barcode with icon
        const barcodeDiv = document.createElement("div");
        barcodeDiv.className =
          "text-gray-500 dark:text-gray-400 flex items-center";

        const barcodeIcon = document.createElementNS(
          "http://www.w3.org/2000/svg",
          "svg",
        );
        barcodeIcon.setAttribute(
          "class",
          "w-3.5 h-3.5 mr-1.5 text-gray-400 dark:text-gray-500",
        );
        barcodeIcon.setAttribute("viewBox", "0 0 24 24");
        barcodeIcon.setAttribute("fill", "none");
        barcodeIcon.setAttribute("stroke", "currentColor");

        const barcodeIconPath = document.createElementNS(
          "http://www.w3.org/2000/svg",
          "path",
        );
        barcodeIconPath.setAttribute("stroke-linecap", "round");
        barcodeIconPath.setAttribute("stroke-linejoin", "round");
        barcodeIconPath.setAttribute("stroke-width", "2");
        barcodeIconPath.setAttribute(
          "d",
          "M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z",
        );

        barcodeIcon.appendChild(barcodeIconPath);

        const barcodeText = document.createElement("span");
        barcodeText.textContent = `ID: ${item.barcode || "N/A"}`;

        barcodeDiv.appendChild(barcodeIcon);
        barcodeDiv.appendChild(barcodeText);

        // Add elements to the details div
        detailsDiv.appendChild(casDiv);
        detailsDiv.appendChild(barcodeDiv);

        // Add all elements to content div
        contentDiv.appendChild(nameDiv);
        contentDiv.appendChild(detailsDiv);

        // Location badge on the right with improved styling
        const locationDiv = document.createElement("div");
        locationDiv.className = "ml-3 flex-shrink-0 self-center";

        const locationBadge = DOMBuilder.createElement(
          "span",
          {
            className:
              "inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium bg-indigo-100 dark:bg-indigo-900 text-indigo-800 dark:text-indigo-200",
          },
          [`${item.room || "Unknown"} · ${item.cabinet || "N/A"}`],
        );

        locationDiv.appendChild(locationBadge);

        // Add everything to result div
        resultDiv.appendChild(iconDiv);
        resultDiv.appendChild(contentDiv);
        resultDiv.appendChild(locationDiv);

        // Add the complete result to search results
        searchResults.appendChild(resultDiv);
      });
    } catch (error) {
      // Show error message in results
      DOMBuilder.clearElement(searchResults);
      searchResults.className =
        "fixed z-50 bg-white dark:bg-gray-800 rounded-lg shadow-lg p-4";

      // Position the search results
      positionSearchResults();

      const errorMsg = DOMBuilder.createElement(
        "div",
        { className: "text-red-500 text-center" },
        ["Error performing search. Please try again."],
      );
      searchResults.appendChild(errorMsg);
    }
  }

  // Event Listeners
  document.addEventListener("click", (e) => {
    if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
      searchResults.classList.add("hidden");
    }
  });

  searchInput.addEventListener("focus", () => {
    if (searchInput.value.trim().length >= 2) {
      searchResults.classList.remove("hidden");
      // Rerun search when focusing if we have a valid term already
      searchChemicals(searchInput.value.trim());
    }
  });

  searchInput.addEventListener(
    "input",
    debounce((e) => {
      const term = e.target.value.trim();
      if (term.length >= 2) {
        searchChemicals(term);
        searchResults.classList.remove("hidden");
      } else {
        searchResults.classList.add("hidden");
      }
    }, 300),
  );

  // Update positioning on window resize
  window.addEventListener("resize", debounce(positionSearchResults, 100));
}

// Start initialization when DOM is ready
document.addEventListener("DOMContentLoaded", initializeSearch);
