
# Tekbyt Skill Assessment Task #2

A custom WordPress plugin that demonstrates advanced backend skills, including custom database design, secure admin tools, REST exposure, background tasks, and best practice hooks.

---

## Overview

**Tekbyt Task 2 plugin** provides a Todo List system in the WordPress admin dashboard:

- Stores tasks in a custom database table (not as posts)
- Provides an admin UI for adding, marking completed, and deleting tasks
- Exposes todo data over the REST API
- Includes capability and nonce verification for secure actions
- Installs and removes its database table cleanly
- Runs a scheduled WP Cron job for pending tasks

---

## Architecture

This plugin adopts a modern, modular OOP structure for clarity, testability, and extensibility:

**Structure:**
- **Main Plugin File (`tekbyt-task-2.php`)**: Loads constants, dependencies, and bootstraps the plugin.
- **`classes/Config.php`**: Central config and hook registration (menu, REST, cron, activation/uninstall)
- **`classes/TodoTable.php`**: Admin UI for todo list (using WP_List_Table)
- **`classes/Support/Singleton.php`**: Singleton trait
- **`views/todo-list.php`**: Admin page display template
- **`assets/scripts.js`**: Handles JS for adding/completing tasks (REST AJAX)

---

## Database Design

- **Table:** `wp_tekbyt_todo_list`
- **Columns:**
  - `id` (INT, PK, auto-increment): Unique task ID
  - `title` (VARCHAR): Task title
  - `status` (ENUM): Task status (`pending`, `completed`)
  - `created_at` (DATETIME): Timestamp for creation

Tasks are stored in this flat table for fast read/write, allowing easy filtering on status and creation date.

---

## Security Considerations

- **Admin Capability:** Only users with `manage_options` (admin-level capability) can view or modify tasks via UI or REST.
- **Nonce Validation:** All REST and admin actions require a valid WP nonce to prevent CSRF.
- **SQL Injection:** All DB queries are run using `$wpdb->prepare()` or with validated input.
- **XSS:** All output escapes HTML and attributes.
- **Direct Access:** Plugin files check for `ABSPATH` before executing.
- **Uninstall Safety:** The uninstall hook removes data and drops the table without affecting other WP data.

---

## Performance Implications

- **Efficient Queries:** The flat table and indexed columns allow fast retrieval, update, and deletion of tasks even with large volumes.
- **REST Scalable:** REST endpoints return only relevant task data; WP_List_Table paginates for UI performance.
- **Lightweight Cron:** The scheduled WP Cron job only counts 'pending' tasks and sends an email if needed, adding minimal overhead.
- **OOP & Separation:** Modular code structure makes future scaling, caching, or DB optimizations straightforward.

---

## WP Cron: Background Task

- A custom cron event (`tekbyt_task_2_pending_todo_email_event`) runs twice daily
- Sends an email to the site admin if there are any pending tasks (for demonstration of async background workflow)

---

## Installation & Usage

1. Clone or download this repo, copy the `tekbyt-task-2` folder to `wp-content/plugins/`
2. In WP admin, activate "Tekbyt Task 2"
3. Access **"Tekbyt Todos"** in the dashboard menu to manage todos
4. REST API endpoint:  
   - `GET/POST /wp-json/tekbyt/v1/todos`
   - Requires admin auth and nonce (`X-WP-Nonce`)
5. Deactivate/uninstall to remove all data and the table

---

## Plugin Deliverables

- **Plugin code**: Production-ready, installable, and self-contained in `tekbyt-task-2/`
- **Brief explanations**:
  - *Database design*: Flat table with indexed fields for efficient status tracking and filtering.
  - *Security*: Strict use of capability and nonce checks, escaping output, and secure queries.
  - *Performance*: Minimal query load, background work done asynchronously, scalable code structure.

---
