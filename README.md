# PVCFC DMS — Fertilizer Distribution Management System

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)
![Project](https://img.shields.io/badge/Status-Academic%20Prototype-orange)

A web-based **Distribution Management System (DMS)** prototype for a fertilizer business. The project brings together key distribution workflows, including customer and credit management, product catalog, sales orders, inventory, invoicing, payment tracking, delivery planning, and operational reporting.

> **Project scope:** This is an academic/portfolio prototype branded as PVCFC DMS. It is not a production deployment and should not be used with real customer, financial, or operational data without the security and workflow improvements listed in [Implementation Notes](docs/implementation-review.md).

## Contents

- [Business Scope](#business-scope)
- [Core Modules](#core-modules)
- [Technology Stack](#technology-stack)
- [Architecture](#architecture)
- [Database Overview](#database-overview)
- [Repository Structure](#repository-structure)
- [Local Setup](#local-setup)
- [Key Business Workflows](#key-business-workflows)
- [Implementation Notes](#implementation-notes)
- [Contributors](#contributors)

## Business Scope

The prototype models the main operational areas of a fertilizer distributor:

- Maintain customer profiles and credit limits.
- Manage fertilizer products, categories, and price lists.
- Record sales orders and order status changes.
- Monitor stock by product and warehouse.
- Track invoices, payments, and outstanding debt.
- Review delivery routes, vehicle assignments, and unassigned orders.
- Monitor sales performance and inventory alerts.

The relational data model also includes supporting structures for returns, promotions, user roles and permissions, notifications, mobile-device logs, and audit trails. Some of these are represented at database level and are not yet exposed as complete user-facing modules.

## Core Modules

| Module | Main entry point | Current scope |
|---|---|---|
| Dashboard | `dashboard.php` | Operational KPIs, recent orders, sales trends, top products, notifications, and stock alerts |
| Customers | `customers.php` | Customer search, customer creation, credit limits, debt calculation, and credit-risk indicators |
| Products | `products.php` | Product catalog, category information, and product search |
| Sales Orders | `orders.php` | Order list/search, order details, order creation, and order-status updates |
| Inventory | `inventory.php` | Stock visibility, warehouse filtering, stock-status indicators, and transaction history |
| Invoices | `invoices.php` | Invoice list/details, payment history, and debt summary |
| Logistics | `logistics.php` | Delivery assignments, route details, unassigned orders, and delivery-performance summary |
| Reports | `reports.php` | Monthly sales, top products by revenue, revenue by category, and inventory alerts |
| Database Check | `db_check.php` | MySQL connection, required-table, and row-count checks |

### Transaction endpoints

The repository also contains dedicated PHP endpoints:

- `process_order.php` — creates an order, order detail, inventory movement, invoice, and audit record within a database transaction.
- `process_order_status.php` — updates an order status and records an audit entry.
- `process_customer.php` — creates a customer and attempts to create/update its credit-limit record.
- `process_inventory.php` — performs a stock-in or stock-out adjustment with transaction and audit records.
- `process_payment.php` — records a payment, checks the outstanding invoice balance, updates payment statuses when fully paid, and records an audit entry.

The inventory and payment endpoints exist in the codebase but are **not currently connected to forms on their respective PHP pages**. See [Implementation Notes](docs/implementation-review.md).

## Technology Stack

| Layer | Technologies |
|---|---|
| Backend | PHP 8+ (procedural PHP) |
| Database | MySQL, SQL, PDO |
| Frontend | HTML, CSS, JavaScript, Bootstrap 5.3 |
| UI assets | Font Awesome 6.5, Google Fonts (Inter), custom CSS/JavaScript |
| Local development | XAMPP (Apache + MySQL) |

The PHP application uses PDO prepared statements for database access. The SQL setup script defines relational tables, primary and foreign keys, indexes, stored procedures, views, and triggers.

## Architecture

```mermaid
flowchart TD
    U[Business User] --> P[PHP Web Pages]
    P --> I[Shared Includes and UI Assets]
    P --> E[PHP Transaction Endpoints]
    E --> C[connect.php]
    P --> C
    C --> D[(MySQL Database)]
    D --> V[Views]
    D --> S[Stored Procedures]
    D --> T[Triggers]
```

- `connect.php` provides the PDO connection and shared database helper functions.
- Page files render the dashboard and business modules.
- `process_*.php` files handle selected write operations.
- MySQL stores operational data and defines supporting database objects.

## Database Overview

The primary SQL script defines **42 relational tables**, grouped by business domain:

| Domain | Tables |
|---|---|
| System administration | `Users`, `Roles`, `UserRoles`, `Permissions`, `RolePermissions`, `AuditTrails`, `NotificationStatuses`, `Notifications`, `MobileDevices`, `MobileAccessLogs` |
| Customer and finance | `Customers`, `CreditLimits`, `InvoiceStatuses`, `Invoices`, `PaymentMethods`, `Payments` |
| Sales and orders | `OrderStatuses`, `PaymentStatuses`, `Orders`, `OrderDetails`, `Promotions`, `OrderPromotions` |
| Products and inventory | `Categories`, `Products`, `PriceLists`, `ProductPrices`, `Locations`, `Warehouses`, `InventoryItems`, `InventoryTransactionTypes`, `InventoryTransactions`, `OrderFulfillments` |
| Returns | `ReturnRequests`, `ReturnDetails` |
| Logistics and routing | `RouteTypes`, `Routes`, `RoutePlans`, `Vehicles`, `ShipmentStatuses`, `VehicleAssignments`, `AssignmentDetails`, `RouteStops` |

### Key relationships

- One customer can have multiple sales orders.
- One order can contain multiple order-detail records.
- Products are grouped into categories and can have multiple price-list entries.
- Inventory is tracked by product and warehouse.
- Orders are linked to invoices; invoices can have multiple payment records.
- Vehicle assignments connect route plans and vehicles to one or more orders through `AssignmentDetails`.
- Route stops record the planned and actual arrival times for a delivery assignment.

### Database objects in the primary SQL script

The primary setup script (`database/scripts/01_full_setup.sql`) includes:

- 42 table definitions.
- 6 stored procedures.
- 4 views.
- 5 triggers.
- Foreign-key constraints and supporting indexes.

The PHP prototype currently implements several transaction flows directly through PDO. The PHP source does not call the stored procedures with SQL `CALL` statements; the procedures are part of the database implementation and can be integrated into the application in a later iteration.

The repository contains **42 CSV seed files with approximately 1,291 sample data rows**. These are demonstration records, not verified production data.

See [Database Design](docs/database-design.md) for the domain breakdown and relationship summary.

## Repository Structure

```text
fertilizer-management-system/
├── README.md
├── .gitignore
├── connect.php
├── index.php
├── dashboard.php
├── customers.php
├── products.php
├── orders.php
├── order.php
├── inventory.php
├── invoices.php
├── logistics.php
├── reports.php
├── db_check.php
├── process_*.php
├── assets/
│   ├── css/
│   ├── js/
│   └── img/
├── includes/
├── database/
│   ├── README.md
│   ├── scripts/
│   │   ├── 01_full_setup.sql
│   │   └── archive/
│   └── seeds/
│       └── csv/
└── docs/
    ├── architecture.md
    ├── business-workflows.md
    ├── database-design.md
    ├── implementation-review.md
    └── legacy-notes/
```

The PHP entry points remain in the repository root to preserve the existing relative paths used by the application.

## Local Setup

### Prerequisites

- PHP 8.0 or later.
- MySQL 8.0 recommended.
- PHP extensions: `pdo_mysql` and `mbstring`.
- XAMPP or another local Apache/PHP/MySQL environment.
- MySQL Workbench or phpMyAdmin for database setup.

### 1. Clone the repository

```bash
git clone https://github.com/caroline955/fertilizer-management-system.git
cd fertilizer-management-system
```

For XAMPP, place the project folder under:

```text
C:\xampp\htdocs\fertilizer-management-system
```

### 2. Prepare the CSV seed files

The primary SQL script uses MySQL server-side `LOAD DATA INFILE` statements with this Windows path:

```text
C:/xampp/mysql/Uploads/dms_csv/
```

Copy the contents of `database/seeds/csv/` into that directory while preserving the six domain subfolders.

Check the MySQL import directory on your machine:

```sql
SHOW VARIABLES LIKE 'secure_file_priv';
```

If the returned directory is different, update the `LOAD DATA INFILE` paths in `database/scripts/01_full_setup.sql` to match the permitted directory. MySQL must be allowed to read the CSV files from the server-side path.

### 3. Create and seed the database

Open `database/scripts/01_full_setup.sql` in MySQL Workbench and execute it.

**Important:** this script starts with `DROP DATABASE IF EXISTS dms_fertilizer` and recreates the database. It will delete an existing database with that name. Back up any existing data before running it.

The script creates the schema, loads the CSV data, and defines the foreign keys, indexes, views, stored procedures, and triggers.

### 4. Configure the PHP database connection

Open `connect.php` and check the database constants:

```php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'dms_fertilizer');
```

Update these values to match your local MySQL configuration. The current prototype uses hard-coded connection constants; do not commit real credentials or use a blank-password root account in a shared or production environment.

### 5. Run the application

Start Apache and MySQL in XAMPP, then open:

- Database check: `http://localhost/fertilizer-management-system/db_check.php`
- Dashboard: `http://localhost/fertilizer-management-system/dashboard.php`

The root `index.php` redirects to `dashboard.php`.

If the database check reports missing tables or zero rows, verify that the SQL setup completed and that the CSV import paths were correct.

## Key Business Workflows

### Sales order creation

The current order form collects a customer, sales representative, order/payment statuses, one product, and quantity. `process_order.php` then:

1. Reads the product price.
2. Checks the customer's credit limit when the relevant schema fields are available.
3. Checks available inventory when an inventory record is found.
4. Inserts the order and order detail.
5. Reduces stock and records an inventory transaction when stock is allocated.
6. Creates an invoice.
7. Writes an audit-trail entry.
8. Commits the transaction, or rolls it back if an exception occurs.

The current PHP form creates one product line per order, although the relational schema supports multiple order details.

### Inventory adjustment

`process_inventory.php` locks the inventory record, calculates the new quantity, prevents a negative balance, updates the stock quantity, and records the transaction and audit trail within a database transaction. The endpoint is not yet connected to a stock-adjustment form in `inventory.php`.

### Payment recording

`process_payment.php` locks the invoice, calculates the remaining balance, rejects an overpayment, inserts the payment, updates the invoice/order payment status when fully paid, and records an audit entry. The endpoint is not yet connected to a payment form in `invoices.php`.

More detailed process notes are available in [Business Workflows](docs/business-workflows.md).

## Implementation Notes

This repository is a working prototype, not a production-ready enterprise system. Known gaps include:

- No implemented login/session flow or enforced role-based access control, although user/role/permission tables exist in the schema.
- No CSRF protection was found in the current PHP forms and write endpoints.
- Database credentials and development error display are configured directly in `connect.php`.
- Inventory adjustment and payment endpoints are not connected to their page forms.
- The logistics “Create New Plan” and reports “Export Report” controls are currently presentation-only.
- Product management currently focuses on catalog display and search; create/update workflows are not exposed.
- The order form currently submits one product per order.
- The PHP order endpoint does not currently reject an order when no inventory row is found for the selected product.
- `CreditLimits.CustomerID` is not declared unique in the primary schema, while `process_customer.php` uses `ON DUPLICATE KEY UPDATE`; the intended one-credit-limit-per-customer rule should be enforced explicitly.
- No automated test suite is included.

See [Implementation Review](docs/implementation-review.md) for the detailed review and suggested next steps.

## Contributors

- [caroline955](https://github.com/caroline955)
- [leehoanglan](https://github.com/leehoanglan)
