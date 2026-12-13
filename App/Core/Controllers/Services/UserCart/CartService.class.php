<?php

declare(strict_types=1);

use Brick\Money\Money;
use Psr\Log\LoggerInterface;

/**
 * @extends AbstractSingleEntityService<CartResponse>
 */
final class CartService extends AbstractSingleEntityService
{
    private const string SESSION_KEY = 'user_cart';
    private const string SESSION_ID_KEY = 'cart_session_id';

    public function __construct(
        private readonly UserCartShowModel $model,
        UserCartCacheManagerFactory $cacheFactory,
        private readonly MoneyManager $moneyManager,
        private readonly TaxManager $taxManager,
        private readonly ProductPriceService $productPriceService,
        private readonly CartWriteOperationsService $writeService,
        private readonly ResponsiveImageBuilder $images,
        private readonly SessionInterface $session,
        private readonly UserContext $userContext,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct($cacheFactory->create(), $logger);
    }

    // ─── Read API ──────────────────────────────────────────

    public function getCartResponse(): CartResponse
    {
        [$userId, $sessionId] = $this->resolveContext();
        $locator = $userId > 0 ? 'user_' . $userId : 'session_' . $sessionId;

        $response = $this->get($locator);

        return $response instanceof CartResponse
            ? $response
            : $this->getDefaultResponse();
    }

    public function getCurrentCart(): CartCollection
    {
        $response = $this->getCartResponse();
        return $this->createCartCollection($response->getEntity());
    }

    public function getCartData(): CartData
    {
        $cart = $this->getCurrentCart();
        $items = $cart->getItems();

        return new CartData(
            items: $items,
            totalCount: $cart->getTotalCount(),
            totalPrice: $this->calculateTotal($items),
            moneyManager: $this->moneyManager,
        );
    }

    public function getCartCount(): int
    {
        return $this->getCartResponse()->getTotalCount();
    }

    // ─── Write API ─────────────────────────────────────────

    public function addItem(int $productId, int $quantity = 1, array $productData = []): CartOperationResult
    {
        [$userId, $sessionId] = $this->resolveContext();
        $cart = $this->getCurrentCart();

        if (!empty($productData)) {
            $cart->addItemWithData($productId, $quantity, $productData);
        } else {
            $cart->addItem($productId, $quantity);
        }

        return $this->saveAndInvalidate($cart, $userId, $sessionId);
    }

    public function removeItem(int $productId): CartOperationResult
    {
        [$userId, $sessionId] = $this->resolveContext();
        $cart = $this->getCurrentCart();

        if (!$cart->hasItem($productId)) {
            return CartOperationResult::skipped('remove', 'Item not found in cart');
        }

        $cart->removeItem($productId);
        return $this->saveAndInvalidate($cart, $userId, $sessionId);
    }

    public function updateQuantity(int $productId, int $quantity): CartOperationResult
    {
        [$userId, $sessionId] = $this->resolveContext();
        $cart = $this->getCurrentCart();

        if (!$cart->hasItem($productId)) {
            return CartOperationResult::skipped('update', 'Item not found in cart');
        }

        $cart->updateQuantity($productId, $quantity);
        return $this->saveAndInvalidate($cart, $userId, $sessionId);
    }

    public function clearCart(): CartOperationResult
    {
        [$userId, $sessionId] = $this->resolveContext();
        $cart = $this->getCurrentCart();
        $cartPk = $cart->getCartPk();

        if (!$cartPk) {
            return CartOperationResult::skipped('clear', 'No cart to clear');
        }

        $result = $this->writeService->clearCart($cartPk);

        if ($result->isSuccess()) {
            $this->invalidateCartCache($userId, $sessionId);
            $this->loadCartIntoSession($userId, $sessionId);
        }

        return $result;
    }

    public function deleteCart(): CartOperationResult
    {
        [$userId, $sessionId] = $this->resolveContext();
        $cart = $this->getCurrentCart();
        $cartPk = $cart->getCartPk();

        if (!$cartPk) {
            return CartOperationResult::notFound('delete', 'No cart to delete');
        }

        $result = $this->writeService->deleteCart($cartPk);

        if ($result->isSuccess()) {
            $this->invalidateCartCache($userId, $sessionId);
            $this->session->delete(self::SESSION_KEY);
        }

        return $result;
    }

