<!-- stock-transfer-form.html -->
<form id="stockTransferForm" class="stock-form stock-form--transfer" action="/admin/inventory/transfer" method="POST"
    novalidate>

    <input type="hidden" name="csrfToken" value="">

    <!-- ============================================ -->
    <!-- SECTION 1: Transfer Header                   -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--header">
        <legend class="form-section__legend">
            <span class="form-section__icon">🔄</span>
            Stock Transfer
        </legend>
        <p class="form-section__description">
            Transfer stock between warehouses.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- From Warehouse -->
            <div class="input-field input-field--select is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="from_warehouse" name="from_warehouse" required>
                            <option value="">Select Source Warehouse</option>
                            <option value="1">Main Warehouse - Paris (WH-PAR-01)</option>
                            <option value="2">Secondary Warehouse - Lyon (WH-LYO-01)</option>
                            <option value="3">Berlin Distribution Center (WH-BER-01)</option>
                        </select>
                        <label class="input-field__label" for="from_warehouse">From Warehouse</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Source warehouse where stock is currently held</span>
                    <span class="input-field__error"></span>
                </div>
            </div>

            <!-- To Warehouse -->
            <div class="input-field input-field--select is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <select class="input-field__input" id="to_warehouse" name="to_warehouse" required>
                            <option value="">Select Destination Warehouse</option>
                            <option value="2">Secondary Warehouse - Lyon (WH-LYO-01)</option>
                            <option value="3">Berlin Distribution Center (WH-BER-01)</option>
                            <option value="4">London Fulfillment Center (WH-LON-01)</option>
                        </select>
                        <label class="input-field__label" for="to_warehouse">To Warehouse</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Destination warehouse</span>
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>

        <!-- Transfer Reason -->
        <div class="input-field input-field--select is-required">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <select class="input-field__input" id="transfer_reason" name="transfer_reason" required>
                        <option value="">Select Transfer Reason</option>
                        <option value="stock_rebalance">Stock Rebalancing</option>
                        <option value="order_fulfillment">Order Fulfillment</option>
                        <option value="return_to_supplier">Return to Supplier</option>
                        <option value="warehouse_consolidation">Warehouse Consolidation</option>
                    </select>
                    <label class="input-field__label" for="transfer_reason">Transfer Reason</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Reason for this stock transfer</span>
                <span class="input-field__error"></span>
            </div>
        </div>

        <!-- Transfer Items -->
        <div class="transfer-item-row">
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

                <!-- Available Stock -->
                <div class="input-field input-field--number">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="number" class="input-field__input" id="available_stock_0"
                                name="items[0][available_stock]" value="" placeholder=" " readonly>
                            <label class="input-field__label" for="available_stock_0">Available Stock</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Transfer Quantity -->
                <div class="input-field input-field--number is-required">
                    <div class="input-field__body">
                        <div class="input-field__input-container">
                            <input type="number" class="input-field__input" id="transfer_quantity_0"
                                name="items[0][transfer_quantity]" value="" placeholder=" " required min="1">
                            <label class="input-field__label" for="transfer_quantity_0">Transfer Quantity</label>
                        </div>
                    </div>
                    <div class="input-field__footer">
                        <span class="input-field__helper">Quantity to transfer</span>
                        <span class="input-field__error"></span>
                    </div>
                </div>

                <!-- Add Button -->
                <div class="transfer-item-row__actions">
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

        <!-- Transfer Items List -->
        <div class="transfer-items-list">
            <table class="table table--items">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Available Stock</th>
                        <th>Transfer Quantity</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="transfer-items-body">
                    <!-- Items will be added dynamically -->
                </tbody>
            </table>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 2: Form Actions                     -->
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
                    <svg class="icon" view-box="0 0 24 24" aria-label="Transfer" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-transfer"></use>
                    </svg>
                </span>
                <span class="btn__label">Start Transfer</span>
            </button>
        </div>
    </div>
</form>