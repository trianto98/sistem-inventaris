
# Stage 6 — Application Layout and Dashboard

## 1. Overview

Stage 6 establishes the shared application interface
and role-based dashboard architecture for Sistem Inventaris.

The application uses Laravel, Blade, Tailwind CSS 4,
Vanilla JavaScript, Vite, and PostgreSQL.

## 2. Implemented Features

- Application design system.
- Shared application layout.
- Responsive sidebar.
- Profile dropdown.
- Superadmin dashboard.
- Admin dashboard.
- Personal user dashboard.
- Notification center.
- User profile management.
- Password update functionality.
- Reusable Blade UI components.
- Account approval layout integration.

## 3. Application Layouts

resources/views/layouts/app.blade.php

resources/views/layouts/auth.blade.php

The temporary administrator layout has been removed.

## 4. Dashboard Architecture

Controller:

app/Http/Controllers/DashboardController.php

Service:

app/Services/DashboardService.php

Views:

resources/views/dashboard/index.blade.php
resources/views/dashboard/superadmin.blade.php
resources/views/dashboard/admin.blade.php
resources/views/dashboard/user.blade.php

Dashboard data is scoped according to the authenticated
user's role and ownership requirements.

## 5. Authorization

Supported roles:

- Superadmin
- Admin
- User

Authentication, account status, role authorization,
and ownership checks are enforced by the backend.

Navigation visibility is not an authorization mechanism.

## 6. Notification Center

Notifications are personal to the authenticated user.

The notification center supports filtering, pagination,
unread counts, and explicit read operations.

Real-time notification delivery is not implemented.

## 7. User Profile and Password Policy

Users can manage their personal information and password.

Development password minimum: 8 characters.
Password maximum: 72 bytes.

Profile changes require current password confirmation.

Administrative privileges cannot be modified
through the personal profile.

Other database sessions are deleted after
a successful password change.

## 8. Reusable Components

The shared UI component library contains 18 components.

Components cover buttons, badges, alerts, form controls,
tables, page headings, status displays, charts,
and confirmation dialogs.

Six Vanilla JavaScript modules support UI interactions.

## 9. Database Baseline

Development database: inventaris_db.
Testing database: inventaris_test.

Expected inventory baseline:

- Roles: 3
- Users: 4
- Active users: 3
- Pending users: 1
- Categories: 5
- Items: 10
- Warehouses: 3
- Stock records: 12
- Total quantity: 154
- Available quantity: 154
- Opening stock movements: 12
- Loans: 0
- Returns: 0

Testing data must remain isolated from development data.

## 10. Verification Baseline

Verified at the end of Stage 6.11:

- Automated tests: 376 passed.
- Assertions: 1557.
- Failed tests: 0.
- CSS bundle: 75.65 kB.
- JavaScript bundle: 6.94 kB.
- Git commit: f7c1099.

Stage 6.12 final verification:

- Automated tests: Pending verification.
- PHP and Blade syntax: Pending verification.
- JavaScript and frontend build: Pending verification.
- Database integrity: Pending verification.
- Composer audit: Pending verification.
- NPM audit: Pending verification.
- Manual browser testing: Pending verification.

Replace pending results with actual verification results
before merging the feature branch into master.

## 11. Known Limitations

- No master data management interface yet.
- Loan and return transaction services are not implemented.
- No real-time notifications.
- No email verification or password recovery.
- No profile image uploads.
- Concurrent session revocation requires further review.
- Production-scale query performance has not been benchmarked.
- Automated browser testing has not been implemented.
- Production password and HTTPS policies require finalization.

## 12. Next Development Stage

Stage 7 — Master Data Management.

Planned modules:

- Category management.
- Warehouse management.
- Item management.
- Stock management.
- Inventory catalog.
- Stock movement history.

All new operational modules must reuse
the shared application layout and UI components.

Stock changes must preserve database constraints,
transactional consistency, and movement history.
