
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