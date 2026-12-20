# Reviews & Ratings

> [!IMPORTANT]
> **BA 3101 · Group 10** owns this module.

## Team — Group 10
| | |
| --- | --- |
| Group GitHub account | _not set yet: add it in your first PR_ |
| Members | 4 (names are in the class tracker) |

## Scope
Star ratings and written reviews on the product page. Only customers who bought the product can review it, once per product. Admins can hide reviews.

## Progress
**Difficulty:** Easy · starter about 25% done

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `reviews` table and `Review` model
> - [x] `getAverageRating()` and the reviews section on the product page
> - [x] Seeded sample reviews; `OrderServiceInterface::hasPurchased()` is ready to use

**Your work: Must items (graded)**
- [x] 1. Review form and `POST /products/{product}/reviews` with validation (rating 1–5)
- [x] 2. Only buyers can review (`hasPurchased`), one review per product
- [x] 3. Admin review list with hide/show (`/admin/reviews`)
- [ ] 4. Move the queries out of the partial into the service + feature tests (non-buyer 403, duplicate rejected)

**Your work: Stretch items (bonus, after all Musts)**
- [ ] Edit or delete your own review
- [x] Star breakdown (how many 5-star, 4-star, ...)

## Interface provided — `App\Contracts\ReviewServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `getAverageRating` | `int $productId` | `?float` | Done |
| `getRatingBreakdown` | `int $productId` | `array<int, int>` | Done |
| `hasReviewed` | `int $userId, int $productId` | `bool` | Done |
| `createReview` | `int $userId, int $productId, int $rating, string $comment` | `Review` | Done |
| `getForModeration` | — | `LengthAwarePaginator` | Done |
| `toggleApproval` | `Review $review` | `Review` | Done |

## Events
- Fires: none
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Users team | `auth`, `admin` | Who may post and moderate |
| Catalog team | product page includes the partial | Where reviews show |
| Orders team | `OrderServiceInterface::hasPurchased` | Buyers only |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `reviews` | product_id, user_id, rating, comment, is_approved; unique `(product_id, user_id)` | `app/Modules/Reviews/database/migrations/2026_01_02_001200_create_reviews_table.php` |

## Routes
- `POST /products/{product}/reviews` (`auth`) — submit one review after a paid, shipped, or completed purchase.
- `GET /admin/reviews` (`auth`, `admin`) — review moderation list.
- `PATCH /admin/reviews/{review}/toggle` (`auth`, `admin`) — hide or restore a review.

## Setup and testing
- Run the BA 3101 app using the instructions in the repository root `README.md`, then open a product page.
- To submit a review, sign in as a customer with a paid, shipped, or completed order containing that product.
- Sign in with the seeded admin account and visit `/admin/reviews` to hide or restore reviews.
- The product page displays counts for approved 1–5 star reviews.
- Automated tests: `php artisan test --filter=ReviewManagementTest`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-20 | Added validated review submission and buyer-only, one-review-per-product checks | — | Group 10 |
| 2026-12-20 | Added admin review moderation | — | Group 10 |
| 2026-12-20 | Added approved-review star breakdown | — | Group 10 |
