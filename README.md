# CampusEats — PHP/MySQL Edition

A complete rewrite of the CampusEat canteen pre-order system using **pure PHP, MySQL, HTML, CSS & vanilla JavaScript** — no frameworks.

---

## 📁 Project Structure

```
CampusEat-PHP/
├── index.php                  # Public landing page (menu viewer)
├── login.php                  # Login (email or admission number)
├── register.php               # Student registration
├── logout.php                 # Session logout
├── database.sql               # Full MySQL schema + seed data
│
├── includes/
│   ├── config.php             # DB credentials & constants
│   ├── helpers.php            # Auth, flash, wallet, cart utilities
│   ├── admin_sidebar.php      # Admin nav partial
│   └── staff_sidebar.php      # Staff nav partial
│
├── assets/
│   └── css/main.css           # Global CSS (light + dark themes)
│
├── uploads/items/             # Uploaded food item images
│
├── admin/
│   ├── dashboard.php          # KPIs, revenue chart, donut chart, rankings
│   ├── categories.php         # CRUD categories
│   ├── items.php              # CRUD items with image upload
│   ├── prepare_menu.php       # Add/remove items from today's menu
│   ├── staff.php              # CRUD staff accounts
│   ├── students.php           # View/block/delete students
│   ├── recharge_wallet.php    # Credit student wallets
│   ├── transactions.php       # Transaction history per student
│   ├── revenue.php            # Revenue report with date filter
│   ├── orders.php             # All orders with search/filter
│   └── order_detail.php       # AJAX: order detail fragment
│
├── staff/
│   ├── dashboard.php          # Staff KPIs + recent orders
│   ├── prepare_menu.php       # Add items to menu / stock out
│   ├── orders.php             # Active order management (accept/reject/prepare/ready/deliver)
│   ├── order_history.php      # Orders handled by this staff member
│   └── receipt.php            # Printable order receipt
│
└── student/
    ├── dashboard.php          # Browse today's menu, add to cart (AJAX)
    ├── add_to_cart.php        # AJAX: cart operations
    ├── cart.php               # View cart, place order
    ├── order_status.php       # Live order status stepper (auto-refreshes)
    ├── orders.php             # Full order history
    └── wallet.php             # Wallet balance + transaction history
```

---

## ⚙️ Setup

### 1. Requirements
- **PHP 8.1+** with PDO and PDO_MySQL
- **MySQL 8.0+** (or MariaDB 10.6+)
- Web server: **Apache** (XAMPP/WAMP) or **Nginx**

### 2. Database
1. Open phpMyAdmin or MySQL CLI
2. Run the `database.sql` file:
   ```bash
   mysql -u root -p < database.sql
   ```
   This creates the `campuseat` database with all tables and a default admin account.

### 3. Configure
Edit `includes/config.php` to match your environment:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');         // your MySQL password
define('DB_NAME', 'campuseat');
define('BASE_URL', 'http://localhost/CampusEat-PHP');
```

### 4. Place Project
Copy the `CampusEat-PHP/` folder to your web server's document root:
- **XAMPP**: `C:/xampp/htdocs/CampusEat-PHP/`
- **WAMP**: `C:/wamp64/www/CampusEat-PHP/`

### 5. Permissions
Ensure `uploads/items/` is writable by the web server:
```bash
chmod 755 uploads/items/   # Linux/Mac
```
On Windows (XAMPP/WAMP), this is usually automatic.

### 6. Access
Open `http://localhost/CampusEat-PHP/` in your browser.

---

## 🔐 Default Credentials

| Role    | Email / Admission No      | Password   |
|---------|---------------------------|------------|
| Admin   | admin@campuseat.com       | admin123   |
| Staff   | *(create via admin panel)*| *(set)*    |
| Student | *(register via /register.php)* | *(set)* |

---

## ✨ Features

### Student
- Browse today's canteen menu (filtered by category)
- Add to cart with live quantity controls (AJAX, no page reload)
- Cart management — view, remove items
- Wallet balance check before placing order
- Pre-order placement with automatic wallet deduction
- Live order status tracker with progress stepper (auto-refreshes every 30s)
- Full order history
- Wallet & transaction history

### Staff
- Dashboard with today's stats
- Prepare daily menu (add items, mark stock out / restock)
- Active order management: Accept → Preparing → Ready → Delivered
- Reject orders with reason (automatic refund)
- Printable receipt for each order
- Personal order history

### Admin
- Dashboard with KPI cards, 7-day revenue bar chart, order status donut chart
- Top-ordered items, top revenue items, popular combo analysis
- Date range filtering (today / week / month / custom)
- Full CRUD: Categories, Items (with image upload), Staff accounts
- Student management: view wallet balance, block/unblock, delete
- Wallet recharge for students
- Transaction history per student with date filter
- Revenue report (item-wise breakdown)
- Full order history with search and filters

---

## 🎨 Design

- **Light theme**: Student & landing pages — warm off-white tones, accent orange/red
- **Dark theme**: Admin & staff panels — deep dark surfaces, amber accents
- **Fonts**: Syne (headings), Plus Jakarta Sans (body), DM Sans (dark panels)
- Grain texture overlay, glassmorphism header, micro-animations
- Fully responsive with mobile sidebar toggle
