
# Notification Center

## 1. Overview

Implemented during Stage 6.8.

The Notification Center provides personal notifications
for authenticated and active users.

All supported user roles can access their own
notifications.

## 2. Architecture

Controller:

app/Http/Controllers/NotificationController.php

Service:

app/Services/NotificationService.php

Class-based component:

app/View/Components/Layout/NotificationBell.php

Blade views:

resources/views/notifications/index.blade.php
resources/views/components/layout/notification-bell.blade.php
resources/views/components/notifications/item.blade.php

JavaScript:

resources/js/modules/notification-dropdown.js

Routes:

routes/notifications.php

## 3. Database

The existing Laravel database notifications table
is reused.

SystemNotification provides the notification payload:

- event
- title
- message
- subject_type
- subject_id

The read_at column determines whether a notification
has been read.

No additional database migration is required.

## 4. Features

- Notification bell.
- Unread notification counter.
- Five recent notifications.
- Full notification center.
- All, unread, and read filters.
- Ten records per page.
- Mark a single notification as read.
- Mark all personal notifications as read.

The visual counter displays 99+ for values above 99.

## 5. Routes

GET /notifications

PATCH /notifications/read-all

PATCH /notifications/{notification}/read

All routes require authentication and an active account.

State-changing requests use POST forms with
PATCH method spoofing and CSRF tokens.

## 6. Security

Notifications are always scoped through the
authenticated user's notification relationship.

Ownership is checked before changing a notification.

Other users' notification IDs return HTTP 404.

Invalid UUIDs are rejected by route constraints.

No user ID is accepted from the request.

Notification payloads are rendered using escaped
Blade output.

No arbitrary payload URL is used for redirects.

## 7. Business Rules

Reading the dashboard or opening the notification
dropdown does not automatically mark notifications
as read.

Read status is changed only through explicit
state-changing requests.

Repeated read operations preserve the existing
read_at timestamp.

Marking all notifications as read does not affect
other users.

Notifications are not deleted.

## 8. Frontend

The notification dropdown uses native HTML details
and summary elements.

Vanilla JavaScript provides outside-click handling,
Escape handling, focus restoration, and coordination
with the profile dropdown and mobile sidebar.

Reduced-motion preferences are respected.

## 9. Testing

Run:

    php artisan test --filter=NotificationCenterTest

All automated tests use the isolated testing database.

Browser testing is required for interactive behavior.

## 10. Current Limitations

Notifications are refreshed on page requests.

Real-time polling, WebSockets, push notifications,
and email notifications are not implemented.

Read operations redirect to the Notification Center
with the default filter.

Notification links to transaction detail pages
will be implemented when those routes are available.

Account notifications are currently generated
by the existing authentication workflow.

Loan, return, due-date, and low-stock notification
producers will be implemented in subsequent stages.

Production-scale query performance has not been
benchmarked.
