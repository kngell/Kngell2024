<div class="movement-draft-row is-add-slot" data-movement-row data-movement-slot="add">

    <!-- Product field -->
    <div class="input-field custom-select is-required">
        <div class="input-field__body">
            <div class="input-field__input-container">
                <button type="button" class="input-field__custom-select" data-product-trigger data-has-value="false">
                    <span class="text placeholder">Search by name or SKU...</span>
                </button>
                <label class="input-field__label">Product</label>
            </div>
            <div class="input-field__right-container">
                <div class="input-field__icon-right">
                    <svg class="icon" view-box="0 0 24 24" aria-label="Arrow down" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-chevron-down"></use>
                    </svg>
                </div>
            </div>
        </div>
        <input type="hidden" class="input-field__hidden-value" name="movements[add][product_id]" value="">
        <div class="input-field__footer">
            <span class="input-field__error" data-error-for="product_id"></span>
        </div>
    </div>

    <!-- Variant (hidden) -->
    <input type="hidden" name="movements[add][variant_id]" value="">

    <!-- Quantity -->
    <div class="input-field is-required">
        <div class="input-field__body">
            <div class="input-field__input-container">
                <input type="number" class="input-field__input" name="movements[add][quantity]" min="1"
                    inputmode="numeric" placeholder=" ">
                <label class="input-field__label">Quantity</label>
            </div>
        </div>
        <div class="input-field__footer">
            <span class="input-field__error" data-error-for="quantity"></span>
        </div>
    </div>

    <!-- Condition -->
    <div class="input-field is-required">
        <div class="input-field__body">
            <div class="input-field__input-container">
                <select class="input-field__select" name="movements[add][item_condition]">
                    <option value=""></option>
                    <option value="new">New</option>
                    <option value="refurbished">Refurbished</option>
                    <option value="used">Used</option>
                    <option value="damaged">Damaged</option>
                </select>
                <label class="input-field__label">Condition</label>
            </div>
            <div class="input-field__right-container">
                <div class="input-field__icon-right">
                    <svg class="icon" view-box="0 0 24 24" aria-label="Arrow down" role="img">
                        <use href="/public/assets/img/icons-sprite.svg#icon-chevron-down"></use>
                    </svg>
                </div>
            </div>
        </div>
        <div class="input-field__footer">
            <span class="input-field__error" data-error-for="item_condition"></span>
        </div>
    </div>

    <!-- Add button -->
    <button type="button" class="movement-draft-row__action" data-commit-add-slot aria-label="Add this line">
        <svg class="icon plus" view-box="0 0 24 24" aria-label="Add" role="img">
            <use href="/public/assets/img/icons-sprite.svg#icon-plus"></use>
        </svg>
    </button>

</div>