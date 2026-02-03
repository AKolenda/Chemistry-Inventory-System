import { DOMBuilder } from "./domUtils.js";

document.addEventListener("DOMContentLoaded", function () {
  const labSpaceSelect = document.getElementById("lab_space");
  const roomSelect = document.getElementById("room");
  const cabinetSelect = document.getElementById("cabinet");
  const shelfSelect = document.getElementById("shelf");

  async function updateOptions(url, params, selectElement) {
    try {
      const response = await fetch(`${url}?${new URLSearchParams(params)}`);
      const data = await response.json();

      // Clear existing options
      while (selectElement.firstChild) {
        selectElement.removeChild(selectElement.firstChild);
      }

      // Add empty option first
      selectElement.appendChild(
        DOMBuilder.createElement("option", { value: "" }, ["Select option"]),
      );

      // Add new options using DOMBuilder
      data.forEach((option) => {
        selectElement.appendChild(
          DOMBuilder.createElement("option", { value: option }, [option]),
        );
      });
    } catch (error) {
      console.error("Error fetching options:", error);
    }
  }

  labSpaceSelect?.addEventListener("change", async function () {
    const labSpace = this.value;
    await updateOptions(
      "../api/getLocations.php",
      { type: "rooms", lab_space: labSpace },
      roomSelect,
    );
    roomSelect.value = "";
    cabinetSelect.value = "";
    shelfSelect.value = "";
  });

  roomSelect?.addEventListener("change", async function () {
    const room = this.value;
    await updateOptions(
      "../api/getLocations.php",
      { type: "cabinets", room: room },
      cabinetSelect,
    );
    cabinetSelect.value = "";
    shelfSelect.value = "";
  });

  cabinetSelect?.addEventListener("change", async function () {
    const room = roomSelect.value;
    const cabinet = this.value;
    await updateOptions(
      "../api/getLocations.php",
      { type: "shelves", room: room, cabinet: cabinet },
      shelfSelect,
    );
    shelfSelect.value = "";
  });
});
