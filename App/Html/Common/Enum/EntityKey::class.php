<?php

declare(strict_types=1);
enum EntityKey: string
{
    public function getKey(?BlockType $blockType = null): string
    {
        return match($this) {
            self::CONTENT_BLOCK => $this->getContentBlockKey($blockType),
            default => $this->value,
        };
    }

    public function getEntityClass(): string
    {
        return match ($this) {
            self::HERO => HeroSection::class,
            self::PRODUCT => Product::class,
            self::PRODUCT_COLLECTION => ProductCollection::class,
            self::CATEGORY => Category::class,
            self::CONTENT_BLOCK => ContentBlock::class,
            self::CONTENT_BLOCK_SHOW => ContentBlockShow::class,
            self::FOOTER_COLUMN => FooterMenuColumn::class,
            self::FOOTER_COLUMN_SHOW => FooterMenuShow::class,
            self::FOOTER_ABOUT => FooterAbout::class,
            self::FOOTER_SOCIAL => FooterSocial::class,
            self::FOOTER_MENU_LINK => FooterMenuLink::class,
            self::WAREHOUSE => Warehouse::class,
            self::WAREHOUSE_SHOW => WarehouseShow::class,
            self::STOCK_MOVEMENT => StockMovement::class,
            self::STOCK_EVENT => StockEvent::class,
            self::STOCK_LEVEL => StockLevel::class,
            self::STOCK_RECEIPT => StockReceipt::class,
            self::STOCK_EVENT_SHOW => StockEventShow::class,
            self::USER_ADDRESS => UserAddress::class,
            self::ORDERS => Orders::class,
            self::USER_CART_SHOW => UserCartShow::class
        };
    }

    private function getContentBlockKey(?BlockType $blockType): string
    {
        if ($blockType === null) {
            throw new InvalidArgumentException('BlockType is required for CONTENT_BLOCK');
        }

        return $blockType->getEntityKey();
    }
    case HERO = 'hero';
    case PRODUCT = 'product';
    case PRODUCT_COLLECTION = 'product_collection';
    case CATEGORY = 'category';
    case CONTENT_BLOCK = 'content_block';
    case CONTENT_BLOCK_SHOW = 'content_block_show';
    case FOOTER_COLUMN = 'footer_column';
    case FOOTER_COLUMN_SHOW = 'footer_column_show';
    case FOOTER_ABOUT = 'footer_about';
    case FOOTER_SOCIAL = 'footer_social';
    case FOOTER_MENU_LINK = 'footer_menu_link';
    case WAREHOUSE = 'warehouse';
    case WAREHOUSE_SHOW = 'warehouse_show';
    case STOCK_MOVEMENT = 'stock_movement';
    case USER_ADDRESS = 'user_address';
    case STOCK_EVENT = 'stock_event';
    case STOCK_EVENT_SHOW = 'stock_event_show';
    case STOCK_RECEIPT = 'stock_receipt';
    case STOCK_LEVEL = 'stock_level';
    case ORDERS = 'orders';
    case USER_CART_SHOW = 'user_cart_show';
}