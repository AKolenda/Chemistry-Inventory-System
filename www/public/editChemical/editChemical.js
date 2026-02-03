import { DOMBuilder } from "../utils/domUtils.js";

document.addEventListener("DOMContentLoaded", function () {
  // Get the lab space dropdown
  const labSpaceSelect = document.getElementById("lab_space");

  // Check if lab space select exists
  if (!labSpaceSelect) {
    return;
  }

  // Store original location values for comparison
  const originalLocation = {
    lab_space: labSpaceSelect.value,
    room: document.getElementById("room")?.value,
    cabinet: document.getElementById("cabinet")?.value,
    shelf: document.getElementById("shelf")?.value,
  };

  // Add form submission handler to validate location changes
  const form = document.querySelector("form");
  if (form) {
    form.addEventListener("submit", function (e) {
      const newLocation = {
        lab_space: document.getElementById("lab_space")?.value,
        room: document.getElementById("room")?.value,
        cabinet: document.getElementById("cabinet")?.value,
        shelf: document.getElementById("shelf")?.value,
      };

      // Note: We're not preventing the submission, just logging diagnostic info
    });
  }

  /**
   * Fetch data from the API
   * @param {string} type - Type of location data to fetch (rooms, cabinets, shelves)
   * @param {object} params - Query parameters
   * @returns {Promise<Array>} - Array of location data items
   */
  async function fetchLocationData(type, params = {}) {
    try {
      // Create query string from params
      const queryParams = new URLSearchParams(params);

      // Use the existing API endpoint
      const response = await fetch(
        `../api/getLocations.php?type=${type}&${queryParams}`,
      );

      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }

      const data = await response.json();
      return data;
    } catch (error) {
      return [];
    }
  }

  /**
   * Fetch lab spaces from the location suggestions API
   * This is used as a fallback if the PHP didn't populate the labs correctly
   */
  async function loadLabSpaces() {
    try {
      const response = await fetch(
        "../api/getLocationSuggestions.php?field=lab_space&value=",
      );
      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }
      const data = await response.json();
      return data;
    } catch (error) {
      return [];
    }
  }

  /**
   * Initialize lab space dropdown if it's empty
   */
  async function initLabSpacesIfNeeded() {
    // If dropdown has only the placeholder option, load labs from API
    if (labSpaceSelect.options.length <= 1) {
      const labs = await loadLabSpaces();

      if (labs && labs.length > 0) {
        // Save current selection if any
        const currentSelection = labSpaceSelect.value;

        // Update select options
        updateSelectOptions(labSpaceSelect, labs, currentSelection);
      }
    }
  }

  /**
   * Update a select element with new options
   * @param {HTMLSelectElement} selectElement - The select element to update
   * @param {Array} options - Array of option values
   * @param {string|null} selectedValue - Currently selected value (optional)
   */
  function updateSelectOptions(selectElement, options, selectedValue = null) {
    if (!selectElement) return; // Guard clause

    // Keep the first option (placeholder)
    const firstOption = selectElement.options[0];

    // Clear all options except the first one
    DOMBuilder.clearElement(selectElement);

    // Add the placeholder option back
    selectElement.appendChild(firstOption);

    // Add new options
    options.forEach((option) => {
      const optionElement = DOMBuilder.createElement(
        "option",
        {
          value: option,
          selected: selectedValue && option === selectedValue ? true : false,
        },
        [option],
      );

      selectElement.appendChild(optionElement);
    });
  }

  /**
   * Initialize room dropdown based on selected lab
   */
  async function initRoomDropdown() {
    const roomSelect = document.getElementById("room");
    if (!roomSelect) return; // Exit if element not found

    const selectedLab = labSpaceSelect.value;
    const selectedRoom = roomSelect.options[roomSelect.selectedIndex]?.value;

    if (selectedLab) {
      const rooms = await fetchLocationData("rooms", {
        lab_space: selectedLab,
      });
      updateSelectOptions(roomSelect, rooms, selectedRoom);

      // Initialize cabinet dropdown after room is set up
      initCabinetDropdown();
    }
  }

  /**
   * Initialize cabinet dropdown based on selected room
   */
  async function initCabinetDropdown() {
    const roomSelect = document.getElementById("room");
    const cabinetSelect = document.getElementById("cabinet");
    if (!roomSelect || !cabinetSelect) return; // Exit if elements not found

    const selectedRoom = roomSelect.value;
    const selectedCabinet =
      cabinetSelect.options[cabinetSelect.selectedIndex]?.value;

    if (selectedRoom) {
      const cabinets = await fetchLocationData("cabinets", {
        room: selectedRoom,
      });
      updateSelectOptions(cabinetSelect, cabinets, selectedCabinet);

      // Initialize shelf dropdown after cabinet is set up
      initShelfDropdown();
    }
  }

  /**
   * Initialize shelf dropdown based on selected cabinet
   */
  async function initShelfDropdown() {
    const roomSelect = document.getElementById("room");
    const cabinetSelect = document.getElementById("cabinet");
    const shelfSelect = document.getElementById("shelf");
    if (!roomSelect || !cabinetSelect || !shelfSelect) return; // Exit if elements not found

    const selectedRoom = roomSelect.value;
    const selectedCabinet = cabinetSelect.value;
    const selectedShelf = shelfSelect.options[shelfSelect.selectedIndex]?.value;

    if (selectedRoom && selectedCabinet) {
      const shelves = await fetchLocationData("shelves", {
        room: selectedRoom,
        cabinet: selectedCabinet,
      });
      updateSelectOptions(shelfSelect, shelves, selectedShelf);
    }
  }

  // Add initialization for lab spaces if needed
  initLabSpacesIfNeeded().then(() => {
    // After labs are loaded, initialize the cascade if a lab is selected
    if (labSpaceSelect.value) {
      initRoomDropdown();
    }
  });

  // Event listeners for dropdown changes
  labSpaceSelect.addEventListener("change", async function () {
    const roomSelect = document.getElementById("room");
    const cabinetSelect = document.getElementById("cabinet");
    const shelfSelect = document.getElementById("shelf");

    // Clear dependent dropdowns
    if (roomSelect) {
      DOMBuilder.clearElement(roomSelect);
      roomSelect.appendChild(
        DOMBuilder.createElement("option", { value: "" }, ["Select Room"]),
      );
    }

    if (cabinetSelect) {
      DOMBuilder.clearElement(cabinetSelect);
      cabinetSelect.appendChild(
        DOMBuilder.createElement("option", { value: "" }, ["Select Cabinet"]),
      );
    }

    if (shelfSelect) {
      DOMBuilder.clearElement(shelfSelect);
      shelfSelect.appendChild(
        DOMBuilder.createElement("option", { value: "" }, ["Select Shelf"]),
      );
    }

    if (this.value) {
      await initRoomDropdown();
    }
  });

  document.addEventListener("change", function (e) {
    if (e.target.id === "room") {
      const cabinetSelect = document.getElementById("cabinet");
      const shelfSelect = document.getElementById("shelf");

      // Clear dependent dropdowns
      if (cabinetSelect) {
        DOMBuilder.clearElement(cabinetSelect);
        cabinetSelect.appendChild(
          DOMBuilder.createElement("option", { value: "" }, ["Select Cabinet"]),
        );
      }

      if (shelfSelect) {
        DOMBuilder.clearElement(shelfSelect);
        shelfSelect.appendChild(
          DOMBuilder.createElement("option", { value: "" }, ["Select Shelf"]),
        );
      }

      if (e.target.value) {
        initCabinetDropdown();
      }
    } else if (e.target.id === "cabinet") {
      const shelfSelect = document.getElementById("shelf");

      // Clear shelf dropdown
      if (shelfSelect) {
        DOMBuilder.clearElement(shelfSelect);
        shelfSelect.appendChild(
          DOMBuilder.createElement("option", { value: "" }, ["Select Shelf"]),
        );
      }

      if (e.target.value) {
        initShelfDropdown();
      }
    }
  });

  // Initialize the cascading dropdowns if lab is pre-selected
  if (labSpaceSelect.value) {
    // Start the dropdown initialization cascade
    initRoomDropdown();
  }
});
