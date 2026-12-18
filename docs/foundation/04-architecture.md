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
| **Data Retention**         | NFR-6: 7 years of orders                            | No hard deletes of orders or products; terminal statuses instead.                                                  |

---

## 2. Architecture Decisions

ADRs are written and signed by the project owner (`docs/foundation/adr/` is a protected path). The five decisions
below exist as agent drafts outside that folder and await the owner's rewrite; they were critiqued with the
devil's-advocate prompt on 2026-12-18:

- ADR-0001: repository layout (Laravel at the root with the SPA) — open: Inertia.js and cookie-based Sanctum not yet compared.
- ADR-0002: PostgreSQL instead of the report's MySQL — owner decision; draft text to be confirmed.
- ADR-0003: `.env` outside the repository — owner decision; alternatives (fixed absolute path, server environment) to record.
- ADR-0004: framework-free domain core — open: full hexagon versus a pure core for state machine and rules only.
- ADR-0005: live notifications — open: WebSockets (Reverb) versus Server-Sent Events, and the alert library.

---

## 3. System Context & Container Topology

```mermaid
flowchart LR
  SO(["Store Owner"]) --> W
  SU(["Supplier"]) --> W
  AD(["Administrator"]) --> W
  subgraph S["StockLink (one Laravel deployable)"]
    W["React + Tailwind SPA (resources/js, Vite)"] -->|JSON over HTTPS, Sanctum token| A["Laravel API (/api/*)"]
    A --> D[("PostgreSQL")]
    A --> F[("Local storage: invoice PDFs, product images")]
    A -->|broadcast events| R["WebSocket server (Laravel Reverb)"]
    R -->|private channel per user, WSS| W
  end
  A -->|HTTPS, iteration 2| O["OpenAI API (recommendations)"]
  A -->|SMTP| M["Mail server (approval, rejection, re-application emails)"]
```

---

## 4. Bounded Context Modules & Boundaries

| Module            | Core Responsibility                                                     | Public API Exposed (domain use cases)                                  |
| :---------------- | :---------------------------------------------------------------------- | :--------------------------------------------------------------------- |
| **Identity**      | Registration, re-application, login, lockout, roles, approval, deactivation. | `Register`, `Reapply`, `Authenticate`, `ApproveRegistration`, `RejectRegistration`, `DeactivateAccount`, `ReactivateAccount` |
| **Catalog**       | Categories, products, directory of approved suppliers; later price locks and bulk updates. | `ManageCategory`, `AddProduct`, `UpdateProduct`, `DeactivateProduct`, `ListSupplierCatalog` |
| **Ordering**      | Cart, order submission, order state machine, expiry, timeline.          | `AddToCart`, `SubmitCart`, `ChangeOrderStatus`, `ExpirePendingOrders`, `OrderTimeline` |
| **Notifications** | Storing and reading in-app notifications; later push delivery.          | `Notify`, `ListNotifications`, `MarkAsRead`                            |
| **Invoicing**     | PDF invoices (iteration 2).                                              | `IssueInvoice`                                                         |
| **Insights**      | Analytics and AI recommendations (iteration 2).                         | `Recommend`, `SupplierAnalytics`                                       |

---

## 5. Code Layout (inside the Laravel root)

```
app/Domain/<Module>/        plain PHP: entities, value objects, use cases, Result types, port interfaces
app/Infrastructure/<Module>/ adapters: Eloquent repositories, clock, notifier, PDF renderer, OpenAI client
app/Http/                   controllers map Result errors to HTTP codes; role middleware; form requests for shape only
resources/js/               React SPA (Tailwind, RTL, logical CSS properties)
tests/Unit/Domain/          acceptance tests named ac_<story>_<n>, no database
tests/Feature/              HTTP + database tests (RBAC, ownership, transactions)
tests/Contract/             adapter contract tests against contracts/<provider>.json
```

Rule: nothing under `app/Domain` may import `Illuminate\` or `App\Infrastructure`; a test enforces it (ADR-0004).
