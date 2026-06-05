-- ============================================================================
-- FINAL PROJECT: DATABASE INITIALIZATION & DATA SEEDING SCRIPT
-- Database: dms_fertilizer
-- ============================================================================

-- XÓA DATABASE CŨ (NẾU CÓ) ĐỂ LÀM SẠCH HỆ THỐNG TRƯỚC KHI CHẠY
DROP DATABASE IF EXISTS dms_fertilizer;

-- TẠO MỚI DATABASE TỪ ĐẦU VỚI UT8MB4 ĐỂ TRÁNH LỖI PHÔNG TIẾNG VIỆT
CREATE DATABASE dms_fertilizer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dms_fertilizer;

-- TẮT KIỂM TRA KHÓA NGOẠI ĐỂ DỰNG KHUNG BẢNG TRỐNG AN TOÀN
SET FOREIGN_KEY_CHECKS = 0;


-- ============================================================================
-- GIAI ĐOẠN 1: DỰNG KHUNG BẢNG TRỐNG (CREATE TABLE)
-- ============================================================================

-- --- PHÂN HỆ 1: TÀI KHOẢN, PHÂN QUYỀN (RBAC) & LOGS ---
CREATE TABLE `Users` (
  `UserID` INT AUTO_INCREMENT PRIMARY KEY,
  `Username` VARCHAR(100) UNIQUE NOT NULL,
  `PasswordHash` VARCHAR(255) NOT NULL,
  `FullName` NVARCHAR(255) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Roles` (
  `RoleID` INT AUTO_INCREMENT PRIMARY KEY,
  `RoleName` VARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `UserRoles` (
  `UserID` INT NOT NULL,
  `RoleID` INT NOT NULL,
  `AssignedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`UserID`, `RoleID`)
);

