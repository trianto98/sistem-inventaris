# Reusable UI Components

## 1. Overview

Implemented during Stage 6.10.

The application uses reusable Blade components,
Tailwind CSS 4, and Vanilla JavaScript.

Components provide consistent styling and accessible
markup across inventory and transaction modules.

## 2. Component Directory

resources/views/components/ui/

## 3. Component Catalog

### General Components

- x-ui.card
- x-ui.stat-card
- x-ui.empty-state
- x-ui.page-heading
- x-ui.button
- x-ui.badge
- x-ui.alert

### Form Components

- x-ui.input
- x-ui.select
- x-ui.textarea
- x-ui.checkbox

### Status Components

- x-ui.account-status
- x-ui.loan-status
- x-ui.return-status
- x-ui.stock-status

### Data Presentation

- x-ui.table
- x-ui.warehouse-stock-chart

### Interactive Components

- x-ui.confirm-dialog

## 4. Button Component

Supported variants:

primary, secondary, success, danger, ghost.

Supported sizes:

sm, md, lg.

The default button type is button.

Submit buttons must explicitly use type="submit".

Internal navigation links use the href property.

Disabled navigation controls do not render an href.

## 5. Form Components

Form components support old input, initial values,
accessible labels, help text, and validation errors.

Named error bags can be selected using error-bag.

Password and file inputs do not restore previous values.

The checkbox component submits explicit boolean values.

Select currently supports single selection.

Use unique IDs when multiple forms contain fields
with the same name.

Frontend attributes do not replace backend validation.

## 6. Status Components

Account status labels remain backward compatible.

Loan and return labels come from the existing enums.

Stock status prioritizes zero available quantity
before low-stock conditions.

Status components only handle presentation.

## 7. Data Table

The table component provides responsive horizontal
scrolling and accessible table structure.

Search, filtering, sorting, and pagination remain
the responsibility of individual modules.

## 8. Confirmation Dialog

The confirmation component uses native HTML dialog.

The JavaScript module intercepts explicitly configured
form submissions and preserves the original submitter.

Forms use data-confirm-dialog-target to identify
their associated confirmation dialog.

Dialog components must be placed outside CRUD forms.

Do not combine the new confirmation mechanism with
the existing data-confirm mechanism on the same form.

Confirmation is a user-interface safeguard.

Authorization and business rules must be enforced
by the backend.

## 9. Development Preview

GET /dev/ui-preview

The route is registered only in the local environment.

Only authenticated and active Superadmin accounts
may access the development preview.

The page uses demonstration data and does not modify
inventory records.

## 10. Refactoring

Shared flash messages use x-ui.alert.

Account status uses x-ui.badge.

Superadmin and Admin warehouse charts use
x-ui.warehouse-stock-chart.

Admin stock alerts use x-ui.stock-status.

User loan displays use x-ui.loan-status.

The profile page heading uses x-ui.page-heading.

Existing authentication forms remain unchanged.

## 11. Password Policy

Development minimum: 8 characters.

Maximum: 72 bytes.

Password policy is enforced by backend validation.

UI components must not impose a conflicting
hardcoded password minimum.

## 12. Testing

Run:

    php artisan test --filter=UiComponentsTest
    php artisan test

Browser testing is required for keyboard interaction,
dialog behavior, and responsive layouts.

## 13. Current Limitations

No frontend framework or third-party UI library
has been introduced.

Advanced data grids, asynchronous search,
multi-select, and AJAX form submission
are not implemented.

Existing forms will be migrated incrementally
as new modules are developed.
