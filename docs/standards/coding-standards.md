# Code Craftsmanship & Invariant Enforcement Standards

> **Governance Standards Document:** Engineering rules for error handling, architectural boundaries, repository isolation, and data privacy.

StockLink is PHP 8.5 (Laravel 13) on the server and React 19 in the browser. Layout and module names come from
`docs/foundation/04-architecture.md`; the domain-core decision is ADR-0004. Every PHP file starts with
`declare(strict_types=1);`.

---

## 1. Errors as Values (Zero Unchecked Throws)

Expected domain failures must always be modeled as typed Result values, NEVER thrown as exceptions. Each error code is
a case of a backed enum whose value is the exact code in spec section 4.0, so the controller can send it unchanged.

```php
<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

enum ChangeOrderStatusError: string
{
    case NotFound = 'NotFound';
    case InvalidTransition = 'InvalidTransition';
    case NotPending = 'NotPending';
    case InsufficientStock = 'InsufficientStock';
}

/** @template T */
final readonly class Result
{
    /** @param T|null $value */
    private function __construct(public bool $ok, public mixed $value, public ?\BackedEnum $error) {}

    /** @param T $value */
    public static function ok(mixed $value): self { return new self(true, $value, null); }

    public static function fail(\BackedEnum $error): self { return new self(false, null, $error); }
}

final readonly class ChangeOrderStatus
{
    public function __construct(
        private OrderRepository $orders,
        private Clock $clock,
        private Notifier $notifier,
    ) {}

    /** @return Result<Order> */
    public function __invoke(ChangeOrderStatusInput $input): Result
    {
        $order = $this->orders->findForSupplier($input->orderId, $input->supplierId);
        if ($order === null) {
            return Result::fail(ChangeOrderStatusError::NotFound);
        }
        // Rules live on the entity; the use case never throws for a business failure.
        return $order->moveTo($input->target, $this->clock->now());
    }
}
```

### Exception Rules

- **Throwing is for unrecoverable infrastructure bugs only:** database connection drop, out-of-memory, corrupted disk,
  a programming error. These reach Laravel's exception handler, are logged, and return 500 without details.
- **Handling is mandatory at boundaries:** controllers, console commands and queued jobs `match` on `$result->error`
  and map it to the HTTP status in spec section 4.0 (for example `NotFound` → 404, `InvalidTransition` → 409,
  `ValidationFailed` → 422). A `match` without a `default` arm makes a new error code fail loudly in tests.
- **Validation collects, then returns:** a use case gathers every invalid field into one `ValidationFailed` result with
  all error keys (AC 3.2); it does not stop at the first one.
- **Laravel Form Requests check shape only** (types, required fields, lengths from spec 4.1). Business rules stay in the
  domain, so they are tested without HTTP.

---

## 2. Hexagonal Boundary Law (Ports & Adapters)

Domain logic must remain pure, deterministic, and isolated from external volatility:

```
[ Controller / Artisan command / Job ] ──> [ Use case in app/Domain ] ──> [ Port interface in app/Domain ]
                                                                                   │
                                                                                   ▼
                                                  [ Adapter in app/Infrastructure (Eloquent, mail, Reverb) ]
```

