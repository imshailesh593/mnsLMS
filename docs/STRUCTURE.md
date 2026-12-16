# System Structure

## Folder Organization
- `app/Http/Middleware/`: Security gates and request filters.
- `database/migrations/`: Database schema definitions.
- `resources/views/`: Blade templates, nested by role (admin, instructor, student).
- `public/uploads/`: User-uploaded content (thumbnails, banners, attachments).
- `routes/`: Modular route files:
    - `admin.php`: Admin-only routes.
    - `instructor.php`: Instructor dashboard routes.
    - `api.php`: Sanctum-protected API routes.
    - `web.php`: Public and student routes.

## Database Highlights
- `users`: Stores all roles; differentiated by the `role` column.
- `courses`: Main content table; linked to `categories` and `users` (instructors).
- `enrollments`: Mapping of students to purchased courses.
- `payment_histories`: Detailed log of every transaction and revenue split.
- `settings`: Key-value store for application-wide configuration.

## Middleware Registry
- `auth`: Standard authentication check.
- `admin`: Ensures the user has the 'admin' role.
- `instructor`: Ensures the user has the 'instructor' role.
- `ip.detector`: Enforces device limitations.
- `record.exists`: Verifies table record existence (against a whitelist).
