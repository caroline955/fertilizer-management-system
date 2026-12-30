> **Archived reference:** This note was retained from an earlier project iteration. Some paths or implementation descriptions may be outdated. Follow the root `README.md` and `database/README.md` for the current repository structure and setup instructions.

---

PVCFC DMS - Priority Query Prototype Build
==========================================

Copy this folder into C:\xampp\htdocs\dms_ui_professional, or copy all files over your current folder.
Open: http://localhost/dms_ui_professional/dashboard.php

This build connects the prioritized database queries into the PHP prototype:

1) dashboard.php
- QUERY 5.3: Dashboard KPIs
- QUERY 1.1 / QUERY 5.4: revenue by fertilizer product and top products
- QUERY 5.1: monthly sales trend
- VIEW 1.6: recent order summary

2) orders.php + process_order.php + process_order_status.php
- VIEW 1.6: order summary list
- PROCEDURE 1.3 prototype: create order in transaction, check credit, check inventory, insert Orders/OrderDetails, reduce stock, create Invoice, write AuditTrails
- PROCEDURE 1.4 prototype: update order status and write AuditTrails

3) inventory.php + process_inventory.php
- QUERY 2.1: low stock warning
- QUERY 2.5.1: filter Low Stock / Out of Stock / Alert
- QUERY 2.2: stock in/out by reason
- Stock In / Stock Out transaction with rollback protection

4) customers.php + process_customer.php
- Customer list from Customers
- QUERY 4.1: revenue/customer debt analysis
- VIEW 4.4: credit limit and credit-risk status

5) invoices.php + process_payment.php
- TRANSACTION 1.8 prototype: process payment, lock invoice, insert Payments, update statuses, write AuditTrails

6) logistics.php
- QUERY 3.1: delivery trips and total distance
- QUERY 3.2: route details and assigned orders
- VIEW 3.5: delivery performance summary

7) reports.php
- QUERY 5.1: monthly sales
- QUERY 5.4: top product revenue
- QUERY 5.5: revenue by category
- Inventory alert support

Database name preference is set in connect.php:
$databaseCandidates = ['dms_fertilizer', 'PVCFC_DMS', 'DMS', 'pvcfc_dms'];
