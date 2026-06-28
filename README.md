# Daily Expense Tracker

A production-ready, self-contained **Daily Expense Tracker** built using **Laravel 8** and **PHP 7.4.30**. The application features user authentication, full expense management (CRUD), and reporting dashboards displaying category breakdown and daily averages.

## 🚀 Features

- **User Authentication:** Proper registration, validation, login, and secure session logout.
- **Expense Management (CRUD):** Users can add, view, edit, and delete their own expenses with robust form validation.
- **Data Scoping (Privacy):** Strict authorization checks prevent users from viewing or modifying other users' expenses.
- **Advanced Reporting:**
  - Total expenses per category for a chosen month.
  - Average daily expenses for a chosen month (smart-scaled to the current day for the current month).
  - Overall category breakdown for the authenticated user.
- **Dynamic Currency Switching (USD / INR):** Users can switch their preferred currency on the dashboard, dynamically converting the display symbol (`$` / `₹`) across metrics cards, tables, progress charts, and modals.
- **Modern Premium Design:** Custom, responsive Vanilla CSS layout featuring a modern dark/light glassmorphic UI, dynamic modals, and CSS progress bar charts.

---

## 🛠️ Requirements & Stack

- **PHP:** >= 7.4 (tested on PHP 7.4.30 via XAMPP)
- **Composer**
- **Database:** MySQL / MariaDB (via XAMPP)
- **Framework:** Laravel 8

---

## 💻 Installation & Setup

1. **Navigate to the Project Directory:**
   ```bash
   cd c:\xampp\htdocs\dailyExp
   ```

2. **Install Dependencies:**
   *(Already completed)*
   ```bash
   composer install
   ```

3. **Database Configuration:**
   Configure your MySQL server (standard XAMPP MySQL defaults).
   Ensure the database `dailyexp` is created. You can create it via phpMyAdmin or the mysql CLI:
   ```sql
   CREATE DATABASE IF NOT EXISTS dailyexp;
   ```
   *(Note: The setup helper has already created this database on your system)*

4. **Environment File (`.env`):**
   Ensure the following variables are set in `.env` *(already configured)*:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dailyexp
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Run Migrations:**
   Run database migrations to initialize tables and indexes:
   ```bash
   php artisan migrate
   ```

6. **Start the Application:**
   Run the local development server:
   ```bash
   php artisan serve
   ```
   Now open your browser and visit `http://127.0.0.1:8000`.

---

## 🧪 Running Tests

The application comes with 19 comprehensive feature tests covering Authentication flow, Expense CRUD operations, and Dashboard reports logic.

To run the automated test suite (uses a fast, in-memory SQLite database):
```bash
php artisan test
```

---

## ⚡ Code Optimizations

### 1. Database Indexing
The migration file defines composite indexes on the `expenses` table:
- `$table->index(['user_id', 'date']);` - Speeds up fetching historical logs, search filters, and monthly reporting aggregates.
- `$table->index('category');` - Accelerates queries grouped by predefined expense categories.

### 2. Loose-Type Mismatch Resolution in SQLite & MySQL
Casting rules have been strictly defined on the `Expense` model (`'user_id' => 'integer'`, `'amount' => 'float'`, `'date' => 'date'`). This avoids type comparison bugs (e.g. comparing string ID `"1"` from SQLite with integer ID `1` in PHP) which would otherwise cause authorization/privacy check failures on some drivers.

### 3. Smart Daily Average Calculation
When computing the daily average for a month, the controller checks if the target month is the current month. If it is, it divides by the *current elapsed day of the month* rather than the full month's calendar days (e.g., 30 days). This prevents early-month average metrics from being artificially deflated.

### 4. Zero N+1 Queries
Reporting totals and breakdowns are aggregated using standard Eloquent database-level query sums and groupings in a single pass rather than iterating over collections in PHP.

### 5. Vanilla CSS Visual Layout
No heavy JavaScript chart libraries are loaded. The visual breakdowns are animated progress bars using native CSS layouts, drastically minimizing bundle sizes and page load times.