CREATE TABLE `Permissions` (
  `PermissionID` INT AUTO_INCREMENT PRIMARY KEY,
  `PermissionName` VARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `RolePermissions` (
  `RoleID` INT NOT NULL,
  `PermissionID` INT NOT NULL,
  PRIMARY KEY (`RoleID`, `PermissionID`)
);

CREATE TABLE `AuditTrails` (
  `AuditID` INT AUTO_INCREMENT PRIMARY KEY,
  `UserID` INT NULL,
  `TableName` VARCHAR(100) NOT NULL,
  `Action` VARCHAR(50) NOT NULL,
  `OldData` TEXT NULL,
  `NewData` TEXT NULL,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `NotificationStatuses` (
  `NotifStatusID` INT AUTO_INCREMENT PRIMARY KEY,
  `StatusName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Notifications` (
  `NotificationID` INT AUTO_INCREMENT PRIMARY KEY,
  `UserID` INT NOT NULL,
  `NotifStatusID` INT NOT NULL,
  `Message` TEXT NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `MobileDevices` (
  `DeviceID` INT AUTO_INCREMENT PRIMARY KEY,
  `UserID` INT NOT NULL,
  `DeviceName` VARCHAR(255) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `MobileAccessLogs` (
  `LogID` INT AUTO_INCREMENT PRIMARY KEY,
  `DeviceID` INT NOT NULL,
  `UserID` INT NOT NULL,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --- PHÂN HỆ 2: KHÁCH HÀNG & HẠN MỨC CÔNG NỢ ---
CREATE TABLE `Customers` (
  `CustomerID` INT AUTO_INCREMENT PRIMARY KEY,
  `CustomerName` NVARCHAR(255) NOT NULL,
  `Phone` VARCHAR(20) UNIQUE NULL,
  `Address` NVARCHAR(500) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `CreditLimits` (
  `CreditLimitID` INT AUTO_INCREMENT PRIMARY KEY,
  `CustomerID` INT NOT NULL,
  `LimitAmount` DECIMAL(18,2) NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --- PHÂN HỆ 3: SẢN PHẨM PHÂN BÓN & BẢNG GIÁ ---
CREATE TABLE `Categories` (
  `CategoryID` INT AUTO_INCREMENT PRIMARY KEY,
  `CategoryName` NVARCHAR(255) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Products` (
  `ProductID` INT AUTO_INCREMENT PRIMARY KEY,
  `ProductName` VARCHAR(255) NOT NULL,
  `SKU` VARCHAR(100) NULL,
  `CategoryID` INT NULL,
  `Unit` VARCHAR(50) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `PriceLists` (
  `PriceListID` INT AUTO_INCREMENT PRIMARY KEY,
  `ListName` NVARCHAR(255) NOT NULL,
  `ValidFrom` DATE NULL,
  `ValidTo` DATE NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `ProductPrices` (
  `ProductID` INT NOT NULL,
  `PriceListID` INT NOT NULL,
  `UnitPrice` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ProductID`, `PriceListID`)
);

-- --- PHÂN HỆ 4: ĐƠN HÀNG, THANH TOÁN & KHUYẾN MÃI ---
CREATE TABLE `OrderStatuses` (
  `OrderStatusID` INT AUTO_INCREMENT PRIMARY KEY,
  `StatusName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `PaymentStatuses` (
  `PaymentStatusID` INT AUTO_INCREMENT PRIMARY KEY,
  `StatusName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Orders` (
  `OrderID` INT AUTO_INCREMENT PRIMARY KEY,
  `CustomerID` INT NOT NULL,
  `SaleRepID` INT NULL,
  `PaymentStatusID` INT NULL,
  `OrderStatusID` INT NULL,
  `OrderDate` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `OrderDetails` (
  `OrderDetailID` INT AUTO_INCREMENT PRIMARY KEY,
  `OrderID` INT NOT NULL,
  `ProductID` INT NOT NULL,
  `Quantity` INT NOT NULL DEFAULT 0,
  `UnitPrice` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Promotions` (
  `PromotionID` INT AUTO_INCREMENT PRIMARY KEY,
  `PromotionName` NVARCHAR(255) NOT NULL,
  `DiscountPercentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `StartDate` DATE NULL,
  `EndDate` DATE NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `OrderPromotions` (
  `OrderID` INT NOT NULL,
  `PromotionID` INT NOT NULL,
  PRIMARY KEY (`OrderID`, `PromotionID`)
);

CREATE TABLE `InvoiceStatuses` (
  `InvoiceStatusID` INT AUTO_INCREMENT PRIMARY KEY,
  `StatusName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Invoices` (
  `InvoiceID` INT AUTO_INCREMENT PRIMARY KEY,
  `OrderID` INT UNIQUE NOT NULL,
  `InvoiceStatusID` INT NULL,
  `TotalAmount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `IssuedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `PaymentMethods` (
  `PaymentMethodID` INT AUTO_INCREMENT PRIMARY KEY,
  `MethodName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Payments` (
  `PaymentID` INT AUTO_INCREMENT PRIMARY KEY,
  `InvoiceID` INT NOT NULL,
  `PaymentMethodID` INT NULL,
  `AmountPaid` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `ReturnRequests` (
  `ReturnID` INT AUTO_INCREMENT PRIMARY KEY,
  `OrderID` INT NOT NULL,
  `Reason` TEXT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `ReturnDetails` (
  `ReturnDetailID` INT AUTO_INCREMENT PRIMARY KEY,
  `ReturnID` INT NOT NULL,
  `ProductID` INT NOT NULL,
  `Quantity` INT NOT NULL DEFAULT 0,
  `Condition` NVARCHAR(50) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- --- PHÂN HỆ 5: QUẢN LÝ KHO BÃI & BIẾN ĐỘNG TỒN KHO ---
CREATE TABLE `Locations` (
  `LocationID` INT AUTO_INCREMENT PRIMARY KEY,
  `LocationName` NVARCHAR(255) NOT NULL,
  `Address` NVARCHAR(500) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Warehouses` (
  `WarehouseID` INT AUTO_INCREMENT PRIMARY KEY,
  `LocationID` INT NULL,
  `WarehouseName` NVARCHAR(255) NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `InventoryItems` (
  `ItemID` INT AUTO_INCREMENT PRIMARY KEY,
  `ProductID` INT NOT NULL,
  `WarehouseID` INT NOT NULL,
  `Quantity` INT NOT NULL DEFAULT 0,
  `MinStockLevel` INT NOT NULL DEFAULT 10,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `InventoryTransactionTypes` (
  `TransactionTypeID` INT AUTO_INCREMENT PRIMARY KEY,
  `TypeName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `InventoryTransactions` (
  `TransactionID` INT AUTO_INCREMENT PRIMARY KEY,
  `ItemID` INT NOT NULL,
  `TransactionTypeID` INT NULL,
  `QuantityChange` INT NOT NULL,
  `Reason` NVARCHAR(255) NULL,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `OrderFulfillments` (
  `FulfillmentID` INT AUTO_INCREMENT PRIMARY KEY,
  `OrderDetailID` INT NOT NULL,
  `WarehouseID` INT NOT NULL,
  `QuantityAllocated` INT NOT NULL DEFAULT 0,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- --- PHÂN HỆ 6: ĐIỀU PHỐI LOGISTICS VẬN CHUYỂN ---
CREATE TABLE `RouteTypes` (
  `RouteTypeID` INT AUTO_INCREMENT PRIMARY KEY,
  `TypeName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Routes` (
  `RouteID` INT AUTO_INCREMENT PRIMARY KEY,
  `RouteTypeID` INT NULL,
  `StartLocationID` INT NULL,
  `EndLocationID` INT NULL,
  `TotalDistance` DECIMAL(10,2) NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `RoutePlans` (
  `PlanID` INT AUTO_INCREMENT PRIMARY KEY,
  `RouteID` INT NULL,
  `PlanDate` DATE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `Vehicles` (
  `VehicleID` INT AUTO_INCREMENT PRIMARY KEY,
  `LicensePlate` VARCHAR(50) UNIQUE NOT NULL,
  `Capacity` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `ShipmentStatuses` (
  `ShipmentStatusID` INT AUTO_INCREMENT PRIMARY KEY,
  `StatusName` NVARCHAR(100) UNIQUE NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `VehicleAssignments` (
  `AssignmentID` INT AUTO_INCREMENT PRIMARY KEY,
  `PlanID` INT NULL,
  `VehicleID` INT NULL,
  `DriverID` INT NULL,
  `ShipmentStatusID` INT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `AssignmentDetails` (
  `DetailID` INT AUTO_INCREMENT PRIMARY KEY,
  `AssignmentID` INT NOT NULL,
  `OrderID` INT NOT NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE `RouteStops` (
  `StopID` INT AUTO_INCREMENT PRIMARY KEY,
  `AssignmentID` INT NOT NULL,
  `DetailID` INT NULL,
  `StopOrder` INT NOT NULL,
  `EstimatedArrival` TIMESTAMP NULL,
  `ActualArrival` TIMESTAMP NULL,
  `IsDeleted` BOOLEAN DEFAULT FALSE,
  `CreatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `UpdatedAt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

SHOW VARIABLES LIKE 'secure_file_priv';

-- ============================================================================
-- GIAI ĐOẠN 2: SEED DATA - NẠP DỮ LIỆU TỪ FILE CSV
-- BẢN DÙNG LOAD DATA INFILE, KHÔN LOCAL
-- ============================================================================

USE dms_fertilizer;

SET FOREIGN_KEY_CHECKS = 0
-- ============================================================================
-- NHÓM 1: CÁC BẢNG NỀN TẢNG / DANH MỤC CỐ ĐỊNH
-- ============================================================================

USE dms_fertilizer;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/Locations.csv'
INTO TABLE Locations
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(LocationID, LocationName, Address, IsDeleted, CreatedAt, UpdatedAt);
-- TEST--
SELECT COUNT(*) FROM Locations;
SELECT * FROM Locations LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/Customers.csv'
INTO TABLE Customers
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\r\n'
IGNORE 1 LINES
(CustomerID, CustomerName, Phone, Address, IsDeleted, CreatedAt, UpdatedAt); 

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/InvoiceStatuses.csv'
INTO TABLE invoicestatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(InvoiceStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/PaymentMethods.csv'
INTO TABLE paymentmethods
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentMethodID, MethodName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/OrderStatuses.csv'
INTO TABLE orderstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/PaymentStatuses.csv'
INTO TABLE paymentstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/Promotions.csv'
INTO TABLE promotions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PromotionID, PromotionName, DiscountPercentage, StartDate, EndDate, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/Categories.csv'
INTO TABLE categories
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(CategoryID, CategoryName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/PriceLists.csv'
INTO TABLE pricelists
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PriceListID, ListName, ValidFrom, ValidTo, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/InventoryTransactionTypes.csv'
INTO TABLE inventorytransactiontypes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TransactionTypeID, TypeName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/RouteTypes.csv'
INTO TABLE routetypes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RouteTypeID, TypeName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/ShipmentStatuses.csv'
INTO TABLE shipmentstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ShipmentStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/Vehicles.csv'
INTO TABLE vehicles
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(VehicleID, LicensePlate, Capacity, IsDeleted, CreatedAt, UpdatedAt);


-- ============================================================================
-- NHÓM 2: CÁC BẢNG TRUNG GIAN / LIÊN KẾT DANH MỤC NỀN
-- ============================================================================

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/Warehouses.csv'
INTO TABLE warehouses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(WarehouseID, LocationID, WarehouseName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/Products.csv'
INTO TABLE products
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/ProductPrices.csv'
INTO TABLE productprices
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ProductID, PriceListID, UnitPrice, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/CreditLimits.csv'
INTO TABLE creditlimits
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/Routes.csv'
INTO TABLE routes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RouteID, RouteTypeID, StartLocationID, EndLocationID, TotalDistance, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/RoutePlans.csv'
INTO TABLE routeplans
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PlanID, RouteID, PlanDate, IsDeleted, CreatedAt, UpdatedAt);


-- ============================================================================
-- NHÓM 3: CÁC BẢNG GIAO DỊCH NGHIỆP VỤ PHÁT SINH
-- ============================================================================

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/InventoryItems.csv'
INTO TABLE inventoryitems
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ItemID, ProductID, WarehouseID, Quantity, MinStockLevel, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/4_Product_Price_Inventory/InventoryTransactions.csv'
INTO TABLE inventorytransactions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TransactionID, ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/Orders.csv'
INTO TABLE orders
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderID, CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/OrderDetails.csv'
INTO TABLE orderdetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderDetailID, OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/03_Sales_Orders/OrderPromotions.csv'
INTO TABLE orderpromotions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderID, PromotionID);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/04_Product_Price_Inventory/OrderFulfillments.csv'
INTO TABLE orderfulfillments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(FulfillmentID, OrderDetailID, WarehouseID, QuantityAllocated, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/Invoices.csv'
INTO TABLE invoices
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(InvoiceID, OrderID, InvoiceStatusID, TotalAmount, IssuedAt, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/02_Customer_Finance/Payments.csv'
INTO TABLE payments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentID, InvoiceID, PaymentMethodID, AmountPaid, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/05_Returns/ReturnRequests.csv'
INTO TABLE returnrequests
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ReturnID, OrderID, Reason, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/05_Returns/ReturnDetails.csv'
INTO TABLE returndetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ReturnDetailID, ReturnID, ProductID, Quantity, `Condition`, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/VehicleAssignments.csv'
INTO TABLE vehicleassignments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(AssignmentID, PlanID, VehicleID, DriverID, ShipmentStatusID, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/AssignmentDetails.csv'
INTO TABLE assignmentdetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(DetailID, AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads/dms_csv/06_Logistics_Routing/RouteStops.csv'
INTO TABLE routestops
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(StopID, AssignmentID, DetailID, StopOrder, EstimatedArrival, ActualArrival, IsDeleted, CreatedAt, UpdatedAt);

SET FOREIGN_KEY_CHECKS = 1;
-- test ---
SELECT DATABASE();
SHOW TABLES;
SELECT COUNT(*) FROM Customers;
SELECT COUNT(*) FROM Products;
SELECT COUNT(*) FROM Warehouses;
SELECT COUNT(*) FROM InventoryItems;
SELECT COUNT(*) FROM Orders;
-- ============================================================================
-- THIẾT LẬP CÁC CHỈ MỤC (INDEXES) VÀ RÀNG BUỘC PHỨC HỢP DUY NHẤT (UNIQUE)
-- ============================================================================

-- 1. Các chỉ mục tối ưu hóa hiệu năng tìm kiếm hệ thống (Non-unique Indexes)
CREATE INDEX `AuditTrails_index_0` ON `AuditTrails` (`TableName`, `CreatedAt`);
CREATE INDEX `Orders_index_1` ON `Orders` (`CustomerID`, `OrderDate`);

-- 2. Các chỉ mục duy nhất ràng buộc logic nghiệp vụ (Unique Constraints)
CREATE UNIQUE INDEX `OrderDetails_index_2` ON `OrderDetails` (`OrderID`, `ProductID`);
CREATE UNIQUE INDEX `InventoryItems_index_3` ON `InventoryItems` (`ProductID`, `WarehouseID`);
CREATE UNIQUE INDEX `OrderFulfillments_index_4` ON `OrderFulfillments` (`OrderDetailID`, `WarehouseID`);
CREATE UNIQUE INDEX `Routes_index_5` ON `Routes` (`RouteTypeID`, `StartLocationID`, `EndLocationID`);
CREATE UNIQUE INDEX `AssignmentDetails_index_6` ON `AssignmentDetails` (`AssignmentID`, `OrderID`);
CREATE UNIQUE INDEX `RouteStops_index_7` ON `RouteStops` (`AssignmentID`, `StopOrder`);


-- ============================================================================
-- GIAI ĐOẠN 3: THẮT CHẶT TOÀN BỘ RÀNG BUỘC KHÓA NGOẠI (ALTER TABLE)
-- KHÔI PHỤC LẠI KIỂM TRA KHÓA NGOẠI ĐỂ ĐẢM BẢO TÍNH TOÀN VẸN LOGIC HỆ THỐNG
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- --- 1. Khóa ngoại cho hệ thống Core RBAC & Phân quyền ---
ALTER TABLE `UserRoles` 
  ADD CONSTRAINT `fk_userroles_users` FOREIGN KEY (`UserID`) REFERENCES `Users` (`UserID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_userroles_roles` FOREIGN KEY (`RoleID`) REFERENCES `Roles` (`RoleID`) ON DELETE CASCADE;

ALTER TABLE `RolePermissions` 
  ADD CONSTRAINT `fk_rolepermissions_roles` FOREIGN KEY (`RoleID`) REFERENCES `Roles` (`RoleID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rolepermissions_permissions` FOREIGN KEY (`PermissionID`) REFERENCES `Permissions` (`PermissionID`) ON DELETE CASCADE;

ALTER TABLE `AuditTrails` 
  ADD CONSTRAINT `fk_audittrails_users` FOREIGN KEY (`UserID`) REFERENCES `Users` (`UserID`) ON DELETE SET NULL;

ALTER TABLE `Notifications` 
  ADD CONSTRAINT `fk_notifications_users` FOREIGN KEY (`UserID`) REFERENCES `Users` (`UserID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notifications_status` FOREIGN KEY (`NotifStatusID`) REFERENCES `NotificationStatuses` (`NotifStatusID`);

ALTER TABLE `MobileDevices` 
  ADD CONSTRAINT `fk_mobiledevices_users` FOREIGN KEY (`UserID`) REFERENCES `Users` (`UserID`) ON DELETE CASCADE;

ALTER TABLE `MobileAccessLogs` 
  ADD CONSTRAINT `fk_mobilelogs_devices` FOREIGN KEY (`DeviceID`) REFERENCES `MobileDevices` (`DeviceID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mobilelogs_users` FOREIGN KEY (`UserID`) REFERENCES `Users` (`UserID`) ON DELETE CASCADE;

-- --- 2. Khóa ngoại cho hệ thống Nghiệp vụ cốt lõi ---
ALTER TABLE `CreditLimits` 
  ADD CONSTRAINT `fk_creditlimits_customers` FOREIGN KEY (`CustomerID`) REFERENCES `Customers` (`CustomerID`) ON DELETE CASCADE;

ALTER TABLE `Products` 
  ADD CONSTRAINT `fk_products_categories` FOREIGN KEY (`CategoryID`) REFERENCES `Categories` (`CategoryID`) ON DELETE SET NULL;

ALTER TABLE `warehouses` 
  ADD CONSTRAINT `fk_warehouses_locations` FOREIGN KEY (`LocationID`) REFERENCES `locations` (`LocationID`) ON DELETE SET NULL;

ALTER TABLE `productprices` 
  ADD CONSTRAINT `fk_productprices_products` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_productprices_pricelists` FOREIGN KEY (`PriceListID`) REFERENCES `PriceLists` (`PriceListID`) ON DELETE CASCADE;

ALTER TABLE `routeplans` 
  ADD CONSTRAINT `fk_routeplans_routes` FOREIGN KEY (`RouteID`) REFERENCES `routes` (`RouteID`) ON DELETE SET NULL;

ALTER TABLE `orders` 
  ADD CONSTRAINT `fk_orders_customers` FOREIGN KEY (`CustomerID`) REFERENCES `Customers` (`CustomerID`),
  ADD CONSTRAINT `fk_orders_users` FOREIGN KEY (`SaleRepID`) REFERENCES `Users` (`UserID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_paymentstatuses` FOREIGN KEY (`PaymentStatusID`) REFERENCES `PaymentStatuses` (`PaymentStatusID`),
  ADD CONSTRAINT `fk_orders_orderstatuses` FOREIGN KEY (`OrderStatusID`) REFERENCES `OrderStatuses` (`OrderStatusID`);

ALTER TABLE `orderdetails` 
  ADD CONSTRAINT `fk_orderdetails_orders` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orderdetails_products` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`);

ALTER TABLE `orderpromotions`
  ADD CONSTRAINT `fk_orderpromotions_orders` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orderpromotions_promotions` FOREIGN KEY (`PromotionID`) REFERENCES `Promotions` (`PromotionID`) ON DELETE CASCADE;

ALTER TABLE `invoices` 
  ADD CONSTRAINT `fk_invoices_orders` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_invoices_status` FOREIGN KEY (`InvoiceStatusID`) REFERENCES `InvoiceStatuses` (`InvoiceStatusID`);

ALTER TABLE `payments` 
  ADD CONSTRAINT `fk_payments_invoices` FOREIGN KEY (`InvoiceID`) REFERENCES `invoices` (`InvoiceID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_methods` FOREIGN KEY (`PaymentMethodID`) REFERENCES `PaymentMethods` (`PaymentMethodID`);

ALTER TABLE `inventoryitems` 
  ADD CONSTRAINT `fk_inventoryitems_products` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`),
  ADD CONSTRAINT `fk_inventoryitems_warehouses` FOREIGN KEY (`WarehouseID`) REFERENCES `warehouses` (`WarehouseID`) ON DELETE CASCADE;

ALTER TABLE `inventorytransactions` 
  ADD CONSTRAINT `fk_inventorytransactions_items` FOREIGN KEY (`ItemID`) REFERENCES `inventoryitems` (`ItemID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inventorytransactions_types` FOREIGN KEY (`TransactionTypeID`) REFERENCES `InventoryTransactionTypes` (`TransactionTypeID`);

ALTER TABLE `orderfulfillments` 
  ADD CONSTRAINT `fk_orderfulfillments_details` FOREIGN KEY (`OrderDetailID`) REFERENCES `orderdetails` (`OrderDetailID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orderfulfillments_warehouses` FOREIGN KEY (`WarehouseID`) REFERENCES `warehouses` (`WarehouseID`);

ALTER TABLE `returnrequests` 
  ADD CONSTRAINT `fk_returnrequests_orders` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`) ON DELETE CASCADE;

ALTER TABLE `returndetails` 
  ADD CONSTRAINT `fk_returndetails_requests` FOREIGN KEY (`ReturnID`) REFERENCES `returnrequests` (`ReturnID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_returndetails_products` FOREIGN KEY (`ProductID`) REFERENCES `products` (`ProductID`);

ALTER TABLE `routes`
  ADD CONSTRAINT `fk_routes_types` FOREIGN KEY (`RouteTypeID`) REFERENCES `RouteTypes` (`RouteTypeID`),
  ADD CONSTRAINT `fk_routes_start` FOREIGN KEY (`StartLocationID`) REFERENCES `Locations` (`LocationID`),
  ADD CONSTRAINT `fk_routes_end` FOREIGN KEY (`EndLocationID`) REFERENCES `Locations` (`LocationID`);

ALTER TABLE `vehicleassignments` 
  ADD CONSTRAINT `fk_vehicleassignments_plans` FOREIGN KEY (`PlanID`) REFERENCES `routeplans` (`PlanID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_vehicleassignments_vehicles` FOREIGN KEY (`VehicleID`) REFERENCES `Vehicles` (`VehicleID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_vehicleassignments_drivers` FOREIGN KEY (`DriverID`) REFERENCES `Users` (`UserID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_vehicleassignments_status` FOREIGN KEY (`ShipmentStatusID`) REFERENCES `ShipmentStatuses` (`ShipmentStatusID`);

ALTER TABLE `assignmentdetails` 
  ADD CONSTRAINT `fk_assignmentdetails_assignments` FOREIGN KEY (`AssignmentID`) REFERENCES `vehicleassignments` (`AssignmentID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_assignmentdetails_orders` FOREIGN KEY (`OrderID`) REFERENCES `orders` (`OrderID`) ON DELETE CASCADE;

ALTER TABLE `routestops` 
  ADD CONSTRAINT `fk_routestops_assignments` FOREIGN KEY (`AssignmentID`) REFERENCES `vehicleassignments` (`AssignmentID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_routestops_details` FOREIGN KEY (`DetailID`) REFERENCES `assignmentdetails` (`DetailID`) ON DELETE SET NULL;

-- BẬT LẠI KIỂM TRA KHÓA NGOẠI KHI HỆ THỐNG ĐÃ HOÀN THÀNH KẾT NỐI KHUNG LOGIC
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
						-- ORDER MANAGEMENT --
-- ===========================================================================

-- ============================================================================
						-- INVENTORY TRACKING --
-- ============================================================================

-- ============================================================================
						-- ROUTE PLANNING AND OPTIMIZATION --
-- ============================================================================

-- ============================================================================
						-- CUSTOMER MANAGEMENT --
-- ============================================================================
-- QUERY 4.1: Doanh Thu Theo Khach Hang + Cong No
-- ============================================================
SELECT
    c.CustomerID,
    c.CustomerName,
    cl.LimitAmount AS CreditLimit,
    COALESCE(inv.TotalInvoiced, 0) AS TotalInvoiced,
    COALESCE(pay.TotalPaid, 0) AS TotalPaid,
    COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) AS CurrentDebt,
    CASE
        WHEN COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) > COALESCE(cl.LimitAmount, 0) 
            THEN 'Over Credit Limit'
        WHEN COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) >= COALESCE(cl.LimitAmount, 0) * 0.8 
            THEN 'High Risk'
        ELSE 'Normal'
    END AS CreditStatus
FROM Customers c
LEFT JOIN CreditLimits cl 
    ON c.CustomerID = cl.CustomerID
LEFT JOIN (
    SELECT 
        o.CustomerID,
        SUM(i.TotalAmount) AS TotalInvoiced
    FROM Orders o
    JOIN Invoices i ON o.OrderID = i.OrderID
    WHERE o.IsDeleted = 0 
      AND i.IsDeleted = 0
    GROUP BY o.CustomerID
) inv ON c.CustomerID = inv.CustomerID
LEFT JOIN (
    SELECT 
        o.CustomerID,
        SUM(p.AmountPaid) AS TotalPaid
    FROM Orders o
    JOIN Invoices i ON o.OrderID = i.OrderID
    JOIN Payments p ON i.InvoiceID = p.InvoiceID
    WHERE o.IsDeleted = 0
    GROUP BY o.CustomerID
) pay ON c.CustomerID = pay.CustomerID
WHERE c.IsDeleted = 0
ORDER BY CurrentDebt DESC;
-- QUERY 4.2: Tim Khach Hang Chua Phat Sinh Don Hang
-- ============================================================

SELECT
    c.CustomerID,
    c.CustomerName,
    c.Phone,
    c.Address,
    COUNT(o.OrderID) AS TotalOrders,
    MAX(o.OrderDate) AS LastOrderDate,
    CASE
        WHEN MAX(o.OrderDate) IS NULL THEN 'Never Ordered'
        WHEN MAX(o.OrderDate) < DATE_SUB(CURDATE(), INTERVAL 90 DAY) THEN 'Inactive Over 90 Days'
        ELSE 'Active'
    END AS CustomerStatus
FROM Customers c
LEFT JOIN Orders o ON c.CustomerID = o.CustomerID AND o.IsDeleted = 0
WHERE c.IsDeleted = 0
GROUP BY c.CustomerID, c.CustomerName, c.Phone, c.Address
HAVING COUNT(o.OrderID) = 0
   OR MAX(o.OrderDate) < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
ORDER BY LastOrderDate ASC;


-- ============================================================
-- #22 - CUSTOMER MANAGEMENT
-- QUERY 4.3: Xep Hang Khach Hang Theo Doanh Thu
-- ============================================================

WITH CustomerRevenue AS (
    SELECT
        c.CustomerID,
        c.CustomerName,
        COUNT(DISTINCT o.OrderID) AS TotalOrders,
        COALESCE(SUM(od.Quantity * od.UnitPrice), 0) AS TotalRevenue
    FROM Customers c
    LEFT JOIN Orders o ON c.CustomerID = o.CustomerID AND o.IsDeleted = 0
    LEFT JOIN OrderDetails od ON o.OrderID = od.OrderID AND od.IsDeleted = 0
    WHERE c.IsDeleted = 0
    GROUP BY c.CustomerID, c.CustomerName
),
RankedCustomers AS (
    SELECT
        CustomerID,
        CustomerName,
        TotalOrders,
        TotalRevenue,
        DENSE_RANK() OVER (ORDER BY TotalRevenue DESC) AS RevenueRank
    FROM CustomerRevenue
)
SELECT
    CustomerID,
    CustomerName,
    TotalOrders,
    TotalRevenue,
    RevenueRank,
    CASE
        WHEN RevenueRank <= 5 THEN 'VIP'
        WHEN RevenueRank <= 15 THEN 'Premium'
        ELSE 'Standard'
    END AS CustomerSegment
FROM RankedCustomers
ORDER BY RevenueRank;

-- ============================================================
-- #23 - CUSTOMER MANAGEMENT
-- VIEW 4.4: Phan Tich Tin Dung Khach Hang
-- ============================================================

DROP VIEW IF EXISTS vw_CustomerCreditAnalysis;

CREATE VIEW vw_CustomerCreditAnalysis AS
SELECT
    c.CustomerID,
    c.CustomerName,
    cl.LimitAmount AS CreditLimit,
    COALESCE(inv.TotalInvoiced, 0) AS TotalInvoiced,
    COALESCE(pay.TotalPaid, 0) AS TotalPaid,
    COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) AS CurrentDebt,
    COALESCE(cl.LimitAmount, 0) - 
        (COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0)) AS RemainingCredit,
    CASE
        WHEN COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) > COALESCE(cl.LimitAmount, 0) 
            THEN 'Exceeded'
        WHEN COALESCE(inv.TotalInvoiced, 0) - COALESCE(pay.TotalPaid, 0) >= COALESCE(cl.LimitAmount, 0) * 0.8 
            THEN 'Warning'
        ELSE 'Safe'
    END AS RiskLevel
FROM Customers c
LEFT JOIN CreditLimits cl 
    ON c.CustomerID = cl.CustomerID
LEFT JOIN (
    SELECT 
        o.CustomerID,
        SUM(i.TotalAmount) AS TotalInvoiced
    FROM Orders o
    JOIN Invoices i ON o.OrderID = i.OrderID
    WHERE o.IsDeleted = 0 
      AND i.IsDeleted = 0
    GROUP BY o.CustomerID
) inv ON c.CustomerID = inv.CustomerID
LEFT JOIN (
    SELECT 
        o.CustomerID,
        SUM(p.AmountPaid) AS TotalPaid
    FROM Orders o
    JOIN Invoices i ON o.OrderID = i.OrderID
    JOIN Payments p ON i.InvoiceID = p.InvoiceID
    WHERE o.IsDeleted = 0
    GROUP BY o.CustomerID
) pay ON c.CustomerID = pay.CustomerID
WHERE c.IsDeleted = 0;

-- Test:
-- SELECT * FROM vw_CustomerCreditAnalysis;

-- ============================================================================
						-- REPORTING AND ANALYTICS--
-- ============================================================================
-- QUERY 5.1: Phan Tich Doanh So Ban Hang Theo Thang

SELECT
    YEAR(o.OrderDate) AS SaleYear,
    MONTH(o.OrderDate) AS SaleMonth,
    COUNT(DISTINCT o.OrderID) AS TotalOrders,
    COUNT(DISTINCT o.CustomerID) AS TotalCustomers,
    SUM(od.Quantity) AS TotalQuantitySold,
    SUM(od.Quantity * od.UnitPrice) AS TotalRevenue,
    AVG(od.Quantity * od.UnitPrice) AS AverageLineValue
FROM Orders o
JOIN OrderDetails od ON o.OrderID = od.OrderID
WHERE o.IsDeleted = 0
AND od.IsDeleted = 0
GROUP BY YEAR(o.OrderDate), MONTH(o.OrderDate)
ORDER BY SaleYear, SaleMonth;

-- ============================================================
-- #25 - REPORTING AND ANALYTICS
-- QUERY 5.2: Phan Tich Xu Huong Doanh So
-- ============================================================

WITH DailySales AS (
    SELECT
        DATE(o.OrderDate) AS SaleDate,
        SUM(od.Quantity * od.UnitPrice) AS DailyRevenue
    FROM Orders o
    JOIN OrderDetails od ON o.OrderID = od.OrderID
    WHERE o.IsDeleted = 0
    AND od.IsDeleted = 0
    GROUP BY DATE(o.OrderDate)
)
SELECT
    SaleDate,
    DailyRevenue,
    AVG(DailyRevenue) OVER (
        ORDER BY SaleDate
        ROWS BETWEEN 6 PRECEDING AND CURRENT ROW
    ) AS MovingAverage7Days,
    AVG(DailyRevenue) OVER (
        ORDER BY SaleDate
        ROWS BETWEEN 29 PRECEDING AND CURRENT ROW
    ) AS MovingAverage30Days
FROM DailySales
ORDER BY SaleDate;

-- ============================================================
-- #26 - REPORTING AND ANALYTICS
-- QUERY 5.3: Dashboard KPIs
-- ============================================================

SELECT
    (SELECT COUNT(*) FROM Orders WHERE IsDeleted = 0) AS TotalOrders,
    (SELECT COUNT(*) FROM Customers WHERE IsDeleted = 0) AS TotalCustomers,
    (SELECT COUNT(*) FROM Products WHERE IsDeleted = 0) AS TotalProducts,
    (SELECT COALESCE(SUM(od.Quantity * od.UnitPrice), 0)
     FROM Orders o
     JOIN OrderDetails od ON o.OrderID = od.OrderID
     WHERE o.IsDeleted = 0 AND od.IsDeleted = 0) AS TotalRevenue,
    (SELECT COUNT(*)
     FROM InventoryItems
     WHERE IsDeleted = 0 AND Quantity <= MinStockLevel) AS LowStockItems,
    (
        SELECT COALESCE(SUM(x.TotalInvoiced), 0) - COALESCE(SUM(x.TotalPaid), 0)
        FROM (
            SELECT 
                i.InvoiceID,
                i.TotalAmount AS TotalInvoiced,
                COALESCE(SUM(p.AmountPaid), 0) AS TotalPaid
            FROM Invoices i
            LEFT JOIN Payments p ON i.InvoiceID = p.InvoiceID
            WHERE i.IsDeleted = 0
            GROUP BY i.InvoiceID, i.TotalAmount
        ) x
    ) AS TotalDebt,
    (SELECT COUNT(*)
     FROM VehicleAssignments
     WHERE IsDeleted = 0) AS TotalDeliveryAssignments;

-- ============================================================
-- #27 - REPORTING AND ANALYTICS
-- QUERY 5.4: Top 10 San Pham Co Doanh Thu Cao Nhat
-- ============================================================

SELECT
    p.ProductID,
    p.ProductName,
    c.CategoryName,
    SUM(od.Quantity) AS TotalQuantitySold,
    SUM(od.Quantity * od.UnitPrice) AS TotalRevenue
FROM Products p
LEFT JOIN Categories c ON p.CategoryID = c.CategoryID
JOIN OrderDetails od ON p.ProductID = od.ProductID
JOIN Orders o ON od.OrderID = o.OrderID
WHERE p.IsDeleted = 0
AND od.IsDeleted = 0
AND o.IsDeleted = 0
GROUP BY p.ProductID, p.ProductName, c.CategoryName
ORDER BY TotalRevenue DESC
LIMIT 10;

-- ============================================================
-- #28 - REPORTING AND ANALYTICS
-- QUERY 5.5: Bao Cao Doanh Thu Theo The Loai San Pham
-- ============================================================

SELECT
    c.CategoryID,
    c.CategoryName,
    COUNT(DISTINCT p.ProductID) AS TotalProducts,
    SUM(od.Quantity) AS TotalQuantitySold,
    SUM(od.Quantity * od.UnitPrice) AS TotalRevenue
FROM Categories c
JOIN Products p ON c.CategoryID = p.CategoryID
JOIN OrderDetails od ON p.ProductID = od.ProductID
JOIN Orders o ON od.OrderID = o.OrderID
WHERE c.IsDeleted = 0
AND p.IsDeleted = 0
AND od.IsDeleted = 0
AND o.IsDeleted = 0
GROUP BY c.CategoryID, c.CategoryName
ORDER BY TotalRevenue DESC;


-- ============================================================
-- #29 - USER ACCESS CONTROL
-- QUERY 6.1: Danh Sach User & Quyen Han Duoc Gan
-- ============================================================

SELECT
    u.UserID,
    u.Username,
    u.FullName,
    GROUP_CONCAT(DISTINCT r.RoleName ORDER BY r.RoleName SEPARATOR ', ') AS Roles,
    GROUP_CONCAT(DISTINCT p.PermissionName ORDER BY p.PermissionName SEPARATOR ', ') AS Permissions
FROM Users u
LEFT JOIN UserRoles ur ON u.UserID = ur.UserID
LEFT JOIN Roles r ON ur.RoleID = r.RoleID
LEFT JOIN RolePermissions rp ON r.RoleID = rp.RoleID
LEFT JOIN Permissions p ON rp.PermissionID = p.PermissionID
WHERE u.IsDeleted = 0
GROUP BY u.UserID, u.Username, u.FullName
ORDER BY u.UserID;


-- ============================================================
-- #30 - USER ACCESS CONTROL
-- QUERY 6.2: Kiem Toan Lich Su Thay Doi Quyen User
-- ============================================================

SELECT
    a.AuditID,
    a.UserID,
    u.FullName AS ChangedBy,
    a.TableName,
    a.Action,
    a.OldData,
    a.NewData,
    a.CreatedAt
FROM AuditTrails a
LEFT JOIN Users u ON a.UserID = u.UserID
WHERE a.TableName IN ('UserRoles', 'RolePermissions', 'Roles', 'Permissions')
ORDER BY a.CreatedAt DESC;


-- ============================================================
-- #31 - MULTI-LOCATION SUPPORT
-- QUERY 7.1: Ton Kho Tong Hop Theo Dia Diem
-- ============================================================

SELECT
    l.LocationID,
    l.LocationName,
    w.WarehouseID,
    w.WarehouseName,
    p.ProductID,
    p.ProductName,
    SUM(ii.Quantity) AS TotalQuantity,
    SUM(ii.MinStockLevel) AS TotalMinStockLevel,
    CASE
        WHEN SUM(ii.Quantity) = 0 THEN 'Out of Stock'
        WHEN SUM(ii.Quantity) <= SUM(ii.MinStockLevel) THEN 'Low Stock'
        ELSE 'Enough Stock'
    END AS StockStatus
FROM Locations l
JOIN Warehouses w ON l.LocationID = w.LocationID
JOIN InventoryItems ii ON w.WarehouseID = ii.WarehouseID
JOIN Products p ON ii.ProductID = p.ProductID
WHERE l.IsDeleted = 0
AND w.IsDeleted = 0
AND ii.IsDeleted = 0
AND p.IsDeleted = 0
GROUP BY
    l.LocationID,
    l.LocationName,
    w.WarehouseID,
    w.WarehouseName,
    p.ProductID,
    p.ProductName
ORDER BY l.LocationName, w.WarehouseName, p.ProductName;


-- ============================================================
-- #32 - MULTI-LOCATION SUPPORT
-- QUERY 7.2: So Sanh Muc Gia & Ton Kho Giua Cac Kho
-- ============================================================

WITH CurrentPrices AS (
    SELECT
        pp.ProductID,
        pp.UnitPrice,
        pl.PriceListID,
        pl.ListName,
        ROW_NUMBER() OVER (
            PARTITION BY pp.ProductID
            ORDER BY pl.ValidFrom DESC, pl.PriceListID DESC
        ) AS rn
    FROM ProductPrices pp
    JOIN PriceLists pl ON pp.PriceListID = pl.PriceListID
    WHERE pp.IsDeleted = 0
    AND pl.IsDeleted = 0
),
InventoryCompare AS (
    SELECT
        p.ProductID,
        p.ProductName,
        w.WarehouseID,
        w.WarehouseName,
        l.LocationName,
        ii.Quantity,
        ii.MinStockLevel,
        cp.UnitPrice,
        AVG(ii.Quantity) OVER (PARTITION BY p.ProductID) AS AvgQuantityByProduct,
        ROW_NUMBER() OVER (
            PARTITION BY p.ProductID
            ORDER BY ii.Quantity DESC
        ) AS StockRank
    FROM Products p
    JOIN InventoryItems ii ON p.ProductID = ii.ProductID
    JOIN Warehouses w ON ii.WarehouseID = w.WarehouseID
    LEFT JOIN Locations l ON w.LocationID = l.LocationID
    LEFT JOIN CurrentPrices cp ON p.ProductID = cp.ProductID AND cp.rn = 1
    WHERE p.IsDeleted = 0
    AND ii.IsDeleted = 0
    AND w.IsDeleted = 0
)
SELECT
    ProductID,
    ProductName,
    WarehouseName,
    LocationName,
    Quantity,
    MinStockLevel,
    UnitPrice,
    AvgQuantityByProduct,
    StockRank,
    CASE
        WHEN Quantity > AvgQuantityByProduct THEN 'Higher Than Average'
        WHEN Quantity < AvgQuantityByProduct THEN 'Lower Than Average'
        ELSE 'Equal Average'
    END AS StockComparison
FROM InventoryCompare
ORDER BY ProductName, StockRank;


-- ============================================================
-- #33 - MOBILE ACCESS
-- QUERY 8.1: Theo Doi Lich Su Truy Cap Mobile
-- ============================================================

SELECT
    mal.LogID,
    u.UserID,
    u.Username,
    u.FullName,
    md.DeviceID,
    md.DeviceName,
    mal.CreatedAt AS AccessTime
FROM MobileAccessLogs mal
JOIN Users u ON mal.UserID = u.UserID
JOIN MobileDevices md ON mal.DeviceID = md.DeviceID
WHERE u.IsDeleted = 0
AND md.IsDeleted = 0
ORDER BY mal.CreatedAt DESC;


-- ============================================================
-- #34 - MOBILE ACCESS
-- TRIGGER 8.2: Ghi Nhan Dang Nhap Mobile Tu Dong
-- Demo: khi them MobileDevices moi thi tu ghi MobileAccessLogs
-- ============================================================

DROP TRIGGER IF EXISTS trg_LogMobileDeviceAccess;

DELIMITER $$

CREATE TRIGGER trg_LogMobileDeviceAccess
AFTER INSERT ON MobileDevices
FOR EACH ROW
BEGIN
    INSERT INTO MobileAccessLogs (
        DeviceID,
        UserID,
        CreatedAt
    )
    VALUES (
        NEW.DeviceID,
        NEW.UserID,
        NOW()
    );
END$$

DELIMITER ;

-- Test an toàn: tạo demo user nếu chưa có
INSERT IGNORE INTO Users (Username, PasswordHash, FullName, IsDeleted, CreatedAt, UpdatedAt)
VALUES ('demo_user', 'demo_password', 'Demo User', 0, NOW(), NOW());

-- Lấy đúng UserID thật của demo_user
SET @DemoUserID = (
    SELECT UserID
    FROM Users
    WHERE Username = 'demo_user'
    LIMIT 1
);

-- Thêm mobile device bằng UserID thật, không hard-code UserID = 1
INSERT INTO MobileDevices (UserID, DeviceName, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@DemoUserID, 'Demo Mobile Device', 0, NOW(), NOW());

-- Kiểm tra trigger đã tự ghi log chưa
SELECT *
FROM MobileAccessLogs
ORDER BY CreatedAt DESC;