1. **Pure Domain:** nothing under `app/Domain` imports `Illuminate\`, `App\Infrastructure\`, `App\Http\` or `App\Models\`,
   calls a Laravel helper (`now()`, `config()`, `auth()`, `DB::`), or reads globals. A Pest `arch()` test enforces it.
2. **Explicit Port Contracts:** the clock, mailer, notifier, repositories, unit of work, PDF renderer and OpenAI client
   are PHP interfaces in `app/Domain/<Module>/Ports` (or `app/Domain/Shared/Ports`). Adapters are bound in a service
   provider; use cases receive them through the constructor.
3. **Contract Tests:** every adapter has a test in `tests/Contract`. External services (mail, OpenAI) are tested
   against recorded contracts in `contracts/<provider>.json`, never the live network in CI.
4. **Immutable values:** entities change through methods that enforce their state machine; value objects
   (`Email`, `Money`, `Quantity`, `OrderReference`) are `final readonly` and validate in their constructor.
5. **Money is never a float.** Prices are `DECIMAL(10,2)` in PostgreSQL and integer minor units inside `Money`;
   arithmetic uses integers (or `bcmath` for conversion), and formatting happens only in the response or the UI.

---

## 3. Database & Repository Isolation

1. **No Inline Queries in Domain:** SQL, Eloquent and the query builder appear only in `app/Infrastructure`.
2. **Input In, Entity Out:** repository methods take typed input objects and return domain entities or `null`;
   Eloquent models never leave `app/Infrastructure`. Read-only screens use query classes in `app/Infrastructure`
   that return plain arrays with `total`, page and per page (50), always scoped by the owner id from the session.
3. **Atomic Transactions:** every state-changing use case runs inside the unit of work (one transaction), which rolls
   back when the Result is an error, except where the spec keeps the change (AC 6.9–6.10).
4. **Guarded writes:** an update that changes a status or stock includes the expected current value in its `WHERE`
   clause and checks the affected row count, so a lost race becomes an error instead of an overwrite (AC 7.11, 7.12).
   Stock rows are locked in product-id order; a deadlock (`40P01`) is retried once.
5. **Database rules stay in step with code:** CHECK constraints and triggers from ADR-0002 are written in migrations,
   and each has a Feature test that tries to break it with raw SQL.
6. **Migrations are never edited after they are merged;** a change is a new migration.

---

## 4. Privacy & PII Protection in Logs

1. **Redact Sensitive Identifiers:** passwords, tokens, email-link tokens, session ids, phone numbers, email addresses
   and license numbers never appear in logs. The login log stores an HMAC of the email, never the email (spec 4.1).
2. **Log IDs, Not People:** use `user_id`, `order_id`, `supplier_id`, `store_id` and a per-request `request_id`
   instead of names.
3. **Structured JSON Logs:** production logs are JSON lines with `timestamp`, `level`, `event`, `request_id` and safe
   fields only. `event` names are stable `snake_case` (for example `order_status_changed`, `login_failed`).
4. **The `.env` file is never read, printed or logged** by code, tests, or the agent (ADR-0003).

---

## 5. Frontend (React)

1. **No raw HTML:** `dangerouslySetInnerHTML` is forbidden (ESLint `react/no-danger`); SweetAlert2 is called with the
   `text` option only, never `html` or `title` built from user data.
2. **API calls go through one module** (`resources/js/lib/api.js`) that sends the CSRF header, handles 401/419 by
   returning to login, and turns error codes into translated messages. Components never call `fetch` directly.
3. **Every visible string is translated** through the translation helper, with keys present in both Arabic and English.
4. **Styling follows `docs/standards/design-system.md`:** token classes only, logical properties only, Lucide icons,
   shadcn/ui components, GSAP inside `useGSAP`.

---

## 6. Naming and Formatting

| Item | Rule | Example |
| :--- | :--- | :------ |
| PHP classes | `PascalCase`; use cases are verbs | `SubmitCart`, `OrderRepository` |
| Error codes | `PascalCase`, exactly as in spec 4.0 | `InsufficientStock` |
| Database | `snake_case` plural tables, `snake_case` columns | `order_status_changes.changed_at` |
| React components | `PascalCase` files in `resources/js/components` and `resources/js/pages` | `OrderTimeline.jsx` |
| Tests | `ac_<story>_<n>`, `sec_<story>_<topic>`, `e2e_<story>_<topic>` | `ac_7_11`, `sec_13_csrf` |

PHP is formatted by Pint (Laravel preset) and analysed by Larastan; JavaScript by Prettier and ESLint. A change that
fails any of them does not merge.
