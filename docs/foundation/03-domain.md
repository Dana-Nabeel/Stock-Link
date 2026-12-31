# Domain Model: StockLink

> **Governance Foundation Document 03:** Domain Glossary, Entities, Invariants, FSM & Consistency Matrix.

---

## 1. Domain Glossary

| Domain Term                 | Agreed Ubiquitous Definition                                                                                   | Identifier in Code                 |
| :-------------------------- | :------------------------------------------------------------------------------------------------------------- | :--------------------------------- |
| **User**                    | A person who can log in: an administrator, a supplier's user or a store owner.                                 | `User` (table `users`)             |
| **Role**                    | What a user may do: `admin`, `supplier` or `store`.                                                            | `Role` enum                        |
| **Administrator**           | A user with role `admin`; created only by a seed command.                                                      | `Role::Admin`                      |
| **Visitor**                 | Someone who is not logged in.                                                                                  | (no session)                       |
| **Supplier**                | A wholesale or distribution business; its profile belongs to exactly one user with role `supplier`.            | `Supplier`                         |
| **Store**                   | A retail business; its profile belongs to exactly one user with role `store`.                                  | `Store`                            |
| **Store Owner**             | The user who operates a store.                                                                                 | user with `Role::Store`            |
| **Registration**            | A business's request to join; its state is the approval status on the supplier or store profile.               | `ApprovalStatus`: `pending`, `approved`, `rejected` |
| **Email Link**              | A one-time, 24-hour link emailed to an applicant, stored only as a hash. Purpose `verify_email` confirms the address of a new registration (Story 13); purpose `reapply` reopens a rejected one. A newer link of the same purpose revokes older ones. | `EmailLink` (table `email_links`) |
| **Verified Email**          | An account whose `email_verified_at` is set; only these registrations reach the administrator's queue.        | `User::hasVerifiedEmail()`         |
| **Audit Entry**             | A row recording who changed what and when (price, category, account status), with old and new values; never holds passwords, tokens or plain emails. | `AuditEntry` (table `audit_log`) |
| **Rate Limit**              | The number of requests a client IP, user or store may send to a route group per minute (spec 4.1); above it, `RateLimited`. | Laravel rate limiter               |
| **Account Status**          | Whether a user may use the platform: `active` or `suspended` (deactivated by an administrator).                | `AccountStatus`                    |
| **Login Attempts**          | The count of consecutive failed logins for one normalised email, and the end of its lock.                     | `LoginAttempts`                    |
| **Lock**                    | The 15-minute period after five consecutive failures during which every login for that email fails.          | error `AccountLocked`              |
| **Session**                 | The logged-in state of one browser: an HttpOnly cookie whose data is stored server-side with the user id; deleted on log out and on deactivation. | `sessions` (database driver) |
| **Category**                | An administrator-managed product class with an Arabic and an English name; active or inactive.                 | `Category`                         |
| **Product**                 | An item in one supplier's catalog with category, unit, price and stock.                                        | `Product`                          |
| **Available Product**       | A product with `is_active = true` whose supplier is approved and active; only these are shown to store owners. | `Product::isAvailable()`           |
| **Stock**                   | The quantity of a product the supplier can still sell; reduced only when an order is confirmed.                | `Product::stockQuantity`           |
| **Cart**                    | A store owner's current selection of products before submission, grouped by supplier.                          | `Cart`                             |
| **Cart Line**               | One product in a cart with its quantity and the price the store owner saw when adding or refreshing it.       | `CartLine` (table `cart_items`)    |
| **Cart Change**             | A difference found at submission between a cart line and the current product (price, availability, stock).    | error `CartChanged`                |
| **Submission**              | One successful submit of a cart, identified by the store's idempotency key and the hash of its note; creates one order per supplier. | `OrderSubmission` |
| **Idempotency Key**         | A client-generated key that makes a repeated submit return the first result instead of creating new orders.   | `IdempotencyKey`                   |
| **Order**                   | The request one store sends to one supplier.                                                                   | `Order`                            |
| **Reference Number**        | The unique, human-readable identifier of an order: `SL-YYYYMMDD-NNNNNN`.                                        | `OrderReference`                   |
| **Order Line**              | A product, quantity and unit price frozen at submission; never changed afterwards.                            | `OrderLine` (table `order_items`)  |
| **Order Status**            | `pending`, `confirmed`, `ready`, `completed`, `rejected` or `cancelled`.                                       | `OrderStatus`                      |
| **Status Change**           | One transition of an order: from, to, actor (null for the system), reason and time. The ordered list is the order's **timeline**. | `OrderStatusChange`   |
| **Expiry**                  | Cancellation of an order still `pending` 72 hours after creation, by the scheduled job or at the first action after that time. | `ExpirePendingOrders`, error `OrderExpired` |
| **Reason Code**             | Why a status change happened: `supplier_reason` and `store_reason` (free text given), `expired`, `supplier_deactivated`, `store_deactivated`. | `ReasonCode` enum |
| **Reason Text**             | The free text a supplier or administrator types when rejecting, or a store owner when cancelling; mandatory and never blank. | `reason_text`                      |
| **Notification**            | A message to one user about an event, stored as `type` + `data` with a read flag, rendered in the reader's language and pushed live on that user's private channel. | `Notification` |
| **Favorite**                | A supplier that one store marked to find it quickly; seen by that store only (Story 19).                       | `Favorite` (table `favorites`)     |
| **Price Lock**, **Invoice** | Iteration-2 concepts (U11, U25); listed so names stay stable, not built yet.                                    | `PriceLock`, `Invoice`             |

