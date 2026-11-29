# Order Management API

A Laravel 11 REST API using Sanctum bearer tokens, role-based access, transactional stock handling, queued order confirmations, and a signed payment webhook.

## Requirements and setup

- PHP 8.2+
- Composer
- MySQL 8+ (or SQLite for local development/testing)

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Configure `DB_*`, `QUEUE_CONNECTION`, and `MAIL_MAILER` in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

Set `PAYMENT_WEBHOOK_SECRET` to a private webhook secret. The webhook signature is the lowercase hexadecimal HMAC-SHA256 of the exact raw JSON request body. For local asynchronous email delivery, run a worker:

```bash
php artisan queue:work --tries=3
```

The default mail driver is `log`; review `storage/logs/laravel.log` for confirmation messages. The scheduler entry runs once a minute; configure the host scheduler to call `php artisan schedule:run` every minute.

Seeded local accounts (change their passwords before using outside development):

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |
| Customer | `customer@example.com` | `password` |

## API

All API routes are prefixed with `/api`. Authenticated requests use `Authorization: Bearer <token>` and JSON request/response bodies.

| Method | Endpoint | Access | Purpose |
|---|---|---|---|
| POST | `/register` | Public | Register as customer (`name`, `email`, `password`, `password_confirmation`) |
| POST | `/login` | Public | Create token (`email`, `password`) |
| POST | `/logout` | Authenticated | Revoke current token |
| GET | `/user` | Authenticated | Current user |
| GET | `/products?search=&per_page=` | Authenticated | Search/paginate products; customers only see active items |
| GET | `/products/{id}` | Authenticated | View product (customers only see active items) |
| POST | `/products` | Admin | Create product (`name`, `sku`, `price`, `stock_quantity`, `status`) |
| PUT/PATCH | `/products/{id}` | Admin | Update product |
| DELETE | `/products/{id}` | Admin | Soft-delete product |
| GET | `/orders` | Authenticated | List own orders; admins see all |
| POST | `/orders` | Customer | Place order with `items: [{ "product_id": 1, "quantity": 2 }]` |
| GET | `/orders/{id}` | Owner or admin | View order |
| POST | `/webhooks/payment` | Signed webhook | Record `order_id`, `transaction_id`, and `amount` |
| GET | `/reports/top-products?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD` | Admin | Top five paid/shipped products by units sold |

For the webhook, send `X-Signature: <hex HMAC-SHA256>` calculated from the exact raw body. Duplicate transaction IDs are acknowledged without applying payment again.

Validation errors return HTTP 422 with Laravel's standard JSON `message` and `errors` fields; unauthenticated and unauthorized requests return 401 and 403 respectively.

## Background order expiry

Run `php artisan orders:cancel-expired` to cancel pending orders older than 30 minutes and restore their reserved stock. It is also registered in Laravel's scheduler.

## Tests

```bash
php artisan test
```

## Postman

Import [`postman/Order Management API.postman_collection.json`](./postman/Order%20Management%20API.postman_collection.json) into Postman and run the collection in order. It registers temporary customers, logs in with the seeded admin, creates its own product/order, and checks all API routes including authorization, stock validation, webhook signature/idempotency, and logout. Ensure the app is running and has been seeded with `php artisan migrate --seed`.

Set `PAYMENT_WEBHOOK_SECRET` in `.env` to the collection's `webhookSecret` value (`change-me-postman-secret` by default), or update the collection variable to match your configured secret. The collection's `baseUrl` defaults to `http://127.0.0.1:8000/api`.

## Design note

Business rules are kept in services, while controllers coordinate requests and API Resources shape responses. Order placement locks product rows in a deterministic order inside a database transaction; prices are snapshotted on each order line. The payment endpoint authenticates the exact request bytes and records transaction IDs under a unique database constraint. The top-products report uses one grouped query rather than loading related models.

With more time, I would add integration tests against MySQL to exercise real concurrent row locking, structured webhook replay/audit logging, stronger rate limiting and token lifecycle policies, and API schema documentation. AI assistance was used to scaffold implementation and tests; generated code should be reviewed and understood before production use.
