
# Master Data Management

## 1. Overview

Master data management is introduced in Stage 7.

The module uses Laravel, Blade, Tailwind CSS 4,
Vanilla JavaScript, and PostgreSQL.

Existing database models and migrations are reused.

## 2. Architecture

HTTP routes and middleware enforce access restrictions.

Controllers handle HTTP requests and responses.

Form Requests validate submitted data.

Services implement business rules, transactions,
authorization, and audit logging.

Database constraints protect data integrity.

## 3. Authorization

Master data management is restricted to active
Admin and Superadmin accounts.

Regular users will access inventory through
the separate inventory catalog.

Shared access helper:

app/Services/MasterData/MasterDataAccess.php

Navigation visibility does not replace
backend authorization.

## 4. Master Data Entities

- Categories
- Warehouses
- Items
- Stocks
- Stock movements

The inventory uses quantity-based stock management.

Each item and warehouse combination must be unique.

## 5. Data Lifecycle

Deactivation is preferred over permanent deletion.

Dependent records must not be deleted.

Deactivation must consider pending and outstanding
loan transactions before it is allowed.

Stock movement history must be preserved.

## 6. Stock Rules

Available quantity must not exceed total quantity.

All quantities must remain nonnegative.

Allocated quantity equals total minus available.

Stock-in and stock-out modify total and available
quantities by the same amount.

Loan approval reduces available quantity only.

Return approval increases available quantity only.

Stock changes must use database transactions,
appropriate row locking, and movement records.

Direct quantity editing through general master
data forms is not permitted.

## 7. Audit Rules

Successful master data mutations must create
appropriate activity logs.

Stock quantity changes must create stock movements.

Passwords, tokens, and sensitive credentials
must not be recorded in audit logs.

## 8. Master Data Landing Page

Route:

GET /admin/master-data

Route name:

admin.master-data.index

The page displays total master data records,
including inactive records.

Module links become available when their
corresponding routes are registered.

## 9. Implementation Status

- Stage 7.1: Master Data Architecture
- Stage 7.2: Category CRUD — Implemented
- Stage 7.3: Warehouse CRUD — Implemented
- Stage 7.4: Item CRUD — Implemented
- Stage 7.5: Item Image Management — Implemented
- Stage 7.6: Stock Management — Implemented (local verification required for Batch 2)
- Stage 7.7: Stock In and Stock Out — Implemented (local verification required for Batch 2)
- Stage 7.8: Stock Adjustment — Implemented (local verification required for Batch 2)
- Stage 7.9: Stock Movement History — Implemented (local verification required for Batch 2)
- Stage 7.10: Inventory Catalog — Implemented (local verification required for Batch 2)
- Stage 7.11: Integration — Planned
- Stage 7.12: Testing and Finalization — Planned

## 10. Testing

Run:

    php artisan test --filter=MasterDataAccessTest
    php artisan test

Stage 7.1 introduces access, navigation, statistics,
layout, and read-only behavior tests.

## 11. Development Baseline

Categories: 5
Warehouses: 3
Items: 10
Stock records: 12
Total quantity: 154
Available quantity: 154
Stock movements: 12

Password minimum remains 8 characters.

## 12. Limitations

Stage 7.1 provides architecture and read-only
master data navigation.

Master data mutations and stock transaction
services will be implemented in later stages.

No additional migrations or dependencies
are required for Stage 7.1.

## 13. Category Management

Stage 7.2 implements category CRUD using the
existing database schema and shared UI components.

Category mutations use transactional services
and activity logging.

Deactivation and deletion are restricted by
inventory dependencies and unfinished loans.

See category-management.md for implementation details.


## Warehouse and Item Management (7.3–7.5)

See warehouse-item-management.md. Verification pending until local tests pass.

## Stock and catalog

See stock-catalog.md. Local verification required.

## Stage 7 integration

Stock threshold notifications and catalog transaction navigation are introduced in the transactions batch. See docs/transactions.md. Automated verification and manual browser testing must be recorded after local execution.
