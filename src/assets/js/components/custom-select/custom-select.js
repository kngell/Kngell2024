import BrowserLogger from "js/core/utils/BrowserLogger";
import AjaxHandler from "js/core/utils/AjaxHandler";

const logger = new BrowserLogger("CustomSelect");

export default class CustomSelect {
  constructor(selector, options = {}) {
    this.selector = selector;
    this.options = {
      dataSource: null,
      pageSize: 20,
      enableSearch: true,
      enableInfiniteScroll: true,
      placeholder: "Select an option...",
      emptyMessage: "No options found",
      loadingMessage: "Loading...",
      searchDebounceMs: 300,
      name: null,
      responseMapper: null,
      itemMapper: null,
      ...options
    };

    // Whether we've read server-rendered options from the DOM.
    // Once true, we prefer DOM items over an initial AJAX fetch.
    this.staticOptionsLoaded = false;
    // Whether we've ever completed an AJAX fetch.
    this.hasFetchedData = false;

    // DOM
    this.container = null;
    this.button = null;
    this.body = null;
    this.dropdown = null;
    this.searchInput = null;
    this.optionsList = null;
    this.textSpan = null;
    this.hiddenInput = null;
    this.clearButton = null;

    // State
    this.isOpen = false;
    this.isLoading = false;
    this.hasMore = true;
    this.currentPage = 1;
    this.totalItems = 0;
    this.searchTerm = "";
    this.debounceTimer = null;
    this.selectedValue = null;
    this.selectedText = null;
    this.allItems = [];
    this.filteredItems = [];
    this.optionHandlers = new Map();

    // Backup for server search restore
    this._backupAllItems = null;
    this._backupHasMore = null;
    this._backupTotal = null;

    this.currentRequestId = 0;
    this.abortController = null;
    this.scrollThrottle = null;

    this.ajaxHandler = new AjaxHandler({
      timeout: 10000,
      headers: { Accept: "application/json" }
    });

    this.handleToggle = this.handleToggle.bind(this);
    this.handleOutsideClick = this.handleOutsideClick.bind(this);
    this.handleEscape = this.handleEscape.bind(this);
    this.handleSearch = this.handleSearch.bind(this);
    this.handleScroll = this.handleScroll.bind(this);
    this.handleClear = this.handleClear.bind(this);
  }

  /** Human-readable label for logs — never mutated after init. */
  _describeTarget() {
    if (this.container?.id) return `#${this.container.id}`;
    const field = this.container?.getAttribute?.("data-field-name");
    if (field) return `[data-field-name="${field}"]`;
    const name = this.container?.querySelector?.(".input-field__hidden-value")?.name;
    if (name) return `[name="${name}"]`;
    return this.container?.className || "custom-select";
  }

