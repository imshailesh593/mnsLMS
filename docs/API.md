# API Documentation

## Authentication
The API uses **Laravel Sanctum** for secure communication.

### Get Token
- **Endpoint:** `POST /api/login`
- **Payload:** `{ "email": "user@example.com", "password": "password" }`
- **Response:** Returns a cryptographically secure `token` and user object.

### Headers
For all protected routes, include the token in the Authorization header:
`Authorization: Bearer <your-token>`

## Key Endpoints

### Courses
- `GET /api/top_courses`: Retrieve top 10 trending courses.
- `GET /api/courses_by_search_string`: Search courses by title.
- `GET /api/course_details_by_id?course_id={id}`: Get full course data.

### Student Portal
- `GET /api/my_courses`: List courses the authenticated user is enrolled in.
- `POST /api/save_course_progress`: Update watch history for a lesson.
- `GET /api/my_wishlist`: Retrieve saved courses.

### Zoom Live Classes
- `GET /api/zoom/settings`: Get Zoom SDK credentials.
- `GET /api/zoom/meetings?course_id={id}`: List scheduled meetings for a course.

## Security
- API tokens are generated as 80-character random strings.
- Passwords are never returned in API responses.
- Unauthorized requests (missing or invalid token) return a `401 Unauthorized` JSON response.
