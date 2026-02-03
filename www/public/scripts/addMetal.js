/* eslint-disable unicorn/filename-case */
/* eslint-disable indent */
/* eslint-disable unicorn/filename-case */
function toggleDimensions() {
  const barTypeSelect = document.querySelector("#barType");
  const outerDiameterGroup = document.querySelector("#outer-diameter-group");
  const innerDiameterGroup = document.querySelector("#inner-diameter-group");
  const widthGroup = document.querySelector("#width-group");
  const width2Group = document.querySelector("#width2-group");
  const heightGroup = document.querySelector("#height-group");
  const thicknessGroup = document.querySelector("#thickness-group");

  const selectedBarType = barTypeSelect.value;
  switch (selectedBarType) {
    case "Round Tube": {
      outerDiameterGroup.style.display = "block";
      innerDiameterGroup.style.display = "block";
      widthGroup.style.display = "none";
      width2Group.style.display = "none";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "none";
      break;
    }
    case "Rectangular Tube": {
      outerDiameterGroup.style.display = "none";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "block";
      width2Group.style.display = "none";
      heightGroup.style.display = "block";
      thicknessGroup.style.display = "block";
      break;
    }
    case "Angle": {
      outerDiameterGroup.style.display = "none";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "block";
      width2Group.style.display = "block";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "block";
      break;
    }
    case "Hex": {
      outerDiameterGroup.style.display = "block";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "none";
      width2Group.style.display = "none";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "none";
      break;
    }
    case "Flat": {
      outerDiameterGroup.style.display = "none";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "block";
      width2Group.style.display = "none";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "block";
      break;
    }
    case "Solid": {
      outerDiameterGroup.style.display = "block";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "none";
      width2Group.style.display = "none";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "none";
      break;
    }
    default: {
      outerDiameterGroup.style.display = "none";
      innerDiameterGroup.style.display = "none";
      widthGroup.style.display = "none";
      width2Group.style.display = "none";
      heightGroup.style.display = "none";
      thicknessGroup.style.display = "none";
    }
  }
}

toggleDimensions(); // 1st execute
document.querySelector("#barType").addEventListener("change", toggleDimensions);