  init() {
    if (this.selector instanceof HTMLElement) {
      this.container = this.selector;
    } else {
      logger.debug(`Initializing CustomSelect for "${this.selector}"`);
      this.container = document.querySelector(this.selector);
    }

    if (!this.container) {
      logger.error(`Container not found: ${this.selector}`);
      return false;
    }

    this._label = this._describeTarget();

    this.button = this.container.querySelector(".input-field__custom-select");
    this.body = this.container.querySelector(".input-field__body");
    this.dropdown = this.container.querySelector(".input-field__dropdown");
    this.searchInput = this.dropdown?.querySelector(".search-group__input-search");
    this.optionsList = this.dropdown?.querySelector(".option-list");
    this.textSpan = this.button?.querySelector(".text");
    this.hiddenInput = this.container.querySelector(".input-field__hidden-value");

    if (!this.button || !this.dropdown || !this.optionsList) {
      logger.error(`Required DOM elements not found for ${this._label}`);
      return false;
    }

    logger.debug(`DOM elements found for ${this._label}`);

    if (this.textSpan && (!this.textSpan.textContent || this.textSpan.textContent === "")) {
      this.textSpan.textContent = this.options.placeholder;
      this.textSpan.classList.add("placeholder");
    }

    if (!this.hiddenInput && this.options.name) {
      this.hiddenInput = document.createElement("input");
      this.hiddenInput.type = "hidden";
      this.hiddenInput.className = "input-field__hidden-value";
      this.hiddenInput.name = this.options.name;
      this.container.appendChild(this.hiddenInput);
    }

    this.setupClearButton();

    const initialValue = this.hiddenInput?.value?.trim();
    if (initialValue) {
      this.selectedValue = initialValue;
      this.selectedText = this.textSpan?.textContent?.trim() || "";
      this.button?.classList.add("has-value");
      this.container?.classList.add("has-value");
      if (this.clearButton) this.clearButton.style.display = "flex";
      logger.debug(`Pre-selected value on init: ${initialValue} ("${this.selectedText}")`);
    }

    this.button.addEventListener("click", this.handleToggle);
    document.addEventListener("click", this.handleOutsideClick);
    document.addEventListener("keydown", this.handleEscape);

    this._boundRequestReset = () => this.reset();
    this.container.addEventListener("select:request-reset", this._boundRequestReset);

    if (this.options.enableSearch && this.searchInput) {
      this.searchInput.addEventListener("input", this.handleSearch);
    }

    // Step 1: read server-rendered <li> options from the DOM.
    this.loadStaticOptionsFromDOM();

    // Step 2: decide what to do on open.
    if (this.staticOptionsLoaded && this.allItems.length > 0) {
      logger.debug(`Static options ready (${this.allItems.length}), AJAX deferred until search`);
    } else if (this.options.dataSource) {
      logger.debug(`No static options — will lazy load from dataSource on first open`);
    } else {
      logger.debug(`No static options and no dataSource — empty select`);
    }

    this.container.customSelectInstance = this;
    logger.success(`CustomSelect initialized for "${this._label}"`);
    return true;
  }
  loadStaticOptionsFromDOM() {
    const nodes = Array.from(this.optionsList.querySelectorAll(".option-list__item"));

    // Strip any server-rendered placeholder before deciding if we have
    // real static options.
    const realNodes = [];
    for (const node of nodes) {
      if (
        node.classList.contains("option-list__item--empty") ||
        node.classList.contains("option-list__item--loading") ||
        node.classList.contains("option-list__item--error")
      ) {
        node.remove();
        continue;
      }
      realNodes.push(node);
    }

    this.staticOptionsLoaded = true;

    if (realNodes.length === 0) {
      logger.debug(`No static options in DOM for ${this._label}`);
      return;
    }

    logger.debug(`Found ${realNodes.length} static options in DOM`);

    const items = [];
    for (const node of realNodes) {
      const value = node.getAttribute("data-value");
      const label = node.textContent;

      let itemData = {};
      try {
        const dataJson = node.getAttribute("data-item");
        if (dataJson) itemData = JSON.parse(dataJson);
      } catch {
        // ignore malformed data-item
      }

      const item = {
        value: value || label,
        label,
        original: { value: value || label, label, ...itemData },
        ...itemData
      };
      items.push(item);

      // Replace node so we own the click handler cleanly.
      const fresh = node.cloneNode(true);
      node.parentNode.replaceChild(fresh, node);
      fresh.addEventListener("click", (e) => {
        e.stopPropagation();
        this.selectOption(item);
      });
    }

    this.allItems = items;
    this.filteredItems = items;
  }

  /**
   * Called on dropdown open. Decision order:
   *   1. Static options exist and we haven't fetched → render them, do not fetch.
   *   2. We already fetched → render existing list.
   *   3. No static options and a dataSource exists → fetch.
   */
  async lazyLoadDataIfNeeded() {
    // 1. Static-DOM path
    if (this.staticOptionsLoaded && this.allItems.length > 0 && !this.hasFetchedData) {
      logger.debug(`Using ${this.allItems.length} static options, no fetch needed`);
      if (this.optionsList.children.length === 0) {
        this.renderOptions(this.filteredItems);
      }
      return;
    }

    // 2. Already-fetched path
    if (this.hasFetchedData) {
      logger.debug(`Data already fetched (${this.allItems.length} items)`);
      if (this.allItems.length === 0) this.showEmptyState();
      else this.renderOptions(this.filteredItems);
      return;
    }

    // 3. Server path
    if (this.options.dataSource) {
      logger.debug(`Lazy loading data from dataSource...`);
      await this.loadItems(true);
      this.hasFetchedData = true;
    }
  }

  setupClearButton() {
    this.clearButton = this.container.querySelector(".input-field__clear");
    if (!this.clearButton) return;
    this.clearButton.addEventListener("click", this.handleClear);
    if (!this.selectedValue) this.clearButton.style.display = "none";
  }

  handleClear(e) {
    e.stopPropagation();
    this.reset();
  }

