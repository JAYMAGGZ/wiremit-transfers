# Wiremit Transfers Service

The first version of Wiremit's transfers service: customers send USD to their saved recipients.
Wiremit charges **3% of the amount, with a minimum fee of USD 2.00**. The customer pays amount + fee.
Amounts must be between **USD 10 and USD 1,000**.

**Stack:** Laravel 13 (PHP 8.5) · PostgreSQL 17 · Docker Compose · PHPUnit · GitHub Actions

## Where I chose to focus: backend

I focused on a **clean, well-validated API with thorough tests**, and on enforcing the business rules
in the **database as well as the API**, because in a payments system bad data is the most expensive bug.

- 38 automated tests (unit + feature) running against a real PostgreSQL database
- Every business rule enforced twice: in validation and as database constraints
- Money handled in integer cents, never floats
- A race-safe cancel endpoint

## Quick start

Requires Docker Desktop.

```bash
git clone https://github.com/JAYMAGGZ/wiremit-transfers.git
cd wiremit-transfers
docker compose up --build
```

The API runs at **http://localhost:8000**. The schema and sample data load automatically on first start.

Check it's working:

```bash
curl http://localhost:8000/health
# {"status":"ok"}
```

To start again from a clean database: `docker compose down -v && docker compose up --build`

Settings are read from environment variables. Defaults work out of the box; to change them,
copy `.env.example` to `.env` and edit it. `.env` is never committed.

## API

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/health` | `{"status":"ok"}`, or 503 if the database is unreachable |
| POST | `/transfers` | Create a transfer. Body: `customerId`, `recipientId`, `amount`. Returns 201, or 400 for invalid input |
| GET | `/transfers/{id}` | One transfer, or 404 |
| PATCH | `/transfers/{id}/cancel` | Cancel a PENDING transfer. 409 if it is not PENDING |
| GET | `/customers/{id}/transfers` | A customer's transfers, newest first. Optional `?status=PENDING` |

Example:

```bash
curl -X POST http://localhost:8000/transfers \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"customerId": 1, "recipientId": 1, "amount": 100}'
```

```json
{
  "data": {
    "id": 13, "customerId": 1, "recipientId": 1,
    "amount": "100.00", "fee": "3.00", "total": "103.00", "currency": "USD",
    "status": "PENDING", "createdAt": "...", "updatedAt": "..."
  }
}
```

A Postman collection is in `postman/`.

## Database

All SQL is in `db/`:

- `schema.sql`: tables, keys, constraints and indexes
- `seed.sql`: 4 customers, 5 recipients, 12 transfers (dates relative to `NOW()`)
- `queries.sql`: (a) PENDING transfers older than 1 hour, (b) totals per customer this month,
  (c) customers who have never sent a transfer

Run the queries against the running stack:

```bash
docker exec -i wiremit-db psql -U wiremit -d wiremit < db/queries.sql
```

## Running the tests

Tests run on every push via GitHub Actions. To run them locally (PHP 8.5 with `pdo_pgsql` and `bcmath`),
with the database from `docker compose up` running:

```bash
cd api
cp .env.example .env
composer install
php artisan key:generate
php artisan test
```

Tests use a separate `wiremit_test` database, created automatically by Docker, and rebuild it from
`db/schema.sql` and `db/seed.sql` before every test.

## Key decisions

- **`schema.sql` is the single source of truth.** Docker and the tests both load it; Laravel migrations
  are not used, so the schema can't drift between two places.
- **Money is `NUMERIC(10,2)` in the database and integer cents in code.** Floats can't represent most
  decimals exactly. The original fee function's bugs (30% instead of 3%, `==` instead of `=`, rounding
  to whole dollars, float arithmetic) are each covered by a unit test.
- **A composite foreign key** on `(recipient_id, customer_id)` means the database itself refuses a transfer
  to another customer's recipient.
- **Cancel is a single conditional `UPDATE ... WHERE status = 'PENDING'`**, so two simultaneous requests
  can't both succeed.
- **Errors are handled in one place** (`api/bootstrap/app.php`): validation always returns 400 and missing
  records return clean 404s, with no internal details exposed.

## Assumptions

1. Query (b) counts PENDING and PAID transfers; FAILED and CANCELLED are excluded because no money moved.
2. No authentication in this version. In production the customer would come from an auth token,
   not the request body.
3. A customer that doesn't exist returns 400 (invalid input), as the brief groups it with validation.
4. "Recipient not found" and "recipient belongs to another customer" return the same message, so
   recipient IDs can't be probed.
5. Amounts have at most 2 decimal places. Fees round half up to the nearest cent.
6. All amounts are USD; responses include `"currency": "USD"`.
7. `updated_at` is added to all tables to record changes such as cancellation.
8. `?status=` values must be uppercase, matching the stored statuses.
9. Timestamps are stored and returned in UTC.
10. Endpoints are served at the root (`/transfers`), not under `/api`, to match the brief.
11. Seed dates are relative to `NOW()`; in the first days of a month, some "this month" rows can fall
    into the previous month.

## What I'd do next

- **Authentication:** take the customer from a token instead of the request body.
- **Idempotency keys** on `POST /transfers`, so a retried request can't create a duplicate transfer.
- **Pagination** on the customer transfers list.
- **Production server:** replace `php artisan serve` with PHP-FPM + Nginx or FrankenPHP.
- **A fee-formula CHECK constraint**, so the database also verifies the fee itself.
- **Audit history:** record every status change in its own table.

## Not finished

Everything in the brief is implemented. I did not build the optional web or mobile front end.