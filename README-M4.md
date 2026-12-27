# JobTrack — Milestone 4 (Deployment and Production)

## Overview

JobTrack is a web-based job application tracking system designed to help users manage job applications, companies, interview schedules, tags, and application statistics through a responsive interface.

Milestone 4 focuses on cloud deployment, production environment configuration, database integration, and functional verification of the deployed application.

## Live Application

| Component | Platform | URL |
|---|---|---|
| Frontend | Vercel | https://jobtrack-pwd2026.vercel.app |
| Backend | Wokku | https://jobtrack-backend.wokku.app |
| REST API | Wokku | https://jobtrack-backend.wokku.app/api |
| Database | TiDB Cloud | Private connection |
| Repository | GitHub | https://github.com/intannugroho/jobtrack-pwd2026 |

## Technology Stack

- React 19
- Material UI 7
- Emotion 11
- Vite 6
- Laravel REST API
- JWT Authentication
- TiDB Cloud (MySQL-compatible database)
- Docker
- Apache
- Vercel
- Wokku
- Git and GitHub

## Production Architecture

The production application consists of three integrated components:

```text
User Browser
     |
     | HTTPS
     v
React Frontend (Vercel)
     |
     | REST API / JSON / JWT
     v
Laravel Backend (Wokku)
     |
     | Database Connection
     v
TiDB Cloud Database
```

The frontend communicates asynchronously with the Laravel REST API. The backend processes application requests, manages authentication, and accesses the cloud database.

## Milestone 4 Implementations

- Frontend deployment to Vercel.
- Backend deployment to Wokku using Docker.
- Cloud database integration using TiDB Cloud.
- Production API base URL configuration.
- Cross-Origin Resource Sharing (CORS) configuration.
- Dynamic Apache port configuration.
- Cloud database certificate configuration.
- Statistics controller and migration adjustments for database compatibility.
- Responsive interface improvements.
- Improved production favicon.
- Online functional and responsive testing.

## Frontend Deployment

The frontend is deployed using Vercel.

Deployment configuration:

| Setting | Value |
|---|---|
| Framework | Vite |
| Root directory | frontend |
| Install command | npm install |
| Build command | npm run build |
| Output directory | dist |

Production environment variable:

```env
VITE_API_BASE_URL=https://jobtrack-backend.wokku.app/api
```

The API base URL allows the frontend to communicate with the deployed backend instead of relying on localhost.

## Backend Deployment

The Laravel backend is deployed to Wokku using Docker and Apache.

Deployment adjustments include:

- Docker image configuration.
- PHP and Laravel dependency preparation.
- Apache web server configuration.
- Dynamic port configuration for the hosting environment.
- Production environment variables.
- CORS configuration for frontend integration.
- Cloud database connectivity.

Sensitive backend environment variables must be configured through the hosting platform and must not be committed to GitHub.

## Cloud Database

TiDB Cloud provides a MySQL-compatible cloud database for the production application.

The database supports persistent storage of:

- User accounts
- Job applications
- Companies
- Interview schedules
- Tags
- Application-tag relationships

The statistics controller and related migration were adjusted to support cloud database compatibility.

Database credentials are managed through environment variables.

## Local Development

### Backend

From the project root:

```bash
cd backend
composer install
php artisan serve --host=127.0.0.1 --port=8000
```

Configure the required environment variables and database connection before starting the backend.

Check migration status before applying database changes. Do not run destructive migrations on the production database.

### Frontend

From the project root:

```bash
cd frontend
npm install
npm run dev
```

Local frontend URL:

http://localhost:5173

### Production Build

```bash
npm run build
npm run preview
```

The production build can be previewed locally before deployment.

## Functional Verification

Production testing was performed on December 27, 2026. Earlier functional testing was also conducted during Milestone 3.

| Test | Result |
|---|---|
| Frontend deployment | Passed |
| Backend connectivity | Passed |
| Cloud database integration | Passed |
| Login | Passed |
| Logout | Passed |
| Session restoration | Passed |
| Application creation | Not fully reverified in production |
| Application retrieval | Passed |
| Application editing | Not fully reverified in production |
| Application deletion | Not fully reverified in production |
| Application status update | Not fully reverified in production |
| Application search | Not fully reverified in production |
| Application filtering | Passed |
| Empty state feedback | Passed |
| Company management | Not fully reverified in production |
| Tag page and retrieval | Passed |
| Interview schedule management | Not fully reverified in production |
| Statistics retrieval | Passed |
| Profile update | Not fully reverified in production |
| Password update | Passed |
| Light and dark themes | Passed |
| Production build | Passed |

Successful API requests returned HTTP 200 responses during online verification. An HTTP 422 response was also observed during password testing before a successful password update.

## Production Testing Evidence

13 screenshots are available in the [production testing screenshots](docs/milestone-4/screenshots/) directory.

## Responsive Testing

Responsive testing was performed using Chrome DevTools device emulation.

| Screen configuration | Resolution | Result |
|---|---|---|
| Desktop | Standard desktop viewport | Passed |
| Tablet | 768 × 608 | Passed |
| iPhone 16 Pro Max | 440 × 956 | Passed |
| Galaxy Z Fold 6 | 412 × 968 | Passed |

The responsive interface includes desktop sidebar navigation, mobile bottom navigation, mobile status selection, responsive forms, and horizontally scrollable status controls.

## Environment and Repository Management

The repository uses Git ignore rules to exclude sensitive environment files, dependency directories, generated build output, and local backup folders.

Production database credentials, application keys, and authentication secrets must not be included in the public repository.

The frontend uses a public API base URL, while sensitive backend configuration remains on the hosting platform.

## Known Limitations

- Wokku is currently in public beta.
- The hosting dashboard reported a P95 response time of 9500 ms and a 5xx error rate of 7.41% (2 of 27 requests) during the final dashboard inspection. The causes have not been investigated.

- Chrome DevTools reported six issues during the final responsive testing session. Their specific causes have not been identified.
- No JavaScript runtime errors were visible in the final Console screenshot.
- Responsive testing was conducted using browser device emulation rather than physical devices.
- Some status controls require horizontal scrolling on narrow screens.
- Comprehensive security, authorization, load, and performance testing remain outside the completed verification scope.
- Production availability depends on the configured cloud hosting services.

## Repository Changes

Milestone 4 introduces changes to the following files:

```text
.dockerignore
Dockerfile
backend/.dockerignore
backend/Dockerfile
backend/app/Http/Controllers/Api/StatisticsController.php
backend/certs/isrgrootx1.pem
backend/config/cors.php
backend/database/migrations/2026_12_05_160908_create_application_statistics_procedure.php
frontend/index.html
frontend/public/favicon.svg
frontend/src/services/api.js
frontend/src/style.css
```

## Development Branch

```text
feature/m04-deployment
```

## Conclusion

Milestone 4 delivers a deployed version of JobTrack with an integrated React frontend, Laravel backend, and cloud database.

The application has successfully demonstrated its core functionality through online functional testing and responsive interface verification. The deployed system supports job application management, authentication, interview scheduling, company management, tags, statistics, and user profile management.