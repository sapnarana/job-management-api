
# Job Management API

A RESTful Job Management API built with Laravel, providing authentication, job listing management, job applications, and admin functionality.

## Features

- User registration and login using Laravel Sanctum.
- Secure API authentication.
- Create, view, update, and delete job listings.
- Apply for available jobs.
- Prevent duplicate job applications.
- View personal job applications.
- Role-based admin access control.
- Admin can review and update application statuses.
- Request validation and standardized JSON responses.
- Eloquent relationships for users, jobs, and applications.

## Tech Stack

- PHP 8.5
- Laravel 13
- MySQL 8
- Laravel Sanctum
- RESTful API
- Composer
- Postman

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/sapnarana/job-management-api.git
cd job-management-api
```

### 2. Install dependencies

```bash
composer install
npm install
```

### 3. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Update your database configuration in the `.env` file.

### 4. Run database migrations

```bash
php artisan migrate
```

### 5. Start the development server

```bash
php artisan serve
```

API base URL:

```text
http://127.0.0.1:8000/api
```


## API Endpoints

### Authentication

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| POST | /api/register | Register user | No |
| POST | /api/login | Login user | No |
| POST | /api/logout | Logout user | Yes |

### Job Management

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/jobs | List all jobs |
| POST | /api/jobs | Create a job |
| GET | /api/jobs/{job} | Get job details |
| PUT | /api/jobs/{job} | Update a job |
| DELETE | /api/jobs/{job} | Delete a job |

All job management endpoints require authentication.

### Job Applications

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/jobs/{job}/applications | Apply for a job |
| GET | /api/my-applications | View your applications |

Both endpoints require authentication.

### Admin

| Method | Endpoint | Description |
|---|---|---|
| PATCH | /api/admin/applications/{jobApplication}/status | Update application status |

Admin authentication and admin role are required.


## Authentication

The API uses Laravel Sanctum for token-based authentication.

For protected endpoints, include the following header:

```text
Authorization: Bearer YOUR_ACCESS_TOKEN
```

## Application Statuses

Admin users can update application statuses to:

- Pending
- Reviewed
- Shortlisted
- Rejected
- Accepted

## Validation and Access Control

- Duplicate applications are prevented.
- Admin routes are protected by role-based middleware.
- Unauthorized users cannot access admin functionality.
- Invalid requests return validation errors.

## Author

**Sapna Rani**

Senior PHP / Laravel Developer

GitHub: https://github.com/sapnarana
