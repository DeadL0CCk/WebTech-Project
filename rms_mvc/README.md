# Restaurant Management System — Staff & Customer MVC (PHP + MySQLi)

Built following the faculty's `mvc3.zip` pattern (PHP 8+ MVC, MySQLi procedural direct queries with `mysqli_query` + `mysqli_real_escape_string`, PHP sessions, AJAX/JSON with `XMLHttpRequest`).

- **Live URL (XAMPP):** `http://localhost/rms_mvc/`
- **Scope:** Staff & Customer portals only.

## Database Setup (XAMPP)
1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin` and import `database/rms_mvc.sql`.
   (Or from the terminal: `C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 < database/rms_mvc.sql`)
3. Connection settings are in `models/DB.php`: host `127.0.0.1`, user `root`, empty password, database `rms_mvc`.

Tables: `users`, `customers`, `foods`, `orders`, `invoices`.
- `orders.customer_code` links to `customers.customer_code` (foreign key, `ON DELETE SET NULL`).
- `invoices.order_code` links to `orders.order_code` (foreign key, `ON DELETE CASCADE`).
- `orders.items` stores the cart line items as JSON text and is decoded to an array in `Order.php`.

## Folder Structure
```
rms_mvc/
  index.php                   -> Redirects to controllers/LoginIndexController.php
  assets/
    style.css                 -> Unified grayscale theme + @media print slip isolation
    app.js                    -> Client-side validation & dynamic UI helpers
    ajax.js                   -> AJAX live search & status refresh (XMLHttpRequest + JSON)
  database/
    schema.sql                -> Table definitions only
    rms_mvc.sql               -> Full import file (schema + seed data)
  models/
    DB.php                    -> mysqli_connect, direct-query helpers (mysqli_query), escaping, code generator
    User.php / Customer.php / Food.php / Order.php / Invoice.php
    .htaccess                 -> Blocks direct browser access to the models folder
  controllers/
    helpers.php               -> Sessions, role guards, flash messages, validators
    Login*.php / Register*.php / LogoutController.php
    Staff*.php                -> Customers CRUD, Order Cart, Invoice & Slip, Status Updates
    Customer*.php             -> Browse Menu & Cart, Checkout & Receipt, Tracking & Cancel
    Ajax*.php                 -> JSON endpoints for AJAX (foods, customers, order queue, my orders)
  views/
    login.php, customer_register.php
    staff_customers.php, staff_orders.php, staff_bill_summary.php, staff_order_status.php
    customer_menu.php, customer_checkout.php, customer_orders.php
```

## AJAX / JSON Features (Week 12 pattern: XMLHttpRequest + json_encode)
| Page | Feature | Endpoint |
| :--- | :--- | :--- |
| Customer - Browse Menu & Cart | Live menu search (typing updates table, no reload) | `controllers/AjaxFoodSearchController.php?q=` |
| Staff - Customer & Outlet Info | Live customer search (no reload) | `controllers/AjaxCustomerSearchController.php?q=` |
| Staff - Order & Pickup Status | Live order queue search + auto-refresh every 10 seconds | `controllers/AjaxOrderQueueController.php?q=` |
| Customer - My Orders & Tracking | Live order history search + "Refresh Status (AJAX)" button | `controllers/AjaxCustomerOrdersController.php?q=&orderCode=` |

All AJAX endpoints check the logged-in role and return JSON (`{"ok":true,...}` or `{"ok":false,"message":...}` with HTTP 401/403). Normal form Search still works without JavaScript.

## Demo Accounts (Bcrypt Hashed in `users` Table)
| Role | Login ID / Email | Password | Outlet |
| :--- | :--- | :--- | :--- |
| Staff | `STF-101` / `staff@aiub.edu` | `staff123` | Gulshan |
| Staff | `STF-102` / `staff2@aiub.edu` | `staff123` | Dhanmondi |
| Staff | `STF-103` / `staff3@aiub.edu` | `staff123` | Bailey Road |
| Customer | `01711000111` / `rahim@example.com` | `cust123` | Gulshan (`CUST-101`) |
| Customer | `01812000222` / `nusrat@example.com` | `cust123` | Dhanmondi (`CUST-102`) |
| Customer | `01915000333` / `tanvir@example.com` | `cust123` | Bailey Road (`CUST-103`) |

## Quick Class Demo Script
1. Log in as Customer (`01711000111` / `cust123`) -> add dishes to cart -> checkout (`bKash`/`Nagad` with mock Trx ID like `TRX991122`) -> print receipt -> see `ORD-504` as `Pending Confirmation`.
2. Open **My Orders** -> inspect `ORD-501` (`Confirmed (Locked)`) and try cancelling -> blocked. Inspect `ORD-504` (`Pending Confirmation`) -> cancel works (or keep it open to confirm as Staff).
3. Log out and log in as Staff (`STF-101` / `staff123`) -> open **Order & Pickup Status** -> confirm `ORD-504` -> open **Final Invoice & Slip** -> load `ORD-504`, apply discount, save invoice, and print slip.
4. Open **Customer & Outlet Info** -> demonstrate Add / Edit / Search / Delete saved in the `customers` table.
