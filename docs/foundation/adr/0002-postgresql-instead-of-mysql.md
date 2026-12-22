# ADR-0002: PostgreSQL instead of MySQL

Status: Accepted · 2026-12-18 · Owner: Dana Nabeel Salem

## Context

The FYP report names MySQL. The development machine already has PostgreSQL (versions 18 and 19) and no MySQL server;
PHP loads `pdo_pgsql`, the driver Laravel uses (Windows Application Control blocks the separate `pgsql` and `gd`
extensions, which Laravel does not need for the database). The specification needs strong database guarantees: stock
that never goes negative under concurrent confirmations (AC 7.11), status changes that cannot both win (AC 7.12),
order lines that are never updated (AC 6.2) and order history that is never deleted (NFR-6).

## Options considered

1. Install MySQL 8 and follow the report as written.
2. Use PostgreSQL, already installed and fully supported by Laravel.
3. Use SQLite everywhere.

## Decision

Option 2. Development, testing and production use PostgreSQL. MySQL 8 also offers `CHECK` constraints, triggers and
row locks, so the deciding reasons are: PostgreSQL is already installed and working on the development machine,
schema changes run inside transactions (a failed migration leaves nothing half-done), and the same engine runs in
tests and production. Invariants from `03-domain.md` are enforced in the database as well as in code: `CHECK`
constraints, unique and composite foreign keys, conditional `UPDATE ... WHERE` statements for stock and status, and
triggers that reject `UPDATE` on `order_items` and `DELETE` on `orders`, `order_items` and `order_status_changes`,
plus `ON DELETE RESTRICT` on every foreign key that points from order history. The daily reference sequence
(`SL-YYYYMMDD-NNNNNN`) uses a counter table with one row per date, locked while incrementing.

## Consequences

- No extra database server to install; concurrency tests (AC 6.7, 7.11, 7.12) run against the production engine.
- A failed migration rolls back completely.

* The report (chapter 5) says MySQL: the supervisor is informed, and the final report mentions this ADR.
* Every rule exists twice (PHP and SQL) and both copies must change together; tests cover both.
* Concurrency tests use two real connections, so they cannot run inside one wrapping test transaction; they use
  migrate-and-truncate and run slower. CI needs a PostgreSQL service.
* Backups and the NFR-2 restore check use `pg_dump` / `pg_restore` of the same major version as the server.
* If Windows Application Control ever blocks `pdo_pgsql`, development stops until the policy allows it.
