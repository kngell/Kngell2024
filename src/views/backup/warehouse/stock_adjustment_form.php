<!-- stock-adjustment-form.html -->
<form id="stockAdjustmentForm" class="stock-form stock-form--adjustment" action="/admin/inventory/adjust" method="POST"
    novalidate>

    <input type="hidden" name="csrfToken" value="">

    <!-- ============================================ -->
    <!-- SECTION 1: Adjustment Header                 -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--header">
        <legend class="form-section__legend">
            <span class="form-section__icon">✏️</span>
            Stock Adjustment
        </legend>
        <p class="form-section__description">
            Adjust inventory levels due to damage, loss, or cycle count corrections.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Adjustment Type -->
            <div class="input-field input-field--select is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="adjustment_type" name="adjustment_type" required>
                            <option value="">Select Adjustment Type</option>
                            <option value="damage">Damage</option>
                            <option value="loss">Loss / Theft</option>
                            <option value="cycle_count">Cycle Count Correction</option>
                            <option value="return">Return to Supplier</option>
                            <option value="write_off">Write Off</option>
                            <option value="disposal">Disposal</option>
                        </select>
                        <label class="input-field__label" for="adjustment_type">Adjustment Type</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Reason for the stock adjustment</span>
                    <span class="input-field__error"></span>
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
                        </select>
                        <label class="input-field__label" for="warehouse_id">Warehouse</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>

        <!-- Adjust Items Section -->
        <div class="adjustment-item-row">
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
                        <span class="input-field__helper">Search by name or SKU</span>
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <input type="hidden" name="items[0][product_id]" class="product-id" value="">

                <!-- Current Stock -->
                <div class="input-field input-field--number">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="number" class="input-field__input" id="current_stock_0"
                                name="items[0][current_stock]" value="" placeholder=" " readonly>
                            <label class="input-field__label" for="current_stock_0">Current Stock</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Adjustment Quantity -->
                <div class="input-field input-field--number is-required">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="number" class="input-field__input" id="adjustment_quantity_0"
                                name="items[0][adjustment_quantity]" value="" placeholder=" " required step="1">
                            <label class="input-field__label" for="adjustment_quantity_0">Adjustment</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__helper">Negative for decrease, positive for increase</span>
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Add Button -->
                <div class="adjustment-item-row__actions">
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

        <!-- Adjustment Items List -->
        <div class="adjustment-items-list">
            <table class="table table--items">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Current Stock</th>
                        <th>Adjustment</th>
                        <th>New Stock</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adjustment-items-body">
                    <!-- Items will be added dynamically -->
                </tbody>
            </table>
        </div>

        <!-- Empty State -->
        <div class="adjustment-items-empty" id="adjustment-items-empty">
            <p class="empty-state__icon">📦</p>
            <p class="empty-state__text">No items added yet. Search and add products above.</p>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 2: Reason & Approval                -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--reason">
        <legend class="form-section__legend">
            <span class="form-section__icon">📋</span>
            Reason & Approval
        </legend>

        <!-- Reason -->
        <div class="input-field input-field--textarea is-required">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <textarea class="input-field__input" id="reason" name="reason" placeholder=" " rows="3"
                        maxlength="500" required></textarea>
                    <label class="input-field__label" for="reason">Adjustment Reason</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Detailed explanation for the stock adjustment</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/500</span>
            </div>
        </div>

        <div class="form-grid form-grid--two-columns">
            <!-- Approval Required -->
            <div class="input-field input-field--checkbox">
                <label class="input-field__checkbox input-field__checkbox--single">
                    <input type="checkbox" class="input-field__checkbox-input" id="approval_required"
                        name="approval_required">
                    <span class="input-field__checkbox-custom"></span>
                    <span class="input-field__checkbox-label">
                        <strong>Requires Approval</strong>
                        <small class="checkbox-label__helper">Manager approval needed for this adjustment</small>
                    </span>
                </label>
            </div>

            <!-- Approved By -->
            <div class="input-field input-field--select">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="approved_by" name="approved_by">
                            <option value="">Select Approver</option>
                            <option value="1">Sarah Johnson</option>
                            <option value="2">Michael Brown</option>
                            <option value="3">Emma Wilson</option>
                        </select>
                        <label class="input-field__label" for="approved_by">Approved By</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Manager who approved this adjustment</span>
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 3: Form Actions                     -->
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
                    <svg class="icon" view-box="0 0 24 24" aria-label="Apply" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-save"></use>
                    </svg>
                </span>
                <span class="btn__label">Apply Adjustment</span>
            </button>
        </div>
    </div>
</form>