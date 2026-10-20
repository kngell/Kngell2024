import BrowserLogger from "js/core/utils/BrowserLogger";

const logger = new BrowserLogger("ProductCard");

export default class ProductCard {
  constructor(selector, options = {}) {
    this.selector = selector;
    this.container = document.querySelector(selector);
    this._destroyed = false;
    this._suppressResetClear = false;

    this.options = {
      emptyTitle: options.emptyTitle || "No product selected",
      emptyMessage: options.emptyMessage || "Select a product to view details",
      customSelectSelector: options.customSelectSelector || ".input-field.custom-select",
      fieldName: options.fieldName || "product_id",
      autoSync: options.autoSync !== false,
      ...options
    };

    this.currentProduct = null;

    if (!this.container) {
      logger.error(`ProductCard container not found: ${selector}`);
      return;
    }

    this.productCard = this.container.querySelector(".product-card");
    this.imgContainer = this.container.querySelector(".img-container");
    this.title = this.container.querySelector(".product-info__title");
    this.sku = this.container.querySelector(".product-info__sku");
    this.shortDescription = this.container.querySelector(".product-info__short-description");
    this.removeBtn = this.container.querySelector("[data-remove-product='true']");

    this.handleRemove = this.handleRemove.bind(this);
    this.handleCustomSelectChange = this.handleCustomSelectChange.bind(this);
    this.handleCustomSelectReset = this.handleCustomSelectReset.bind(this);

    this.init();
  }

  init() {
    if (!this.container) return;

    if (this.removeBtn) {
      this.removeBtn.addEventListener("click", this.handleRemove);
    }

    if (this.options.autoSync) this.subscribeToCustomSelect();

    const hasServerData = this.hasServerRenderedData();
    if (hasServerData) {
      this.currentProduct = this.extractProductFromDOM();
      logger.debug("Using server-rendered product", this.currentProduct);
      if (this.productCard && !this.productCard.classList.contains("is-visible")) {
        this.productCard.classList.add("is-visible");
        this.productCard.classList.remove("is-empty");
      }
    } else {
      this.setEmptyState();
    }

    logger.debug("ProductCard initialized", { hasServerData });
  }

  hasServerRenderedData() {
    if (!this.productCard) return false;
    const hasVisible = this.productCard.classList.contains("is-visible");
    const titleText = this.title?.textContent || "";
    const skuText = this.sku?.textContent || "";
    const hasContent =
      titleText !== this.options.emptyTitle &&
      skuText !== this.options.emptyMessage &&
      titleText !== "";
    return hasVisible || hasContent;
  }

  extractProductFromDOM() {
    const id = this.productCard?.getAttribute("data-product-id") || null;
    const titleText = this.title?.textContent || "";
    const skuText = (this.sku?.textContent || "").replace(/^SKU:\s*/, "");
    const desc = this.shortDescription?.textContent || "";

    return {
      value: id,
      id,
      name: titleText,
      label: titleText,
      sku: skuText,
      description: desc,
      short_description: desc,
      image: this.extractImageFromDOM()
    };
  }

  /**
   * If the server already placed an <img> in .img-container, use it as the
   * current image. If it placed inline SVG (no-image fallback), we don't
   * treat that as a "product has an image" signal — return null.
   */
  extractImageFromDOM() {
    if (!this.imgContainer) return null;
    const img = this.imgContainer.querySelector("img");
    if (img?.src && !img.src.includes("placeholder")) return img.src;
    return null;
  }

  subscribeToCustomSelect() {
    document.addEventListener("select:change", this.handleCustomSelectChange);
    document.addEventListener("select:reset", this.handleCustomSelectReset);
  }

  handleCustomSelectChange(event) {
    const { item, fieldName } = event.detail || {};
    if (fieldName && fieldName !== this.options.fieldName) return;
    if (item?.value) this.render(item);
    else this.clear();
  }

  handleCustomSelectReset(event) {
    if (this._destroyed) return;
    if (this._suppressResetClear) {
      this._suppressResetClear = false;
      return;
    }
    const fieldName = event?.detail?.fieldName;
    if (fieldName && fieldName !== this.options.fieldName) return;
    if (!this.hasProduct()) return;
    this.clear();
  }

  setEmptyState() {
    if (this.productCard) {
      this.productCard.classList.remove("is-visible");
      this.productCard.classList.add("is-empty");
    }
    if (this.title) this.title.textContent = this.options.emptyTitle;
    if (this.sku) this.sku.textContent = this.options.emptyMessage;
    if (this.shortDescription) this.shortDescription.textContent = "";
    if (this.imgContainer) this.renderFallbackImage();
    this.currentProduct = null;
  }

  setVisibleState() {
    if (this.productCard) {
      this.productCard.classList.remove("is-empty");
      this.productCard.classList.add("is-visible");
    }
  }