"Pending" always needs its subject: a *pending registration* (`ApprovalStatus::Pending`) and a *pending order*
(`OrderStatus::Pending`) are different things. "Active" is likewise an account status, a product flag (`is_active`) or a
category flag, and is always written with its subject; "available" is the store-facing combination defined above.

---

## 2. Domain Invariants

| #  | Invariant Rule                                                                                                    | Enforcement (Code / DB / Both)                                                                                                                            |
| :- | :---------------------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1  | Only users that are `active` and, for suppliers and stores, `approved` can log in; `NotApproved` is checked first. | Code: `Authenticate` (AC 1.5, 1.6).                                                                                                                       |
| 2  | An email is unique after trim and lower-case.                                                                     | Both: `UNIQUE(email)` on the normalised column; code normalises before every lookup (AC 1.11, 13.17).                                                    |
| 3  | Login and registration answers never reveal whether an email exists.                                             | Code: same status and body; a bcrypt check against a dummy hash of the same cost runs when the email has no account; the password is checked before approval status; registration does the same work for new and existing emails and validates without a unique-email rule; attempts counted per email (AC 1.2, 1.3, 13.6, 13.7, 13.11, 13.13).                    |
| 4  | Five consecutive failures lock an email for 15 minutes; failures during a lock do not extend it; a new count starts after the lock. | Both: `LoginAttempts` value object with injected clock; atomic `UPDATE ... SET failed_count = failed_count + 1` (AC 1.3, 1.7–1.9).   |
| 5  | At most three registration emails per address per hour.                                                          | Code: rate limiter keyed by the normalised email (AC 13.11).                                                                                               |
| 6  | A user has exactly one profile matching its role (supplier or store), administrators none.                        | Both: `UNIQUE(user_id)` on `suppliers` and `stores`; user and profile created in one transaction.                                                       |
| 7  | Registration creates only `supplier` or `store` users with approval status `pending`; a supplier must give a license number, a store may. | Both: closed role enum in `Register`; `suppliers.license_number` NOT NULL with a not-blank `CHECK`, `stores.license_number` nullable (AC 13.1, 13.2, 13.14, 13.18, 13.19). |
| 8  | Approval status changes only along the registration FSM (section 4b); an email link is single-use, 24 h, and the newest one of its purpose invalidates older ones; a decision stores `decided_by` and `decided_at`. | Both: `canTransition()`; `UPDATE ... WHERE approval_status = :from`; links used with `UPDATE ... WHERE used_at IS NULL AND revoked_at IS NULL AND expires_at > now` (AC 14.7, 14.11, 13.3–13.10). |
| 9  | Rejecting a registration or an order needs a non-blank reason text.                                               | Both: code validation (`reason`); DB `CHECK` that `rejection_reason` is not blank when `approval_status = 'rejected'`, and `reason_text` not blank when `reason_code = 'supplier_reason'` (AC 14.5, 7.6). |
| 10 | Only approved suppliers and stores can be deactivated, never administrators; deactivation deletes all the user's sessions, closes their live connections and cancels the account's `pending`, `confirmed` and `ready` orders with the administrator as actor, returning the stock of the confirmed and ready ones. | Code: `DeactivateAccount` in one transaction, using the conditional updates of #20 and an atomic `stock_quantity = stock_quantity + :q` (AC 11.1–11.7). |
| 11 | Category names are unique per language after normalisation; a product's category must be active when it is set or changed. | Both: unique indexes on the normalised columns; code validation only when `category_id` is set or changed (AC 3.3, 12.2, 12.4).          |
| 12 | Product price > 0, stock ≥ 0, name not blank, unit 1–30 characters.                                              | Both: DB `CHECK` constraints; code validation listing every invalid field (AC 3.2).                                                                       |
| 13 | Store owners see only available products (`is_active` and supplier approved and active).                          | Code: one repository scope used by every store-facing query (AC 3.5, 4.1–4.3, 5.4).                                                                      |
| 14 | A cart has at most one line per product; quantity is a positive integer and never above current stock when added or changed. | Both: `UNIQUE(store_id, product_id)` and `CHECK (quantity > 0)` on `cart_items`; code checks stock (AC 5.2–5.6).                          |
| 15 | A submission either creates every supplier's order and empties the cart, or creates no order. On `CartChanged` it only refreshes cart prices and removes unavailable lines. | Code: one DB transaction around `SubmitCart` (AC 6.1, 6.4, 6.9–6.11).                                      |
| 16 | A used idempotency key returns the first result when the note is the same and is refused when it differs; concurrent uses of one key create one result. | Both: `order_submissions` with `UNIQUE(store_id, idempotency_key)` and `note_hash`; insert-or-wait on the unique key in the same transaction; a key is stored only on success (AC 6.5–6.8). |
| 17 | Every line of an order belongs to the order's supplier.                                                            | Both: code splits by supplier; `order_items` has composite FKs `(product_id, supplier_id)` → `products(id, supplier_id)` and `(order_id, supplier_id)` → `orders(id, supplier_id)`, with `UNIQUE(id, supplier_id)` on both targets (AC 6.1). |
| 18 | Order lines are never updated after insert and keep the unit price of submission.                                 | Both: no update use case; DB trigger rejecting `UPDATE` on `order_items` (AC 6.2).                                                                        |
| 19 | Reference numbers are unique and follow `SL-YYYYMMDD-NNNNNN` with the `Asia/Gaza` date.                           | Both: `UNIQUE(reference_number)`; generator using a counter table with one row per date, locked while incrementing (AC 6.1).                                                                           |
| 20 | Order status changes only along the FSM arrows; two concurrent transitions from the same status cannot both win.  | Both: `OrderStatus::canTransitionTo()`; `UPDATE orders SET status = :to WHERE id = :id AND status = :from` and check the affected row count; `CHECK` on status values (AC 7.5, 7.9, 7.12). |
| 21 | Confirming reduces stock atomically and stock never becomes negative; stock returns only when a confirmed or ready order is cancelled by a deactivation. | Both: `UPDATE products SET stock_quantity = stock_quantity - :q WHERE id = :id AND stock_quantity >= :q` in the same transaction as the status change; `CHECK (stock_quantity >= 0)` (AC 7.2, 7.10, 7.11). |
| 22 | Every order has a timeline whose last entry equals the order's current status; the first entry has no `from_status`. | Code: status and status change written in the same transaction (AC 8.2).                                                                              |
| 23 | A pending order older than 72 hours is never confirmed or rejected; it is cancelled as `expired`.                 | Code: `ExpirePendingOrders` job and the same age check inside every pending-order action, with the conditional update of #20 (AC 7.13, 7.14).            |
| 24 | Owners see only their own products, orders, cart and notifications; records of others answer `NotFound`.          | Code: every repository query scoped by the owner id from the session, never from the request (AC 3.6, 7.8, 8.3, 9.3).                                    |
| 25 | A user receives live events only on their own private channel.                                                    | Code: broadcast channel authorization compares the channel's user id with the session's user (AC 9.8).                                                     |
| 26 | Orders, order lines and status changes are never deleted (7-year retention).                                     | Both: no delete use case; triggers reject `DELETE` on `orders`, `order_items` and `order_status_changes`; `ON DELETE RESTRICT` on every foreign key that points from them (NFR-6).                                                       |
| 27 | Passwords are stored only as bcrypt hashes with cost ≥ 10; no email contains a password.                          | Code and config: hashing rounds ≥ 10; mail templates have no password field (AC 14.4, 13.16).                                                             |
| 28 | Notifications are stored language-neutral (`type` + `data`) and rendered per reader.                              | Code: renderer keyed by `type` in both languages; NFR-4 key-set test (AC 9.5).                                   |
| 29 | A registration reaches the pending queue only after its email is verified; unverified accounts cannot log in.   | Code: queue query filters `email_verified_at IS NOT NULL` and orders by `submitted_at` (set at verification and re-application); `Authenticate` answers `NotApproved` (AC 13.1, 13.3, 13.20, 14.1, 14.12). |
| 30 | Rate and size limits of spec 4.1 hold on every route; over a limit nothing changes.                             | Code: named rate limiters per route group; validation bounds; DB `CHECK` on lengths and ranges (spec 4.1). |
| 31 | A cart has at most 200 lines; concurrent adds of the same product never fail or lose a quantity.                | Both: count check in `AddToCart`; `INSERT ... ON CONFLICT (store_id, product_id) DO UPDATE SET quantity = cart_items.quantity + :q` (AC 5.2). |
| 32 | Stock updates of several products in one transaction lock them in ascending product id order, so they never deadlock. | Code: lines sorted by product id before the conditional updates; one retry on PostgreSQL deadlock `40P01` (AC 7.11, 11.2). |
| 33 | Status changes are never updated or deleted.                                                                    | DB: triggers reject `UPDATE` and `DELETE` on `order_status_changes` (NFR-6). |
| 34 | Price changes, category changes and account deactivation or reactivation each write one audit entry.            | Code: the use case writes the entry in the same transaction (spec 4.1). |
| 35 | A suspended or no longer approved account is logged out on its next request and its live connections are closed. | Code: account re-read per request; deactivation deletes sessions and calls Reverb's terminate-connections API for the user (AC 11.1). |
| 36 | Logging out ends only the session of the browser it is used in, and that browser receives no live event afterwards. | Code: the session id comes from the request's own cookie; the user's live connections are closed after the session is deleted, and only a browser whose session is valid can subscribe again (AC 16.1–16.3, 16.7). |
| 37 | A store has a supplier as a favorite at most once, and only that store sees it. | Both: primary key `(store_id, supplier_id)` with `INSERT ... ON CONFLICT DO NOTHING`; every query is scoped by the store of the session (AC 19.1, 19.4, 19.7). |
| 38 | A store owner cancels only its own `pending` order, with a reason text; the stock does not change. | Both: the conditional update of #20; `CHECK` that `reason_text` is not blank when `reason_code = 'store_reason'` (AC 20.1–20.7). |
| 39 | A password reset link works once, within 60 minutes, and only the newest one works; using it ends every session, live connection and login lock of the account. | Code: the single-use update of #8 with purpose `reset_password`; password, sessions, lock and audit entry change in one transaction, and the live connections are closed after it (AC 21.4–21.8). |
| 40 | A reset request answers the same for every email, and one address gets at most three reset emails per hour. | Code: same status and body on every path; a limiter of its own keyed by the normalised email (AC 21.2, 21.9). |
| 41 | A supplier or store owner changes only the name, business name and phone of their own account, and each change writes one audit entry. | Code: the use case takes only these fields and the user id of the session (AC 22.2, 22.6, 22.7). |
                                        |

