import BrowserLogger from "js/core/utils/logger";

const logger = new BrowserLogger("DashboardManager");

export default class DashboardManager {
  constructor(options = {}) {
    this.debug = options.debug || false;
    this.isInitialized = false;
    this.hoverTimeout = null;
    // Bind methods once in constructor
    this.handleDropdownClick = this.handleDropdownClick.bind(this);
    this.handleOutsideClick = this.handleOutsideClick.bind(this);
    this.handleLinkClick = this.handleLinkClick.bind(this);
    this.handleL2MouseEnter = this.handleL2MouseEnter.bind(this);
    this.handleL2MouseLeave = this.handleL2MouseLeave.bind(this);
  }

  static async create(options = {}) {
    const instance = new DashboardManager(options);
    await instance.init();
    return instance;
  }

  async init() {
    try {
      this.setup();
      this.addEventListeners();
      this.checkInitialActiveState(); // Add this line

      if (this.debug) {
        logger.debug("DashboardManager initialized");
      }

      this.isInitialized = true;
    } catch (error) {
      console.error("DashboardManager initialization failed:", error);
    }
  }

  setup() {
    const menuList = document.querySelector(".menu-list");
    if (menuList) {
      menuList.classList.add("js-enhanced");
      menuList.classList.add("js-ready");
      menuList.style.opacity = "1";
    }
  }

  addEventListeners() {
    this.setupDropdownToggles();
    this.setupClickTracking();
    this.setupOutsideClick();
  }

  setupDropdownToggles() {
    document.querySelectorAll(".menu-list__item--dropdown-button").forEach((button) => {
      button.removeEventListener("click", this.handleDropdownClick);
      button.addEventListener("click", this.handleDropdownClick);
    });
    // Hover for L2 (L1 stays click - user can see where he is)
    document.querySelectorAll(".menu-list__item--level-2, .menu-list__item--level-3").forEach((item) => {
      item.removeEventListener("mouseenter", this.handleL2MouseEnter);
      item.removeEventListener("mouseleave", this.handleL2MouseLeave);
      item.addEventListener("mouseenter", this.handleL2MouseEnter);
      item.addEventListener("mouseleave", this.handleL2MouseLeave);
    });
  }

  setupOutsideClick() {
    document.removeEventListener("click", this.handleOutsideClick);
    document.addEventListener("click", this.handleOutsideClick);
  }

  setupClickTracking() {
    document
      .querySelectorAll(".menu-list__item--link, .dropdown-list__item--link")
      .forEach((link) => {
        link.removeEventListener("click", this.handleLinkClick);
        link.addEventListener("click", this.handleLinkClick);
      });
  }

  handleLinkClick(e) {
    const link = e.currentTarget;
    const text = link.textContent.trim();
    const href = link.getAttribute("href");

    const isAlreadyActive = link.classList.contains("active");

    // Improved same page detection
    const isSamePage = this.isSamePage(href);

    if (isSamePage) {
      if (href === "#" || href === "") {
        e.preventDefault();
      } else if (isAlreadyActive) {
        e.preventDefault();
        if (this.debug) {
          logger.debug("Prevented redundant navigation/reload for active link", { text, href });
        }
        return;
      }
    }

    this.trackNavigation(text, href);
    this.updateActiveState(link);
    // Close L2 hover popup immediately after selection (no outside click needed)
    const l2Popup = link.closest(".menu-list__item--level-2, .menu-list__item--level-3");
    if (l2Popup) {
      // Force close even though still hovering (override CSS :hover)
      l2Popup.classList.add("js-closing");
      l2Popup.classList.remove("js-popup-opened");
      l2Popup.classList.remove("opened");
      const btn = l2Popup.querySelector(".menu-list__item--dropdown-button");
      if (btn) btn.setAttribute("aria-expanded", "false");
      // Keep L1 trail but hide popup
      setTimeout(() => l2Popup.classList.remove("js-closing"), 400);
      // Also close any other popups
      this.closeAllPopups();
    } else {
      // Leaf inside L1 (not L2) - also close popups so content visible
      this.closeAllPopups();
    }

    if (this.debug) {
      logger.debug("Menu navigation:", { text, href });
    }
  }

