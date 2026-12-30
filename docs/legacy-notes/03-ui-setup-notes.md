> **Archived reference:** This note was retained from an earlier project iteration. Some paths or implementation descriptions may be outdated. Follow the root `README.md` and `database/README.md` for the current repository structure and setup instructions.

---

PVCFC DMS Professional UI - Data Connected Version
==================================================

1) Copy folder
- Copy the whole folder dms_ui_professional into C:\xampp\htdocs\
- You may rename it to DMS if you want.

2) Start XAMPP
- Start Apache
- Start MySQL

3) Import database first
- Import your DMS SQL/data into MySQL Workbench or phpMyAdmin.
- The connector automatically checks these database names:
  + dms_fertilizer
  + PVCFC_DMS
- If your database has another name, open connect.php and edit:
  $databaseCandidates = ['dms_fertilizer', 'PVCFC_DMS'];

4) Open database check page
- If folder name is DMS:
  http://localhost/DMS/db_check.php
- If folder name is dms_ui_professional:
  http://localhost/dms_ui_professional/db_check.php

5) Open dashboard
- http://localhost/DMS/dashboard.php
  or
- http://localhost/dms_ui_professional/dashboard.php

Data-connected pages
--------------------
- dashboard.php: KPI, recent orders, chart, notifications from DB
- orders.php: order list, search, detail modal, create order transaction
- process_order.php: insert Orders + OrderDetails + optional Invoice in one transaction
- customers.php: customers, credit limit, current debt from invoices/payments
- inventory.php: warehouse filter, stock status, transaction history
- process_inventory.php: stock in/out transaction with rollback protection
- logistics.php: route plans, vehicle assignments, unassigned orders
- invoices.php: invoice list, payment history, debt summary
- products.php: product catalog from DB
- reports.php: report KPI from DB

Important
---------
If db_check.php says connected but Total Rows = 0, the UI is already connected but your tables have no data yet. Import the INSERT/data SQL file first.

UPDATE - DATA CONNECTION FIX:
- connect.php now auto-detects the database with the most real DMS rows, not only the schema.
- customers.php now loads Customers, CreditLimits, Orders, Invoices and Payments directly from MySQL.
- process_customer.php was added for inserting new customers and credit limits.
- If the wrong database is selected, open db_check.php and force one database by URL, for example: dashboard.php?db=PVCFC_DMS or dashboard.php?db=dms_fertilizer.
