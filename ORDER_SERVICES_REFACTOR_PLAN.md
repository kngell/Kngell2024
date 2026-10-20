# Orders Subsystem Refactor Plan

Status: **Implemented** (all items completed, linted, reference-checked)

## 1. Problem summary

The Orders domain had three parallel, mostly-unwired service implementations plus a partially redundant helper layer. None of the three "OrderService" entry points were injected by any controller; the only active order-creation flow lived inline inside `OrdersController::createNewOrder()`, duplicating logic that already existed in the new decomposed layer.

## 2. Decisions locked in

| Decision | Choice |
|---|---|
| Single source of truth (facade) | `OrderService` — wired into `OrdersController` |
| Keep `OrderServiceOld`? | Yes (kept for teaching/transition reference) |
| `OrderServiceInterface` | Adapted to match `OrderService`'s real API; `OrderService implements` it |
| `OrderStatusManager` | Single source of truth for transitions |
| Delete rules | Workflow validator only (`OrdersDeleteValidator` blocks PAID); `OrderDeletionService` is now unused (zero callers) |
| `CleanupDraftOrdersService` | Kept and rewritten against `order_status` column |
| Status column | `order_status` (confirmed) |

## 3. Changes implemented

### 3a. `OrderServiceInterface.class.php` — rewritten
Adapted to match `OrderService`'s real public API: `createFromCart`, `changeStatus`, `cancelOrder`, `deleteOrder`, `archiveOrder`, `permanentlyDeleteOrder`, `getOrder`, `getOrderByNumber`, `getOrderHistory`, `findByUser`, `canTransition`, `getValidTransitions`. All return `SaveResult`/`DeleteResult` as the facade does.

### 3b. `OrderService.class.php` — facade fixed + wired
- Implements `OrderServiceInterface`
- `cancelOrder` now routes through `OrderStatusManager::buildStatusUpdateData($order, OrderStatus::CANCELLED)` — single source of truth for transitions + timestamps
- `deleteOrder` no longer calls `OrderDeletionService::validateDeletion()` — delegates solely to `OrderPersistenceService::delete()` (which runs `OrdersDeleteValidator`, PAID-only gate)
- Constructor no longer injects `OrderDeletionService`
- Wired into `OrdersController` (see 3f)

### 3c. `OrderCreationService.class.php` — stateless + no contradictory branch
- Removed constructor side-effect (`$this->cartData = $cartService->getCartData()`) and the `$cartData` property; each method now fetches live
- Removed the contradictory existing-draft branch from `buildOrderDataFromCart()` (it returned `['existing_draft_id' => ...]` instead of a full order array)
- Draft-reuse logic now lives exclusively in `OrderService::createFromCart()` (the facade)
- `validateCart()` also fetches cart live

### 3d. `OrderStatusManager.class.php` — unchanged (already correct)
- Already the single source of truth for `VALID_TRANSITIONS`
- `buildStatusUpdateData` already sets timestamps for PAID/FAILED/CANCELLED/REFUNDED
- `validateCancellation` method still defined (no callers) but kept as a valid API method

### 3e. `CleanupDraftOrdersService.class.php` — rewritten
- Uses `order_status` column (was `status`)
- Fetches all DRAFT orders, filters by `created_at < 24h ago` in PHP (avoids ambiguous query-builder operator syntax)
- Deletes via `deleteWithOptions` with `'permanent'` option (correct for orphaned drafts)

### 3f. `OrdersController.class.php` — thin controller
- Injects `OrderServiceInterface` + `UserContext` + `NavigationHistoryService` + `FlashInterface`
- `createNewOrder()` delegates to `$this->orderService->createFromCart($this->request, $this->userContext)`
- Removed inline order-building, draft-reuse logic, `OrderNumberGeneratorTrait`, `UserCartItemService`, `Session` injections

### 3g. Files left intact
- `OrderServiceOld.class.php` — kept for teaching/transition reference (per decision)
- `OrderResult.class.php` — still used only by `OrderServiceInterface` (no longer); kept for backward compat
- `OrderDeletionService.class.php` — still defined but has zero callers (PAID-only rule now in `OrdersDeleteValidator`)

## 4. What's NOT changed (already wired/admin)
- `OrdersSaveController.class.php` — admin save workflow (unchanged)
- `OrdersDeleteController.class.php` — admin delete workflow (unchanged)
- `OrderPersistenceService.class.php` — glue layer (unchanged, still uses both workflows)
- `OrdersSaveService.class.php`, `OrdersDeleteService.class.php`, `OrdersDeleteValidator.class.php` — workflow configs (unchanged)

## 5. Final cleanup (completed)
- ✅ Removed `OrderDeletionService.class.php` (unused, zero callers)
- ✅ Removed `validateCancellation` from `OrderStatusManager` (unused, zero callers)

## 6. Future opportunities (not in scope)
- Remove `OrderResult.class.php` if no longer referenced by `OrderServiceInterface`
- Wire `OrderService` for additional client operations (e.g., status changes, order history display)
- Register `CleanupDraftOrdersService` in a scheduled job or command runner

## 6. Verification
- All changed files pass `php -l`
- No broken references (grep verified)
- `OrderService implements OrderServiceInterface` confirmed
- `cancelOrder` routes through `OrderStatusManager::buildStatusUpdateData`
- `deleteOrder` delegates to `OrderPersistenceService::delete()` (no duplicate rules)
- `CleanupDraftOrdersService` uses `order_status` column
