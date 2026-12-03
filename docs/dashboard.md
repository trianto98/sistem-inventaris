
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

