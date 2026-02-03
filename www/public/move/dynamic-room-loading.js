import { DOMBuilder } from "../utils/domUtils.js";

document.addEventListener("DOMContentLoaded", function () {
  initLocationCascade();
});

/**
 * Initialize the location cascade system for dropdown menus
 */
function initLocationCascade() {
  const labSpaceSelect = document.getElementById("lab_space");
  const roomSelect = document.getElementById("room");
  const cabinetSelect = document.getElementById("cabinet");
  const shelfSelect = document.getElementById("shelf");

  // Exit if elements don't exist
  if (!labSpaceSelect || !roomSelect || !cabinetSelect || !shelfSelect) {
    return;
  }

  // Store original values to restore after filtering
  let originalRoomValue = roomSelect.value;
  let originalCabinetValue = cabinetSelect.value;
  let originalShelfValue = shelfSelect.value;

  // Setup event listeners for cascade
  labSpaceSelect.addEventListener("change", function (e) {
    fetchRooms(e.target.value);
  });

  roomSelect.addEventListener("change", function (e) {
    if (e.target.value) {
      // Store the selected room value
      originalRoomValue = e.target.value;
      fetchCabinets(labSpaceSelect.value, e.target.value);
    } else {
      // Reset cabinet and shelf if no room is selected
      resetSelect(cabinetSelect, "Select Cabinet");
      resetSelect(shelfSelect, "Select Shelf");
      originalCabinetValue = "";
      originalShelfValue = "";
    }
  });

  cabinetSelect.addEventListener("change", function (e) {
    if (e.target.value && roomSelect.value) {
      // Store the selected cabinet value
      originalCabinetValue = e.target.value;
      fetchShelves(roomSelect.value, e.target.value);
    } else {
      // Reset shelf if no cabinet is selected
      resetSelect(shelfSelect, "Select Shelf");
      originalShelfValue = "";
    }
  });

  // Initialize rooms if lab space is pre-selected
  if (labSpaceSelect.value) {
    // Pass the current values to ensure they're properly pre-selected
    fetchRooms(
      labSpaceSelect.value,
      originalRoomValue,
      originalCabinetValue,
      originalShelfValue,
    );
  }

  /**
   * Reset a select element to just the placeholder option
   * @param {HTMLSelectElement} selectElement - The select element to reset
   * @param {string} placeholderText - Text for the placeholder option
   */
  function resetSelect(selectElement, placeholderText) {
    if (!selectElement) return;

    // Clear all options
    DOMBuilder.clearElement(selectElement);

    // Add placeholder option - make it disabled and selected by default
    const placeholderOption = document.createElement("option");
    placeholderOption.value = "";
    placeholderOption.textContent = placeholderText;
    placeholderOption.disabled = true; // Make placeholder disabled
    placeholderOption.selected = true; // Make it selected by default
    selectElement.appendChild(placeholderOption);
  }

  /**
   * Fetch rooms for the selected lab space
   * @param {string} labSpace - The selected lab space
   * @param {string} [selectedRoom] - The room value to select after loading
   * @param {string} [selectedCabinet] - The cabinet value to select after loading rooms
   * @param {string} [selectedShelf] - The shelf value to select after loading rooms and cabinets
   */
  async function fetchRooms(
    labSpace,
    selectedRoom = null,
    selectedCabinet = null,
    selectedShelf = null,
  ) {
    try {
      // Reset downstream selects but preserve original values for pre-selection
      resetSelect(roomSelect, "Select Room");
      resetSelect(cabinetSelect, "Select Cabinet");
      resetSelect(shelfSelect, "Select Shelf");

      const response = await fetch(
        `get_rooms.php?lab_space=${encodeURIComponent(labSpace)}`,
      );

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const rooms = await response.json();

      if (rooms && rooms.length > 0) {
        let roomWasSelected = false;

        // Add room options
        rooms.forEach((room) => {
          const option = document.createElement("option");
          option.value = room;
          option.textContent = room;

          // Select the option if it matches the selected room
          if (selectedRoom && room === selectedRoom) {
            option.selected = true;
            roomWasSelected = true;
          }

          roomSelect.appendChild(option);
        });

        // If we have a pre-selected room and it's in the dropdown, fetch cabinets for it
        if (roomWasSelected) {
          fetchCabinets(labSpace, selectedRoom, selectedCabinet, selectedShelf);
        } else if (rooms.length === 1) {
          // Auto-select if there's only one room
          roomSelect.value = rooms[0];
          fetchCabinets(labSpace, rooms[0]);
        }
      }
    } catch (error) {
      // Error handling is kept but without logging
    }
  }

  /**
   * Fetch cabinets for the selected room
   * @param {string} labSpace - The selected lab space
   * @param {string} room - The selected room
   * @param {string} [selectedCabinet] - The cabinet to select after loading
   * @param {string} [selectedShelf] - The shelf to select after loading cabinets
   */
  async function fetchCabinets(
    labSpace,
    room,
    selectedCabinet = null,
    selectedShelf = null,
  ) {
    try {
      // Reset cabinet and shelf selects
      resetSelect(cabinetSelect, "Select Cabinet");
      resetSelect(shelfSelect, "Select Shelf");

      const response = await fetch(
        `get_cabinets.php?lab_space=${encodeURIComponent(
          labSpace,
        )}&room=${encodeURIComponent(room)}`,
      );

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const cabinets = await response.json();

      if (cabinets && cabinets.length > 0) {
        let cabinetWasSelected = false;

        // Add cabinet options
        cabinets.forEach((cabinet) => {
          const option = document.createElement("option");
          option.value = cabinet;
          option.textContent = cabinet;

          // Select the option if it matches the selected cabinet
          if (selectedCabinet && cabinet === selectedCabinet) {
            option.selected = true;
            cabinetWasSelected = true;
          }

          cabinetSelect.appendChild(option);
        });

        // If we have a pre-selected cabinet and it's in the dropdown, fetch shelves for it
        if (cabinetWasSelected) {
          fetchShelves(room, selectedCabinet, selectedShelf);
        } else if (cabinets.length === 1) {
          // Auto-select if there's only one cabinet
          cabinetSelect.value = cabinets[0];
          fetchShelves(room, cabinets[0]);
        }
      }
    } catch (error) {
      // Error handling is kept but without logging
    }
  }

  /**
   * Fetch shelves for the selected cabinet
   * @param {string} room - The selected room
   * @param {string} cabinet - The selected cabinet
   * @param {string} [selectedShelf] - The shelf to select after loading
   */
  async function fetchShelves(room, cabinet, selectedShelf = null) {
    try {
      // Reset shelf select
      resetSelect(shelfSelect, "Select Shelf");

      const response = await fetch(
        `get_shelves.php?room=${encodeURIComponent(
          room,
        )}&cabinet=${encodeURIComponent(cabinet)}`,
      );

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }

      const shelves = await response.json();

      if (shelves && shelves.length > 0) {
        let shelfWasSelected = false;

        // Add shelf options
        shelves.forEach((shelf) => {
          const option = document.createElement("option");
          option.value = shelf;
          option.textContent = shelf;

          // Select the option if it matches the selected shelf
          if (selectedShelf && shelf === selectedShelf) {
            option.selected = true;
            shelfWasSelected = true;
          }

          shelfSelect.appendChild(option);
        });

        // If pre-selected shelf wasn't available or none provided, handle defaults
        if (!shelfWasSelected) {
          if (shelves.length === 1) {
            // Auto-select if there's only one shelf
            shelfSelect.value = shelves[0];
          }
        }
      }
    } catch (error) {
      // Error handling is kept but without logging
    }
  }
}
