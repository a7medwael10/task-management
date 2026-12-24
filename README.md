# Task Management Application

A Laravel Task Management web application with project grouping, independent per-project task priorities, and drag-and-drop reordering persisted in MySQL.

## Features

- **Task Management:** Create, edit, delete, and list tasks with timestamps and automatic sequential priorities (`1..N`).
- **Project Management:** Create, rename, and delete projects. Deleting a project preserves its tasks as unassigned (`ON DELETE SET NULL`) and re-sequences their priorities safely at the end of the unassigned list.
- **Project Filtering:** View all tasks, filter by a specific project, or view unassigned tasks only.
- **Drag-and-Drop Reordering:** Reorder tasks directly in the browser with SortableJS within each project group (both in All Tasks view and when filtered to a specific project or Unassigned).
- **Transactional Integrity:** Priority creation, cross-project moves, deletions, project unassignments, and drag-and-drop reordering run inside MySQL transactions with row locking (`lockForUpdate()`) and strict backend validation.

## Tech Stack

- **PHP:** 8.3+
- **Framework:** Laravel 13
- **Database:** MySQL 8.x
- **Frontend:** Blade templates, Bootstrap 5.3, SortableJS 1.15
- **Code Style:** Laravel Pint

## Requirements

- PHP 8.3 or higher with `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, and `fileinfo` extensions
- Composer 2.x
- MySQL 8.0+

## Installation & Configuration

1. **Clone the repository and install dependencies:**

   ```bash
   git clone <repository-url>
   cd task-management
   composer install
   ```

2. **Create your environment file and generate an application key:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Create the MySQL database:**

   ```sql
   CREATE DATABASE task_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Configure `.env` with your MySQL credentials:**

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_management
   DB_USERNAME=your_mysql_user
   DB_PASSWORD=your_mysql_password
   ```

5. **Run migrations and seed sample data:**

   ```bash
   php artisan migrate --seed
   ```

   This creates the `projects` and `tasks` tables (including the `project_id` foreign key with `ON DELETE SET NULL` and composite `(project_id, priority)` index) and seeds sample projects and tasks with independent `1..N` priorities.

6. **Start the local development server:**

   ```bash
   php artisan serve
   ```

   Visit `http://127.0.0.1:8000` in your browser.

## Code Formatting

To format PHP files using Laravel Pint:

```bash
vendor/bin/pint
```

## Architecture Overview

- **Models:** `App\Models\Project` (`hasMany` `Task`) and `App\Models\Task` (`belongsTo` `Project`, with `ordered` and `forProject` local query scopes).
- **Services:**
  - `App\Services\TaskService` — Task grouping and transactional priority management (create, cross-project move, delete compaction, and drag-and-drop reordering).
  - `App\Services\ProjectService` — Transactional project deletion that detaches tasks to unassigned and re-sequences their priorities.
- **Controllers:** Thin HTTP controllers (`ProjectController` and `TaskController`) delegating domain logic to the service layer.
- **Validation:** Dedicated Form Request classes (`StoreProjectRequest`, `UpdateProjectRequest`, `StoreTaskRequest`, `UpdateTaskRequest`, `ReorderTasksRequest`).
- **Views:** Shared Bootstrap 5 layout (`resources/views/layouts/app.blade.php`), reusable partials (`alerts`, `filter-bar`), and CRUD views under `resources/views/tasks` and `resources/views/projects`.

## Deployment

1. Update `.env` for production (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain.com`, and production MySQL credentials).
2. Install production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. Run database migrations:

   ```bash
   php artisan migrate --force
   ```

4. Cache configuration, routes, and Blade views:

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. Configure your web server (Nginx or Apache) with its document root pointing to `public/` and ensure `storage/` and `bootstrap/cache/` are writable.
