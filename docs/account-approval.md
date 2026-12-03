# Account Approval

## 1. Overview

Account approval was originally implemented during
Stage 5 and integrated into the shared application
layout during Stage 6.11.

Active administrators can review pending
registrations belonging to regular users.

## 2. Authorization

Supported roles:

- Superadmin
- Admin

Guests, inactive accounts, and regular users
cannot perform administrative approval operations.

Administrator accounts cannot be processed through
the regular registration approval workflow.

## 3. Architecture

Controller:

app/Http/Controllers/Admin/AccountApprovalController.php

Service:

app/Services/AccountApprovalService.php

Form Request:

app/Http/Requests/Admin/AccountApprovalRequest.php

Routes:

routes/admin.php

View:

resources/views/admin/account-approvals/index.blade.php

Layout:

resources/views/layouts/app.blade.php

## 4. Features

- Registration statistics.
- Pending, active, and rejected status filters.
- Search by name, email, and department.
- Server-side pagination.
- Registration approval.
- Registration rejection.
- Approval notes and rejection reasons.
- Personal notification bell.
- Responsive application sidebar.
- Profile dropdown.

## 5. Business Rules

Only pending regular user accounts can be processed.

Approval changes the account status to active.

Rejection changes the account status to rejected.

Rejection requires a reason.

Processed accounts cannot be approved or rejected
again through this workflow.

All decisions are handled by the existing
AccountApprovalService.

Database transactions and row locking are used
by the service.

Approval records, activity logs, and notifications
are created by the existing workflow.

## 6. Routes

GET /admin/account-approvals

PATCH /admin/account-approvals/{user}

Authentication, active account, and administrator
role checks are required.

The PATCH route uses CSRF protection.

## 7. UI Integration

The account approval page uses shared components:

- x-ui.page-heading
- x-ui.stat-card
- x-ui.alert
- x-ui.input
- x-ui.button
- x-ui.account-status
- x-ui.empty-state

Approval actions retain the existing
submitter-based confirmation mechanism.

Approval notes are restored only to the form
associated with the previous submission.

The approval_target input is used for display
purposes and does not determine authorization
or the target account.

## 8. Testing

Run:

    php artisan test --filter=AccountApprovalTest
    php artisan test --filter=AccountApprovalLayoutTest

The original business logic tests are retained.

Additional tests verify shared layout integration,
personal notifications, navigation, secure form
structure, escaped output, read-only behavior,
and access restrictions.

## 9. Current Limitations

Account approval does not provide administrator
creation, role management, account reactivation,
or account deletion.

These operations require separate business rules
and authorization checks.

Browser interaction and concurrent approval
behavior require additional end-to-end testing.
