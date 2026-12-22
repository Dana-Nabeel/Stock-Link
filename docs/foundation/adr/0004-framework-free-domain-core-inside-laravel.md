# ADR-0004: Framework-free domain core inside Laravel

Status: Accepted · 2026-12-18 · Owner: Dana Nabeel Salem

## Context

The governance rules require hexagonal ports and adapters: the domain never imports a framework or a database, and
expected failures are returned as values, not thrown. Laravel's usual style puts rules in Eloquent models and
controllers, which ties them to the framework and makes them slow to test. StockLink also has many simple read
screens where a full hexagon would only add mapping code, and its hardest acceptance criteria are about concurrency,
which only the database can guarantee.

## Options considered

1. Standard Laravel style: rules in Eloquent models, controllers and form requests.
2. A full hexagon for every module and every read and write.
3. A pure core with value objects, state machines and rule functions only; use cases in Laravel services using
   Eloquent directly.
4. A plain-PHP core for the rules and the use cases that change state; read-only queries in the infrastructure layer.

## Decision

Option 4. `app/Domain/<Module>` holds plain PHP: value objects (email, money, quantity, login attempts, blank-text
rule), state machines (order, registration, account status), and use cases that change state (register, approve,
add to cart, submit cart, change order status, deactivate, expire orders), each returning a `Result` with a named
error code. Validation inside a use case collects every invalid field before returning, so one response lists all
error keys (AC 3.2). Ports in the domain: repositories, clock, mailer, notifier, a unit of work, and later the PDF
renderer and OpenAI client. The unit-of-work adapter runs a use case inside one database transaction and rolls back
whenever the `Result` is an error, except where the specification says the change must stay (the cart refresh on
`CartChanged`, AC 6.9–6.10). Repository writes that change a status or stock carry the expected current value, so a
lost race returns an error instead of overwriting (AC 7.11, 7.12).

Read-only lists and details (catalog, order history, timeline, notifications) are query classes in
`app/Infrastructure`, always scoped by the owner id from the session, returning plain arrays plus pagination data
(`total`, page, per page). Controllers map each error code to the HTTP status in spec section 4.0.

## Consequences

- Business rules and state machines are unit-tested in milliseconds without a database.
- Read screens stay short and use Eloquent's pagination and eager loading.

* Acceptance tests live where their criterion can be proven: rule-only criteria in `tests/Unit/Domain`, criteria that
  need HTTP, the database or two connections (for example 1.2, 3.2, 6.7, 7.11, 7.12, 9.6–9.9, NFR-3, NFR-6) in
  `tests/Feature`. Every test keeps the `ac_<story>_<n>` name.
* More files than a typical Laravel application; mapping between Eloquent models and domain objects is written by
  hand, and invariants enforced in both code and SQL (ADR-0002) must stay in sync.
* An architecture test must fail if `app/Domain` imports `Illuminate\` or `App\Infrastructure\`; the tool for it
  (for example Pest's `arch()`) is a dev dependency that needs approval.
