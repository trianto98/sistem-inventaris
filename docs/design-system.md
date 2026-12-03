
# Sistem Inventaris — Design System

## 1. Design Principles

Sistem Inventaris menggunakan konsep Modern Enterprise
Inventory Dashboard dengan pendekatan:

- Clean and consistent interface
- Mobile-first responsive design
- Reusable Blade Components
- Accessible user interface
- Role-based navigation
- Consistent visual feedback

## 2. Frontend Technology

- Laravel Blade
- Tailwind CSS 4
- Vanilla JavaScript
- Vite
- Inline SVG icons

## 3. Brand Colors

| Color | Hex |
|---|---|
| Brand Navy | #102547 |
| Brand Blue | #2563EB |
| Brand Blue Dark | #1D4ED8 |

## 4. Application Colors

| Color | Hex |
|---|---|
| Background | #F1F5F9 |
| Surface | #FFFFFF |
| Border | #E2E8F0 |
| Primary Text | #0F172A |
| Muted Text | #64748B |
| Success | #15803D |
| Warning | #B45309 |
| Danger | #B91C1C |
| Information | #1D4ED8 |

## 5. Typography

Primary font:

Arial, Helvetica, sans-serif.

Typography follows Tailwind CSS utility classes.

- Page heading: 24-30px, bold
- Section heading: 20px, semibold
- Card heading: 16px, semibold
- Body text: 14px
- Caption: 12px

## 6. Layout

- Desktop sidebar width: 272px
- Navbar height: 64px
- Desktop content padding: 24-32px
- Mobile content padding: 16px
- Mobile sidebar: off-canvas drawer

## 7. Responsive Breakpoints

- sm: 640px
- md: 768px
- lg: 1024px
- xl: 1280px
- 2xl: 1536px

## 8. UI Components

Reusable components include:

- Button
- Input
- Select
- Card
- Stat Card
- Badge
- Alert
- Data Table
- Modal
- Empty State
- Breadcrumb

## 9. Status Colors

- Green: successful, approved, active
- Amber: pending, warning, low stock
- Red: rejected, error, out of stock
- Blue: information, partially returned
- Slate: inactive, cancelled

Status must include descriptive text.
Color must not be the only status indicator.

## 10. Accessibility

- Form fields have associated labels.
- Icon-only controls have accessible names.
- Interactive elements support keyboard navigation.
- Focus indicators remain visible.
- Mobile navigation supports Escape and focus management.
- Text contrast must be checked before finalization.

## 11. Navigation

Sidebar navigation follows the authenticated user's role.

Backend authorization remains mandatory.
Hiding navigation items does not replace middleware
or authorization checks.

## 12. Branding

The application uses the organization's custom logo.

Branding assets are stored in:

public/images/branding/

Existing authentication branding is preserved.

## 13. Implementation Status

Design tokens and layout conventions are defined
during Stage 6.1.

The main layout, responsive sidebar, navbar,
role-based dashboards and reusable components
are implemented during subsequent stages.

## 14. Main Application Layout

Implemented during Stage 6.2.

The main application layout is located at:

resources/views/layouts/app.blade.php

Shared layout components:

- Sidebar
- Sidebar Link
- Navbar
- Flash Message
- Footer

The layout is shared by authenticated and active users.

Navigation visibility is determined by user roles.
Backend middleware remains responsible for authorization.

The temporary dashboard displays authenticated user
information without exposing sensitive credentials.

The desktop sidebar uses the sidebar design token.
On mobile, navigation is temporarily displayed above
the main content.

The mobile drawer will be implemented in Stage 6.3.

The admin account approval page retains its existing
layout until integration in Stage 6.11.


## 15. Responsive Sidebar

Implemented during Stage 6.3.

The application uses a responsive sidebar with
a mobile-first approach.

### Desktop

- Breakpoint: 1024px and above.
- Sidebar width: 272px.
- Sticky sidebar positioning.
- Independently scrollable navigation.
- Mobile toggle and close buttons are hidden.

### Mobile and Tablet

- Sidebar is hidden by default when JavaScript is active.
- Fixed off-canvas drawer.
- Hamburger menu opens the drawer.
- Close button, backdrop, and Escape close the drawer.
- Background scrolling is disabled while open.
- Viewport changes synchronize sidebar state.