---

## 3. Entity-Relationship Diagram

### 3a. Iteration 1

```mermaid
erDiagram
  USERS ||--o| SUPPLIERS : "has profile"
  USERS ||--o| STORES : "has profile"
  USERS ||--o{ NOTIFICATIONS : receives
  USERS ||--o{ SESSIONS : "logs in with"
  USERS ||--o{ EMAIL_LINKS : "verifies and re-applies with"
  USERS ||--o{ AUDIT_LOG : "acts in"
  USERS ||--o{ ORDER_STATUS_CHANGES : "acts in"
  CATEGORIES ||--o{ PRODUCTS : classifies
  SUPPLIERS ||--o{ PRODUCTS : offers
  STORES ||--o{ CART_ITEMS : "holds in cart"
  PRODUCTS ||--o{ CART_ITEMS : "is in"
  STORES ||--o{ ORDER_SUBMISSIONS : submits
  ORDER_SUBMISSIONS ||--|{ ORDERS : creates
  STORES ||--o{ ORDERS : places
  SUPPLIERS ||--o{ ORDERS : fulfils
  ORDERS ||--|{ ORDER_ITEMS : contains
  PRODUCTS ||--o{ ORDER_ITEMS : "is ordered as"
  ORDERS ||--|{ ORDER_STATUS_CHANGES : "has timeline"
  ORDERS ||--o{ NOTIFICATIONS : "is linked from"
  USERS {
    bigint id PK
    string name
    string email UK "trimmed, lower-case"
    string password "bcrypt, cost >= 10"
    enum role "admin, supplier, store"
    enum status "active, suspended"
    timestamp email_verified_at "null until verified"
    timestamp created_at
  }
  LOGIN_ATTEMPTS {
    string email PK "normalised; may have no user"
    int failed_count
    timestamp locked_until
  }
  SUPPLIERS {
    bigint id PK
    bigint user_id FK,UK
    string business_name
    string license_number "required, max 50"
    string phone
    enum approval_status "pending, approved, rejected"
    string rejection_reason "not blank when rejected"
    bigint decided_by FK "administrator, null while pending"
    timestamp decided_at
    string registered_ip
    timestamp submitted_at "set at verification and re-application, null before"
    timestamp created_at
  }
  STORES {
    bigint id PK
    bigint user_id FK,UK
    string business_name
    string license_number "optional, max 50"
    string phone
    enum approval_status "pending, approved, rejected"
    string rejection_reason "not blank when rejected"
    bigint decided_by FK "administrator, null while pending"
    timestamp decided_at
    string registered_ip
    timestamp submitted_at "set at verification and re-application, null before"
    timestamp created_at
  }
  EMAIL_LINKS {
    bigint id PK
    bigint user_id FK
    enum purpose "verify_email, reapply, reset_password"
    string token_hash UK
    timestamp sent_at
    timestamp expires_at "sent_at + 24 h; + 60 min for reset_password"
    timestamp used_at
    timestamp revoked_at "set when a newer link is sent"
  }
  AUDIT_LOG {
    bigint id PK
    bigint actor_id FK "null when the system acts"
    string action "e.g. product.price_changed"
    string target_type
    bigint target_id
    json old_values
    json new_values
    timestamp created_at
  }
  ORDER_REFERENCE_COUNTERS {
    date day PK "Asia/Gaza date"
    int last_value "<= 999999; row locked while incrementing"
  }
  SESSIONS {
    string id PK "regenerated at login"
    bigint user_id FK "nullable before login"
    text payload
    int last_activity
  }
  CATEGORIES {
    bigint id PK
    string name_ar "display form"
    string name_en "display form"
    string name_ar_key UK "normalised"
    string name_en_key UK "normalised"
    boolean is_active
  }
  PRODUCTS {
    bigint id PK "UNIQUE(id, supplier_id)"
    bigint supplier_id FK
    bigint category_id FK
    string name
    string unit "1-30 characters"
    decimal price "10,2 and > 0"
    int stock_quantity ">= 0"
    boolean is_active
    timestamp created_at
  }
  CART_ITEMS {
    bigint id PK
    bigint store_id FK
    bigint product_id FK
    int quantity "> 0; UNIQUE(store_id, product_id)"
    decimal price_seen "price shown when added or refreshed"
  }
  ORDER_SUBMISSIONS {
    bigint id PK
    bigint store_id FK
    string idempotency_key "UNIQUE(store_id, idempotency_key)"
    string note_hash
    timestamp created_at
  }
  ORDERS {
    bigint id PK "UNIQUE(id, supplier_id)"
    bigint submission_id FK
    bigint store_id FK
    bigint supplier_id FK
    string reference_number UK "SL-YYYYMMDD-NNNNNN"
    enum status "pending, confirmed, ready, completed, rejected, cancelled"
    decimal total_amount
    text notes
    timestamp created_at
  }
  ORDER_ITEMS {
    bigint id PK
    bigint order_id FK "with supplier_id: FK to orders(id, supplier_id)"
    bigint product_id FK "with supplier_id: FK to products(id, supplier_id)"
    bigint supplier_id
    int quantity "> 0"
    decimal unit_price "frozen at submission"
    decimal subtotal
  }
  ORDER_STATUS_CHANGES {
    bigint id PK
    bigint order_id FK
    enum from_status "null for the first entry"
    enum to_status
    bigint changed_by FK "null when the system acts"
    enum reason_code "supplier_reason, store_reason, expired, supplier_deactivated, store_deactivated"
    string reason_text "not blank when reason_code = supplier_reason or store_reason"
    timestamp changed_at
  }
  NOTIFICATIONS {
    bigint id PK
    bigint user_id FK
    bigint order_id FK "nullable"
    string type
    json data "parameters for the text, e.g. reference, reason"
    boolean is_read
    timestamp created_at
  }
```

