# System Architecture - Academy LMS

## Tech Stack
- **Framework:** Laravel 11.x
- **Language:** PHP 8.1+
- **Frontend:** Blade Templates, Tailwind CSS, Alpine.js, Vite
- **Database:** MySQL / MariaDB
- **Payments:** Stripe, PayPal, Paystack, Razorpay, Flutterwave, SSLCommerz, Paytm
- **Storage:** Local Disk / Symlinked Storage

## Directory Structure
- `app/Http/Controllers/`: Application logic organized by roles:
    - `Admin/`: Administrative tasks, system settings, and global content management.
    - `instructor/`: Course creation, live class management, and sales reporting.
    - `student/`: Profile management, course progress, and purchase history.
    - `frontend/`: Public-facing controllers for home, search, and landing pages.
- `app/Models/`: Eloquent models with mass assignment protection.
- `app/Library/`: Third-party integration libraries (e.g., SslCommerz).
- `app/Helpers/`: Global helper functions for image handling, phrase translation, and permission checks.

## Key Security Concepts
- **Mass Assignment:** Models use `$fillable` or `$guarded` to prevent unintended data overwrites.
- **CSRF Protection:** Enabled globally with specific exceptions for payment webhooks.
- **Signed URLs:** Used for sensitive operations like session deletion and new device verification.
- **SSL Verification:** Mandatory for all outgoing payment gateway API calls.
- **IDOR Prevention:** Route-level and controller-level ownership checks (e.g., `is_course_instructor`).
- **XSS Mitigation:** User-generated content is escaped using Laravel's `e()` helper or cleaned via `removeScripts`.

## Authentication & Roles
The system uses standard Laravel Authentication enhanced with:
- **Sanctum:** For secure API token management.
- **Multi-Role Middleware:** Gating access to `/admin`, `/instructor`, and student paths.
- **Device Limitation:** Tracking active sessions per user to enforce device limits.