  isSamePage(href) {
    if (!href || href === "#" || href === "") return true;

    try {
      const currentUrl = new URL(window.location.href);
      const linkUrl = new URL(href, window.location.origin);

      const currentSegments = currentUrl.pathname.split("/").filter((s) => s);
      const linkSegments = linkUrl.pathname.split("/").filter((s) => s);

      let linkIndex = 0;
      let currentIndex = 0;

      while (linkIndex < linkSegments.length && currentIndex < currentSegments.length) {
        const linkSegment = linkSegments[linkIndex];
        const currentSegment = currentSegments[currentIndex];

        if (linkSegment === "**") {
          // ** matches multiple segments (greedy)
          if (linkIndex === linkSegments.length - 1) {
            // Last segment is **, matches all remaining
            return true;
          }

          // Find the next non-wildcard segment in link pattern
          let nextLinkIndex = linkIndex + 1;
          while (nextLinkIndex < linkSegments.length && linkSegments[nextLinkIndex] === "**") {
            nextLinkIndex++;
          }

          if (nextLinkIndex >= linkSegments.length) {
            return true;
          }

          const nextLinkSegment = linkSegments[nextLinkIndex];

          // Find where the next segment appears in current URL
          let found = false;
          for (let i = currentIndex; i < currentSegments.length; i++) {
            if (this.matchesSegment(currentSegments[i], nextLinkSegment)) {
              linkIndex = nextLinkIndex;
              currentIndex = i;
              found = true;
              break;
            }
          }

          if (!found) return false;
          continue;
        }

        if (!this.matchesSegment(currentSegment, linkSegment)) {
          return false;
        }

        linkIndex++;
        currentIndex++;
      }

      // Both should have consumed all segments
      return linkIndex === linkSegments.length && currentIndex === currentSegments.length;
    } catch (e) {
      return href === window.location.pathname || href === window.location.href;
    }
  }

  matchesSegment(currentSegment, patternSegment) {
    if (patternSegment === "*") return true;
    if (patternSegment.startsWith(":")) {
      const isNumeric = /^\d+$/.test(currentSegment);
      const isUUID = /^[\da-f]{8}-[\da-f]{4}-[\da-f]{4}-[\da-f]{4}-[\da-f]{12}$/i.test(
        currentSegment
      );
      return isNumeric || isUUID;
    }
    return patternSegment === currentSegment;
  }

  getCurrentBlockType() {
    const pathParts = window.location.pathname.split("/").filter((p) => p);
    // Look for pattern: admin/content-block/{type}/...
    const contentBlockIndex = pathParts.findIndex((p) => p === "content-block");
    if (contentBlockIndex !== -1 && pathParts[contentBlockIndex + 1]) {
      return pathParts[contentBlockIndex + 1];
    }
    return null;
  }
  handleL2MouseEnter(e) {
    const item = e.currentTarget;
    if (this.hoverTimeout) {
      clearTimeout(this.hoverTimeout);
      this.hoverTimeout = null;
    }
    // Close sibling L2 popups
    const parentWrapper = item.closest(".dropdown-wrapper");
    if (parentWrapper) {
      parentWrapper.querySelectorAll(".menu-list__item--level-2.js-popup-opened").forEach((el) => {
        if (el !== item) {
          el.classList.remove("js-popup-opened");
          el.classList.remove("opened");
          const btn = el.querySelector(".menu-list__item--dropdown-button");
          if (btn) btn.setAttribute("aria-expanded", "false");
        }
      });
    }
    item.classList.add("js-popup-opened");
    item.classList.add("opened");
    const btn = item.querySelector(":scope > .menu-list__item--dropdown-button");
    if (btn) btn.setAttribute("aria-expanded", "true");
    if (this.debug) logger.debug("Hover opened L2:", item.querySelector("span")?.textContent);
  }

  handleL2MouseLeave(e) {
    const item = e.currentTarget;
    // Keep has-active-child trail - don't close if it contains active leaf
    if (item.classList.contains("has-active-child") && item.querySelector(".dropdown-list__item.active")) return;
    this.hoverTimeout = setTimeout(() => {
      if (!item.matches(":hover")) {
        item.classList.remove("js-popup-opened");
        item.classList.remove("opened");
        const btn = item.querySelector(":scope > .menu-list__item--dropdown-button");
        if (btn) btn.setAttribute("aria-expanded", "false");
        if (this.debug) logger.debug("Hover closed L2:", item.querySelector("span")?.textContent);
      }
    }, 150);
  }

  handleOutsideClick(e) {
    // Per spec: L1 should remain opened when clicking outside (content)
    // Collapse only via selecting another L1 or same L1 click (handleDropdownClick)
    // L2 hover popup closes after leaf selection via handleLinkClick, not outside
    return;
  }

