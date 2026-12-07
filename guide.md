# NovaPortfolio — Project Guide

A full-stack personal portfolio platform and integrated admin productivity studio built with **Laravel 13 + Sanctum** (`backend/`) and **Vue 3 + TypeScript + Vite 8 + React/Three.js effects** (`frontend/`).

---

## 1. Tech Stack Overview

| Layer | Technologies | Notes |
|---|---|---|
| **Backend** | PHP `^8.3`, Laravel `^13.17`, Laravel Sanctum `^4.0`, SQLite | REST API under `/api`, Bearer token + stateful SPA cookie auth |
| **Frontend** | Vue `^3.5.42`, TypeScript `~6.0.0`, Vite `^8.2.2`, Axios `^1.21.1` | History-based client navigation, composable store, CSS custom properties |
| **Visual Effects** | React `^19.3.1`, Three.js `^0.187.0`, WebGL / Canvas shaders | 3D physics Lanyard card, HalftoneReveal shader, TechText, MagicBento, ShapeGrid |
| **Testing / Tooling** | PHPUnit `^12.5`, Laravel Pint, `vue-tsc`, `npm-run-all2` | Feature tests for Sanctum auth & Category CRUD; TS type-check + Vite build |

---

## 2. Repository Structure

```text
portfoilo/
├── backend/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   ├── AuthController.php               # Login, verifySanctum, logout, credentials update
│   │   │   │   ├── PortfolioWorkspaceController.php # Public contact form, workspace summary, inbox CRUD
│   │   │   │   └── Todo/
│   │   │   │       ├── CategoryController.php       # Implemented user-scoped REST CRUD
│   │   │   │       ├── GoalController.php           # Resource stub (not yet wired)
│   │   │       │       ├── NoteController.php           # Resource stub (not yet wired)
│   │   │       │       ├── SubtaskController.php        # Resource stub (not yet wired)
│   │   │       │       └── TaskController.php           # Resource stub (not yet wired)
│   │   │   └── Middleware/
│   │   │       └── ForceJsonResponse.php            # Forces Accept: application/json on /api/*
│   │   └── Models/                                  # 14 domain models + User + Concerns (HasSortOrder, Publishable)
│   ├── bootstrap/app.php                            # Stateful Sanctum API, CORS/CSRF exceptions, JSON exceptions
│   ├── config/
│   │   ├── cors.php                                 # Localhost Vite origins & credentials support
│   │   └── sanctum.php                              # Stateful domains (localhost:5173, 127.0.0.1:8000, etc.)
│   ├── database/
│   │   ├── database.sqlite                          # Local SQLite database
│   │   ├── migrations/                              # 18 migrations covering core & portfolio/todo schema
│   │   └── seeders/                                 # User, Profile, Category, Goal, Task, Subtask seeders
│   ├── routes/api.php                               # Public + auth:sanctum API endpoints
│   └── tests/Feature/                               # SanctumAuthTest, CategoryControllerTest, ModelsAndMigrationsTest
│
└── frontend/
    ├── vite.config.ts                               # Proxies /api and /sanctum -> http://127.0.0.1:8000; Oxc JSX enabled
    └── src/
        ├── App.vue                                  # Top-level view switch (Public / Login / Admin Shell) & toast banner
        ├── main.ts                                  # Sets data-theme="dark" and mounts App.vue
        ├── assets/
        │   ├── base.css                             # Obsidian & Tangerine Orange tokens for Admin Studio
        │   └── main.css                             # Base layout, 3D tactile buttons, cards, scrollbars
        ├── composables/
        │   ├── useDashboardState.ts                 # Central reactive state, URL router, Sanctum auth, localStorage sync
        │   └── useAppleMotion.ts                    # Interruptible springs, velocity tracking, rubber-banding
        ├── data/mockDashboard.ts                    # Default portfolio/workspace seed dataset
        ├── services/api.ts                          # Axios instance, Bearer token helper, CSRF helper, 401 handler
        ├── types/dashboard.ts                       # TypeScript interfaces for all entities and nav sections
        └── components/
            ├── dashboard/                           # KpiRow, WorkActivityCard, PriorityQueueCard, ActivityStreamCard
            ├── effects/                             # Lanyard.jsx + LanyardMount, HalftoneReveal, TechText, MagicBento*, ShapeGrid, SpecularButton, BlurText
            ├── layout/                              # AppSidebar, AppTopbar (Cmd/Ctrl+K search, notifications, theme toggle)
            ├── modals/                              # QuickCreateModal (Task/Project), CrudEntityModal
            ├── todo/                                # TaskDetailsPanel, DateFilterPicker
            └── views/                               # PublicPortfolioView, LoginView, TodoView, CalendarView, WorkspaceViews, ProfileView, SkillDetailView
```

---

## 3. Architecture & Data Flow

