> **Archived reference:** This note was retained from an earlier project iteration. Some paths or implementation descriptions may be outdated. Follow the root `README.md` and `database/README.md` for the current repository structure and setup instructions.

---

PVCFC DMS - All Pages Data Connected
====================================

Database cố định trong connect.php:
- dms_fertilizer
- host: localhost
- user: root
- password: rỗng

Cách dùng:
1. Copy toàn bộ file/folder trong dms_ui_data_connected vào folder đang chạy, ví dụ:
   C:\xampp\htdocs\dms_ui_professional\

2. Mở kiểm tra DB:
   http://localhost/dms_ui_professional/db_check.php

3. Mở dashboard:
   http://localhost/dms_ui_professional/dashboard.php

Các trang đã nối dữ liệu thật:
- dashboard.php: Customers, Orders, OrderDetails, Invoices, Payments, InventoryItems, VehicleAssignments, Notifications
- customers.php: Customers, CreditLimits, Orders, Invoices, Payments
- orders.php: Orders, Customers, Users, PaymentStatuses, OrderStatuses, OrderDetails, Products
- inventory.php: InventoryItems, Products, Warehouses, InventoryTransactions, InventoryTransactionTypes
- products.php: Products, Categories, InventoryItems, OrderDetails
- invoices.php: Invoices, Orders, Customers, InvoiceStatuses, Payments, PaymentMethods
- logistics.php: RoutePlans, Routes, Locations, Vehicles, VehicleAssignments, AssignmentDetails, ShipmentStatuses, Orders, Customers
- reports.php: Orders, OrderDetails, Products, Categories, InventoryItems, Warehouses

Các file xử lý transaction:
- process_order.php: tạo đơn, trừ tồn kho, tạo invoice, ghi audit
- process_order_status.php: cập nhật trạng thái đơn, ghi audit
- process_inventory.php: nhập/xuất kho, ghi InventoryTransactions, ghi audit
- process_payment.php: ghi Payments, cập nhật trạng thái thanh toán, ghi audit
- process_customer.php: thêm customer + credit limit

Nếu một trang không hiện dữ liệu:
- mở db_check.php trước để xem bảng có tồn tại và có rows không.
- nếu db_check OK mà trang lỗi, trang sẽ hiện block Query errors ở cuối trang.