  handleDropdownClick(e) {
    e.preventDefault();
    e.stopPropagation();

    const button = e.currentTarget;
    const menuItem = button.closest(".menu-list__item");
    if (!menuItem) return;

    const level = parseInt(button.getAttribute("data-level") || menuItem.getAttribute("data-level") || "1", 10);

    // L2 is hover-only per latest spec - click on L2 button does nothing (hover handles)
    if (level > 1) {
      if (this.debug) logger.debug("L2 click ignored (hover handles L" + level + ")");
      return;
    }

    // L1 click (as before) - user can see where he is
    const isCurrentlyOpen = menuItem.classList.contains("opened") || menuItem.classList.contains("has-active-child");
    this.closeAllDropdownsExcept(menuItem);
    this.closeAllPopups();

    if (!isCurrentlyOpen) {
      menuItem.classList.add("opened");
      button.setAttribute("aria-expanded", "true");
      if (this.debug) logger.debug("Dropdown opened:", button.querySelector("span")?.textContent);
    } else {
      menuItem.classList.remove("opened");
      menuItem.classList.remove("has-active-child");
      button.setAttribute("aria-expanded", "false");
      if (this.debug) logger.debug("Dropdown closed:", button.querySelector("span")?.textContent);
    }
  }

  closeAllDropdownsExcept(exceptMenuItem = null) {
    document.querySelectorAll(".menu-list__item[data-level='1'], .menu-list:not(.menu-list__item) > .menu-list__item").forEach((item) => {
      const isL1 = !item.classList.contains("menu-list__item--level-2") && !item.classList.contains("menu-list__item--level-3");
      if (!isL1) return;
      if (exceptMenuItem && item === exceptMenuItem) return;
      item.classList.remove("opened");
      // Always remove has-active-child for other L1 when switching (so former not remain selected)
      // Active trail will be restored on page load via PHP hasActiveDescendant
      item.classList.remove("has-active-child");
      item.classList.remove("js-popup-opened");
      const button = item.querySelector(":scope > .menu-list__item--dropdown-button");
      if (button) button.setAttribute("aria-expanded", "false");
    });
  }

  closeAllPopups() {
    document.querySelectorAll(".menu-list__item.js-popup-opened").forEach((item) => {
      // Keep has-active-child trail if active leaf inside
      const hasActiveLeaf = item.querySelector(".dropdown-list__item.active");
      if (!hasActiveLeaf) {
        item.classList.remove("has-active-child");
      }
      item.classList.remove("js-popup-opened");
      item.classList.remove("opened");
      const button = item.querySelector(".menu-list__item--dropdown-button");
      if (button) button.setAttribute("aria-expanded", "false");
    });
  }

  updateActiveState(clickedLink) {
    // Clear all active states
    document
      .querySelectorAll(
        ".menu-list__item, .dropdown-list__item, .menu-list__item--link, .dropdown-list__item--link"
      )
      .forEach((el) => {
        el.classList.remove("active");
        if (el.classList.contains("menu-list__item")) {
          el.classList.remove("has-active-child");
        }
      });

    // Set new active state
    clickedLink.classList.add("active");
    const parentLi = clickedLink.closest(".menu-list__item, .dropdown-list__item");
    if (parentLi) {
      parentLi.classList.add("active");

      // If it's a dropdown item, ensure parent has the class
      const parentDropdown = parentLi.closest(".menu-list__item");
      if (parentDropdown && parentLi.classList.contains("dropdown-list__item")) {
        parentDropdown.classList.add("has-active-child");
      }
    }
  }
  checkInitialActiveState() {
    const currentPathname = window.location.pathname;

    document
      .querySelectorAll(".menu-list__item--link, .dropdown-list__item--link")
      .forEach((link) => {
        const href = link.getAttribute("href");
        if (href && this.isSamePage(href)) {
          this.updateActiveState(link);
        }
      });
  }

  refreshRoutePatterns() {
    if (this.debug) {
      logger.debug("refreshRoutePatterns called (placeholder)");
    }
  }

  trackNavigation(text, href) {
    if (typeof gtag !== "undefined") {
      gtag("event", "menu_navigation", {
        event_category: "Navigation",
        event_label: text,
        value: href
      });
    }
  }

  destroy() {
    document.removeEventListener("click", this.handleOutsideClick);
    document.querySelectorAll(".menu-list__item--dropdown-button").forEach((button) => {
      button.removeEventListener("click", this.handleDropdownClick);
    });
    document.querySelectorAll(".menu-list__item--level-2, .menu-list__item--level-3").forEach((item) => {
      item.removeEventListener("mouseenter", this.handleL2MouseEnter);
      item.removeEventListener("mouseleave", this.handleL2MouseLeave);
    });
    document
      .querySelectorAll(".menu-list__item--link, .dropdown-list__item--link")
      .forEach((link) => {
        link.removeEventListener("click", this.handleLinkClick);
      });
    this.isInitialized = false;
  }
}
