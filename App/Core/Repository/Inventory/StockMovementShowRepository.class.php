<?php

declare(strict_types=1);
class StockMovementShowRepository extends Repository
{
    protected const array COLUMN_MAPS = [
        'stock_movement' => [
            'id', 'movement_type', 'quantity', 'previous_quantity', 'new_quantity', 'reference_id', 'reference_type', 'reason', 'metadata', 'created_at', 'updated_at',
        ],
        'product' => [
            'pdt_id', 'public_id', 'sku', 'slug', 'name', 'short_description', 'description', 'stock_status', 'stock_quantity', 'category', 'product_status', 'brand', 'product_regional_price', 'product_image_gallery', 'product_variation_show', 'product_weight', 'product_dimension', 'average_rating', 'review_count', 'view_count', 'main_image', 'alt_text', 'main_video', 'allow_back_orders', 'is_track_stock', 'is_featured', 'is_virtual', 'is_downloadable', 'total_sales', 'is_on_sale', 'product_visibility',
        ],
        'product_variation' => [
            'id', 'variation_sku', 'name', 'variation_type', 'stock_quantity', 'variation_status', 'price_modifier',
        ],
        'warehouse' => [
            'id', 'name', 'code', 'address_line1', 'address_line2', 'city', 'state', 'postal_code', 'country', 'phone', 'email', 'user', 'is_active', 'is_primary',
        ],
        'user' => ['user_id', 'first_name', 'last_name', 'user_name', 'display_name', 'email', 'phone'],
    ];
}