    public function mergeOnLogin(int $userId, string $sessionId): CartOperationResult
    {
        $guestCart = $this->getCurrentCart();
        $guestCartPk = $guestCart->getCartPk();

        if (!$guestCartPk) {
            return CartOperationResult::skipped('merge', 'Guest cart not found');
        }

        $userCart = $this->model->findByUserId($userId);
        $userCartPk = $userCart !== null ? (int) $userCart->getId() : null;

        $result = $this->writeService->mergeCarts($userId, $sessionId, $guestCartPk, $userCartPk);

        if ($result->isSuccess()) {
            $this->invalidateCartCache($userId, $sessionId);
            $this->session->delete(self::SESSION_KEY);
            $this->loadCartIntoSession($userId, $sessionId);
        }

        return $result;
    }

    #[Override]
    public function getDefaultResponse(): CartResponse
    {
        return new CartResponse(
            image: $this->emptyCartImage(),
            cart: null,
            items: [],
            totalCount: 0,
            totalPrice: 0.0,
            totalPriceFormatted: $this->moneyManager->format($this->moneyManager->zero()),
            currencyCode: $this->moneyManager->getCurrencyCode(),
            isDefault: true,
        );
    }

    // ─── Abstract base implementations ─────────────────────

    #[Override]
    protected function fetchEntityFromDb(string $locator): ?Entity
    {
        if (str_starts_with($locator, 'user_')) {
            $userId = (int) substr($locator, strlen('user_'));
            return $this->model->findByUserId($userId);
        }

        $sessionId = substr($locator, strlen('session_'));
        return $this->model->findBySessionId($sessionId);
    }

    #[Override]
    protected function fetchEntityByIdFromDb(string $id): ?Entity
    {
        return $this->model->findByCartId((int) $id);
    }

    #[Override]
    protected function createResponse(Entity $entity): EntityResponseInterface
    {
        if (!$entity instanceof UserCartShow) {
            return $this->getDefaultResponse();
        }

        $collection = $this->createCartCollection($entity);
        $itemsData = $this->buildItemsDataFromCollection($collection);
        $totalMoney = $this->calculateTotal($collection->getItems());

        return new CartResponse(
            image: $this->buildImage($entity),
            cart: $entity,
            items: $itemsData,
            totalCount: $collection->getTotalCount(),
            totalPrice: (float) $this->moneyManager->getAmount($totalMoney),
            totalPriceFormatted: $this->moneyManager->format($totalMoney),
            currencyCode: $this->moneyManager->getCurrencyCode(),
            isDefault: false,
        );
    }

    // ─── Private helpers ───────────────────────────────────

    /**
     * @return array{int,string} [userId, sessionId]
     */
    private function resolveContext(): array
    {
        $user = $this->userContext->currentUser();
        $userId = $user?->getUserId() ?? 0;

        return [$userId, $this->getSessionId()];
    }

