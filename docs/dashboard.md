
# Dashboard

## 1. Overview

The dashboard provides role-based operational information
for authenticated and active users.

The application uses a shared dashboard route and
main application layout.

## 2. Architecture

Controller:

app/Http/Controllers/DashboardController.php

Service:

app/Services/DashboardService.php

Views:

resources/views/dashboard/index.blade.php
resources/views/dashboard/superadmin.blade.php

## 3. Superadmin Dashboard

Implemented during Stage 6.5.

Statistics:

- Active items
- Available operational stock quantity
- Active warehouses
- Outstanding loans
- Pending account registrations
- Active users

Additional information:

- Available quantity per warehouse
- User status distribution
- Pending loan requests
- Pending return requests
- Low stock records
- Out-of-stock records
- Overdue loans
- Recent system activities

## 4. Business Rules

Operational stock only includes active items,
active categories, and active warehouses.

Outstanding loans include approved and
partially returned loans.

Low stock excludes records with zero available quantity.

Pending account registrations only include users
with the user role.

Warehouse quantities aggregate numeric quantities
across different item units.

The dashboard does not modify inventory records.

## 5. Access Control

Superadmin statistics are only available to active
Superadmin accounts.

DashboardService also validates the user's role.

Admin and regular users do not receive the
Superadmin statistics or global activity logs.

## 6. Activity Log

The dashboard displays up to eight recent activities.

Activities are ordered by occurred_at and id.

Sensitive audit fields, credentials, raw old values,
raw new values, IP addresses, and user agents
are not displayed on the dashboard.

## 7. UI Components

- x-ui.card
- x-ui.stat-card
- x-ui.empty-state

Charts use HTML, CSS, and inline SVG without
additional charting dependencies.

## 8. Testing

Run:

    php artisan test --filter=SuperadminDashboardTest

All tests use the isolated testing database.

## 9. Current Limitations

- Admin Dashboard will be implemented in Stage 6.6.
- User Dashboard will be implemented in Stage 6.7.
- Notification Center will be implemented in Stage 6.8.
- Dashboard statistics are loaded on page requests.
- Live polling and WebSocket updates are not implemented.
- Aggregate queries are not cached.
- Production-scale query performance has not been benchmarked.


## 10. Admin Dashboard

Implemented during Stage 6.6.

The Admin Dashboard focuses on daily inventory operations.

### Operational Statistics

- Active items
- Available operational stock quantity
- Active warehouses
- Outstanding loans
- Pending account registrations
- Pending loan requests
- Pending return requests
- Overdue loans

### Stock Monitoring

The dashboard separates low-stock records
from out-of-stock records.

Stock Alerts display up to ten records.

Priority:

1. Out-of-stock records.
2. Low-stock records.
3. Available quantity ascending.
4. Record ID ascending.

Inactive items, categories, and warehouses
are excluded from operational stock monitoring.

### Approval Queue

Admin users can access account registration approval.

Loan and return approval links will be integrated
when the transaction routes are implemented.

### Architecture

Service method:

DashboardService::forAdmin()

View:

resources/views/dashboard/admin.blade.php

The shared dashboard route and application layout
remain unchanged.

### Access Control

Only active Admin accounts may call forAdmin().

The Admin Dashboard does not receive:

- Global activity logs.
- Global user status distribution.
- Active user count.

Regular users do not receive administrative
dashboard data.

### Testing

Run:

    php artisan test --filter=AdminDashboardTest

All automated tests use the isolated testing database.

Browser testing may use a dedicated local Admin account.

### Current Limitations

Stock alerts are limited to ten records.

Full stock management, loan management,
and return management will be implemented
in subsequent stages.


## 11. User Dashboard

Implemented during Stage 6.7.

The User Dashboard focuses on personal inventory
borrowing and return information.

### Personal Statistics

- Available item types.
- Outstanding personal loans.
- Pending personal loans.
- Completed personal loans.

### Attention Indicators

- Overdue personal loans.
- Loans due today through the next three days.
- Pending personal returns.

Overdue loans are excluded from the due-soon count.

### Available Inventory

Only items with positive available quantities
are included.

Items, categories, and warehouses must be active.

Quantities are aggregated per item across active
warehouses.

An item stored in multiple warehouses is counted
as one available item type.

The dashboard displays up to six available items.

### Personal Transactions

The dashboard displays:

- Up to five outstanding personal loans,
  ordered by due date and ID.
- Up to five recent personal loan records,
  ordered by creation time and ID.

### Data Isolation

Personal loan queries are scoped to the
authenticated user's ID.

Personal return queries verify both return ownership
and associated loan ownership.

The User Dashboard does not receive global user
statistics, administrative approval queues,
stock alerts, or global audit logs.

### Architecture

Service method:

DashboardService::forUser()

View:

resources/views/dashboard/user.blade.php

The existing dashboard route, application layout,
and middleware remain unchanged.

### Testing

Run:

    php artisan test --filter=UserDashboardTest

Automated tests verify inventory aggregation,
status calculations, date boundaries, authorization,
and isolation between users.

All fixtures use the isolated testing database.

### Current Limitations

The full inventory catalog and transaction
submission interfaces will be implemented
in subsequent stages.

Dashboard statistics are read-only and are
refreshed on each page request.

Displayed availability does not reserve stock.
Stock availability must be validated again
during the future loan approval process.

## 12. Account Approval Integration

Implemented during Stage 6.11.

The account approval page now uses the shared
application layout.

Sidebar navigation, personal notifications,
profile dropdown, and flash messages are available
without duplicating layout code.

The existing account approval business logic
and authorization rules remain unchanged.

