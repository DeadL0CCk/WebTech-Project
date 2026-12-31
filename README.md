# Restaurant Management System (RMS)

CSC 3215 — Web Technologies course project. A restaurant system for staff and customers.

The repo has two parts:

- **`rms_mvc/`** — final MVC web application (PHP 8, MySQLi, sessions, AJAX/JSON). **This is the final project.**
- **`prototype/`** — Part 1 static prototype (HTML, CSS, JavaScript, `sessionStorage`). Kept for history only.

## Final App: `rms_mvc/`

Built on the faculty `mvc3` pattern. No framework, no Composer.

### Features

- **Unified login** for Staff and Customer. Role decides the redirect.
- **Staff portal:** customer CRUD + search, order cart and order creation, invoice and slip with 5% VAT and discount, order status updates, print styles.
- **Customer portal:** register, browse menu, cart, checkout with mock payment gateway, receipt, order history, cancel pending orders.
- **Validation:** JavaScript checks on the page, PHP validation on the server.
- **AJAX/JSON:** live menu search, live customer search, live order queue (auto-refresh), order status refresh.
- **Security:** bcrypt password hashing, PHP sessions with `HttpOnly` and `SameSite=Lax`, role checks in views and controllers, `mysqli_real_escape_string` on input, `htmlspecialchars` on output, `.htaccess` blocks direct access to `models/`.

### Tech Stack

| Layer | Used |
|---|---|
| Server | Apache + PHP 8.2 (XAMPP) |
| Database | MariaDB / MySQL through procedural MySQLi direct queries (`mysqli_query`) |
| Front end | HTML5, CSS3, vanilla JavaScript (ES6) |
| Async | `XMLHttpRequest` + JSON (`json_encode`) |
| Auth | PHP sessions, `password_hash` / `password_verify` |

### Run Locally (XAMPP)

1. Copy the `rms_mvc` folder to `C:\xampp\htdocs\rms_mvc`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import `rms_mvc/database/rms_mvc.sql` in phpMyAdmin (`http://localhost/phpmyadmin`).
4. Open `http://localhost/rms_mvc/`.

Database settings are in `rms_mvc/models/DB.php` (host `127.0.0.1`, user `root`, empty password, database `rms_mvc`).

### Demo Accounts

| Role | Login ID / Email | Password | Outlet |
|---|---|---|---|
| Staff | `STF-101` / `staff@aiub.edu` | `staff123` | Gulshan |
| Staff | `STF-102` / `staff2@aiub.edu` | `staff123` | Dhanmondi |
| Staff | `STF-103` / `staff3@aiub.edu` | `staff123` | Bailey Road |
| Customer | `01711000111` / `rahim@example.com` | `cust123` | Gulshan |
| Customer | `01812000222` / `nusrat@example.com` | `cust123` | Dhanmondi |
| Customer | `01915000333` / `tanvir@example.com` | `cust123` | Bailey Road |

### Database

5 tables: `users`, `customers`, `foods`, `orders`, `invoices`.
Foreign keys: `orders.customer_code → customers.customer_code` and `invoices.order_code → orders.order_code`.
See [`docs/ER_DIAGRAM.md`](docs/ER_DIAGRAM.md) for the ER diagram.

## Screenshots

Browser checks of the final app:

| Staff — Customer search (AJAX) | Staff — Order queue (AJAX) |
|---|---|
| ![Staff customer AJAX search](screenshots/03-staff-ajax-customers.png) | ![Staff order AJAX search](screenshots/05-staff-ajax-orders.png) |

| Customer — Menu search (AJAX) | Customer — Status refresh (AJAX) |
|---|---|
| ![Customer menu AJAX search](screenshots/07-customer-ajax-menu.png) | ![Customer tracking AJAX refresh](screenshots/11-customer-ajax-tracking.png) |

More screenshots are in `screenshots/`.

## Repo Structure

```
WebTech-Project/
├── README.md
├── docs/
│   └── ER_DIAGRAM.md          ER diagram of the database
├── rms_mvc/                   Final MVC app (PHP + MySQLi + AJAX)
│   ├── index.php              Entry point -> controllers/LoginIndexController.php
│   ├── assets/                style.css, app.js (validation), ajax.js (AJAX)
│   ├── controllers/           Action controllers, Index controllers, AJAX JSON endpoints
│   ├── models/                DB.php (mysqli_query helpers) + User/Customer/Food/Order/Invoice
│   ├── views/                 9 page templates
│   └── database/              schema.sql, rms_mvc.sql (schema + seed data)
└── prototype/                 Part 1 static HTML/CSS/JS prototype
    ├── admin_html/
    ├── customer_html/
    ├── staff_html/
    └── style.css
```

## Prototype (Part 1)

Open one of these files in a browser. No server or database needed. Demo data is kept in browser `sessionStorage` only.

- Admin: `prototype/admin_html/login.html`
- Customer: `prototype/customer_html/customer_login.html`
- Staff: `prototype/staff_html/staff_login.html`

## Team Workflow

- Start each task from the latest `main` on a feature branch.
- Keep commits small and messages clear.
- Open a pull request against `main` for review before merging.
