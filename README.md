# Restaurant Management System

A Web Technologies course group project: a static Restaurant Management System prototype built with HTML, CSS, and JavaScript. It has separate interfaces for administrators, customers, and staff.

## Run locally

No installation or build step is required. Open one of these pages in a browser:

- Admin: `admin_html/login.html`
- Customer: `customer_html/customer_login.html`
- Staff: `staff_html/staff_login.html`

Keep the project folders together so the pages can load their relative stylesheets and scripts. There is no server-side backend or database in this repository. Customer profile, cart, and order demo data are stored in browser `sessionStorage` and are not shared with other users or saved as a persistent database.

## Project structure

- `admin_html/` — admin login, dashboard, user, food, and order pages
- `customer_html/` — customer login, registration, menu, checkout, and order pages, with `customer.js`
- `staff_html/` — staff login, customer, order, bill summary, and order status pages, with `staff.js`
- `style.css` — shared stylesheet; each interface folder also has its own `style.css`

## Team collaboration

Start each task from the latest `main` branch on a focused feature branch. Keep changes scoped to the relevant interface, commit them with a descriptive message, and open a pull request against `main` so a teammate can review it before merging. Coordinate shared stylesheet changes to avoid conflicting edits.
