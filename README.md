# Shora API (Laravel)

## Setup

```bash
cd backend
composer install
cp .env.example .env   # if needed
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve      # http://localhost:8000
```

## API (`/api/v1`, Bearer token)

| Method | Endpoint |
|--------|----------|
| POST | `/auth/login`, `/auth/register`, `/auth/logout` |
| GET | `/me`, `/dashboard`, `/reports`, `/performance` |
| GET/POST | `/payments`, `/payments/{id}/approve`, `/payments/{id}/reject` |
| GET/POST | `/incomes`, `/expenses`, `/announcements` |
| GET/POST/PUT | `/users`, `/users/{id}/periods` |
| GET/PUT | `/settings` |

### Seeded users (password: `123456`)

| Mobile | Role |
|--------|------|
| `09120000000` | شورا (council) |
| `09123456789` | خانوار — علی رضایی |
| `09121111111` | خانوار — احمد احمدی |

## Frontend

Set `FRONTEND_URL=http://localhost:5172` in `.env` for CORS.