  /**
   * Only syncs product_id here. Add other hidden fields when the
   * corresponding <input name="..."> exists in the form.
   */
  syncHiddenFields(productData) {
    const form = this.container?.closest("form") || document.querySelector("form");
    if (!form) return;

    const idField = form.querySelector(`[name="${this.options.fieldName}"]`);
    if (idField && productData.value != null) {
      idField.value = productData.value;
      idField.dispatchEvent(new Event("change", { bubbles: true }));
    }
  }

  clearHiddenFields() {
    const form = this.container?.closest("form") || document.querySelector("form");
    if (!form) return;

    const idField = form.querySelector(`[name="${this.options.fieldName}"]`);
    if (idField) {
      idField.value = "";
      idField.dispatchEvent(new Event("change", { bubbles: true }));
    }
  }

  render(productData) {
    if (!productData || !productData.value) {
      this.clear();
      return;
    }

    this.currentProduct = productData;
    this.setVisibleState();

    if (this.title) {
      this.title.textContent = productData.name || productData.label || "";
    }
    if (this.sku) {
      this.sku.textContent = productData.sku ? `SKU: ${productData.sku}` : "";
    }
    if (this.shortDescription) {
      this.shortDescription.textContent =
        productData.short_description || productData.description || "";
    }

    this.renderImage(productData.image || productData.image_url || productData.main_image);
    this.syncHiddenFields(productData);

    this.dispatchEvent("product-card:rendered", {
      product: this.currentProduct
    });
  }

  /**
   * Image renderer. Handles three cases:
   *   1. Inline SVG string  → inject as innerHTML (server fallback when no image)
   *   2. Raster/URL string  → <img src="...">
   *   3. Empty/undefined    → local fallback SVG
   *
   * (No .svg fetch handling — your server sends either a full SVG string
   * or a raster URL, never a URL to an .svg file.)
   */
  renderImage(image) {
    if (!this.imgContainer) return;
    this.imgContainer.innerHTML = "";

    if (!image) {
      this.renderFallbackImage();
      return;
    }

    if (typeof image === "string" && image.trim().startsWith("<svg")) {
      this.imgContainer.innerHTML = image;
      return;
    }

    const img = document.createElement("img");
    img.className = "image";
    img.src = image;
    img.alt = this.title?.textContent || "Product Image";
    img.onerror = () => this.renderFallbackImage();
    this.imgContainer.appendChild(img);
  }

  /**
   * Client-side fallback used only when the card is genuinely empty
   * (no selection, or image missing at render time). Server normally
   * provides its own SVG via renderImage() when a product has no image.
   */
  renderFallbackImage() {
    if (!this.imgContainer) return;
    const iconClass = this.currentProduct ? "img" : "placeholder";
    this.imgContainer.innerHTML = `
      <svg class="icon ${iconClass}" aria-label="${
        this.currentProduct ? "Product with main image" : "No Product Selected"
      }" role="img">
        <use href="/public/assets/img/icons-sprite.svg#icon-image"></use>
      </svg>
    `;
  }

  clear() {
    const previous = this.currentProduct;
    this.setEmptyState();
    this.clearHiddenFields();
    this.dispatchEvent("product-card:cleared", { previousProduct: previous });
  }

  handleRemove(event) {
    event?.preventDefault?.();
    event?.stopPropagation?.();

    const previous = this.currentProduct;
    this.clear();

    // Ask CustomSelect to reset. Suppress the incoming select:reset for
    // our field so we don't clear() twice.
    this._suppressResetClear = true;
    const container = document.querySelector(this.options.customSelectSelector);
    if (container) {
      container.dispatchEvent(new CustomEvent("select:request-reset", { bubbles: true }));
    } else {
      document.dispatchEvent(
        new CustomEvent("select:request-reset", {
          bubbles: true,
          detail: { fieldName: this.options.fieldName }
        })
      );
    }
    // Safety: drop suppression next tick if no reset event fires.
    setTimeout(() => {
      this._suppressResetClear = false;
    }, 0);

    this.dispatchEvent("product-card:remove", {
      originalElement: this.container,
      removedProduct: previous
    });
  }

  dispatchEvent(name, detail = {}) {
    if (!this.container) return;
    this.container.dispatchEvent(new CustomEvent(name, { bubbles: true, detail }));
  }

  hasProduct() {
    return this.currentProduct !== null;
  }

  unsubscribeFromCustomSelect() {
    document.removeEventListener("select:change", this.handleCustomSelectChange);
    document.removeEventListener("select:reset", this.handleCustomSelectReset);
  }

  destroy() {
    if (this._destroyed) return;
    this._destroyed = true;

    this.unsubscribeFromCustomSelect();
    if (this.removeBtn) {
      this.removeBtn.removeEventListener("click", this.handleRemove);
    }
    if (this.container) this.clear();
  }
}
