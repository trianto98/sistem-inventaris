# User Profile

## 1. Overview

Implemented during Stage 6.9.

All authenticated and active user roles can manage
their own personal information and account password.

## 2. Architecture

Controller:

app/Http/Controllers/ProfileController.php

Service:

app/Services/ProfileService.php

Form Requests:

app/Http/Requests/Profile/UpdateProfileRequest.php
app/Http/Requests/Profile/UpdatePasswordRequest.php

View:

resources/views/profile/show.blade.php

Configuration:

config/password-policy.php

## 3. Editable Information

Users can update:

- Full name
- Email address
- Phone number
- Department
- Password

Role, account status, approval information,
and ownership identifiers cannot be modified
through the profile interface.

## 4. Password Policy

Development minimum: 8 characters.

Maximum: 72 bytes.

The new password must differ from the current password.

Password confirmation is required.

The minimum length is configurable through:

PASSWORD_MIN_LENGTH=8

The configuration currently applies to profile
password changes.

Existing registration and administrator creation
rules must be aligned before production.

Password strength requirements should be reviewed
before deployment.

## 5. Security

Profile changes require the current password.

Password changes require the current password
and matching confirmation.

All changes are scoped to the authenticated user.

The service uses an explicit profile field whitelist.

Passwords are hashed by the User model.

Database transactions and row locking are used
during account updates.

State-changing requests require CSRF protection
and are rate limited.

## 6. Session Management

Password changes rotate the remember-me token.

Other database sessions belonging to the user
are deleted.

The current session ID and CSRF token
are regenerated.

The current user remains authenticated.

Concurrent session revocation behavior requires
additional testing before production.

## 7. Activity Logs

Supported actions:

- profile_updated
- password_updated

Profile changes record old and new personal information.

Password change logs only contain non-sensitive
metadata, including the number of revoked sessions.

Plaintext passwords and password hashes
must never be stored in activity logs.

## 8. Routes

GET /profile

PATCH /profile

PATCH /profile/password

All routes require authentication and an active account.

## 9. Testing

Run:

    php artisan test --filter=ProfileTest
    php artisan test --filter=PasswordUpdateTest

All automated tests use the isolated testing database.

Manual browser testing verifies password toggles,
form interaction, responsive layout, and session
revocation between browsers.

## 10. Current Limitations

Email verification and password recovery
are not implemented.

Changing an email clears the existing verification
timestamp, but does not initiate email verification.

Profile photo upload is not implemented.

Database session revocation assumes the database
session driver is configured.

Production-grade concurrent session invalidation
has not yet been fully verified.