### Animation

- Duration: 250 milliseconds.
- Transform-based slide animation.
- Opacity-based backdrop animation.
- Reduced-motion preference is respected.

### Accessibility

- Accessible names for sidebar controls.
- aria-controls and aria-expanded attributes.
- Modal dialog semantics while the drawer is open.
- Keyboard focus management.
- Tab and Shift+Tab focus trapping.
- Background content is inert while the drawer is open.
- Focus restoration when the drawer closes.

### Progressive Enhancement

If JavaScript is unavailable, the sidebar remains
visible in the basic stacked mobile layout.

### JavaScript

Module:

resources/js/modules/sidebar.js

The module does not require additional dependencies.

### Security

Role-based navigation remains unchanged.

Backend authentication and authorization middleware
remain mandatory.

### Testing

Laravel feature tests verify rendered markup,
navigation visibility, accessibility attributes,
and authentication restrictions.

Interactive behavior requires browser testing.


## 16. Navbar and Profile Dropdown

Implemented during Stage 6.4.

### Navbar

The shared application navbar contains:

- Current page title.
- Responsive sidebar toggle.
- Profile dropdown.
- Reserved area for the future Notification Center.

### Profile Dropdown

Component:

resources/views/components/layout/profile-dropdown.blade.php

The component displays:

- User initial avatar.
- Authenticated user name.
- Authenticated user email.
- User role.
- Account status.
- Profile navigation.
- Secure logout form.

### Interaction

The dropdown uses native HTML details and summary
elements with Vanilla JavaScript enhancement.

Supported behavior:

- Click to open and close.
- Click outside to close.
- Escape to close.
- Focus restoration after Escape.
- Close when keyboard focus leaves the dropdown.
- Close when the mobile sidebar opens.
- Reset when crossing the desktop breakpoint.

### Accessibility

- Accessible name for the profile toggle.
- aria-controls attribute.
- JavaScript-synchronized aria-expanded state.
- Keyboard navigation.
- Visible focus indicators.
- Reduced-motion preference support.

### Security

Account information is retrieved from the currently
authenticated user.

Sensitive credentials are not rendered.

Logout uses the existing POST route and CSRF protection.

Backend authentication and active account middleware
remain responsible for access control.

### JavaScript

Module:

resources/js/modules/dropdown.js

No additional frontend dependency is required.

### Current Limitations

The Profile page will be implemented during Stage 6.9.

Profile navigation remains unavailable until the
profile.show route is registered.

The Notification Center will be implemented
during Stage 6.8.

Interactive behavior requires browser testing.

## 17. Notification Center

Implemented during Stage 6.8.

The shared navbar contains a notification bell,
unread counter, and recent notification dropdown.

The notification center uses the shared application
layout and reusable notification item component.

The sidebar provides a personal notification link
for all active user roles.

Unread notifications use a light blue background
and a visual unread indicator.

Read and unread states include text labels.

The dropdown uses native HTML elements and
Vanilla JavaScript enhancement.

## 18. User Profile

Implemented during Stage 6.9.

The profile page uses the shared application layout,
reusable card components, and account status component.

Personal information and password changes
use separate forms and validation error bags.

Profile navigation is available from
the sidebar and profile dropdown.

Password visibility uses the existing
Vanilla JavaScript password toggle module.

The password requirement text is loaded
from the password policy configuration.

## 19. Reusable UI Component Library

Implemented during Stage 6.10.

Reusable Blade components provide consistent
buttons, badges, alerts, form controls, tables,
page headings, charts, and confirmation dialogs.

The existing dashboard and profile pages reuse
selected components from the shared library.

The development-only UI preview is available
at /dev/ui-preview for active Superadmin accounts.

Detailed component documentation is available
in docs/ui-components.md.

## 20. Account Approval Integration

The account approval interface uses the shared
application layout and reusable UI components.

Existing account approval actions retain the
submitter-based confirmation mechanism.

Each pending account has an independent
approval form with a unique HTML identifier.

The temporary administrator layout is no longer
required by the account approval page.

