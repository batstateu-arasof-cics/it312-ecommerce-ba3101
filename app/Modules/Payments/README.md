# Payments

> [!IMPORTANT]
> **BA 3101 · Group 6** owns this module.

## Team — Group 6
| | |
| --- | --- |
| Group GitHub account | _not set yet: add it in your first PR_ |
| Members | 4 (names are in the class tracker) |

## Scope
Cash on delivery and online payment through a payment gateway. The mock gateway in `/mock-gateway` is the default for local development; the module also supports PayMongo Hosted Checkout in test mode. This is the project's main external system integration.

## Progress
**Difficulty:** Hard · implementation complete; verify PayMongo with local test credentials

> [!NOTE]
> **Already done in the starter: do not rebuild these.** Read this code first; your work builds on it.
>
> - [x] `payments` table and `Payment` model
> - [x] Mock payment gateway in `/mock-gateway` (an external system with its own server, API key and signed webhooks)
> - [x] `Gateway/GatewayClient` that creates checkouts on the gateway
> - [x] `createPayment()` for COD and online (online saves `gateway_reference` and `checkout_url`, then checkout redirects there)
> - [x] Webhook route `POST /payments/webhook` (CSRF excluded)

**Must items (graded)**
- [x] 1. Return pages `/payments/success/{order}` and `/payments/failed/{order}`
- [x] 2. Webhook signature verification for mock and PayMongo
- [x] 3. Idempotent webhook processing and `PaymentConfirmed` on successful payment
- [x] 4. Feature tests for online checkout, signatures, repeated webhook, and retry

**Your work: Stretch items (bonus, after all Musts)**
- [x] "Pay again" button for a pending online order
- [x] PayMongo Hosted Checkout test mode

## Interface provided — `App\Contracts\PaymentServiceInterface`
| Method | Parameters | Returns | Status |
| --- | --- | --- | --- |
| `createPayment` | `Order $order, string $method` (cod, online) | `Payment` | Done |
| `handleWebhook` | `array $payload` | `void` | Done |

## Events
- Fires: `PaymentConfirmed` after a verified paid webhook
- Listens to: none

## Dependencies used
| Module | Interface / method | Why |
| --- | --- | --- |
| Orders team | `Order` model, `CheckoutController` calls `createPayment` | Amount and order link |

## Database
| Table | Columns | Migration file |
| --- | --- | --- |
| `payments` | order_id, method, status, amount, gateway_reference, checkout_url, paid_at | `database/migrations/2026_01_02_000700_create_payments_table.php` |

## Routes
| Method | URI | Controller@action | Middleware |
| --- | --- | --- | --- |
| POST | `/payments/webhook` | `WebhookController` | web (CSRF excluded) |
| GET | `/payments/success/{order}` | `PaymentReturnController@success` | web, auth |
| GET | `/payments/failed/{order}` | `PaymentReturnController@failed` | web, auth |
| GET | `/payments/pending` | `PayAgainController@index` | web, auth |
| POST | `/payments/orders/{order}/retry` | `PayAgainController@retry` | web, auth |

## Setup and testing
Run the app and mock gateway in two terminals when using the default mock mode:

```bash
php artisan serve                              # the shop, http://localhost:8000
php -S localhost:9000 mock-gateway/index.php   # the gateway, http://localhost:9000
```

- The mock gateway is selected by default with `PAYMENT_GATEWAY_DRIVER=mock`.
- Gateway API: `POST /v1/checkouts` with `Authorization: Bearer sk_test_mock`. Webhook body: `{"type": "checkout.paid" | "checkout.failed", "data": {id, reference, amount, status}}`, header `X-Mock-Signature` = HMAC-SHA256 of the raw body with the webhook secret.
- The gateway dashboard at http://localhost:9000 lists every checkout and webhook it sent, and can resend a webhook (use it to test repeats).
- To use PayMongo test mode, set `PAYMENT_GATEWAY_DRIVER=paymongo` and put your dashboard test secret and webhook signing secret in the ignored local `.env` as `PAYMENT_GATEWAY_SECRET` and `PAYMENT_GATEWAY_WEBHOOK_SECRET`. `PAYMONGO_API_URL` defaults to `https://api.paymongo.com`.
- For PayMongo webhooks, expose the Laravel app on port 8000 through an HTTPS tunnel, then register `https://<your-public-host>/payments/webhook` in the PayMongo dashboard and select `checkout_session.payment.paid`. The mock gateway's port 9000 is not the webhook destination. The return page is informational; only a verified webhook marks the order paid.
- Manual test: check out with "Pay online", complete the hosted checkout, then verify the `payments` row and order status after the webhook arrives.
- Automated tests:
  `php artisan test --filter=PaymentFlowTest`

## Changelog
| Date | Change | PR # | Author |
| --- | --- | --- | --- |
| | Starter code from instructor | — | Instructor |
| 2026-12-13 | Add "Pay again" button for pending online orders (Stretch) | | @locarthegreat |
| 2026-12-15 | Add PayMongo checkout, signed webhooks, and failure handling | pending | @locarthegreat |
