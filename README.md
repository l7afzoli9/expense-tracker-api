# Expense Tracker REST API

A lightweight **PHP 8 (PDO)** RESTful JSON API for personal finance and expense management, backed by a normalized **MySQL / MariaDB** database using **Views**, **Stored Functions**, **Stored Procedures**, and **Audit Triggers**, with CORS and session-cookie support for React frontends.

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.x (PDO with native prepared statements) |
| **Database** | MySQL 8+ / MariaDB 10.4+ (InnoDB, `utf8mb4_unicode_ci`) |
| **Authentication** | PHP Sessions (`session_regenerate_id`, `password_hash` / `password_verify`) |
| **Server** | Apache (XAMPP / Laragon) or PHP Built-in Server |

---

## Project Structure

```text
expenses-tracker-api/
├── api/
│   ├── auth.php            # Register, login, logout, current user (me)
│   ├── budgets.php         # GET, POST, PUT, DELETE monthly category budgets
│   ├── categories.php      # GET, POST, DELETE global & custom categories
│   ├── expenses.php        # GET, POST, PUT, DELETE expense records
│   ├── profile.php         # GET/PUT user profile, currency, & monthly limit
│   └── stats.php           # Monthly category stats & user overview
├── exports/
│   └── export.php          # Streams user expense history as CSV
├── includes/
│   ├── auth_guard.php      # Session verification middleware (401 JSON)
│   ├── db.php              # CORS headers & PDO connection
│   └── helpers.php         # JSON I/O, date validation, DB call & error helpers
├── schema.sql              # Full DB schema, views, functions, procedures, triggers
└── README.md
```

---

## Database Architecture (`schema.sql`)

### Tables (3NF)
- `currencies` — ISO-4217 currency reference table (25 seeded currencies).
- `users` — Core user identity and authentication (`password_hash`, `is_active`, `last_login_at`).
- `user_preferences` — 1:1 user settings (`currency_code` FK -> `currencies`, `monthly_budget_limit`).
- `categories` — Global defaults (`user_id IS NULL`) and custom user categories, with stored `is_system` and `scope_key` uniqueness.
- `expenses` — Transactions with positive-amount check and stored `expense_year` / `expense_month` columns for indexed monthly queries.
- `budgets` — Monthly category targets with `amount > 0`, `month` (1–12), and `year` (2000–2100) checks.
- `audit_logs` — Audit trail populated by `AFTER INSERT/UPDATE/DELETE` triggers on `expenses` and `budgets`.

### Views, Functions & Procedures
- **Views**: `v_user_profiles`, `v_user_auth`, `v_categories`, `v_expenses_detailed`, `v_budgets_detailed`, `v_monthly_category_expenses`, `v_user_monthly_overview`.
- **Functions**: `fn_is_valid_currency`, `fn_user_can_use_category`, `fn_category_monthly_spent`, `fn_user_monthly_total_spent`, `fn_budget_usage_pct`, `fn_budget_status`.
- **Procedures**: `sp_register_user`, `sp_record_user_login`, `sp_update_user_profile`, `sp_get_currencies`, `sp_create_category`, `sp_delete_category`, `sp_create_expense`, `sp_update_expense`, `sp_delete_expense`, `sp_create_budget`, `sp_update_budget`, `sp_delete_budget`, `sp_get_monthly_stats`, `sp_get_user_monthly_overview`.

---

## Setup

1. **Import Schema**:
   Run [schema.sql](schema.sql) in phpMyAdmin, MySQL Workbench, or via CLI:
   ```bash
   mysql -u root < schema.sql
   ```
2. **Configure Database Connection**:
   Verify `$dbname`, `$host`, `$user`, and `$psw` in [includes/db.php](includes/db.php) (defaults to `expense_tracker` on `localhost` with `root`).
3. **Run Locally**:
   Start Apache & MySQL in XAMPP, or run PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```

---

## REST API Reference

All endpoints except `api/auth.php` require an authenticated session (`auth_guard.php`).

### Auth (`/api/auth.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | `?action=me` | — | Returns current authenticated user profile |
| `POST` | `?action=register` | `name`, `email`, `password`, `currency` (opt) | Registers a new user |
| `POST` | `?action=login` | `email`, `password` | Authenticates user and starts session |
| `POST` | `?action=logout` | — | Destroys current session |

### Profile (`/api/profile.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | — | — | Returns user profile & `current_month_spent` |
| `GET` | `?action=currencies` | — | Lists active supported currencies |
| `PUT` | — | `name`, `currency`, `password` (opt), `monthly_budget_limit` (opt) | Updates profile & preferences |

### Categories (`/api/categories.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | — | — | Lists global + user custom categories |
| `POST` | — | `name`, `color` (opt), `icon` (opt) | Creates a custom category |
| `DELETE` | `?category_id=ID` | — | Deletes a custom category (if unused) |

### Expenses (`/api/expenses.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | `?month=M&year=Y` | — | Lists expenses for the period |
| `GET` | `?expense_id=ID` | — | Returns a single expense |
| `POST` | — | `amount`, `category_id`, `date`, `note` (opt) | Creates an expense |
| `PUT` | `?expense_id=ID` | `amount`, `category_id`, `date`, `note` (opt) | Updates an expense |
| `DELETE` | `?expense_id=ID` | — | Deletes an expense |

### Budgets (`/api/budgets.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | `?month=M&year=Y` | — | Lists budgets with spent, remaining, usage %, and status |
| `POST` | — | `category_id`, `amount`, `month` (opt), `year` (opt) | Creates a monthly budget |
| `PUT` | — | `id`, `category_id`, `amount`, `month` (opt), `year` (opt) | Updates a budget |
| `DELETE` | `?budget_id=ID` | — | Deletes a budget |

### Stats (`/api/stats.php`) & Export (`/exports/export.php`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/stats.php?month=M&year=Y` | Category-level budget vs. actual expenses breakdown |
| `GET` | `/api/stats.php?month=M&year=Y&action=overview` | User-level monthly totals & utilization |
| `GET` | `/exports/export.php` | Downloads all user expenses as `expenses.csv` |

---

## License

Licensed under the [MIT License](https://opensource.org/licenses/MIT).
