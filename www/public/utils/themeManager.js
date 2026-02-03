export class ThemeManager {
  static init() {
    // Initialize is now just for the toggle button state
    const isDark = document.documentElement.classList.contains("dark");
    if (isDark) {
      document.documentElement.style.colorScheme = "dark";
    }
  }

  static toggle() {
    const isDark = document.documentElement.classList.toggle("dark");
    localStorage.setItem("theme", isDark ? "dark" : "light");
    document.documentElement.style.colorScheme = isDark ? "dark" : "light";

    // Handle icon animations
    const sunIcon = document.querySelector(
      "#themeToggle svg.hidden.dark\\:block",
    );
    const moonIcon = document.querySelector(
      "#themeToggle svg.block.dark\\:hidden",
    );

    if (isDark) {
      sunIcon?.classList.add("rotate-90");
      moonIcon?.classList.add("-rotate-90");
    } else {
      sunIcon?.classList.remove("rotate-90");
      moonIcon?.classList.remove("-rotate-90");
    }
  }
}
