# Angel's Laundry – Langkaan 1

A web app for one laundry shop branch. It records full-service orders and self-service sales, tracks each order from drop-off to pickup, lets customers check their own laundry, and gives the owner daily and weekly sales.

The shop runs on paper today, and the app keeps the habits it relies on: the OR number printed on the order form, the order code written on the basket slip, cash or GCash, and orders taken on paper during an outage and entered later.

It runs on XAMPP (PHP and MariaDB) at `http://localhost/angel-laundry/`, built from the system's SRS as an Application Development final project. For the shop, the same files would go on a web host, so the owner and customers can sign in online, as the SRS describes. The pages are text: the logo and the one font are downloaded once and kept for a year, so each order uses little mobile data.

- **Customers** sign in at `http://localhost/angel-laundry/`.
- **Staff and the owner** sign in at `http://localhost/angel-laundry/login.php`. The customer page doesn't link to it, so bookmark it.

## Roles and modules

Three roles, each with its own homepage:

| Role | Homepage | Uses it for |
|---|---|---|
| Customer | `customer/` (My laundry) | On their own phone: their orders' status, promised ready time, total and payment, and each e-receipt |
| Staff | `staff/` (Orders) | At the counter, on the shop's phone: orders, statuses, payments, releases, customers' accounts and the reports |
| Owner | `owner/` (Dashboard) | On a laptop or phone: sales, collections and corrections, the price list and the staff login |

Anyone can read the shop's rules and reminders at `rules.php`, without signing in. The customer's e-receipt links to it.

The SRS's eight modules, and where each one lives:

| Module | Role | Screens |
|---|---|---|
| Login and Staff Accounts | Staff, owner | Sign-in (`login.php`) · Staff account (`owner/staff.php`): create the staff login, reset its password, deactivate it |
| Customer Accounts | Customer, staff | Customer sign-in (`index.php`) · Laundry rules & reminders, open to anyone (`rules.php`) · My laundry (`customer/index.php`) · E-receipt (`customer/receipt.php`) · Customers (`staff/customers.php`): find an account number, change a contact number |
| Order Entry | Staff | New order (`staff/order-new.php`) · Self-service sale (`staff/selfservice-new.php`) · Edit or cancel an unpaid order (`staff/order-edit.php`) · E-receipt (`staff/receipt.php`) |
| Order Status Update | Staff | Orders, in tabs by what to do next (In Progress, Ready for Pickup, Overdue, Unclaimed) and found by name, contact number or order code (`staff/index.php`) · the status buttons on Order details (`orders/view.php`) |
| Order Release and History | Staff, owner | Release, checking the basket code (`staff/release.php`) · Order history in two tabs, Orders and Self-service sales, found by name, contact number, order code or day (`orders/index.php`) · Order details (`orders/view.php`) · Not yet claimed, read-only for the owner (`owner/open.php`) |
| Payment Recording | Staff | Record payment: cash, GCash or split, with the OR number (`staff/pay.php`) · Correct or void a paid order, with a refund or an added payment (`staff/correct.php`) |
| Sales Reports | Staff, owner | Daily closing report (`reports/daily.php`) · Weekly sales report (`reports/weekly.php`) · Owner dashboard (`owner/index.php`) |
| Price List | Owner | Price list (`owner/prices.php`): set a price, rename, add or retire an item |

Owner pages never show staff actions, staff pages never edit prices or staff accounts, and nothing deletes a paid order.

## Screenshots

The customer's and the staff's homepages, and New order (Order Entry), on a phone:

<p>
  <img src="docs/screenshots/customer-home-phone.png" alt="The customer's home: their active orders with status, promised ready time, total and payment" width="240">
  <img src="docs/screenshots/staff-home-phone.png" alt="The staff home: orders not yet claimed, in tabs by what to do next" width="240">
  <img src="docs/screenshots/staff-order-new-phone.png" alt="New order: a returning customer found by contact number, with two loads of Regular Full Service" width="240">
</p>

Anyone, without signing in, can read the shop's rules and reminders (`rules.php`), linked from the customer's e-receipt:

<img src="docs/screenshots/public-rules-phone.png" alt="The rules page: the shop's five laundry rules on a white sheet, under the logo and the heading Laundry rules and reminders" width="240">

The owner's dashboard on a laptop:

<img src="docs/screenshots/owner-dashboard-laptop.png" alt="The owner's dashboard: today's collections, orders not yet claimed, and this week's net collected each day" width="820">

Every screen is in [docs/screenshots/](docs/screenshots/) as `<role>-<screen>-phone.png` (390 × 844), with a `-laptop.png` (1366 × 768) of the owner's screens and the reports. To take them all again, with the demo data loaded and Chrome installed:

```
cd tools\screenshots
npm install
node shoot.mjs
```

## Tech used

