export class DOMBuilder {
  /**
   * Creates a DOM element with attributes and child elements
   * @param {string} tagName - The HTML tag to create
   * @param {Object} attributes - Key-value pairs of attributes to set
   * @param {Array} children - Array of child nodes or text content
   * @returns {HTMLElement} The created DOM element
   */
  static createElement(tagName, attributes = {}, children = []) {
    const element = document.createElement(tagName);

    // Set attributes
    Object.entries(attributes).forEach(([key, value]) => {
      if (key === "className") {
        element.className = value;
      } else if (key === "dataset") {
        Object.entries(value).forEach(([dataKey, dataValue]) => {
          element.dataset[dataKey] = dataValue;
        });
      } else if (key === "onclick") {
        element.onclick = value;
      } else if (key.startsWith("on") && typeof value === "function") {
        // Handle event handlers dynamically
        element.addEventListener(key.substring(2).toLowerCase(), value);
      } else {
        element.setAttribute(key, value);
      }
    });

    // Add children
    children.forEach((child) => {
      if (typeof child === "string") {
        element.appendChild(document.createTextNode(child));
      } else if (child instanceof Node) {
        element.appendChild(child);
      } else if (child !== null && child !== undefined) {
        console.warn("Invalid child type:", child);
      }
    });

    return element;
  }

  /**
   * Creates a modal dialog
   * @param {Object} options - Modal options
   * @returns {HTMLElement} The modal element
   */
  static createModal({ title, content, actions = [] }) {
    const modal = this.createElement("div", {
      className: "reconciliation-modal",
    });

    const modalContent = this.createElement(
      "div",
      { className: "modal-content" },
      [
        this.createElement("div", { className: "modal-header" }, [
          this.createElement("h2", {}, [title]),
        ]),
        this.createElement("div", { className: "modal-body" }, [content]),
        this.createElement("div", { className: "modal-actions" }, actions),
      ],
    );

    modal.appendChild(modalContent);
    return modal;
  }

  /**
   * Clear all children from an element
   * @param {HTMLElement} element - The element to clear
   */
  static clearElement(element) {
    if (element) {
      while (element.firstChild) {
        element.removeChild(element.firstChild);
      }
    }
  }

  /**
   * Safely set HTML content to an element
   * @param {HTMLElement} element - Element to update
   * @param {string} html - HTML content to set
   */
  static setHTML(element, html) {
    if (!element) return;

    // Create a temporary element to safely parse the HTML
    const temp = document.createElement("template");
    temp.innerHTML = html.trim();

    // Clear the target element
    this.clearElement(element);

    // Add the parsed content
    Array.from(temp.content.childNodes).forEach((node) => {
      element.appendChild(node.cloneNode(true));
    });
  }

  /**
   * Escape HTML special characters to prevent XSS
   * @param {string} unsafe - Unsafe string that might contain HTML
   * @returns {string} Escaped safe string
   */
  static escapeHTML(unsafe) {
    if (unsafe == null) return "";
    return String(unsafe)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
}