    private function getSessionId(): string
    {
        $sessionId = $this->session->get(self::SESSION_ID_KEY);
        if (!$sessionId) {
            $sessionId = session_id() ?: bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_ID_KEY, $sessionId);
        }
        return $sessionId;
    }

    private function saveAndInvalidate(CartCollection $cart, int $userId, string $sessionId): CartOperationResult
    {
        $items = $this->prepareCartItemsForSave($cart);
        $cartPk = $cart->getCartPk();

        $result = $this->writeService->saveCart($userId, $sessionId, $items, $cartPk);

        if ($result->isSuccess()) {
            $this->invalidateCartCache($userId, $sessionId);
            $this->loadCartIntoSession($userId, $sessionId);
        }

        return $result;
    }

    private function invalidateCartCache(int $userId, string $sessionId): void
    {
        if ($userId > 0) {
            $this->cache->invalidatePage('user_' . $userId, static::class);
        }
        $this->cache->invalidatePage('session_' . $sessionId, static::class);
    }

    private function loadCartIntoSession(int $userId, string $sessionId): void
    {
        $cart = $this->model->findUserCart($userId, $sessionId);
        if ($cart !== null) {
            $collection = $this->createCartCollection($cart);
            $this->session->set(self::SESSION_KEY, $collection->toArray());
        }
    }

    private function createCartCollection(?UserCartShow $cart): CartCollection
    {
        if ($cart === null) {
            return new CartCollection([], $this->moneyManager, $this->taxManager, null);
        }

        $cartPk = (int) $cart->getId();
        $cartItems = $cart->getUserCartItem() ?? [];

        if (empty($cartItems)) {
            return new CartCollection([], $this->moneyManager, $this->taxManager, $cartPk);
        }

        $productIds = array_map(fn ($item) => $item->getProductId(), $cartItems);
        $priceResponses = $this->productPriceService->getPricesForProducts($productIds);

        $items = [];
        foreach ($cartItems as $item) {
            $productId = $item->getProductId();
            $priceResponse = $priceResponses[$productId]
                ?? $this->productPriceService->getPriceForProduct($productId);

            $presentation = $priceResponse->getPresentationData();
            $entity = $priceResponse->getEntity();
            $basePriceMoney = $entity?->getProductRegionalPrice()?->getBasePrice();

            $items[] = [
                'itemId' => $productId,
                'quantity' => $item->getQuantity(),
                'weight' => $presentation['weight'] ?? '',
                'variant_data' => $item->getVariantData(),
                'name' => $presentation['name'] ?? 'Product ' . $productId,
                'price' => $basePriceMoney ?? 0,
                'currency' => $this->moneyManager->getCurrencyCode(),
                'includes_tax' => $this->taxManager->shouldPriceIncludeTax(),
                'imageUrl' => $presentation['imageUrl'],
                'onSale' => $priceResponse->isOnSale(),
                'discountPercent' => $priceResponse->getDiscountPercent(),
            ];
        }

        return new CartCollection($items, $this->moneyManager, $this->taxManager, $cartPk);
    }

    /**
     * @return array<int, array{product_id: int|string, quantity: int, variant_data: mixed}>
     */
    private function prepareCartItemsForSave(CartCollection $cart): array
    {
        return array_map(
            fn (CartItem $item) => [
                'product_id' => $item->getItemId(),
                'quantity' => $item->getQuantity(),
                'variant_data' => null,
            ],
            $cart->getItems(),
        );
    }

    private function calculateTotal(array $items): Money
    {
        $prices = [];
        foreach ($items as $item) {
            if ($item instanceof CartItem) {
                $prices[] = $item->getTotalPrice();
            }
        }
        return $this->moneyManager->sumMoney($prices);
    }

    /**
     * @return array<int, array<string,mixed>>
     */
    private function buildItemsDataFromCollection(CartCollection $collection): array
    {
        $items = [];
        foreach ($collection->getItems() as $item) {
            $items[] = [
                'productId' => $item->getItemId(),
                'quantity' => $item->getQuantity(),
                'price' => $this->moneyManager->getAmount($item->getPriceWithTax()),
                'priceFormatted' => $item->getPriceWithTaxFormatted(),
                'totalPrice' => $this->moneyManager->getAmount($item->getTotalPrice()),
                'totalPriceFormatted' => $item->getTotalPriceFormatted(),
                'name' => $item->getName(),
                'imageUrl' => $item->getImageUrl(),
                'variantData' => $item->getAttributes(),
                'onSale' => $item->isOnSale(),
                'discountPercent' => $item->getDiscountPercent(),
            ];
        }
        return $items;
    }

    private function buildImage(Entity $entity): array
    {
        if (!$entity instanceof UserCartShow) {
            return $this->emptyCartImage();
        }

        $items = $entity->getUserCartItem();
        if (empty($items)) {
            return $this->emptyCartImage();
        }

        $firstProductId = $items[0]->getProductId();
        $priceResponse = $this->productPriceService->getPriceForProduct($firstProductId);
        $product = $priceResponse->getEntity();

        return $this->images->build(
            imageUrl: $product?->getMainImage(),
            alt: 'Cart item',
            widths: ImageWidths::DEFAULT,
            shape: ImageShape::WRAPPED,
            fallback: $this->emptyCartImage(),
        );
    }

    private function emptyCartImage(): array
    {
        return [
            'fallback' => [
                'src' => '/public/assets/img/empty-cart.png',
                'srcset' => '/public/assets/img/empty-cart.png 400w',
                'alt' => 'Empty cart',
                'width' => 400,
                'height' => 300,
            ],
        ];
    }
}