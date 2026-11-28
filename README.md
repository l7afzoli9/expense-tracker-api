# Expense Tracker REST API

A lightweight **PHP 8 (PDO)** RESTful JSON API for personal finance and expense management, backed by **MySQL / MariaDB** with CORS and session-cookie support for React frontends.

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
│   ├── profile.php         # GET/PUT user profile & currency
│   └── stats.php           # Monthly category budget vs. expenses stats
├── exports/
│   └── export.php          # Streams user expense history as CSV
├── includes/
│   ├── auth_guard.php      # Session verification middleware (401 JSON)
│   └── db.php              # CORS headers & PDO connection
├── schema.sql              # Database schema and default categories
└── README.md
```

---

## Database Schema (`schema.sql`)

- `users` — User accounts (`id`, `name`, `email`, `password`, `currency`, timestamps).
- `categories` — Global defaults (`user_id IS NULL`) and custom user categories (`color`, `icon`).
- `expenses` — User expense transactions (`amount`, `note`, `expense_date`, `category_id`).
- `budgets` — Monthly category targets (`user_id`, `category_id`, `amount`, `month`, `year`).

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
| `POST` | `?action=register` | `name`, `email`, `password` | Registers a new user |
| `POST` | `?action=login` | `email`, `password` | Authenticates user and starts session |
| `POST` | `?action=logout` | — | Destroys current session |

### Profile (`/api/profile.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | — | — | Returns user profile |
| `PUT` | — | `name`, `currency`, `password` (opt) | Updates profile & currency |

### Categories (`/api/categories.php`)
| Method | Query | Body (JSON) | Description |
|---|---|---|---|
| `GET` | — | — | Lists global + user custom categories |
| `POST` | — | `name`, `color` (opt), `icon` (opt) | Creates a custom category |
| `DELETE` | `?category_id=ID` | — | Deletes a custom category |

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
| `GET` | `?month=M&year=Y` | — | Lists budgets for the period |
| `POST` | — | `category_id`, `amount`, `month` (opt), `year` (opt) | Creates a monthly budget |
| `PUT` | — | `id`, `category_id`, `amount`, `month` (opt), `year` (opt) | Updates a budget |
| `DELETE` | `?budget_id=ID` | — | Deletes a budget |

### Stats (`/api/stats.php`) & Export (`/exports/export.php`)
| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/stats.php?month=M&year=Y` | Category-level budget vs. actual expenses breakdown |
| `GET` | `/exports/export.php` | Downloads all user expenses as `expenses.csv` |

---

## License

Licensed under the [MIT License](https://opensource.org/licenses/MIT).
