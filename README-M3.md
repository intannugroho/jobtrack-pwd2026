# JobTrack — Milestone 3 (Gen Z UI)

## Overview

JobTrack is a web-based job application tracking system designed to help users manage job applications, companies, interview schedules, tags, and application statistics through a responsive interface.

Milestone 3 focuses on frontend implementation, user experience, and integration with the existing Milestone 2 backend, including additional API endpoints.

## Technology Stack

- React 19
- Material UI 7
- Emotion 11
- Vite 6
- Laravel REST API
- JWT Authentication
- MySQL (recommended database configuration)

## Features

- User registration, login, and logout
- Job application management
- Application status board
- Desktop drag-and-drop and mobile status selector
- Application search, filtering, and sorting
- Company management
- Tag management and assignment
- Admin-only master tag editing and deletion
- Interview schedule management
- Application statistics
- User profile and password update endpoints
- Light and dark themes
- Responsive layout
- User onboarding
- Session restoration after page refresh
- API error handling

## Backend Enhancements

Milestone 3 includes changes to:

- `AuthController.php`
- `TagController.php`
- `routes/api.php`

Additional endpoints:

| Method | Endpoint | Access |
|---|---|---|
| PUT | /api/auth/profile | Authenticated user |
| PUT | /api/auth/password | Authenticated user |
| PUT | /api/tags/{tag} | Admin |
| DELETE | /api/tags/{tag} | Admin |

Password updates use Laravel's automatic password hashing. Password changes require verification of the current password. Tags associated with existing applications cannot be deleted.

## Installation and Setup

### Backend

Open a terminal from the project root:

```bash
cd backend
composer install
php artisan serve --host=127.0.0.1 --port=8000
```

Configure the database and environment variables according to the original backend README.

Use the existing database setup and required statistics stored procedure. Check migration status before applying database changes.

Do not run `migrate:fresh` on a database containing important data.

### Frontend

Open another terminal from the project root:

```bash
cd frontend
npm install
npm run dev
```

Open:

http://localhost:5173

The Vite proxy forwards API requests to:

http://127.0.0.1:8000

## Production Build

From the frontend directory:

```bash
npm run build
```

To preview the production build locally:

```bash
npm run preview
```

Open:

http://localhost:4173

## Authentication and Session Management

JWT access tokens are stored in sessionStorage using the key `jt-token`.

When the page is refreshed, the frontend validates the stored token through the `/api/auth/me` endpoint.

Successful logout removes the stored token and clears user session data. Unauthorized responses are handled in the session restoration and main request wrapper.

Theme preferences and onboarding status are stored in localStorage.

## Verification Results

| Test | Result |
|---|---|
| Login | Passed |
| Application creation | Passed |
| Application detail | Passed |
| Application editing | Passed |
| Search | Passed |
| Status filtering | Passed |
| Tag filtering | Passed |
| Combined filtering | Passed |
| Sorting | Observed working; sorting basis requires confirmation |
| Interview schedule retrieval | Passed |
| Statistics retrieval | Passed |
| Company data retrieval | Passed |
| Tag data retrieval | Passed |
| Profile retrieval | Passed |
| Session restoration | Passed |
| Production build | Passed |
| Production preview | Passed |
| Git ignore rules | Verified for selected paths |

Testing was performed locally using the Laravel backend and actual API responses.

## Known Limitations

- Empty search or filter results require clearer visual feedback.
- Bottom navigation may overlap content on narrow screens.
- Some interview dates require improved display formatting.
- Some form fields require improved id or name attributes.
- Complete security and authorization testing remains necessary.
- Profile and password update endpoints require further functional verification.
- The interface is based on the Gen Z wireframe with visual approximations.
- Production hosting and deployment are outside the current verification scope.

## Repository Management

Environment files, dependency directories, generated build output, and local backup folders are excluded through Git ignore rules.

Milestone 3 development branch:

`feature/m03-frontend-ui`

## Next Milestone

Milestone 4 will focus on deployment, production environment configuration, and final application verification.