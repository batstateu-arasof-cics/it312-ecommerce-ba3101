# Inventory & Stock

> [!IMPORTANT]
> **BA 3101 · Group 7** owns this module.
> Your group also owns **Admin Dashboard & Reports** (`app/Modules/Dashboard`).
> **Graded for your group:** Must 1–2 in this module and Must 1–2 in Admin Dashboard & Reports. Must 3–4 in both modules count as Stretch (bonus).

## Team — Group 7
| | |
| --- | --- |
| Group GitHub account | @rnzsmnt |
| Members | 4 (names are in the class tracker) |

## Scope
Keeps `products.stock` correct: deducts on orders, restores on cancellation, records every change, alerts on low stock, and lets admins restock or correct stock. **The only module allowed to change `products.stock`.**

## Progress
**Difficulty:** Medium–hard · starter about 40% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `stock_movements` table and `StockMovement` model
> - [x] `deductStock()` with row locking, one `sale` movement per item, run by the `DeductStockOnOrder` listener
> - [x] `RestoreStockOnCancel` listener registered
> - [x] Low-stock threshold in `config/inventory.php` (`LOW_STOCK_THRESHOLD`, default 5) and `lowStock()`

**Your work: Must items (graded)**
- [x] 1. `restoreStock()`: add quantities back, record `cancel` movements, run only once per order
- [x] 2. Fire `StockLow` when a sale takes a product to or below the threshold
- [x] 3. Admin stock page (`/admin/inventory`): every product's stock with a restock form that records a `restock` movement
- [x] 4. Feature tests: order deducts, cancel restores once, restock adds, `StockLow` fires (`Event::fake()`)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Per-product stock history page
- [ ] Manual correction with a reason (`adjustment` movements, can be negative)

## Interface provided — `App\Contracts\InventoryServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `deductStock` | `Order $order` | `void` | Done |
| `restoreStock` | `Order $order` | `void` | Done |
| `lowStock` | — | `Collection` of `Product` | Done |

## Events
- Fires: `StockLow` (Must 2)
- Listens to: `OrderPlaced` → `DeductStockOnOrder`, `OrderCancelled` → `RestoreStockOnCancel`

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Catalog team | `Product` | Stock column |
| Orders team | `Order`, order events | What to deduct or restore |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `stock_movements` | product_id, order_id, user_id, change, reason | `database/migrations/2026_01_02_000800_create_stock_movements_table.php` |

The low-stock threshold is a setting, not a column: `config('inventory.low_stock_threshold')`, set by `LOW_STOCK_THRESHOLD` in `.env`.

## Routes
| Method | Path | Name | Access |
| --- | --- | --- | --- |
| GET | `/admin/inventory` | `admin.inventory.index` | Admin |
| POST | `/admin/inventory/{product}/restock` | `admin.inventory.restock` | Admin |

## Setup and testing
- Manual test: sign in as an admin, visit `/admin/inventory`, add a positive quantity, and confirm the stock and a `restock` movement were recorded
- Automated tests: `php artisan test --filter=InventoryManagementTest` covers stock listing, authorization, restock and sale movements; `php artisan test --filter=RestoreStockTest` covers restoring each order once; `php artisan test --filter=LowStockEventTest` verifies threshold events; `php artisan test --filter=StarterFlowTest` covers checkout stock deduction

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| 2026-12-16 | Add admin inventory page and transactional restock movements | — | Cart-Teven |
| 2026-12-16 | Add feature coverage for inventory stock operations | — | Cart-Teven |
| 2026-12-16 | Dispatch StockLow after sales at or below threshold | — | Cart-Teven |
| 2026-12-16 | Restore stock exactly once when an order is cancelled | — | Cart-Teven |
| | Starter code from instructor | — | Instructor |
