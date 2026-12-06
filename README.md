# Laravel M-Pesa Payments API

![tests](https://github.com/Sumukwo12/laravel-mpesa-payments-api/actions/workflows/tests.yml/badge.svg)

A REST API that collects payments through **M-Pesa STK Push** (Lipa Na M-Pesa Online) using Safaricom's **Daraja API**. The client calls the API, the customer gets a PIN prompt on their phone, and the API records the result when Safaricom sends its callback.

Built with **Laravel 13, PHP 8.3, PostgreSQL / MySQL, queues, Docker and GitHub Actions**.

## Checkout demo

A small storefront at `/` (Laravel Blade + plain CSS, no build step) shows the whole flow: choose items → enter phone → "Check your phone" (live status polling) → receipt or "try again".

Set `MPESA_SIMULATE=true` to run it **without Daraja keys**. No request goes to Safaricom, and the page shows buttons to play the customer: pay, cancel, or not enough funds. The simulated result goes through the same callback-handling code as a real one.

```bash
# in .env
MPESA_SIMULATE=true
QUEUE_CONNECTION=sync
```

The page runs server-side, so the API key and Daraja credentials never reach the browser.

## Features

- **STK Push** to any Safaricom number, normalising `07…`, `01…`, `+254…` and `254…` formats
- **Callback handling** that returns a fast acknowledgement to Safaricom and processes the result in a **queued job** with retries
- **Idempotent**: duplicate callbacks never double-complete a payment (row lock plus a final-state check)
- **Amount verification**: a callback whose amount doesn't match the order is not treated as paid
- **Status query fallback** (`/refresh`) for when a callback is late or lost
- **`PaymentCompleted` event** to hook fulfilment, receipts or SMS notifications onto
- **Security**: API-key auth for clients, a secret callback path, an optional Safaricom IP allowlist, rate limiting, and phone numbers masked in responses
- **26 automated tests** (unit and feature) with Daraja faked over HTTP, run in CI on every push

## How it works

```
Client app            This API                     Safaricom Daraja          Customer phone
    |  POST /payments    |                                |                        |
    |------------------->|  OAuth token (cached 58 min)   |                        |
    |                    |------------------------------->|                        |
    |                    |  STK Push request              |                        |
    |                    |------------------------------->|   PIN prompt           |
    |  202 pending       |                                |----------------------->|
    |<-------------------|                                |   customer enters PIN  |
    |                    |  POST /mpesa/callback/{token}  |<-----------------------|
    |                    |<-------------------------------|                        |
    |                    |  ack {"ResultCode":0} ──► queue job updates payment     |
    |  GET /payments/{id}|                                                         |
    |------------------->|  status: succeeded, receipt NLJ7RT61SV                  |
```

**Payment statuses:** `pending` → `succeeded` | `failed` | `cancelled` (the customer dismissed the prompt, ResultCode 1032)

## API

All client endpoints need the header `X-Api-Key: <PAYMENTS_API_KEY>`.

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/payments` | Start an STK Push |
| `GET` | `/api/payments` | List payments (`?status=succeeded&per_page=20`) |
| `GET` | `/api/payments/{id}` | Get one payment |
| `POST` | `/api/payments/{id}/refresh` | Query Daraja for the latest status |
| `POST` | `/api/mpesa/callback/{token}` | Safaricom callback (not for clients) |

### Start a payment

```bash
curl -X POST http://localhost:8000/api/payments \
  -H "X-Api-Key: $PAYMENTS_API_KEY" -H "Content-Type: application/json" \
  -d '{"phone":"0712345678","amount":150,"account_reference":"INV-1001","description":"Order 1001"}'
```

```json
{
  "data": {
    "id": "9d6c…",
    "phone": "2547****5678",
    "amount": 150,
    "currency": "KES",
    "account_reference": "INV-1001",
    "status": "pending",
    "mpesa_receipt_number": null,
    "checkout_request_id": "ws_CO_06122026…"
  },
  "message": "STK push sent. Ask the customer to enter their M-Pesa PIN."
}
```

Validation: `amount` is whole KES (1–250,000), `account_reference` is at most 12 alphanumeric characters, and `description` is at most 13 characters (Daraja limits).

## Running locally

### Option 1: PHP

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve          # terminal 1
php artisan queue:work     # terminal 2
```

### Option 2: Docker (app + queue worker + PostgreSQL)

```bash
cp .env.example .env
php artisan key:generate    # or set APP_KEY yourself
docker compose up --build
```

### Daraja sandbox setup

1. Create an app at [developer.safaricom.co.ke](https://developer.safaricom.co.ke) and copy the **Consumer Key** and **Consumer Secret**.
2. Use the sandbox shortcode `174379` and the **Lipa Na M-Pesa Online passkey** from the Daraja test credentials page.
3. Expose your local server over HTTPS, e.g. `ngrok http 8000`, and set `MPESA_CALLBACK_URL` to that URL.
4. Fill in `.env`:

```env
PAYMENTS_API_KEY=some-long-random-string
MPESA_ENV=sandbox
MPESA_CONSUMER_KEY=...
MPESA_CONSUMER_SECRET=...
MPESA_SHORTCODE=174379
MPESA_PASSKEY=...
MPESA_CALLBACK_URL=https://your-subdomain.ngrok-free.app
MPESA_CALLBACK_TOKEN=another-long-random-string
```

The callback URL Safaricom receives is `{MPESA_CALLBACK_URL}/api/mpesa/callback/{MPESA_CALLBACK_TOKEN}`.

## Tests

```bash
php artisan test
```

The tests cover the checkout demo flow, phone normalisation, validation, API-key auth, the STK Push request payload, Daraja error handling, successful, cancelled and duplicate callbacks, amount mismatches, and the callback token and IP checks.

## Project structure

```
app/
├── Enums/PaymentStatus.php              # status + Daraja ResultCode mapping
├── Events/PaymentCompleted.php          # fired once per successful payment
├── Http/
│   ├── Controllers/Api/                 # PaymentController, MpesaCallbackController
│   ├── Middleware/EnsureApiKey.php
│   ├── Requests/InitiatePaymentRequest.php
│   └── Resources/PaymentResource.php
├── Jobs/ProcessStkCallback.php          # queued callback processing with retries
├── Services/
│   ├── Mpesa/DarajaClient.php           # OAuth, STK Push, STK Query
│   └── PaymentService.php               # business logic, idempotency
├── Support/PhoneNumber.php              # Kenyan number normalisation
└── Services/Mpesa/FakeDarajaClient.php  # used when MPESA_SIMULATE=true
resources/views/checkout/                # demo storefront (Blade)
public/css/checkout.css
```

## Production notes

- Set `MPESA_ENV=production` and use your own Paybill/Till shortcode, passkey and credentials from Safaricom go-live. Use `CustomerBuyGoodsOnline` for Till numbers.
- Money goes straight from the customer to **your own shortcode**. This service only starts the request and records the result.
- Run a real web server (php-fpm + nginx, or Octane) and a supervised `queue:work`.
- Fill `MPESA_CALLBACK_ALLOWED_IPS` with Safaricom's published callback IPs.
- Never commit `.env` or Daraja credentials.

## Author

**Lawrence Kimasar**, backend developer (Laravel & Go) · [github.com/Sumukwo12](https://github.com/Sumukwo12)
