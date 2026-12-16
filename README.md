# Academy LMS - Advanced Learning Management System

Academy LMS is a robust, secure, and feature-rich Learning Management System built with **Laravel 11**. It provides a comprehensive platform for instructors to create courses and students to enhance their skills through structured learning paths, live classes, and interactive modules.

## 🚀 Quick Start

1. **Install Dependencies:** `composer install && npm install`
2. **Setup Env:** `cp .env.example .env && php artisan key:generate`
3. **Link Storage:** `php artisan storage:link` (Mandatory for file uploads)
4. **Build Assets:** `npm run build`
5. **Install:** Navigate to `/install` in your browser.

## 📚 Documentation

Detailed documentation is available in the `docs/` directory:

- **[Installation Guide](docs/INSTALLATION.md):** Step-by-step setup and prerequisites.
- **[System Architecture](docs/ARCHITECTURE.md):** Technical stack and security principles.
- **[System Features](docs/FEATURES.md):** Features for Admins, Instructors, and Students.
- **[API Documentation](docs/API.md):** Mobile app integration and endpoints.
- **[Project Structure](docs/STRUCTURE.md):** Database and file organization.

## 🛡️ Security Patch (March 2026)

This repository includes a comprehensive security remediation addressing 37 critical, high, and medium-severity findings. Improvements include:
- Mass assignment protection across all Eloquent models.
- Mandatory SSL verification for all payment gateways.
- IDOR prevention and hardened file upload sanitization.
- Signed URLs for sensitive session management.

## 🛠️ Tech Stack
- **Framework:** Laravel 11
- **Frontend:** Blade, Tailwind CSS, Alpine.js
- **API:** Laravel Sanctum
- **Payments:** Stripe, PayPal, Razorpay, Paystack, Flutterwave, and more.

## License
Licensed under the [MIT license](LICENSE).