  async loadItems(reset = true) {
    if (this.isLoading) {
      if (this.searchTerm) {
        this.abortController?.abort();
        this.isLoading = false;
        this.hideLoading();
      } else {
        return;
      }
    }

    if (!this.options.dataSource) {
      logger.warn(`No dataSource provided`);
      return;
    }

    this.abortController?.abort();
    this.abortController = new AbortController();
    const requestId = ++this.currentRequestId;

    if (reset) {
      this.currentPage = 1;

      if (this.searchTerm) {
        // Snapshot the pre-search list exactly once per search session.
        if (!this._backupAllItems) {
          this._backupAllItems = [...this.allItems];
          this._backupHasMore = this.hasMore;
          this._backupTotal = this.totalItems;
          logger.debug(`Backed up ${this._backupAllItems.length} items before search`);
        }
      } else {
        // Non-search reset — fresh list.
        this.allItems = [];
        this.clearOptionsList();
        this.hasMore = true;
      }
    }

    this.isLoading = true;
    this.showLoading();

    try {
      let items = [];
      let total = 0;

      if (typeof this.options.dataSource === "function") {
        const result = await this.options.dataSource(this.currentPage, this.options.pageSize, {
          signal: this.abortController.signal,
          searchTerm: this.searchTerm
        });
        if (requestId !== this.currentRequestId) return;
        const normalized = this.normalizeResponse(result);
        items = normalized.items;
        total = normalized.total;
        this.hasMore = normalized.hasMore;
      } else if (typeof this.options.dataSource === "string") {
        const params = new URLSearchParams({
          page: this.currentPage,
          limit: this.options.pageSize
        });
        if (this.searchTerm) params.append("search", this.searchTerm);

        logger.debug(`Fetching: ${this.options.dataSource}?${params}`);

        const response = await this.ajaxHandler.get(this.options.dataSource, params, {
          signal: this.abortController.signal
        });
        if (requestId !== this.currentRequestId) return;
        const normalized = this.normalizeResponse(response);
        items = normalized.items;
        total = normalized.total;
        this.hasMore = normalized.hasMore;
      }

      if (requestId !== this.currentRequestId) return;

      this.allItems = reset ? [...items] : [...this.allItems, ...items];
      this.totalItems = total;

      if (this.searchTerm) {
        // Server already filtered.
        this.filteredItems = [...this.allItems];
        this.renderOptions(this.filteredItems);
      } else {
        this.applyFilter();
      }

      logger.debug(`Loaded ${items.length} items. Total: ${this.allItems.length}/${total}`);
    } catch (error) {
      if (error.name === "AbortError") return;
      logger.error("Failed to load items", error);
      this.showError(error.message);
    } finally {
      if (requestId === this.currentRequestId) {
        this.isLoading = false;
        this.hideLoading();
        this.abortController = null;
      }
    }
  }

  normalizeResponse(response) {
    if (this.options.responseMapper) {
      const mapped = this.options.responseMapper(response);
      return {
        items: this.normalizeItems(mapped.items || mapped),
        total: mapped.total || mapped.items?.length || 0,
        hasMore: mapped.hasMore ?? false
      };
    }

    if (Array.isArray(response)) {
      return {
        items: this.normalizeItems(response),
        total: response.length,
        hasMore: false
      };
    }

    let items = null;
    let total = 0;
    let hasMore = false;

    const candidates = ["products", "items", "data", "results", "records"];
    for (const key of candidates) {
      if (Array.isArray(response[key])) {
        items = response[key];
        total = response.totalCount ?? response.total ?? response.recordsTotal ?? items.length;
        hasMore = response.hasMore ?? this.currentPage * this.options.pageSize < total;
        logger.debug(`Found items in response.${key} (${items.length})`);
        break;
      }
    }

    if (!items) {
      logger.warn(`No items array in response`, Object.keys(response));
      return { items: [], total: 0, hasMore: false };
    }

    return {
      items: this.normalizeItems(items),
      total,
      hasMore
    };
  }

