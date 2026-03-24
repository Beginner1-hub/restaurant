# RestaurantOS v2

A complete PHP/MySQL restaurant management system with MVC architecture,
RBAC, CSRF protection, discount system, and AJAX kitchen board.

---

## Quick Setup (XAMPP)

### 1. Place files
Copy the `restaurantos_v2` folder into your XAMPP `htdocs`:
```
C:/xampp/htdocs/restaurantos_v2/
```

### 2. Import the database
- Start XAMPP → Start Apache + MySQL
- Open **phpMyAdmin** → http://localhost/phpmyadmin
- Click **Databases** → create `restaurantos_v2`
- Select it → **Import** → choose `database/schema.sql` → **Go**

### 3. Configure credentials
Edit `config/app.php`:
```php
define('DB_USER', 'root');
define('DB_PASS', '');          // your MySQL password
define('DB_NAME', 'restaurantos_v2');
```

### 4. Open in browser
```
http://localhost/restaurantos_v2/index.php
```

### 5. Default logins
| Username | Password  | Role    |
|----------|-----------|---------|
| admin    | password  | Admin   |
| waiter   | password  | Waiter  |
| kitchen  | password  | Kitchen |
| cashier  | password  | Cashier |

**Change all passwords immediately via Admin → Staff Accounts.**

---

## Project Structure

```
restaurantos_v2/
├── index.php                   ← Login page (entry point)
├── config/
│   └── app.php                 ← DB credentials, constants
├── app/
│   ├── bootstrap.php           ← Included by every page
│   ├── Database.php            ← PDO singleton
│   ├── controllers/
│   │   ├── AuthController.php  ← Login logic + lockout
│   │   └── OrderController.php ← Create/update orders
│   ├── models/
│   │   ├── UserModel.php
│   │   ├── TableModel.php
│   │   ├── MenuModel.php
│   │   ├── OrderModel.php
│   │   └── BookingModel.php
│   ├── services/
│   │   ├── BillingService.php  ← Totals, discounts, payments
│   │   ├── ReportService.php   ← Analytics + CSV export
│   │   └── AuditLogger.php     ← Audit trail
│   └── middleware/
│       ├── AuthMiddleware.php  ← RBAC session guard
│       └── CsrfMiddleware.php  ← CSRF token protection
├── views/
│   ├── layouts/
│   │   ├── header.php
│   │   └── footer.php
│   └── pages/
│       ├── dashboard.php
│       ├── orders.php
│       ├── waiter.php
│       ├── kitchen.php         ← AJAX polling (no page reload)
│       ├── billing.php         ← Discount codes + payments
│       ├── tables.php
│       ├── bookings.php
│       ├── menu.php
│       ├── analytics.php       ← Charts + CSV export
│       └── admin.php           ← Users + audit log
├── actions/
│   ├── logout.php
│   └── poll_orders.php         ← AJAX ready-order count
├── database/
│   └── schema.sql
└── public/
    └── assets/
        ├── css/style.css
        └── js/app.js
```

---

## Role Permissions

| Page        | Admin | Waiter | Kitchen | Cashier |
|-------------|:-----:|:------:|:-------:|:-------:|
| Dashboard   | ✓     | ✓      |         | ✓       |
| Waiter      | ✓     | ✓      |         |         |
| Tables      | ✓     | ✓      |         |         |
| Bookings    | ✓     | ✓      |         |         |
| Orders      | ✓     | ✓      |         | ✓       |
| Kitchen     | ✓     |        | ✓       |         |
| Billing     | ✓     | ✓      |         | ✓       |
| Menu        | ✓     |        |         |         |
| Analytics   | ✓     |        |         |         |
| Admin       | ✓     |        |         |         |

---

## Discount Codes (pre-loaded)
| Code      | Type    | Value | Min Spend |
|-----------|---------|-------|-----------|
| STAFF10   | 10%     | off   | none      |
| LOYALTY5  | 5%      | off   | £20       |
| HAPPY2    | £2      | off   | £10       |

Add more via phpMyAdmin → `discounts` table.