Additions to the report's ten tables and why: `login_attempts` (AC 1.3: lock emails without accounts too),
`email_links` (AC 13.1–13.10), `audit_log` and `order_reference_counters` (spec 4.1, invariants #19 and #34), `decided_by`/`decided_at`/`registered_ip` on the profiles and `users.email_verified_at` (spec 4.1), `sessions` (Laravel database session driver, AC 1.1, 11.1), `categories` (Story 12),
`cart_items` (Story 5, AC 6.9), `order_submissions` (AC 6.5–6.8; one key creates several orders, so the key cannot sit
on `orders`), `order_status_changes` (AC 8.2), `orders.submission_id`, `order_items.supplier_id` (for the composite
keys of invariant #17), `products.category_id` instead of free text, `phone` on the profiles, and notifications stored as
`type` + `data` instead of a fixed title and body (invariant #28).

### 3b. Iteration 2

`INVOICES` (order_id, invoice_number UK, pdf_path, issued_at), `PRICE_LOCKS` (product_id, store_id, locked_price,
valid_from, valid_until) stay as in the report until their stories are written. `FAVORITES` (store_id, supplier_id,
created_at; primary key of both ids) comes with Story 19.

---

## 4. Order Finite State Machine (FSM)

```mermaid
stateDiagram-v2
  [*] --> pending : store submits cart
  pending --> confirmed : supplier confirms (stock reduced)
  pending --> rejected : supplier rejects (reason text required)
  pending --> cancelled : cancelled by the store (reason text required), expired after 72 h (system) or account deactivated (administrator)
  confirmed --> ready : supplier marks ready for pickup
  confirmed --> cancelled : account deactivated (administrator, stock returned)
  ready --> completed : supplier marks collected
  ready --> cancelled : account deactivated (administrator, stock returned)
  completed --> [*]
  rejected --> [*]
  cancelled --> [*]
```

A store owner cancels only a `pending` order, with a reason (Story 20). Suppliers and store owners can never
cancel or reject after `confirmed`; only the deactivation of either account cancels a `confirmed` or `ready` order
(spec Q2, decided 2026-12-18).

## 4b. Registration FSM

```mermaid
stateDiagram-v2
  [*] --> pending : registration submitted (email not verified; hidden from administrators)
  pending --> approved : administrator approves
  pending --> rejected : administrator rejects (reason required)
  rejected --> pending : applicant uses a valid re-application link
  approved --> [*]
```

A `pending` registration becomes visible in the administrator's queue when its email is verified (AC 13.3); verifying
changes `email_verified_at` only, not the approval status.

## 4c. Account Status FSM (approved suppliers and stores only)

```mermaid
stateDiagram-v2
  [*] --> active : account created
  active --> suspended : administrator deactivates (approved accounts only, never administrators)
  suspended --> active : administrator reactivates
```

---

## 5. Sequence Flow — Submit Cart (Story 6)

```mermaid
sequenceDiagram
  autonumber
  actor S as Store Owner
  participant API as Ordering API
  participant DB as PostgreSQL
  participant N as Notifier
  S->>API: POST /api/orders (Idempotency-Key, note)
  alt no key
    API-->>S: 400 IdempotencyKeyRequired
  else key present
    API->>DB: BEGIN; find submission by (store, key), waiting if another request holds it
    alt key used, same note hash
      API-->>S: 200 original reference numbers
    else key used, different note hash
      API-->>S: 409 IdempotencyKeyReused
    else new key
      API->>DB: load cart lines with current price, availability and stock
      alt cart empty
        API-->>S: 409 CartEmpty
      else any line changed
        API->>DB: refresh changed prices, remove unavailable lines; COMMIT (no submission stored)
        API-->>S: 409 CartChanged (list of changes)
      else nothing changed
        API->>DB: insert submission, one order per supplier, lines, first status change; empty cart; COMMIT
        API->>N: notify each supplier (after commit)
        API-->>S: 201 reference numbers
      end
    end
  end
```

---

## 6. Consistency Matrix (CRUD)

Sessions are also read on every authenticated request; that read is not repeated in each row.

| Story                     | Users            | Login Attempts | Suppliers | Stores  | Email Links   | Sessions   | Categories | Products       | Cart Items | Submissions | Orders | Order Items | Status Changes | Notifications |
| :------------------------ | :--------------- | :------------- | :-------- | :------ | :------------ | :--------- | :--------- | :------------- | :--------- | :---------- | :----- | :---------- | :------------- | :------------ |
| **1: Log In**             | R                | C, R, U        | R         | R       | —             | C          | —          | —              | —          | —           | —      | —           | —              | —             |
| **2: Approve**            | R                | —              | R, U      | R, U    | —             | —          | —          | —              | —          | —           | —      | —           | —              | —             |
| **3: Catalog**            | —                | —              | R         | —       | —             | —          | R          | C, R, U        | —          | —           | —      | —           | —              | —             |
| **4: Browse**             | R                | —              | R         | —       | —             | —          | R          | R              | —          | —           | —      | —           | —              | —             |
| **5: Cart**               | R                | —              | R         | R       | —             | —          | —          | R              | C, R, U, D | —           | —      | —           | —              | —             |
| **6: Submit**             | R                | —              | R         | R       | —             | —          | —          | R              | R, U, D    | C, R        | C, R   | C           | C              | C             |
| **7: Process**            | R                | —              | R         | R       | —             | —          | —          | R, U           | —          | —           | R, U   | R           | C              | C             |
| **15: Order details**     | —                | —              | R         | R       | —             | —          | —          | R              | —          | —           | R      | R           | —              | —             |
| **8: History**            | —                | —              | R         | R       | —             | —          | —          | R              | —          | —           | R      | R           | R              | —             |
| **9: Notifications**      | R                | —              | —         | —       | —             | —          | —          | —              | —          | —           | R      | —           | —              | R, U          |
| **10: Register** (deprecated) | C, R, U          | —              | C, R, U   | C, R, U | C, R, U       | —          | —          | —              | —          | —           | —      | —           | —              | C             |
| **13: Register + Verify**  | C, R, U          | —              | C, R, U   | C, R, U | C, R, U       | —          | —          | —              | —          | —           | —      | —           | —              | C             |
| **11: Deactivate**        | R, U             | —              | R         | R       | —             | D          | —          | —              | —          | —           | R, U   | —           | C              | C             |
| **12: Categories**        | —                | —              | —         | —       | —             | —          | C, R, U    | R              | —          | —           | —      | —           | —              | —             |
| **16: Log out**           | —                | —              | —         | —       | —             | D          | —          | —              | —          | —           | —      | —           | —              | —             |
| **18: Search** | R | — | R | — | — | — | R | R | — | — | — | — | — | — |
| **19: Favorites** | R | — | R | R | — | — | — | — | — | — | — | — | — | — |
| **20: Cancel an order** | — | — | R | R | — | — | — | — | — | — | R, U | — | C | C |
| **21: Reset password** | R, U | U | — | — | C, R, U | D | — | — | — | — | — | — | — | — |
| **22: Profile** | R, U | — | R, U | R, U | — | — | — | — | — | — | — | — | — | — |

`favorites` is created, read and deleted by Story 19 only. `audit_log` is written by Stories 3, 11, 12, 21 and 22 (C) and `order_reference_counters` by Story 6 (C, U); neither is read by a
story. Every iteration-1 entity is touched by at least one story, and every story touches at least one entity.
Iteration-2 entities (section 3b) are intentionally untouched.
