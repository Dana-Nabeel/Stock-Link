# Brief: StockLink

> **Governance Foundation Document 01:** High-Level Vision, Purpose & Boundaries.
> Source: FYP report `StockLink_FYP_I.docx` (Al Azhar University – Gaza), chapters 2–3.

---

## 1. Problem Statement

Retail stores in Gaza order from their suppliers through WhatsApp messages and phone calls. Orders are unstructured,
undocumented and easy to get wrong. Suppliers receive orders through several disconnected channels, so they cannot
prioritise fulfilment or keep accurate records. Neither side has a shared order history to analyse or to settle a
dispute. Store owners cannot compare prices across suppliers without asking each one, and restocking decisions are
made by intuition instead of data.

---

## 2. Users & Roles

| Role                     | Operational Needs from the System                                                                                         |
| :----------------------- | :------------------------------------------------------------------------------------------------------------------------ |
| **Store Owner**          | Find approved suppliers, browse their catalogs, order from several suppliers in one cart, track every order to collection. |
| **Supplier**             | Publish and price a catalog, receive orders in one place, move each order through its status pipeline, protect agreed prices. |
| **System Administrator** | Approve or reject supplier and store registrations, deactivate accounts, manage categories, watch platform activity.       |
| **Visitor**              | See what StockLink offers and submit a supplier or store registration request.                                             |

---

## 3. Success Metrics

- Every order placed on StockLink has a unique reference number and a complete, timestamped status history (zero orders
  without a traceable record).
- A store owner can go from an empty cart to submitted orders with two or more suppliers in a single checkout.
- Primary user actions respond within 2 seconds under normal conditions (report S3).
- Only administrator-approved suppliers and stores can log in and trade (zero unapproved accounts with access).

---

## 4. Out-of-Scope (Deferred for v1)

- Native mobile applications (the web interface is responsive for desktop and tablet).
- Integration with third-party accounting or ERP systems.
- Real-time delivery tracking through GPS (fulfilment is pickup by the store owner).
- Online payment processing.
- Languages other than Arabic and English.

---

## 5. Decisions Since the Report (2026-12-18, project owner)

- The interface is bilingual: Arabic first (RTL, default), English second. This replaces the report's
  "multi-language support is out of scope".
- Self-registration (U2, U3), account deactivation (U34) and category management (U36) move into the first iteration.
- Stock is checked in the cart, at submission and at confirmation; confirmation reduces it.
- Pending orders expire after 72 hours; nothing can be cancelled or rejected after confirmation.
- The database is PostgreSQL instead of MySQL (ADR-0002).

## 6. Open Questions

- See `02-spec.md`, section 8.
