<!-- warehouse-form.html -->
<form id="warehouseForm" class="warehouse-form" data-validate="true" data-validation-rules="warehouseRules"
    action="/admin/warehouse/save" method="POST" enctype="multipart/form-data" novalidate>

    <!-- CSRF Token -->
    <input type="hidden" name="csrfToken" value="">
    <input type="hidden" name="id" value="">

    <!-- ============================================ -->
    <!-- SECTION 1: Basic Information                  -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--basic">
        <legend class="form-section__legend">
            <span class="form-section__icon">🏢</span>
            Basic Information
        </legend>
        <p class="form-section__description">
            Enter the basic details for the warehouse.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Warehouse Name -->
            <div class="input-field input-field--text is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="warehouse_name" name="name" value=""
                            placeholder=" " required maxlength="100" autofocus>
                        <label class="input-field__label" for="warehouse_name">Warehouse Name</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Enter a descriptive name for the warehouse</span>
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/100</span>
                </div>
            </div>

            <!-- Warehouse Code -->
            <div class="input-field input-field--text is-required">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="warehouse_code" name="code" value=""
                            placeholder=" " required maxlength="20" pattern="[A-Z0-9\-_]+">
                        <label class="input-field__label" for="warehouse_code">Warehouse Code</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Unique identifier (e.g., WH-PAR-01)</span>
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/20</span>
                </div>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 2: Address Information                -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--address">
        <legend class="form-section__legend">
            <span class="form-section__icon">📍</span>
            Address Information
        </legend>
        <p class="form-section__description">
            Provide the physical address of the warehouse.
        </p>

        <!-- Address Line 1 -->
        <div class="input-field input-field--text">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <input type="text" class="input-field__input" id="address_line1" name="address_line1" value=""
                        placeholder=" " maxlength="255">
                    <label class="input-field__label" for="address_line1">Address Line 1</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Street address, P.O. box, company name</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/255</span>
            </div>
        </div>

        <!-- Address Line 2 -->
        <div class="input-field input-field--text">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <input type="text" class="input-field__input" id="address_line2" name="address_line2" value=""
                        placeholder=" " maxlength="255">
                    <label class="input-field__label" for="address_line2">Address Line 2</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Apartment, suite, unit, building, floor</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/255</span>
            </div>
        </div>

        <div class="form-grid form-grid--three-columns">
            <!-- City -->
            <div class="input-field input-field--text">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="city" name="city" value="" placeholder=" "
                            maxlength="100">
                        <label class="input-field__label" for="city">City</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/100</span>
                </div>
            </div>

            <!-- State/Province -->
            <div class="input-field input-field--text">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="state" name="state" value="" placeholder=" "
                            maxlength="50">
                        <label class="input-field__label" for="state">State / Province</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/50</span>
                </div>
            </div>

            <!-- Postal Code -->
            <div class="input-field input-field--text">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="text" class="input-field__input" id="postal_code" name="postal_code" value=""
                            placeholder=" " maxlength="20">
                        <label class="input-field__label" for="postal_code">Postal Code</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/20</span>
                </div>
            </div>
        </div>

        <!-- Country -->
        <div class="input-field input-field--select">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <select class="input-field__input" id="country_id" name="country_id">
                        <option value="">Select Country</option>
                        <option value="1">France (FR)</option>
                        <option value="2">Germany (DE)</option>
                        <option value="3">United States (US)</option>
                        <option value="4">United Kingdom (GB)</option>
                        <option value="5">Spain (ES)</option>
                        <option value="6">Italy (IT)</option>
                        <option value="7">Netherlands (NL)</option>
                        <option value="8">Belgium (BE)</option>
                        <option value="9">Switzerland (CH)</option>
                        <option value="10">Canada (CA)</option>
                    </select>
                    <label class="input-field__label" for="country_id">Country</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Select the country where the warehouse is located</span>
                <span class="input-field__error"></span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 3: Contact Information               -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--contact">
        <legend class="form-section__legend">
            <span class="form-section__icon">📞</span>
            Contact Information
        </legend>
        <p class="form-section__description">
            Contact details for the warehouse manager.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Phone -->
            <div class="input-field input-field--text">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="tel" class="input-field__input" id="phone" name="phone" value="" placeholder=" "
                            maxlength="50" pattern="[\+\d\s\-\(\)]+">
                        <label class="input-field__label" for="phone">Phone Number</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Include country code (e.g., +33 1 23 45 67 89)</span>
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/50</span>
                </div>
            </div>

            <!-- Email -->
            <div class="input-field input-field--email">
                <div class="input-field__body">
                    <div class="input-field__input-container">
                        <input type="email" class="input-field__input" id="email" name="email" value="" placeholder=" "
                            maxlength="255">
                        <label class="input-field__label" for="email">Email Address</label>
                    </div>
                </div>
                <div class="input-field__footer">
                    <span class="input-field__helper">Primary contact email for the warehouse</span>
                    <span class="input-field__error"></span>
                    <span class="input-field__footer-counter">0/255</span>
                </div>
            </div>
        </div>

        <!-- Warehouse Manager -->
        <div class="input-field input-field--select">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <select class="input-field__input" id="managed_by" name="managed_by">
                        <option value="">Select Warehouse Manager</option>
                        <option value="1">Sarah Johnson (sarah.johnson@example.com)</option>
                        <option value="2">Michael Brown (michael.brown@example.com)</option>
                        <option value="3">Emma Wilson (emma.wilson@example.com)</option>
                        <option value="4">James Smith (james.smith@example.com)</option>
                    </select>
                    <label class="input-field__label" for="managed_by">Warehouse Manager</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Person responsible for this warehouse</span>
                <span class="input-field__error"></span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 4: Settings & Status                 -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--settings">
        <legend class="form-section__legend">
            <span class="form-section__icon">⚙️</span>
            Settings & Status
        </legend>
        <p class="form-section__description">
            Configure warehouse settings and availability.
        </p>

        <div class="form-grid form-grid--two-columns">
            <!-- Active Status Toggle -->
            <div class="input-field input-field--checkbox">
                <label class="input-field__checkbox input-field__checkbox--single">
                    <input type="checkbox" class="input-field__checkbox-input" id="is_active" name="is_active" checked>
                    <span class="input-field__checkbox-custom"></span>
                    <span class="input-field__checkbox-label">
                        <strong>Active</strong>
                        <small class="checkbox-label__helper">Warehouse is available for operations</small>
                    </span>
                </label>
            </div>

            <!-- Primary Warehouse Toggle -->
            <div class="input-field input-field--checkbox">
                <label class="input-field__checkbox input-field__checkbox--single">
                    <input type="checkbox" class="input-field__checkbox-input" id="is_primary" name="is_primary">
                    <span class="input-field__checkbox-custom"></span>
                    <span class="input-field__checkbox-label">
                        <strong>Primary Warehouse</strong>
                        <small class="checkbox-label__helper">Default warehouse for orders and shipping</small>
                    </span>
                </label>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 5: Additional Information            -->
    <!-- ============================================ -->
    <fieldset class="form-section form-section--additional">
        <legend class="form-section__legend">
            <span class="form-section__icon">📝</span>
            Additional Information
        </legend>
        <p class="form-section__description">
            Any additional notes or information about the warehouse.
        </p>

        <!-- Notes -->
        <div class="input-field input-field--textarea">
            <div class="input-field__body">
                <div class="input-field__input-container">
                    <textarea class="input-field__input" id="notes" name="notes" placeholder=" " rows="4"
                        maxlength="1000"></textarea>
                    <label class="input-field__label" for="notes">Notes</label>
                </div>
            </div>
            <div class="input-field__footer">
                <span class="input-field__helper">Additional information about the warehouse</span>
                <span class="input-field__error"></span>
                <span class="input-field__footer-counter">0/1000</span>
            </div>
        </div>
    </fieldset>

    <!-- ============================================ -->
    <!-- SECTION 6: Form Actions                     -->
    <!-- ============================================ -->
    <div class="form-actions">
        <div class="form-actions__left">
            <button type="button" class="btn btn--md btn--secondary" onclick="window.history.back()">
                <span class="btn__icon">
                    <svg class="icon" view-box="0 0 24 24" aria-label="Cancel" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-close"></use>
                    </svg>
                </span>
                <span class="btn__label">Cancel</span>
            </button>
        </div>
        <div class="form-actions__right">
            <button type="submit" class="btn btn--md btn--primary">
                <span class="btn__icon">
                    <svg class="icon" view-box="0 0 24 24" aria-label="Save" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-save"></use>
                    </svg>
                </span>
                <span class="btn__label">Save Warehouse</span>
            </button>
        </div>
    </div>
</form>