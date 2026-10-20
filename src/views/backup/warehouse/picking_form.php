<!-- stock-picking-form.html -->
<form id="stockPickingForm" class="stock-form stock-form--picking" action="/admin/inventory/picking" method="POST"
    novalidate>

    <input type="hidden" name="csrfToken" value="">
    <input type="hidden" name="order_id" value="12345">

    <!-- ============================================ -->
    <!-- SECTION 1: Picking Header                    -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--header">
        <legend class="form-section__legend">
            <span class="form-section__icon">🎯</span>
            Order Picking
        </legend>
        <p class="form-section__description">
            Pick items to fulfill order #ORD-20260827-00042
        </p>

        <div class="order-summary-box">
            <div class="order-summary-box__info">
                <div class="order-summary-box__field">
                    <span class="order-summary-box__label">Order Date:</span>
                    <span class="order-summary-box__value">2026-08-27 10:30:00</span>
                </div>
                <div class="order-summary-box__field">
                    <span class="order-summary-box__label">Customer:</span>
                    <span class="order-summary-box__value">Sarah Johnson</span>
                </div>
                <div class="order-summary-box__field">
                    <span class="order-summary-box__label">Priority:</span>
                    <span class="order-summary-box__value order-priority--high">High</span>
                </div>
                <div class="order-summary-box__field">
                    <span class="order-summary-box__label">Shipping:</span>
                    <span class="order-summary-box__value">Express</span>
                </div>
            </div>
            <div class="order-summary-box__status">
                <span class="badge badge--pending">Awaiting Picking</span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 2: Items to Pick                     -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--items">
        <legend class="form-section__legend">
            <span class="form-section__icon">📋</span>
            Items to Pick
        </legend>
        <p class="form-section__description">
            Scan or select items to pick from the warehouse.
        </p>

        <!-- Scanner Input -->
        <div class="scanner-input">
            <div class="input-field input-field--text">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="barcode_scanner" name="barcode"
                            placeholder=" " autofocus>
                        <label class="input-field__label" for="barcode_scanner">Scan Barcode / SKU</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Scan a barcode or enter SKU to mark item as picked</span>
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>

        <!-- Picking List -->
        <div class="picking-list">
            <table class="table table--picking">
                <thead>
                    <tr>
                        <th class="col-sku">SKU</th>
                        <th class="col-product">Product</th>
                        <th class="col-location">Location</th>
                        <th class="col-required">Required</th>
                        <th class="col-picked">Picked</th>
                        <th class="col-status">Status</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="picking-item picking-item--pending" data-item-id="1">
                        <td class="col-sku">LAP-001-BLK</td>
                        <td class="col-product">Premium Laptop X1</td>
                        <td class="col-location">A-12-01</td>
                        <td class="col-required">1</td>
                        <td class="col-picked">
                            <input type="number" class="input-picked" value="0" min="0" max="1">
                        </td>
                        <td class="col-status">
                            <span class="badge badge--pending">Pending</span>
                        </td>
                        <td class="col-actions">
                            <button type="button" class="btn btn--sm btn--success pick-item-btn">
                                <span class="btn__label">Pick</span>
                            </button>
                        </td>
                    </tr>
                    <tr class="picking-item picking-item--pending" data-item-id="2">
                        <td class="col-sku">MON-001-27</td>
                        <td class="col-product">Ultra HD Monitor 27"</td>
                        <td class="col-location">B-03-05</td>
                        <td class="col-required">2</td>
                        <td class="col-picked">
                            <input type="number" class="input-picked" value="0" min="0" max="2">
                        </td>
                        <td class="col-status">
                            <span class="badge badge--pending">Pending</span>
                        </td>
                        <td class="col-actions">
                            <button type="button" class="btn btn--sm btn--success pick-item-btn">
                                <span class="btn__label">Pick</span>
                            </button>
                        </td>
                    </tr>
                    <tr class="picking-item picking-item--pending" data-item-id="3">
                        <td class="col-sku">KEY-001-MEC</td>
                        <td class="col-product">Mechanical Keyboard RGB</td>
                        <td class="col-location">C-08-03</td>
                        <td class="col-required">3</td>
                        <td class="col-picked">
                            <input type="number" class="input-picked" value="0" min="0" max="3">
                        </td>
                        <td class="col-status">
                            <span class="badge badge--pending">Pending</span>
                        </td>
                        <td class="col-actions">
                            <button type="button" class="btn btn--sm btn--success pick-item-btn">
                                <span class="btn__label">Pick</span>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Progress Summary -->
        <div class="picking-progress">
            <div class="picking-progress__bar">
                <div class="picking-progress__fill" style="width: 33%;">
                    <span class="picking-progress__text">1 of 3 items picked</span>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 3: Picker Information                -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--picker">
        <legend class="form-section__legend">
            <span class="form-section__icon">👤</span>
            Picker Information
        </legend>

        <div class="form-grid form-grid--two-columns">
            <!-- Picker Name -->
            <div class="input-field input-field--text is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="picker_name" name="picker_name" value=""
                            placeholder=" " required>
                        <label class="input-field__label" for="picker_name">Picker Name</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                </div>
            </div>

            <!-- Pick Date -->
            <div class="input-field input-field--datetime is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="datetime-local" class="input-field__input" id="pick_date" name="pick_date" value=""
                            required>
                        <label class="input-field__label" for="pick_date">Pick Date & Time</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 4: Form Actions                     -->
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
                    <svg class="icon" view-box="0 0 24 24" aria-label="Complete" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-check"></use>
                    </svg>
                </span>
                <span class="btn__label">Complete Picking</span>
            </button>
        </div>
    </div>
</form>