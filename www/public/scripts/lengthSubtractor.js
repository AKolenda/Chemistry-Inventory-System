/* eslint-disable unicorn/filename-case */
/* eslint-disable unicorn/no-array-for-each */
let globalTotal = 0;

// function to calculate the total inches selected by grabbing box from HTML and checking on-fly if
// math is possible
function calculate() {
  const checkBoxes = document.querySelectorAll(".single-row-info");
  let total = 0;
  checkBoxes.forEach((item) => {
    let checkBox = item.querySelector(".checkmark-box");
    if (checkBox.checked) {
      const lengthSpanBox = item.querySelector("#length");
      const value = Number(lengthSpanBox.textContent);
      if (!Number.isNaN(value)) {
        total += value;
      }
    }
  });

  globalTotal = total; // resetting global to new #
  const totalBox = document.querySelector("#final-total");
  totalBox.textContent = `${globalTotal.toFixed(3)}" Inches`;
}

function checkIfValidAndSubmit(event) {
  const subtractionValue = document.querySelector(".decimal-input").value;
  if (subtractionValue > globalTotal) {
    event.preventDefault(); // Prevent form submission if user places number greater than length available
    alert("Amount Subtracting Is Greater Than Amount Selected");
  } else if (subtractionValue <= 0) {
    // Prevent form submission if user places number 0 or less
    event.preventDefault();
    alert("Cannot Subtract Zero or Less");
  } else {
    submitDetails(event);
  }
}

function submitDetails(event) {
  event.preventDefault();

  // Collect checked box IDs
  const checkedBoxes = document.querySelectorAll(".checkmark-box:checked");
  const childIds = [...checkedBoxes].map((box) =>
    box.getAttribute("aria-value"),
  );

  const purchaseOrder = document.querySelector("#po-number").value;
  const comments = document.querySelector("#comments").value;
  const lengthSubtracted = document.querySelector("#lengthRemoveNumber").value;
  const partNumber = document.querySelector("#part-number").value;
  const parentId = document.querySelector("#parentId").value; // Read the parentId

  // Create a form element
  const form = document.createElement("form");
  form.method = "POST";
  form.action = "../subtractBar/lengthSubtractorLogic.php";

  // Create hidden input elements for each data field
  const childIdsInput = document.createElement("input");
  childIdsInput.type = "hidden";
  childIdsInput.name = "childIds";
  childIdsInput.value = JSON.stringify(childIds);
  form.append(childIdsInput);

  const purchaseOrderInput = document.createElement("input");
  purchaseOrderInput.type = "hidden";
  purchaseOrderInput.name = "purchaseOrder";
  purchaseOrderInput.value = purchaseOrder;
  form.append(purchaseOrderInput);

  const commentsInput = document.createElement("input");
  commentsInput.type = "hidden";
  commentsInput.name = "comments";
  commentsInput.value = comments;
  form.append(commentsInput);

  const lengthSubtractedInput = document.createElement("input");
  lengthSubtractedInput.type = "hidden";
  lengthSubtractedInput.name = "lengthSubtracted";
  lengthSubtractedInput.value = lengthSubtracted;
  form.append(lengthSubtractedInput);

  const partNumberInput = document.createElement("input");
  partNumberInput.type = "hidden";
  partNumberInput.name = "partNumber";
  partNumberInput.value = partNumber;
  form.append(partNumberInput);

  const parentIdInput = document.createElement("input"); // Add parentId input
  parentIdInput.type = "hidden";
  parentIdInput.name = "parentId";
  parentIdInput.value = parentId;
  form.append(parentIdInput);

  // Append the form to the body and submit it
  document.body.append(form);
  form.submit();
}

// global event listener on page click when checkbox is clicked
document.addEventListener("click", (event) => {
  if (event.target.matches(".checkmark-box")) {
    calculate();
  }
});

// event listener to see if box is checked and user typing in number
document
  .querySelector("#length-subtracted input")
  .addEventListener("input", () => {
    // Select all checked checkboxes
    syncNumbers();
    const checkedBoxes = document.querySelectorAll(
      ".single-row-info input[type='checkbox']:checked",
    );

    // If any checkboxes are checked, call the calculateTotal function
    if (checkedBoxes.length > 0) {
      calculateTotal();
    }
  });

// global event listener to check and see if form is valid
document.addEventListener("click", (event) => {
  if (event.target.matches(".submit-button")) {
    checkIfValidAndSubmit(event);
  }
});

function syncNumbers() {
  const decimalInput = document.querySelector(".decimal-input");
  const hiddenInput = document.querySelector('input[name="inchesRemoved"]');
  hiddenInput.value = decimalInput.value ?? 0;
}

// function getCheckedElements() {
//   const allChecked = document.querySelectorAll(
//     ".single-row-info input[type='checkbox']:checked",
//   );

//   const parentElements = [...allChecked].map((checkbox) =>
//     checkbox.closest(".single-row-info"),
//   );

//   return parentElements;
// }

function calculateTotal() {
  // Select all checked checkboxes
  const checkedBoxes = document.querySelectorAll(
    ".single-row-info input[type='checkbox']:checked",
  );

  // Get the parent elements of the checked checkboxes
  const parentElements = [...checkedBoxes].map((checkbox) =>
    checkbox.closest(".single-row-info"),
  );

  // Extract the dollar values from the parent elements
  const dollarValues = parentElements.map((element) => {
    const costElement = element.querySelector("#cost-value");
    return costElement
      ? Number.parseFloat(costElement.textContent.replace("$", ""))
      : 0;
  });

  // calculating total lengths
  const totalLengths = parentElements
    .map((element) => {
      const length = element.querySelector("#length");
      return length ? Number.parseFloat(length.textContent) : 0;
    })
    .reduce((sum, value) => sum + value, 0);

  // Calculate the sum of the dollar values
  const totalDollarValue = dollarValues.reduce((sum, value) => sum + value, 0);

  // Calculate the average dollar value
  const averageDollarValue =
    dollarValues.length > 0 ? totalDollarValue / dollarValues.length : 0;

  // Read the input value from the #length-subtracted input field
  let lengthToSubtract = Number.parseFloat(
    document.querySelector("#length-subtracted input").value,
  );

  // Handle NaN case if the input is empty or invalid
  if (Number.isNaN(lengthToSubtract)) {
    lengthToSubtract = 0;
  }

  // Calculate the dollar value being removed
  const dollarValueRemoved = averageDollarValue * lengthToSubtract;

  // Calculate the limit
  const limit = averageDollarValue * totalLengths;

  // Check if dollarValueRemoved is greater than the limit
  const finalDollarValue =
    dollarValueRemoved > limit ? limit : dollarValueRemoved;

  // Update the textContent of the element with ID 'dollar-value'
  document.querySelector(
    "#dollar-value",
  ).textContent = `$ ${finalDollarValue.toFixed(2)}`;
}

// Add event listener for the input event on the #length-subtracted input field
document
  .querySelector("#length-subtracted input")
  .addEventListener("input", () => {
    // Select all checked checkboxes
    const checkedBoxes = document.querySelectorAll(
      ".single-row-info input[type='checkbox']:checked",
    );

    // If any checkboxes are checked, call the calculateTotal function
    if (checkedBoxes.length > 0) {
      calculateTotal();
    }
  });
