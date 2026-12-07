# Backend API Documentation (Frontend & API Testing)

Complete reference for testing the Laravel Sanctum backend (`backend/`) from the Vue frontend (`frontend/src/services/api.ts`), Postman, or PowerShell.

---

## 1. Base Setup & Authentication

- **Local Backend Server**: `http://127.0.0.1:8000` (`php artisan serve` inside `backend/`)
- **Frontend Dev Proxy (`vite.config.ts`)**: `/api` and `/sanctum` proxy to `http://127.0.0.1:8000`
- **Production Override**: Set `VITE_API_URL=https://<your-backend-domain>/api`
- **Seeded Login Credentials** (`backend/database/seeders/UserSeeder.php`):
  - **Email**: `tongkhaiphort@gmail.com`
  - **Password**: `12345678`

### Standard Headers
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>   # Required for all auth:sanctum routes
```

> **Note**: When using cookie/SPA session mode instead of Bearer tokens, call `GET /sanctum/csrf-cookie` first with credentials enabled (`withCredentials: true`, `withXSRFToken: true`).

---

## 2. Public Endpoints (No Auth Required)

### `GET /api/test`
Health check and route discovery.
- **Response (`200`)**:
```json
{
  "ok": true,
  "message": "API is working",
  "sanctum": { "...": "..." },
  "todo": { "...": "..." }
}
```

### `POST /api/login`
Authenticate and receive a Sanctum personal access token.
*(Note: `GET /api/login` returns `405` intentionally.)*
- **Body**:
```json
{
  "email": "tongkhaiphort@gmail.com",
  "password": "12345678",
  "device_name": "frontend-test"
}
```
- **Validation**:
  - `email`: required, valid email
  - `password`: required, string
  - `device_name`: optional, string (max 120)
- **Response (`200`)**:
```json
{
  "message": "Login successful",
  "token_type": "Bearer",
  "token": "1|abc123...",
  "user": { "id": 1, "name": "Owner", "email": "tongkhaiphort@gmail.com" }
}
```

### `POST /api/contacts`
Submit a public portfolio contact message.
- **Body**:
```json
{
  "name": "Sokha Dara",
  "email": "sokha@example.com",
  "phone": "+855 12 345 678",
  "company": "Tech Co",
  "subject": "Backend Role Inquiry",
  "message": "Hello, I would like to discuss a backend position."
}
```
- **Required**: `name`, `email`, `message`
- **Response (`201`)**: `{ "ok": true, "message": "Message sent successfully.", "contact": { ... } }`

---

## 3. Protected Auth & Workspace Endpoints (`auth:sanctum`)

### `GET /api/user`
Returns the authenticated `User` object (`200`).

### `GET /api/sanctum-test`
Verifies active Bearer token or stateful cookie guard.
- **Response (`200`)**:
```json
{
  "ok": true,
  "message": "Sanctum authentication verified.",
  "guard": "bearer-token",
  "token": { "id": 1, "name": "frontend-test", "abilities": ["*"], "last_used_at": null },
  "user": { "id": 1, "name": "Owner", "email": "tongkhaiphort@gmail.com" }
}
```

### `PUT /api/account/credentials`
Update name, email, and/or password (revokes other tokens if email or password changes).
- **Body**:
```json
{
  "current_password": "12345678",
  "name": "Phort Tongkhai",
  "email": "tongkhaiphort@gmail.com",
  "new_password": "newpassword123",
  "new_password_confirmation": "newpassword123"
}
```
- **Required**: `current_password`, `email` (`new_password` optional, min 6 chars, must match `new_password_confirmation`)

### `POST /api/logout`
Revokes the current Sanctum token / ends session. **No body required.**
- **Response (`200`)**: `{ "message": "Logged out successfully." }`

### `GET /api/workspace/summary`
Returns authenticated dashboard counts (`projects`, `skills`, `tasks`, `goals`, `contacts`, `unread_contacts`, `activity_logs`) and up to 25 `recent_contacts`.

### `PATCH /api/contacts/{contact}`
Update inbox contact status or admin notes.
- **Body**:
```json
{
  "status": "replied",
  "admin_notes": "Sent reply via email"
}
```
- **`status`**: `unread | read | replied | archived`

### `DELETE /api/contacts/{contact}`
Deletes a contact record (`200`). **No body required.**

---

## 4. To-Do & Productivity Endpoints (`auth:sanctum`)

> Every endpoint below is scoped to the authenticated `user_id`.  
> For `PUT`/`PATCH` updates, send only the fields you want to modify.  
> `GET` and `DELETE` take no body.

### Categories — `/api/categories`
- `GET /api/categories` (Query filters: `?type=general&is_active=1`)
- `POST /api/categories` (**Required**: `name`)
- `GET /api/categories/{category}`
- `PUT|PATCH /api/categories/{category}`
- `DELETE /api/categories/{category}`

**Body (`POST` / `PATCH`)**:
```json
{
  "name": "Backend Engineering",
  "slug": "backend-engineering",
  "type": "general",
  "color": "#0277b6",
  "icon": "code",
  "description": "Spring Boot, Laravel, and SQL work",
  "sort_order": 0,
  "is_active": true
}
```
*(Slug must be unique per `(user_id, type)`.)*

---

### Goals — `/api/goals`
- `GET /api/goals` (Query filters: `?status=in_progress&priority=high&category_id=1&is_pinned=1&search=spring`)
- `POST /api/goals` (**Required**: `title`)
- `GET /api/goals/{goal}`
- `PUT|PATCH /api/goals/{goal}`
- `DELETE /api/goals/{goal}`

**Enums**:
- `status`: `not_started | pending | in_progress | completed | on_hold`
- `priority`: `low | normal | medium | high | urgent`

**Body (`POST` / `PATCH`)**:
```json
{
  "category_id": 1,
  "title": "Master Spring Boot & PostgreSQL",
  "description": "Build and test 3 REST APIs",
  "status": "in_progress",
  "priority": "high",
  "progress": 40,
  "target_value": 100,
  "current_value": 40,
  "unit": "%",
  "start_date": "2026-12-01",
  "target_date": "2026-12-31",
  "is_pinned": true,
  "sort_order": 0
}
```

---

### Tasks — `/api/tasks`
- `GET /api/tasks` (Query filters: `?status=todo&priority=high&category_id=1&goal_id=1&project_id=1&is_recurring=0&due_date=2026-12-10&due_from=2026-12-01&due_to=2026-12-31&overdue=1&search=api`)
- `POST /api/tasks` (**Required**: `title`)
- `GET /api/tasks/{task}`
- `PUT|PATCH /api/tasks/{task}`
- `PATCH /api/tasks/{task}/toggle` (**No body** — toggles completion status)
- `DELETE /api/tasks/{task}`

**Enums & Formats**:
- `status`: `todo | pending | in_progress | review | done | completed | cancelled`
- `priority`: `low | normal | medium | high | urgent`
- `due_time`: `HH:MM` or `HH:MM:SS`

**Body (`POST` / `PATCH`)**:
```json
{
  "category_id": 1,
  "goal_id": 1,
  "title": "Write API integration tests",
  "description": "Cover Sanctum auth and CRUD endpoints",
  "status": "todo",
  "priority": "high",
  "due_date": "2026-12-10",
  "due_time": "14:30",
  "estimated_minutes": 60,
  "actual_minutes": 0,
  "tags": ["laravel", "api"],
  "is_recurring": false,
  "recurrence_rule": null,
  "sort_order": 0
}
```

---

### Subtasks — `/api/tasks/{task}/subtasks` & `/api/subtasks`
- `GET /api/tasks/{task}/subtasks` or `GET /api/subtasks?task_id=1&is_completed=0`
- `POST /api/tasks/{task}/subtasks` (**Required**: `title`)
- `POST /api/subtasks` (**Required**: `task_id`, `title`)
- `GET /api/subtasks/{subtask}`
- `PUT|PATCH /api/subtasks/{subtask}`
- `PATCH /api/subtasks/{subtask}/toggle` (**No body** — toggles `is_completed`)
- `DELETE /api/subtasks/{subtask}`

**Body (`POST /api/tasks/{task}/subtasks`)**:
```json
{
  "title": "Verify POST /api/login token response",
  "is_completed": false,
  "sort_order": 0
}
```
*(Include `"task_id": 1` when calling `POST /api/subtasks` directly.)*

---

### Notes — `/api/notes`
- `GET /api/notes` (Query filters: `?category_id=1&goal_id=1&project_id=1&task_id=1&is_pinned=1&is_archived=0&is_public=0&tag=sanctum&search=token`)
- `POST /api/notes` (**Required**: `title`)
- `GET /api/notes/{note}`
- `PUT|PATCH /api/notes/{note}`
- `DELETE /api/notes/{note}`

**Body (`POST` / `PATCH`)**:
```json
{
  "category_id": 1,
  "goal_id": null,
  "task_id": null,
  "title": "Laravel Sanctum Token Notes",
  "slug": "laravel-sanctum-token-notes",
  "content": "Pass Authorization: Bearer <token> and Accept: application/json.",
  "tags": ["sanctum", "notes"],
  "color": "#0b2637",
  "is_pinned": true,
  "is_archived": false,
  "is_public": false
}
```

---

### Schedules — `/api/schedules`
- `GET /api/schedules` (Query filters: `?schedule_group=school&day_of_week=1&category=MIS&color=cyan&spans_all_days=0&is_active=1&specific_date=2026-12-07&search=database`)
- `POST /api/schedules` (**Required**: `title`, `start_time`, `end_time`)
- `POST /api/schedules/defaults` (**No body** — seeds default schedule entries)
- `GET /api/schedules/{schedule}`
- `PUT|PATCH /api/schedules/{schedule}`
- `DELETE /api/schedules/{schedule}`

**Enums & Rules**:
- `schedule_group`: `school | daily | work | personal`
- `day_of_week` / `days_of_week`: integer `1` (Monday) to `7` (Sunday). Passing `days_of_week: [1, 3, 5]` on `POST` creates one schedule block per day and returns `{ "message": "...", "data": ..., "items": [...] }`.
- `start_time` / `end_time`: `HH:MM` or `HH:MM:SS` (`end_time` must be after `start_time`)
- `color`: `emerald | blue | amber | violet | rose | cyan | slate`

**Body (`POST` / `PATCH`)**:
```json
{
  "title": "Database Systems Lecture",
  "subtitle": "Normalization & Indexing",
  "schedule_group": "school",
  "day_of_week": 1,
  "start_time": "08:00",
  "end_time": "10:00",
  "location": "SETEC Room 302",
  "instructor": "Lecturer",
  "category": "MIS Year 2",
  "color": "cyan",
  "spans_all_days": false,
  "specific_date": null,
  "notes": "Bring ER diagram notes",
  "is_active": true,
  "sort_order": 0
}
```

---

## 5. Quick Test Snippets

### Frontend (`apiClient` in `frontend/src/services/api.ts`)
```ts
import { apiClient, setAuthToken } from '@/services/api'

// 1. Login and attach token
const { data: auth } = await apiClient.post('/login', {
  email: 'tongkhaiphort@gmail.com',
  password: '12345678',
})
setAuthToken(auth.token)

// 2. Fetch and create real data
const { data: categories } = await apiClient.get('/categories')
const { data: createdTask } = await apiClient.post('/tasks', {
  title: 'Test live API from Vue',
  status: 'todo',
  priority: 'high',
})
await apiClient.patch(`/tasks/${createdTask.data.id}/toggle`)
```

### PowerShell End-to-End Smoke Test
```powershell
$base = "http://127.0.0.1:8000/api"
$login = Invoke-RestMethod -Uri "$base/login" -Method Post -ContentType "application/json" -Body '{"email":"tongkhaiphort@gmail.com","password":"12345678"}'
$headers = @{ Authorization = "Bearer $($login.token)"; Accept = "application/json" }

Invoke-RestMethod -Uri "$base/sanctum-test" -Headers $headers
Invoke-RestMethod -Uri "$base/tasks" -Headers $headers
Invoke-RestMethod -Uri "$base/notes" -Headers $headers
Invoke-RestMethod -Uri "$base/schedules" -Headers $headers
```