  normalizeItems(items) {
    if (!Array.isArray(items)) return [];

    return items.map((item) => {
      if (this.options.itemMapper) {
        const mapped = this.options.itemMapper(item);
        return {
          value: mapped.value,
          label: mapped.label,
          original: item,
          ...item,
          ...mapped
        };
      }

      let value = null;
      for (const key of [
        "value",
        "id",
        "pdt_id",
        "product_id",
        "order_id",
        "user_id",
        "category_id",
        "uid",
        "key",
        "code"
      ]) {
        if (item[key] !== undefined && item[key] !== null) {
          value = item[key];
          break;
        }
      }

      let label = null;
      for (const key of ["label", "name", "title", "text", "display_name", "full_name"]) {
        if (item[key]) {
          label = item[key];
          break;
        }
      }

      if (!label) {
        if (item.sku && item.name) label = `${item.name} (${item.sku})`;
        else if (item.first_name && item.last_name) label = `${item.first_name} ${item.last_name}`;
        else if (item.order_number) label = `Order #${item.order_number}`;
        else if (item.invoice_number) label = `Invoice #${item.invoice_number}`;
        else if (value != null) label = String(value);
        else label = "Unnamed Item";
      }

      return { value, label, original: item, ...item };
    });
  }

  applyFilter() {
    if (!this.searchTerm.trim()) {
      this.filteredItems = [...this.allItems];
    } else {
      const needle = this.searchTerm.toLowerCase();
      this.filteredItems = this.allItems.filter((item) =>
        (item.label || item.name || item.title || "").toLowerCase().includes(needle)
      );
    }
    this.renderOptions(this.filteredItems);
  }

  renderOptions(items) {
    this.clearOptionsList();

    if (items.length === 0) {
      this.showEmptyState();
      return;
    }

    const fragment = document.createDocumentFragment();
    for (const item of items) {
      fragment.appendChild(this.createOptionElement(item));
    }
    this.optionsList.appendChild(fragment);

    if (this.options.enableInfiniteScroll && this.hasMore && !this.searchTerm) {
      this.setupInfiniteScroll();
    }
  }

  createOptionElement(item) {
    const li = document.createElement("li");
    li.className = "option-list__item";
    li.setAttribute("data-value", item.value);
    li.textContent = item.label;
    li.itemData = item;

    const handleClick = (e) => {
      e.stopPropagation();
      this.selectOption(li.itemData);
    };

    li.addEventListener("click", handleClick);
    this.optionHandlers.set(li, handleClick);

    return li;
  }

  selectOption(item) {
    this.selectedValue = item.value;
    this.selectedText = item.label;

    if (this.hiddenInput) {
      this.hiddenInput.value = this.selectedValue;
      this.hiddenInput.dispatchEvent(new Event("change", { bubbles: true }));
    }

    if (this.textSpan) {
      this.textSpan.textContent = this.selectedText;
      this.textSpan.classList.remove("placeholder");
    }

    this.button.classList.add("has-value");
    this.container.classList.add("has-value");
    if (this.clearButton) this.clearButton.style.display = "flex";

    this.container.dispatchEvent(
      new CustomEvent("select:change", {
        detail: {
          value: this.selectedValue,
          text: this.selectedText,
          item,
          fieldName: this.options.name || null
        },
        bubbles: true
      })
    );

    this.closeDropdown();
  }

  handleSearch(event) {
    clearTimeout(this.debounceTimer);
    this.searchTerm = event.target.value;

    if (this.abortController) {
      this.abortController.abort();
      this.currentRequestId++;
      this.isLoading = false;
      this.hideLoading();
    }

    this.debounceTimer = setTimeout(() => {
      this.currentPage = 1;

      if (this.options.dataSource && this.searchTerm) {
        this.hasFetchedData = true;
        this.loadItems(true);
        return;
      }

      if (!this.searchTerm) {
        // Clearing search — restore pre-search state if we ever fetched.
        if (this._backupAllItems) {
          this.allItems = this._backupAllItems;
          this.hasMore = this._backupHasMore;
          this.totalItems = this._backupTotal;
          this._backupAllItems = null;
          this._backupHasMore = null;
          this._backupTotal = null;
          this.filteredItems = [...this.allItems];
          this.renderOptions(this.filteredItems);
          return;
        }
        // No backup: static options or nothing fetched yet.
        if (this.allItems.length === 0 && this.options.dataSource) {
          this.hasFetchedData = false;
          this.lazyLoadDataIfNeeded();
          return;
        }
        this.applyFilter();
        return;
      }

      this.applyFilter();
    }, this.options.searchDebounceMs);
  }

  setupInfiniteScroll() {
    this.optionsList.removeEventListener("scroll", this.handleScroll);
    this.optionsList.addEventListener("scroll", this.handleScroll);
  }