### Client-Side Routing (No `vue-router`)
Navigation is managed in [`frontend/src/composables/useDashboardState.ts`](frontend/src/composables/useDashboardState.ts) using `window.location.pathname` (`resolveInitialNav`) and `window.history.replaceState` (`syncBrowserUrl`), listening to `popstate` and `hashchange` events:

- **`/` or `/portfolio`** → `PublicPortfolioView.vue` (public portfolio showcase)
- **`/login`** → `LoginView.vue` (redirects to `/admin` if already authenticated)
- **`/admin` or `/dashboard`** → Protected Admin Studio in `App.vue` (redirects to `/login` when unauthenticated)

Inside the Admin Studio, `activeNav` switches between: `dashboard`, `todos`, `calendar`, `profile`, `projects`, `skills`, `experiences`, `education`, `messages`, and `settings`.

### Hybrid Backend + LocalStorage Sync
- **Authentication & Security**: `frontend/src/services/api.ts` configures Axios with `withCredentials: true` and `withXSRFToken: true`. On Vite dev (`import.meta.env.DEV`), requests to `/api` and `/sanctum` proxy to `http://127.0.0.1:8000` (overridable via `VITE_API_URL`).
- **Live Backend Endpoints**:
  - Health checks (`GET /api/test`) on the login screen display live connectivity & latency in ms.
  - Sign-in (`POST /api/login`) supports both Laravel Sanctum Bearer tokens (persisted as `{ token, email }` in `localStorage` or `sessionStorage` under `novaportfolio.auth.v1`) and stateful session cookies.
  - Public visitors submitting the portfolio contact form send `POST /api/contacts`; authenticated admins pull synced contacts from `GET /api/workspace/summary` and update/delete them via `PATCH/DELETE /api/contacts/{contact}`.
  - Account email, display name, and password updates persist via `PUT /api/account/credentials` (and revoke other active Sanctum tokens).
  - User-owned categories have full REST endpoints (`Route::apiResource('/categories', CategoryController::class)`).
- **Local Persistence & Offline Fallback**:
  - Profile, projects, skills, experiences, education, certificates, and contacts cache under `novaportfolio.*.v1` keys in `localStorage`, bootstrapped from `mockDashboard.ts`.
  - If the Laravel server is offline when signing in, `login()` allows a local development session (`nvp_local_*`) for `admin@example.com` or the current/initial profile email with password `admin@123`.
  - **Current Backend Todo Status**: `GoalController`, `NoteController`, `SubtaskController`, and `TaskController` in `backend/app/Http/Controllers/Api/Todo/` are Laravel resource stubs and are not yet registered in `backend/routes/api.php`.

---

## 4. Visual Design & Interactive Components

The application intentionally separates themes by context:

1. **Public Portfolio (`/`) — Ocean Blue**:
   - Alternating dark-ocean (`#071629` / `#0c2344`) and soft-ice-blue bands (`#home`, `#case-studies`, `#technical-skills`, `#recent-work`, `#contact`) with scroll progress bar, reveal animations, and IntersectionObserver scroll-spy.
   - **3D Interactive Lanyard (`LanyardMount.vue` + `Lanyard.jsx`)**: React 19 + Three.js mounted inside Vue via Vite's Oxc automatic JSX runtime, rendering a draggable/physics-driven portrait badge across the hero section.
   - Other effects: `ShapeGrid` animated background grid, `BlurText`, `TechText` interactive canvas wordmark, `SpecularButton` glass/specular buttons, plus a project carousel and quick-view modal.

2. **Login Gate (`/login`) — Ocean Blue Bento**:
   - Local Ocean Blue CSS variables scoped on `.login-page` so `/login` remains unaffected by dashboard color changes.
   - Uses `MagicBentoStage` + `MagicBentoCard`, interactive WebGL **`HalftoneReveal`** portrait on the left panel, and **`TechText`** kinetic header on the right panel.

3. **Admin Studio (`/admin`) — Matte Obsidian & Tangerine Orange**:
   - Scoped via `frontend/src/assets/base.css` and `main.css`: matte obsidian canvas (`#0f0f11`), elevated charcoal sidebar (`#161619`) and cards (`#17171a`), subtle white top hairlines, neutral zinc controls, and vibrant tangerine orange accents (`#f97316` / `#fb923c` / `#ea580c`) alongside emerald positive and red warning badges. Light mode is also supported via the topbar theme switcher (`data-theme="light"`).
   - Features `MagicBentoStage` cursor spotlight + scroll glow on dashboard cards, interactive GitHub-style work heatmap (`WorkActivityCard`), command search (`Ctrl+K` / `Cmd+K`), Kanban/List/Calendar task management (`TodoView` & `CalendarView`), Apple WWDC spring-driven swipe-to-dismiss quick-create modal (`QuickCreateModal`), skill detail pages with linked certificates/experience notes (`SkillDetailView`), and portfolio CRUD modals (`CrudEntityModal`).

---

## 5. Backend API & Database Reference

