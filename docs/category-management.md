# Category Management

## 1. Overview

Category management is implemented during Stage 7.2.

Active Admin and Superadmin accounts can manage
inventory categories through the application.

## 2. Features

- Category list.
- Case-insensitive search.
- Active and inactive status filters.
- Server-side pagination.
- Category creation.
- Category details.
- Category update.
- Activation and deactivation.
- Restricted permanent deletion.
- Activity logging.

## 3. Data Validation

Code:

- Required.
- Maximum 30 characters.
- Unique.
- Normalized to uppercase.
- Supports letters, numbers, hyphens, and underscores.

Name:

- Required.
- Maximum 100 characters.
- Unique according to the existing database constraint.

Description:

- Optional.
- Maximum 2000 characters.

Status:

- Required boolean.

## 4. Business Rules

Categories with pending or outstanding loans
cannot be deactivated.

Categories with allocated stock cannot be deactivated.

Deactivation does not modify individual item statuses.

Permanent deletion requires an inactive category
with no related items.

Category operations must not change stock quantities
or stock movement history.

## 5. Architecture

Controller:

app/Http/Controllers/Admin/MasterData/CategoryController.php

Form Request:

app/Http/Requests/MasterData/SaveCategoryRequest.php

Service:

app/Services/MasterData/CategoryService.php

Views:

resources/views/admin/master-data/categories/

Routes:

routes/master-data.php

## 6. Security

Authentication, active account, and administrator
role checks are required.

The service rechecks the actor's permissions
inside database transactions.

Mutation forms use CSRF protection.

Database constraints remain the final protection
against duplicate codes and names.

## 7. Activity Logs

Module:

master_data

Actions:

- category_created
- category_updated
- category_deleted

Logs retain old and new values where applicable.

Unchanged records do not generate update logs.

Category mutations and activity logs are stored
within the same database transaction.

## 8. Testing

Run:

    php artisan test --filter=CategoryManagementTest
    php artisan test

Stage 7.2 introduces 31 automated tests.

## 9. Limitations

Category name uniqueness follows the existing
case-sensitive PostgreSQL constraint.

Cross-module locking rules must be coordinated
when implementing item, stock, and loan services.

Concurrent mutations have not yet been verified
through parallel end-to-end requests.

No new migration or dependency is required.