  handleScroll() {
    if (this.isLoading || !this.hasMore || this.searchTerm) return;
    if (this.scrollThrottle) return;

    this.scrollThrottle = requestAnimationFrame(() => {
      const { scrollTop, scrollHeight, clientHeight } = this.optionsList;
      const threshold = Math.max(200, clientHeight * 0.3);
      if (scrollTop + clientHeight >= scrollHeight - threshold) {
        if (!this.isLoading && this.hasMore) {
          this.currentPage++;
          this.loadItems(false);
        }
      }
      this.scrollThrottle = null;
    });
  }

  openDropdown() {
    if (this.isOpen) return;
    this.body?.classList.add("open");
    this.dropdown?.classList.add("is-open");
    this.isOpen = true;

    this.lazyLoadDataIfNeeded();

    if (this.options.enableSearch && this.searchInput) {
      setTimeout(() => this.searchInput.focus(), 100);
    }
  }

  closeDropdown() {
    if (!this.isOpen) return;
    this.body?.classList.remove("open");
    this.dropdown?.classList.remove("is-open");
    this.isOpen = false;
  }

  handleToggle(e) {
    e.preventDefault();
    e.stopPropagation();
    this.isOpen ? this.closeDropdown() : this.openDropdown();
  }

  handleOutsideClick(e) {
    if (this.isOpen && this.container && !this.container.contains(e.target)) {
      this.closeDropdown();
    }
  }

  handleEscape(e) {
    if (e.key === "Escape" && this.isOpen) this.closeDropdown();
  }

  reset() {
    this.selectedValue = null;
    this.selectedText = null;

    if (this.hiddenInput) this.hiddenInput.value = "";
    if (this.textSpan) {
      this.textSpan.textContent = this.options.placeholder;
      this.textSpan.classList.add("placeholder");
    }

    this.button?.classList.remove("has-value");
    this.container?.classList.remove("has-value");
    if (this.clearButton) this.clearButton.style.display = "none";

    this.searchTerm = "";
    if (this.searchInput) this.searchInput.value = "";

    if (this._backupAllItems) {
      this.allItems = this._backupAllItems;
      this.hasMore = this._backupHasMore;
      this.totalItems = this._backupTotal;
      this._backupAllItems = null;
      this._backupHasMore = null;
      this._backupTotal = null;
      this.filteredItems = [...this.allItems];
      this.renderOptions(this.filteredItems);
    } else {
      this.applyFilter();
    }
    this.closeDropdown();

    this.container?.dispatchEvent(
      new CustomEvent("select:reset", {
        detail: { fieldName: this.options.name || null },
        bubbles: true
      })
    );
  }

  clearOptionsList() {
    this.optionHandlers.forEach((handler, item) => {
      item.removeEventListener("click", handler);
    });
    this.optionHandlers.clear();
    if (this.optionsList) this.optionsList.innerHTML = "";
  }

  showLoading() {
    if (this.optionsList.children.length === 0) {
      const li = document.createElement("li");
      li.className = "option-list__item option-list__item--loading";
      li.textContent = this.options.loadingMessage;
      this.optionsList.appendChild(li);
    }
  }

  hideLoading() {
    const loading = this.optionsList.querySelector(".option-list__item--loading");
    if (loading) loading.remove();
  }

  showEmptyState() {
    const li = document.createElement("li");
    li.className = "option-list__item option-list__item--empty";
    li.textContent = this.options.emptyMessage;
    this.optionsList.appendChild(li);
  }

  showError(message) {
    const li = document.createElement("li");
    li.className = "option-list__item option-list__item--error";
    li.textContent = `Error: ${message}`;
    this.optionsList.appendChild(li);
    setTimeout(() => li.remove(), 3000);
  }

  destroy() {
    this.button?.removeEventListener("click", this.handleToggle);
    document.removeEventListener("click", this.handleOutsideClick);
    document.removeEventListener("keydown", this.handleEscape);
    this.searchInput?.removeEventListener("input", this.handleSearch);
    this.clearButton?.removeEventListener("click", this.handleClear);

    if (this._boundRequestReset && this.container) {
      this.container.removeEventListener("select:request-reset", this._boundRequestReset);
    }

    this.abortController?.abort();
    clearTimeout(this.debounceTimer);
    if (this.scrollThrottle) cancelAnimationFrame(this.scrollThrottle);

    this.clearOptionsList();
    if (this.container) delete this.container.customSelectInstance;
  }
}