- **Server:** PHP 8.2 on Apache (XAMPP 8.2.12). No framework and no Composer packages.
- **Database:** MariaDB 10.4 (XAMPP's MySQL), through PDO with prepared statements: the SRS ERD's 10 tables.
- **Browser:** HTML rendered on the server, one stylesheet (`assets/css/app.css`) and two small plain JavaScript files (`assets/js/app.js`, `assets/js/order-form.js`). No CDN files: the one web font, Fredoka, is served from `assets/fonts/`.
- **Security:** passwords of at least 8 characters, not only spaces, kept only as `password_hash()` hashes, a 15-minute lock after 5 wrong tries, staff sign-ins kept for 12 idle hours (a shop day) in the app's own session folder, a one-time token on every form, customer sessions kept as SHA-256 hashes of random tokens, and every total worked out again on the server from the price list.
- **Tools, not needed to run the app:** Bash for the smoke test, Python with NumPy and Pillow for the logo clean-up (`tools/logo/clean_logo.py`), and Node.js with puppeteer-core for the screenshots.

## Setting it up on XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) for Windows with PHP 8.2 (built and tested on 8.2.12).
2. Put this folder at `C:\xampp\htdocs\angel-laundry`, for example:
   ```
   git clone https://github.com/jp0414/angels-laundry.git C:\xampp\htdocs\angel-laundry
   ```
3. Start **Apache** and **MySQL** in the XAMPP Control Panel. XAMPP's default Apache settings already allow the app's `.htaccess` files, which keep the private folders (`app`, `config`, `database`, `scripts`, `tests`, `tools`, `docs`) off the web.
4. Copy `config/database.example.php` to `config/database.php`. It has XAMPP's defaults (user `root`, no password, database `angel_laundry`); change it if your MySQL login differs. This file stays out of Git.
5. In a terminal, create the database. To try the app, load the demo data:
   ```
   cd C:\xampp\htdocs\angel-laundry
   C:\xampp\php\php.exe database\demo-data.php --yes
   ```
   This builds `angel_laundry` from `database/schema.sql` and `database/prices.sql`, creates the demo logins below, and fills it with four weeks of made-up orders ending today. It wipes the database first.

   For real use, start empty instead:
   ```
   C:\xampp\php\php.exe scripts\setup-db.php
   C:\xampp\php\php.exe scripts\setup-owner.php
   ```
   The first builds `angel_laundry` from the schema and the prices. It changes nothing if the database already has tables; `--reset` rebuilds it. The second asks for the owner's username and password. The owner then creates the staff login on the Staff account page.

   In phpMyAdmin the same database is a new database named `angel_laundry` (utf8mb4) with `database/schema.sql` imported, then `database/prices.sql`. Then run `setup-owner.php` as above.
6. Open `http://localhost/angel-laundry/` for customers, and `http://localhost/angel-laundry/login.php` for staff and the owner.

A forgotten owner password is reset with `C:\xampp\php\php.exe scripts\reset-owner-password.php`.

An install made before 2026-12-10 runs `database\update-2026-12-10-add-ons.sql` once, so full service offers the add-ons too. Use phpMyAdmin's Import on `angel_laundry`, or Command Prompt:
```
C:\xampp\mysql\bin\mysql.exe -u root angel_laundry < database\update-2026-12-10-add-ons.sql
```
It changes five rows of the price list and keeps every order as it is.

## Demo logins

The demo data creates these. **Change these before real use:** start empty as above, or reset the owner's password with `scripts\reset-owner-password.php` and the staff password on the Staff account page.

| Who | Sign in at | Username or account number | Password or PIN |
|---|---|---|---|
| Owner | `login.php` | `owner` | `angel-owner-2026` |
| Staff | `login.php` | `staff` | `angel-staff-2026` |
| Customer Liza Manalo | the home page | `WASH-2345` | `0123` |
| Customer Ramon Bautista | the home page | `DRYS-6789` | `0456` |

A customer's PIN is the last four digits of their contact number. Their 8-character account number is on the e-receipt of their first order, and staff can look it up on the Customers page.

## Prices

The shop's posted rates and the add-ons its staff listed, in `database/prices.sql`. The owner changes them on the Price list; a change applies only to orders recorded after it.

| Item | For | Price |
|---|---|---|
| Regular Full Service, Premium Full Service | Full service | ₱200.00, ₱220.00 |
| Comforter (Regular), Comforter (Premium) | Full service | ₱200.00, ₱220.00 |
| Own detergent, Own fabcon (the customer brings their own) | Full service | less ₱15.00, ₱10.00 a load |
| Regular Wash, Premium Wash | Self-service | ₱60.00, ₱70.00 |
| Regular Dry, Heavy Dry | Self-service | ₱85.00, ₱95.00 |
| Fold | Self-service | ₱30.00 |
| Add Spin, Add Dry (10 minutes each) | Both | ₱20.00 each |
| Ariel, Downy, Bleach | Both | ₱15.00, ₱10.00, ₱10.00 |

Full service already includes detergent, fabcon, plastic and folding. The add-ons marked Both are offered on full service too (since 2026-12-10).

## Folder layout

```
angel-laundry/
├── index.php        customer sign-in, the landing page
├── rules.php        the shop's rules and reminders, open to anyone
├── login.php        staff and owner sign-in
├── logout.php       staff and owner sign-out
├── customer/        the customer's orders and e-receipts
├── staff/           the counter: orders, new order, self-service sale, payment, release, edit, correct, customers
├── orders/          order history and order details, for staff and the owner
├── reports/         the daily closing and weekly sales reports, for staff and the owner
├── owner/           dashboard, orders not yet claimed, price list, staff account
├── api/             customer-lookup.php: the live contact-number lookup on New order
├── app/             shared PHP: sign-in, customers, orders, payments, statuses, reports, the page frame
├── assets/          css/app.css, js/app.js and js/order-form.js, the Fredoka font, the logo
├── config/          shop.php (name, address, contacts, hours, rules and reminders, inclusions) and database.example.php
├── database/        schema.sql (the ERD's 10 tables), prices.sql, demo-data.php, update-2026-12-10-add-ons.sql
├── scripts/         setup-db, setup-owner, reset-owner-password and self-check
├── tests/           the self-check's test files
├── tools/           smoke.sh and signin.sh, logo/clean_logo.py, screenshots/
└── docs/            screenshots/: every screen, on a phone, and the owner's screens and the reports on a laptop
```

`app`, `config`, `database`, `scripts`, `tests`, `tools` and `docs` each hold an `.htaccess` that denies web access.

## Checking it

The self-check runs the app's checks in `tests/` against a throwaway database, `angel_laundry_test`, and never touches the main one. MySQL must be running.

```
C:\xampp\php\php.exe scripts\self-check.php          every test file
C:\xampp\php\php.exe scripts\self-check.php orders   only the files whose name contains "orders"
```

Each check prints PASS or FAIL, and the run ends with `ALL PASS` or the number that failed.

With the demo data loaded, `tools/smoke.sh` (in Git Bash) signs in as the owner and staff, and as a customer when `CUSTOMER_ACCOUNT` and `CUSTOMER_PIN` are set. It opens every page within two clicks of each homepage and fails on an HTTP error or PHP error text. It also checks that pages refuse the wrong person: someone signed out is sent to sign in, and staff get "no access" on the owner's pages:

```
CUSTOMER_ACCOUNT=WASH-2345 CUSTOMER_PIN=0123 bash tools/smoke.sh
```

## The SRS in short

The Software Requirements Specification, written for System Analysis and Design, describes a system for Angel's Laundry – Langkaan 1: one branch with one staff member, running on paper today.

- **Users:** customers, the staff member at the counter, and the owner.
- **Orders:** a full-service order (a drop-off) gets an order code for its basket slip (`DD-NN`: the day of the month, then a number) and an optional promised ready time. It moves from In Progress to Ready for Pickup to Claimed, or to Unclaimed. A self-service sale (washer and dryer use) is paid on the spot and has no code.
- **Payments:** cash, GCash (recorded by hand with its reference number) or a split of both, each with the OR number printed on the paper form. An order is paid at drop-off or at pickup.
- **Release:** staff checks the customer's proof and the basket code. An unpaid order is paid first.
- **Changes:** an unpaid order can be edited or cancelled. A paid one is corrected or voided with a reason, with a refund or an added payment. Nothing paid is deleted, and every change keeps who, when and why.
- **Outages:** an order or payment written on paper during a power or internet outage is entered later with its real time, and marked Entered late.
- **Customer accounts:** made with the customer's first order. The e-receipt shows the 8-character account number, and the PIN is the last four digits of the contact number, so customer pages show the number only as `0917 ••• ••••`. A customer with no order in 12 months, and none still open, is deleted. Every e-receipt says "Not an official receipt."
- **Reports:** the daily closing report and the weekly report (Monday to Sunday) show cash, GCash and net collected, orders received, what is still unpaid, corrections, voids and cancellations, and late entries.
- **Price list:** kept by the owner. A change applies only to orders recorded after it.
- **Data:** the ERD's 10 tables: `StaffAccounts`, `Customers`, `CustomerSessions`, `PriceList`, `Sales`, `FullServiceOrders`, `SaleRevisions`, `SaleItems`, `Payments` and `OrderStatusHistory`.

## How this was built

Our development approach was to build the application with an AI coding assistant, Claude Code, while keeping personal responsibility for its direction, decisions and delivery.

We wrote this system's SRS for System Analysis and Design, after looking at how Angel's Laundry – Langkaan 1 runs on paper. From our SRS and my decisions, Claude Code wrote the code, the automated tests and the documentation in this repository, like this README and DESIGN.md, and explained each part as we went.

The direction and decisions were mine: approving each design, choosing between options, and deciding what to fix and what to keep. I ran the app on XAMPP and checked each screen in the browser as it was built, and I reviewed the app against our SRS to make sure it matches.

## More documentation

- [PRODUCT.md](PRODUCT.md): who uses the app, and why.
- [DESIGN.md](DESIGN.md): the look ("Sampayan", the clothesline, from the shop's logo), with its colors, type and components.
- Section III's module, Order Entry → Record Full-Service Order, is commented step by step: `staff/order-new.php`, `assets/js/order-form.js`, `api/customer-lookup.php`, and `create_full_service_order()` in `app/orders.php`.
