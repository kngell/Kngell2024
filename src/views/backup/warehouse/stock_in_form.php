<form id="stockReceiveForm" class="stock-form stock-form--receive" action="/admin/inventory/receive" method="POST"
    enctype="multipart/form-data" novalidate>

    <input type="hidden" name="csrfToken" value="">
    <input type="hidden" name="receive_type" value="purchase_order">

    <!-- ============================================ -->
    <!-- SECTION 1: Receive Header                    -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--header">
        <legend class="form-section__legend">
            <span class="form-section__icon">📦</span>
            Receive Stock
        </legend>
        <p class="form-section__description">
            Receive products from a purchase order or return.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Reference Type -->
            <div class="input-field input-field--select is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="reference_type" name="reference_type" required>
                            <option value="">Select Reference Type</option>

                            <!-- === ORDER RELATED === -->
                            <optgroup label="Orders">
                                <option value="order">Customer Order</option>
                                <option value="return">Customer Return</option>
                                <option value="rma">Return Authorization (RMA)</option>
                                <option value="exchange">Exchange Order</option>
                            </optgroup>

                            <!-- === PURCHASE RELATED === -->
                            <optgroup label="Purchasing">
                                <option value="purchase_order">Purchase Order</option>
                                <option value="supplier_return">Supplier Return</option>
                                <option value="supplier_credit">Supplier Credit Note</option>
                            </optgroup>

                            <!-- === INVENTORY OPERATIONS === -->
                            <optgroup label="Inventory">
                                <option value="transfer">Warehouse Transfer</option>
                                <option value="adjustment">Stock Adjustment</option>
                                <option value="cycle_count">Cycle Count</option>
                                <option value="physical_inventory">Physical Inventory</option>
                            </optgroup>

                            <!-- === SYSTEM/INTEGRATION === -->
                            <optgroup label="System & Integrations">
                                <option value="api_sync">API Sync</option>
                                <option value="csv_import">CSV Import</option>
                                <option value="system_auto">System Auto-Adjustment</option>
                                <option value="shopify_order">Shopify Order</option>
                                <option value="amazon_order">Amazon Order</option>
                            </optgroup>

                            <!-- === MISC === -->
                            <optgroup label="Other">
                                <option value="damage">Damage Report</option>
                                <option value="theft">Theft/Loss</option>
                                <option value="write_off">Write Off</option>
                                <option value="other">Other</option>
                            </optgroup>
                        </select>
                        <label class="input-field__label" for="reference_type">Reference Type</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Source document type for this movement</span>
                    <span class="input-field__error"></span>
                </div>
            </div>

            <!-- Reference Number -->
            <div class="input-field input-field--text is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="reference_number" name="reference_number"
                            value="" placeholder=" " required>
                        <label class="input-field__label" for="reference_number">Reference Number</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">PO number, RMA number, or transfer reference</span>
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>

        <!-- Warehouse -->
        <div class="input-field input-field--select is-required">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <select class="input-field__input" id="warehouse_id" name="warehouse_id" required>
                        <option value="">Select Warehouse</option>
                        <option value="1">Main Warehouse - Paris (WH-PAR-01)</option>
                        <option value="2">Secondary Warehouse - Lyon (WH-LYO-01)</option>
                        <option value="3">Berlin Distribution Center (WH-BER-01)</option>
                        <option value="4">London Fulfillment Center (WH-LON-01)</option>
                    </select>
                    <label class="input-field__label" for="warehouse_id">Receiving Warehouse</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Where the stock will be stored</span>
                <span class="input-field__error"></span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 2: Items to Receive                  -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--items">
        <legend class="form-section__legend">
            <span class="form-section__icon">📋</span>
            Items to Receive
        </legend>
        <p class="form-section__description">
            Add items you are receiving. Scan or enter product details.
        </p>

        <!-- Add Item Row -->
        <div class="receive-item-row">
            <div class="form-grid form-grid--four-columns">
                <!-- Product Search -->
                <div class="input-field input-field--text is-required">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="text" class="input-field__input product-search" id="product_search"
                                placeholder=" " data-search-url="/api/products/search">
                            <label class="input-field__label" for="product_search">Search Product</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__helper">Type to search by name or SKU</span>
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Product ID (hidden) -->
                <input type="hidden" name="items[0][product_id]" class="product-id" value="">

                <!-- Received Quantity -->
                <div class="input-field input-field--number is-required">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="number" class="input-field__input" id="quantity_0" name="items[0][quantity]"
                                value="1" placeholder=" " min="1" required>
                            <label class="input-field__label" for="quantity_0">Quantity</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Condition -->
                <div class="input-field input-field--select">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <select class="input-field__input" id="condition_0" name="items[0][condition]">
                                <option value="new">New</option>
                                <option value="refurbished">Refurbished</option>
                                <option value="used">Used</option>
                                <option value="damaged">Damaged</option>
                            </select>
                            <label class="input-field__label" for="condition_0">Condition</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Add Button -->
                <div class="receive-item-row__actions">
                    <button type="button" class="btn btn--md btn--primary add-item-btn">
                        <span class="btn__icon">
                            <svg class="icon" view-box="0 0 24 24" aria-label="Add" role="img">
                                <use href="/public/assets/img/icons-sprite.svg#icon-plus"></use>
                            </svg>
                        </span>
                        <span class="btn__label">Add Item</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Items List -->
        <div class="receive-items-list">
            <table class="table table--items">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Condition</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="receive-items-body">
                    <!-- Items will be added dynamically -->
                </tbody>
            </table>
        </div>

        <!-- Empty State -->
        <div class="receive-items-empty" id="receive-items-empty">
            <p class="empty-state__icon">📦</p>
            <p class="empty-state__text">No items added yet. Search and add products above.</p>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 3: Quality Inspection                -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--quality">
        <legend class="form-section__legend">
            <span class="form-section__icon">🔍</span>
            Quality Inspection
        </legend>
        <p class="form-section__description">
            Record the quality status of received items.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Overall Quality -->
            <div class="input-field input-field--select is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="quality_status" name="quality_status" required>
                            <option value="">Select Quality Status</option>
                            <option value="passed">Passed - All items acceptable</option>
                            <option value="partial">Partial - Some items damaged</option>
                            <option value="failed">Failed - Significant issues found</option>
                            <option value="pending">Pending - Further inspection needed</option>
                        </select>
                        <label class="input-field__label" for="quality_status">Quality Status</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Overall quality assessment of this receipt</span>
                    <span class="input-field__error"></span>
                </div>
            </div>

            <!-- Inspection Date -->
            <div class="input-field input-field--date is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="date" class="input-field__input" id="inspection_date" name="inspection_date"
                            value="" required>
                        <label class="input-field__label" for="inspection_date">Inspection Date</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>

        <!-- Inspection Notes -->
        <div class="input-field input-field--textarea">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <textarea class="input-field__input" id="quality_notes" name="quality_notes" placeholder=" "
                        rows="3" maxlength="500"></textarea>
                    <label class="input-field__label" for="quality_notes">Quality Notes</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Any issues, defects, or special notes about quality</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/500</span>
            </div>
        </div>

        <!-- Attachment -->
        <div class="input-field input-field--file">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <input type="file" class="input-field__input" id="attachment" name="attachment"
                        accept="image/*,.pdf">
                    <label class="input-field__label" for="attachment">Attach Inspection Report</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Upload inspection photos or documents (PDF, JPG, PNG)</span>
                <span class="input-field__error"></span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 4: Additional Information            -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--additional">
        <legend class="form-section__legend">
            <span class="form-section__icon">📝</span>
            Additional Information
        </legend>

        <!-- Receive Notes -->
        <div class="input-field input-field--textarea">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <textarea class="input-field__input" id="notes" name="notes" placeholder=" " rows="3"
                        maxlength="500"></textarea>
                    <label class="input-field__label" for="notes">Receive Notes</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Additional notes about this receipt</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/500</span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 5: Form Actions                     -->
    <!-- ============================================ -->
    <div class="form-actions">
        <div class="form-actions__left">
            <button type="button" class="btn btn--md btn--secondary" onclick="window.history.back()">
                <span class="btn__label">Cancel</span>
            </button>
        </div>
        <div class="form-actions__right">
            <button type="submit" class="btn btn--md btn--primary">
                <span class="btn__icon">
                    <svg class="icon" view-box="0 0 24 24" aria-label="Receive" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-check"></use>
                    </svg>
                </span>
                <span class="btn__label">Receive Stock</span>
            </button>
        </div>
    </div>
</form>