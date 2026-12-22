# Architecture: StockLink

> **Governance Foundation Document 04:** Architecture Drivers, C4 Topology, and Module Boundaries.

---

## 1. Quality Attributes Driving Architectural Decisions

| Quality Attribute          | Requirement Target                                  | Architectural Implication                                                                                          |
| :------------------------- | :-------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------- |
| **Availability**           | NFR-2: 99.5 % uptime, daily backups                 | Single deployable Laravel app behind NGINX on one Linux host; health endpoint; daily `pg_dump` backup.             |
| **Privacy & Security**     | NFR-3: TLS 1.2+, bcrypt ≥ 10, Sanctum, RBAC         | Role middleware on every route group; ownership checked in repositories from the session user; secrets outside the repo (ADR-0003). |
| **Performance**            | NFR-1: < 2 s, 500 sessions; NFR-5: 5,000 products   | Paginated catalog queries, indexes on foreign keys and status, no N+1 queries (eager loading, query-count tests). |
| **Operational Simplicity** | One developer, one server                           | Modular monolith (ADR-0001) with a framework-free domain core (ADR-0004).                                          |
| **Data Retention**         | NFR-6: 7 years of orders                            | No hard deletes; database triggers reject `DELETE` on order history and `ON DELETE RESTRICT` protects parents (ADR-0002). |

---

## 2. Architecture Decisions

ADRs are written and signed by the project owner in `docs/foundation/adr/` (a protected path). All five were critiqued
with the devil's-advocate prompt, corrected, and **accepted by the project owner** (ADR-0001 on 2026-12-19 after the
switch to cookie sessions, the others on 2026-12-18).

| ADR      | Status   | Decision |
| :------- | :------- | :------- |
| ADR-0001 | Accepted | Laravel at the repository root with the React SPA built by Vite; Sanctum SPA authentication with HttpOnly session cookies and CSRF protection. |
| ADR-0002 | Accepted | PostgreSQL instead of the report's MySQL; invariants enforced in the database as well as in code. |
| ADR-0003 | Accepted | Environment files outside the repository, located by `STOCKLINK_ENV_PATH`. |
| ADR-0004 | Accepted | Plain-PHP core for rules and state-changing use cases; read-only queries in the infrastructure layer. |
| ADR-0005 | Accepted | Live notifications over WebSockets (Laravel Reverb + Echo) with a polling fallback. |

---

## 3. System Context & Container Topology

```mermaid
flowchart LR
  SO(["Store Owner"]) --> W
  SU(["Supplier"]) --> W
  AD(["Administrator"]) --> W
  subgraph S["StockLink (one Laravel deployable)"]
    W["React + Tailwind SPA (resources/js, Vite)"] -->|JSON over HTTPS, session cookie + CSRF| A["Laravel API (/api/*)"]
    A --> D[("PostgreSQL")]
    A --> F[("Local storage: invoice PDFs, product images")]
    A -->|broadcast events| R["WebSocket server (Laravel Reverb)"]
    R -->|private channel per user, WSS| W
  end
  A -->|HTTPS, iteration 2| O["OpenAI API (recommendations)"]
  A -->|SMTP| M["Mail server (approval, rejection, re-application emails)"]
```

Processes on the server besides NGINX and PHP-FPM: Reverb (WebSockets), a queue worker (broadcasts and emails) and the
scheduler (expiry of pending orders), kept alive by Supervisor and cron (ADR-0005).

---

## 4. Bounded Context Modules & Boundaries

| Module            | Core Responsibility                                                     | Domain use cases (state changes) · read queries (infrastructure)        |
| :---------------- | :---------------------------------------------------------------------- | :--------------------------------------------------------------------- |
| **Identity**      | Registration, re-application, login, lockout, roles, approval, deactivation. | `Register`, `Reapply`, `Authenticate`, `ApproveRegistration`, `RejectRegistration`, `DeactivateAccount`, `ReactivateAccount` |
| **Catalog**       | Categories, products, directory of approved suppliers; later price locks and bulk updates. | `ManageCategory`, `AddProduct`, `UpdateProduct`, `DeactivateProduct` · reads: `SupplierDirectory`, `SupplierCatalog`, `CategoryList` |
| **Ordering**      | Cart, order submission, order state machine, expiry, timeline.          | `AddToCart`, `ChangeCartLine`, `RemoveCartLine`, `SubmitCart`, `ChangeOrderStatus`, `ExpirePendingOrders` · reads: `Cart`, `OrderHistory`, `OrderTimeline`, `IncomingOrders` |
| **Notifications** | Storing and reading in-app notifications; later push delivery.          | `Notify`, `MarkAsRead` · reads: `NotificationList`                    |
| **Invoicing**     | PDF invoices (iteration 2).                                              | `IssueInvoice`                                                         |
| **Insights**      | Analytics and AI recommendations (iteration 2).                         | `Recommend`, `SupplierAnalytics`                                       |

---

## 5. Code Layout (inside the Laravel root)

```
app/Domain/<Module>/        plain PHP: entities, value objects, state machines, use cases, Result types, ports
app/Infrastructure/<Module>/ adapters: Eloquent repositories, unit of work, clock, mailer, notifier; read queries
app/Http/                   controllers map Result errors to HTTP codes; role middleware; form requests for shape only
resources/js/               React SPA (Tailwind, RTL, logical CSS properties)
tests/Unit/Domain/          ac_<story>_<n> tests for rule-only criteria, no database
tests/Feature/              ac_<story>_<n> tests that need HTTP, the database or two connections; RBAC matrix
tests/Contract/             adapter contract tests against contracts/<provider>.json
```

Rule: nothing under `app/Domain` may import `Illuminate\` or `App\Infrastructure`; a test enforces it (ADR-0004).