### API Routes ([`backend/routes/api.php`](backend/routes/api.php))

All `/api/*` routes pass through `ForceJsonResponse` middleware so validation and auth failures always return JSON rather than HTML redirects.

| Method & Path | Auth | Handler | Purpose |
|---|---|---|---|
| `GET /api/test` | Public | Closure | Health check & Sanctum endpoint map |
| `GET /api/login` | Public | Closure | Returns `405` hint directing callers to `POST /api/login` |
| `POST /api/login` | Public | `AuthController@login` | Validates email/password, starts web session (if available), returns Bearer token |
| `POST /api/contacts` | Public | `PortfolioWorkspaceController@storeContact` | Stores public portfolio inquiry (`status: unread`) |
| `GET /api/user` | `auth:sanctum` | Closure | Returns authenticated `User` model |
| `GET /api/sanctum-test` | `auth:sanctum` | `AuthController@verifySanctum` | Verifies active guard (`bearer-token` vs `stateful-cookie`) & token metadata |
| `PUT /api/account/credentials` | `auth:sanctum` | `AuthController@updateCredentials` | Updates name, email, and/or password after checking `current_password` |
| `POST /api/logout` | `auth:sanctum` | `AuthController@logout` | Revokes current Sanctum token and invalidates session |
| `GET /api/workspace/summary` | `auth:sanctum` | `PortfolioWorkspaceController@summary` | Returns model counts and 25 latest contacts |
| `PATCH /api/contacts/{contact}` | `auth:sanctum` | `PortfolioWorkspaceController@updateContact` | Updates contact `status` (`unread`/`read`/`replied`/`archived`) & `admin_notes` |
| `DELETE /api/contacts/{contact}` | `auth:sanctum` | `PortfolioWorkspaceController@destroyContact` | Deletes a contact message |
| `apiResource /api/categories` | `auth:sanctum` | `Todo\CategoryController` | User-scoped `GET`, `POST`, `PUT/PATCH`, `DELETE` with `?type=` & `?is_active=` filters |

### Database Models & Migrations (`backend/app/Models/`)

- **Auth & User**: `User`, `personal_access_tokens`
- **Portfolio Content**: `Profile` (`hasOne`), `Project`, `Skill`, `Experience`, `Education` (maps to table `education`), `Certificate`, `Setting`
- **Productivity & Workspace**: `Category` (unique `(user_id, type, slug)`), `Goal`, `Task`, `Subtask`, `Note`
- **Inbox & Telemetry**: `Contact`, `ActivityLog` (polymorphic `subject`)
- **Shared Model Concerns**: `HasSortOrder` and `Publishable`

### Default Seeded Credentials & Seeders (`backend/database/seeders/`)

`DatabaseSeeder` executes `UserSeeder`:
- **Email**: `tongkhaiphort@gmail.com`
- **Password**: `12345678`

Additional seeders exist in `backend/database/seeders/` (`ProfileSeeder`, `CategorySeeder`, `GoalSeeder`, `TaskSeeder`, `SubtaskSeeder`) and can be run individually with `php artisan db:seed --class=...`.

---

## 6. Local Development & Verification Commands

### Backend (`backend/`)

```powershell
cd backend
composer install
Copy-Item .env.example .env   # if .env does not exist yet
php artisan key:generate
php artisan migrate --seed
php artisan serve             # serves API on http://127.0.0.1:8000
```

Run backend tests (configured in `phpunit.xml` to use in-memory SQLite):

```powershell
php artisan test
```

### Frontend (`frontend/`)

```powershell
cd frontend
npm install
npm run dev                   # starts Vite dev server (typically http://localhost:5173)
```

Type-check and build for production:

```powershell
npm run type-check            # runs vue-tsc --build
npm run build                 # runs type-check + vite build in parallel
```

---

## 7. Quick Notes & Gotchas

- **Keep Laravel running on port `8000` during dev**: Vite proxies `/api/*` and `/sanctum/*` to `http://127.0.0.1:8000`. If port `8000` is down, the login page shows an offline indicator and only accepts the local fallback passphrase (`admin@123`).
- **CORS & Stateful Cookies**: `config/cors.php` and `config/sanctum.php` allow `localhost:5173`, `127.0.0.1:5173`, `localhost:3000`, `127.0.0.1:3000`, and `FRONTEND_URL`. Update `.env` if serving from a different origin.
- **Category Slug Uniqueness**: `CategoryController` enforces `(user_id, type, slug)` uniqueness and returns HTTP `422` on duplicate slugs within the same `type`.
- **Expanding Backend APIs**: To connect frontend tasks, goals, notes, projects, skills, or experiences to SQLite, implement the stubbed controllers in `backend/app/Http/Controllers/Api/Todo/`, add portfolio resource controllers, register them under `Route::middleware('auth:sanctum')` in `backend/routes/api.php`, and wire `apiClient` calls in `frontend/src/composables/useDashboardState.ts`.
