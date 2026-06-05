-- ============================================================================
-- FINAL PROJECT: DATABASE INITIALIZATION & DATA SEEDING SCRIPT
-- Database: dms_fertilizer
-- ===========================================================================
REPAIR TABLE mysql.proc;
CHECK TABLE mysql.proc;

DROP DATABASE IF EXISTS dms_fertilizer;
CREATE DATABASE dms_fertilizer CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dms_fertilizer;

SELECT COUNT(*) 
FROM information_schema.TABLES 
WHERE TABLE_SCHEMA = 'dms_fertilizer';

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

SET FOREIGN_KEY_CHECKS = 0;


-- ============================================================================
-- NHÓM 1: CÁC BẢNG NỀN TẢNG / DANH MỤC CỐ ĐỊNH
-- ============================================================================

USE dms_fertilizer;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/Locations.csv'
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

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/Users.csv'
INTO TABLE users
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(UserID, Username, PasswordHash, FullName, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM Users;
SELECT * FROM Users LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/Roles.csv'
INTO TABLE roles
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RoleID, RoleName, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM Roles;
SELECT * FROM Roles LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/UserRoles.csv'
INTO TABLE userroles
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(UserID, RoleID, AssignedAt);

SELECT COUNT(*) FROM UserRoles;
SELECT * FROM UserRoles LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/Permissions.csv'
INTO TABLE permissions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PermissionID, PermissionName, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM Permissions;
SELECT * FROM Permissions LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/RolePermissions.csv'
INTO TABLE rolepermissions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RoleID, PermissionID);

SELECT COUNT(*) FROM RolePermissions;
SELECT * FROM RolePermissions LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/NotificationStatuses.csv'
INTO TABLE notificationstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(NotifStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM NotificationStatuses;
SELECT * FROM NotificationStatuses LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/Notifications.csv'
INTO TABLE notifications
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(NotificationID, UserID, NotifStatusID, Message, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM Notifications;
SELECT * FROM Notifications LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/MobileDevices.csv'
INTO TABLE mobiledevices
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(DeviceID, UserID, DeviceName, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM MobileDevices;
SELECT * FROM MobileDevices LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/MobileAccessLogs.csv'
INTO TABLE mobileaccesslogs
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(LogID, DeviceID, UserID, CreatedAt);

SELECT COUNT(*) FROM MobileAccessLogs;
SELECT * FROM MobileAccessLogs LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/01_System_Admin/AuditTrails.csv'
INTO TABLE audittrails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(AuditID, UserID, TableName, Action, OldData, NewData, CreatedAt);

SELECT COUNT(*) FROM AuditTrails;
SELECT * FROM AuditTrails LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/Customers.csv'
INTO TABLE Customers
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(CustomerID, CustomerName, Phone, Address, IsDeleted, CreatedAt, UpdatedAt);

SELECT COUNT(*) FROM Customers;
SELECT * FROM Customers LIMIT 5;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/InvoiceStatuses.csv'
INTO TABLE invoicestatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(InvoiceStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/PaymentMethods.csv'
INTO TABLE paymentmethods
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentMethodID, MethodName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/OrderStatuses.csv'
INTO TABLE orderstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/PaymentStatuses.csv'
INTO TABLE paymentstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/Promotions.csv'
INTO TABLE promotions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PromotionID, PromotionName, DiscountPercentage, StartDate, EndDate, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/Categories.csv'
INTO TABLE categories
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(CategoryID, CategoryName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/PriceLists.csv'
INTO TABLE pricelists
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PriceListID, ListName, ValidFrom, ValidTo, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/InventoryTransactionTypes.csv'
INTO TABLE inventorytransactiontypes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TransactionTypeID, TypeName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/RouteTypes.csv'
INTO TABLE routetypes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RouteTypeID, TypeName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/ShipmentStatuses.csv'
INTO TABLE shipmentstatuses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ShipmentStatusID, StatusName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/Vehicles.csv'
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

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/Warehouses.csv'
INTO TABLE warehouses
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(WarehouseID, LocationID, WarehouseName, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/Products.csv'
INTO TABLE products
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/ProductPrices.csv'
INTO TABLE productprices
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ProductID, PriceListID, UnitPrice, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/CreditLimits.csv'
INTO TABLE creditlimits
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES;

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/Routes.csv'
INTO TABLE routes
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(RouteID, RouteTypeID, StartLocationID, EndLocationID, TotalDistance, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/RoutePlans.csv'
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

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/InventoryItems.csv'
INTO TABLE inventoryitems
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ItemID, ProductID, WarehouseID, Quantity, MinStockLevel, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/InventoryTransactions.csv'
INTO TABLE inventorytransactions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(TransactionID, ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/Orders.csv'
INTO TABLE orders
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderID, CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/OrderDetails.csv'
INTO TABLE orderdetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderDetailID, OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/03_Sales_Orders/OrderPromotions.csv'
INTO TABLE orderpromotions
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(OrderID, PromotionID);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/04_Product_Price_Inventory/OrderFulfillments.csv'
INTO TABLE orderfulfillments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(FulfillmentID, OrderDetailID, WarehouseID, QuantityAllocated, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/Invoices.csv'
INTO TABLE invoices
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(InvoiceID, OrderID, InvoiceStatusID, TotalAmount, IssuedAt, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/02_Customer_Finance/Payments.csv'
INTO TABLE payments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(PaymentID, InvoiceID, PaymentMethodID, AmountPaid, CreatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/05_Returns/ReturnRequests.csv'
INTO TABLE returnrequests
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ReturnID, OrderID, Reason, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/05_Returns/ReturnDetails.csv'
INTO TABLE returndetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(ReturnDetailID, ReturnID, ProductID, Quantity, `Condition`, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/VehicleAssignments.csv'
INTO TABLE vehicleassignments
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(AssignmentID, PlanID, VehicleID, DriverID, ShipmentStatusID, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/AssignmentDetails.csv'
INTO TABLE assignmentdetails
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
IGNORE 1 LINES
(DetailID, AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt);

LOAD DATA INFILE 'C:/xampp/mysql/Uploads_backup/dms_csv/06_Logistics_Routing/RouteStops.csv'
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

-- ===============================================================================
-- ORDER MANAGEMENT - QUERY 1.1: Báo cáo tổng doanh thu bán phân bón theo sản phẩm 
-- ===============================================================================
SELECT 
    p.ProductID AS `Mã Sản Phẩm`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    p.Unit AS `Đơn Vị Tính`,
    IFNULL(SUM(CASE WHEN o.OrderID IS NOT NULL THEN od.Quantity ELSE 0 END), 0) AS `Tổng Số Lượng Đã Bán`,
    FORMAT(IFNULL(SUM(CASE WHEN o.OrderID IS NOT NULL THEN od.Quantity * od.UnitPrice ELSE 0 END), 0), 0) AS `Tổng Doanh Thu (VND)`
FROM Products p
LEFT JOIN OrderDetails od 
    ON p.ProductID = od.ProductID 
    AND od.IsDeleted = FALSE
LEFT JOIN Orders o 
    ON od.OrderID = o.OrderID 
    AND o.IsDeleted = FALSE
GROUP BY p.ProductID, p.ProductName, p.Unit
ORDER BY IFNULL(SUM(CASE WHEN o.OrderID IS NOT NULL THEN od.Quantity * od.UnitPrice ELSE 0 END), 0) DESC;
-- ============================================================================
-- ORDER MANAGEMENT - QUERY 1.2: Danh sách đơn hàng hoàn trả và lý do chi tiết 
-- ============================================================================
USE dms_fertilizer;
SELECT 
    rr.ReturnID AS `Mã Đơn Hoàn`,
    o.OrderID AS `Mã Đơn Hàng Gốc`,
    c.CustomerName AS `Tên Đại Lý / Khách Hàng`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    rd.Quantity AS `Số Lượng Hoàn`,
    p.Unit AS `Đơn Vị Tính`,
    rd.`Condition` AS `Tình Trạng Hàng Hóa`,
    rr.Reason AS `Lý Do Hoàn Trả Detail`,
    DATE_FORMAT(rr.CreatedAt, '%d/%m/%Y %H:%i') AS `Ngày Yêu Cầu Hoàn`
FROM `ReturnRequests` rr
JOIN `ReturnDetails` rd ON rr.ReturnID = rd.ReturnID
JOIN `Orders` o ON rr.OrderID = o.OrderID
JOIN `Customers` c ON o.CustomerID = c.CustomerID
JOIN `Products` p ON rd.ProductID = p.ProductID
WHERE rr.IsDeleted = FALSE 
  AND rd.IsDeleted = FALSE
ORDER BY rr.CreatedAt DESC;

-- ================================================================================================================
-- ORDER MANAGEMENT - PROCEDURE 1.3: Tạo đơn hàng mới đầy đủ bằng TRANSACTION
-- Mục tiêu nghiệp vụ:
--   1) Kiểm tra khách hàng, nhân viên bán hàng, trạng thái thanh toán và trạng thái đơn hàng.
--   2) Đọc danh sách sản phẩm từ JSON, kiểm tra giá bán và tồn kho theo kho được chọn.
--   3) Kiểm tra hạn mức công nợ khách hàng trước khi tạo đơn.
--   4) INSERT vào Orders, OrderDetails, OrderFulfillments, Invoices.
--   5) Trừ tồn kho và ghi InventoryTransactions.
--   6) COMMIT nếu thành công, ROLLBACK nếu bất kỳ bước nào lỗi.
-- JSON mẫu:
--   '[{"ProductID":1,"Quantity":100},{"ProductID":3,"Quantity":50}]'
-- ================================================================================================================
USE dms_fertilizer;

DROP PROCEDURE IF EXISTS sp_CreateNewOrder;
DROP PROCEDURE IF EXISTS sp_DeductInventoryStock;

DELIMITER $$

CREATE PROCEDURE sp_CreateNewOrder(
    IN p_CustomerID INT,
    IN p_SaleRepID INT,
    IN p_WarehouseID INT,
    IN p_PaymentStatusID INT,
    IN p_OrderStatusID INT,
    IN p_OrderItemsJSON TEXT,
    OUT p_NewOrderID INT,
    OUT p_StatusMessage VARCHAR(255)
)
BEGIN
    DECLARE v_Index INT DEFAULT 0;
    DECLARE v_Count INT DEFAULT 0;
    DECLARE v_ProductID INT;
    DECLARE v_Qty INT;
    DECLARE v_CurrentStock INT;
    DECLARE v_ItemID INT;
    DECLARE v_UnitPrice DECIMAL(18,2);
    DECLARE v_TotalAmount DECIMAL(18,2) DEFAULT 0.00;
    DECLARE v_CreditLimit DECIMAL(18,2) DEFAULT NULL;
    DECLARE v_OutstandingDebt DECIMAL(18,2) DEFAULT 0.00;
    DECLARE v_InvoiceStatusID INT DEFAULT NULL;
    DECLARE v_InventoryOutTypeID INT DEFAULT NULL;
    DECLARE v_OrderDetailID INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_NewOrderID = NULL;
        SET p_StatusMessage = 'FAILED: New order transaction has been rolled back.';
    END;

    SET p_NewOrderID = NULL;
    SET p_StatusMessage = 'PROCESSING';
    SET v_Count = JSON_LENGTH(p_OrderItemsJSON);

    IF v_Count IS NULL OR v_Count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order item list is empty or invalid JSON.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM Customers WHERE CustomerID = p_CustomerID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer does not exist or has been deleted.';
    END IF;

    IF p_SaleRepID IS NOT NULL AND NOT EXISTS (SELECT 1 FROM Users WHERE UserID = p_SaleRepID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sales representative does not exist or has been deleted.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM Warehouses WHERE WarehouseID = p_WarehouseID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Warehouse does not exist or has been deleted.';
    END IF;

    IF p_PaymentStatusID IS NOT NULL AND NOT EXISTS (SELECT 1 FROM PaymentStatuses WHERE PaymentStatusID = p_PaymentStatusID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment status is invalid.';
    END IF;

    IF p_OrderStatusID IS NOT NULL AND NOT EXISTS (SELECT 1 FROM OrderStatuses WHERE OrderStatusID = p_OrderStatusID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order status is invalid.';
    END IF;

    -- Bước 1: Tiền kiểm tra toàn bộ sản phẩm, giá bán và tồn kho; đồng thời tính tổng tiền đơn hàng.
    SET v_Index = 0;
    WHILE v_Index < v_Count DO
        SET v_ProductID = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].ProductID'))) AS SIGNED);
        SET v_Qty = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].Quantity'))) AS SIGNED);

        IF v_ProductID IS NULL OR v_Qty IS NULL OR v_Qty <= 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ProductID or Quantity in JSON is invalid.';
        END IF;

        SELECT (
            SELECT ii.ItemID
            FROM InventoryItems ii
            WHERE ii.ProductID = v_ProductID
              AND ii.WarehouseID = p_WarehouseID
              AND ii.IsDeleted = FALSE
            LIMIT 1
        ) INTO v_ItemID;

        SELECT (
            SELECT ii.Quantity
            FROM InventoryItems ii
            WHERE ii.ProductID = v_ProductID
              AND ii.WarehouseID = p_WarehouseID
              AND ii.IsDeleted = FALSE
            LIMIT 1
        ) INTO v_CurrentStock;

        IF v_ItemID IS NULL OR v_CurrentStock IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product does not exist in selected warehouse.';
        END IF;

        IF v_CurrentStock < v_Qty THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient inventory for one or more products.';
        END IF;

        SELECT (
            SELECT pp.UnitPrice
            FROM ProductPrices pp
            LEFT JOIN PriceLists pl ON pp.PriceListID = pl.PriceListID
            WHERE pp.ProductID = v_ProductID
              AND pp.IsDeleted = FALSE
              AND (pl.IsDeleted = FALSE OR pl.PriceListID IS NULL)
            ORDER BY
              CASE
                WHEN (pl.ValidFrom IS NULL OR pl.ValidFrom <= CURDATE())
                 AND (pl.ValidTo IS NULL OR pl.ValidTo >= CURDATE()) THEN 0
                ELSE 1
              END,
              pp.UpdatedAt DESC,
              pp.PriceListID DESC
            LIMIT 1
        ) INTO v_UnitPrice;

        IF v_UnitPrice IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product price has not been configured.';
        END IF;

        SET v_TotalAmount = v_TotalAmount + (v_Qty * v_UnitPrice);
        SET v_Index = v_Index + 1;
    END WHILE;

    -- Bước 2: Kiểm tra hạn mức công nợ khách hàng.
    SELECT (
        SELECT cl.LimitAmount
        FROM CreditLimits cl
        WHERE cl.CustomerID = p_CustomerID
          AND cl.IsDeleted = FALSE
        ORDER BY cl.UpdatedAt DESC, cl.CreditLimitID DESC
        LIMIT 1
    ) INTO v_CreditLimit;

    SELECT IFNULL(SUM(i.TotalAmount - IFNULL(pay.TotalPaid, 0)), 0)
    INTO v_OutstandingDebt
    FROM Invoices i
    JOIN Orders o ON i.OrderID = o.OrderID
    LEFT JOIN (
        SELECT InvoiceID, SUM(AmountPaid) AS TotalPaid
        FROM Payments
        GROUP BY InvoiceID
    ) pay ON i.InvoiceID = pay.InvoiceID
    WHERE o.CustomerID = p_CustomerID
      AND i.IsDeleted = FALSE
      AND o.IsDeleted = FALSE;

    IF v_CreditLimit IS NOT NULL AND (v_OutstandingDebt + v_TotalAmount) > v_CreditLimit THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer credit limit would be exceeded by this order.';
    END IF;

    SELECT (
        SELECT InvoiceStatusID
        FROM InvoiceStatuses
        WHERE IsDeleted = FALSE
        ORDER BY
          CASE
            WHEN StatusName LIKE '%Unpaid%' OR StatusName LIKE '%Pending%' OR StatusName LIKE '%Chưa%' THEN 0
            ELSE 1
          END,
          InvoiceStatusID ASC
        LIMIT 1
    ) INTO v_InvoiceStatusID;

    SELECT (
        SELECT TransactionTypeID
        FROM InventoryTransactionTypes
        WHERE IsDeleted = FALSE
          AND (TypeName LIKE '%OUT%' OR TypeName LIKE '%Export%' OR TypeName LIKE '%Xuất%' OR TypeName LIKE '%Ban%' OR TypeName LIKE '%Bán%')
        ORDER BY TransactionTypeID ASC
        LIMIT 1
    ) INTO v_InventoryOutTypeID;

    -- Bước 3: Tạo đơn hàng, chi tiết đơn, invoice, fulfillment và trừ kho trong một transaction.
    START TRANSACTION;

    INSERT INTO Orders (CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt)
    VALUES (p_CustomerID, p_SaleRepID, p_PaymentStatusID, p_OrderStatusID, NOW(), FALSE, NOW(), NOW());

    SET p_NewOrderID = LAST_INSERT_ID();

    SET v_Index = 0;
    WHILE v_Index < v_Count DO
        SET v_ProductID = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].ProductID'))) AS SIGNED);
        SET v_Qty = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].Quantity'))) AS SIGNED);

        SELECT ii.ItemID, ii.Quantity
        INTO v_ItemID, v_CurrentStock
        FROM InventoryItems ii
        WHERE ii.ProductID = v_ProductID
          AND ii.WarehouseID = p_WarehouseID
          AND ii.IsDeleted = FALSE
        LIMIT 1;

        IF v_CurrentStock < v_Qty THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory changed during transaction. Not enough stock.';
        END IF;

        SELECT pp.UnitPrice
        INTO v_UnitPrice
        FROM ProductPrices pp
        LEFT JOIN PriceLists pl ON pp.PriceListID = pl.PriceListID
        WHERE pp.ProductID = v_ProductID
          AND pp.IsDeleted = FALSE
          AND (pl.IsDeleted = FALSE OR pl.PriceListID IS NULL)
        ORDER BY
          CASE
            WHEN (pl.ValidFrom IS NULL OR pl.ValidFrom <= CURDATE())
             AND (pl.ValidTo IS NULL OR pl.ValidTo >= CURDATE()) THEN 0
            ELSE 1
          END,
          pp.UpdatedAt DESC,
          pp.PriceListID DESC
        LIMIT 1;

        INSERT INTO OrderDetails (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt)
        VALUES (p_NewOrderID, v_ProductID, v_Qty, v_UnitPrice, FALSE, NOW(), NOW());

        SET v_OrderDetailID = LAST_INSERT_ID();

        INSERT INTO OrderFulfillments (OrderDetailID, WarehouseID, QuantityAllocated, CreatedAt)
        VALUES (v_OrderDetailID, p_WarehouseID, v_Qty, NOW());

        UPDATE InventoryItems
        SET Quantity = Quantity - v_Qty,
            UpdatedAt = NOW()
        WHERE ItemID = v_ItemID
          AND Quantity >= v_Qty
          AND IsDeleted = FALSE;

        IF ROW_COUNT() = 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory deduction failed.';
        END IF;

        INSERT INTO InventoryTransactions (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
        VALUES (v_ItemID, v_InventoryOutTypeID, -v_Qty, CONCAT('Xuất kho cho đơn hàng #', p_NewOrderID), NOW());

        SET v_Index = v_Index + 1;
    END WHILE;

    INSERT INTO Invoices (OrderID, InvoiceStatusID, TotalAmount, IssuedAt, IsDeleted, CreatedAt, UpdatedAt)
    VALUES (p_NewOrderID, v_InvoiceStatusID, v_TotalAmount, NOW(), FALSE, NOW(), NOW());

    COMMIT;

    SET p_StatusMessage = CONCAT('SUCCESS: Order #', p_NewOrderID, ' created successfully. Total amount = ', FORMAT(v_TotalAmount, 0), ' VND.');
END $$

-- Procedure phụ: chỉ trừ tồn kho theo JSON, giữ lại để dùng/test riêng nếu cần.
CREATE PROCEDURE sp_DeductInventoryStock(
    IN p_WarehouseID INT, 
    IN p_OrderItemsJSON TEXT
)
BEGIN
    DECLARE v_Index INT DEFAULT 0;
    DECLARE v_Count INT;
    DECLARE v_ProductID INT;
    DECLARE v_Qty INT;
    DECLARE v_CurrentStock INT;

    SET v_Count = JSON_LENGTH(p_OrderItemsJSON);

    WHILE v_Index < v_Count DO
        SET v_ProductID = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].ProductID'))) AS SIGNED);
        SET v_Qty = CAST(JSON_UNQUOTE(JSON_EXTRACT(p_OrderItemsJSON, CONCAT('$[', v_Index, '].Quantity'))) AS SIGNED);

        SELECT (
            SELECT Quantity
            FROM InventoryItems
            WHERE ProductID = v_ProductID
              AND WarehouseID = p_WarehouseID
              AND IsDeleted = FALSE
            LIMIT 1
        ) INTO v_CurrentStock;

        IF v_CurrentStock IS NULL THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lỗi: Sản phẩm không tồn tại trong kho.';
        END IF;

        IF v_CurrentStock < v_Qty THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lỗi: Tồn kho không đủ để tạo đơn hàng.';
        END IF;

        UPDATE InventoryItems
        SET Quantity = Quantity - v_Qty,
            UpdatedAt = NOW()
        WHERE ProductID = v_ProductID
          AND WarehouseID = p_WarehouseID
          AND Quantity >= v_Qty
          AND IsDeleted = FALSE;

        IF ROW_COUNT() = 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Lỗi: Không thể trừ tồn kho.';
        END IF;

        SET v_Index = v_Index + 1;
    END WHILE;
END $$

DELIMITER ;

-- ==========================
-- KỊCH BẢN KIỂM THỬ PROCEDURE 1.3
-- ==========================
USE dms_fertilizer;

SET @ValidCustomerID = (
    SELECT CustomerID 
    FROM Customers 
    WHERE IsDeleted = FALSE 
    LIMIT 1
);

SET @ValidSaleRepID = (
    SELECT UserID 
    FROM Users 
    WHERE IsDeleted = FALSE 
    LIMIT 1
);

SET @ValidWarehouseID = (
    SELECT WarehouseID
    FROM InventoryItems
    WHERE Quantity >= 1
      AND IsDeleted = FALSE
    LIMIT 1
);

SET @ValidPaymentStatusID = (
    SELECT PaymentStatusID 
    FROM PaymentStatuses 
    WHERE IsDeleted = FALSE 
    LIMIT 1
);

SET @ValidOrderStatusID = (
    SELECT OrderStatusID 
    FROM OrderStatuses 
    WHERE IsDeleted = FALSE 
    LIMIT 1
);

SET @ValidProductID = (
    SELECT ProductID
    FROM InventoryItems
    WHERE WarehouseID = @ValidWarehouseID
      AND Quantity >= 1
      AND IsDeleted = FALSE
    LIMIT 1
);

SET @OrderItemsJSON = CONCAT('[{"ProductID":', @ValidProductID, ',"Quantity":1}]');
SET @Out_NewOrderID = 0;
SET @Out_StatusMessage = '';

SELECT 
    @ValidCustomerID AS CustomerID,
    @ValidSaleRepID AS SaleRepID,
    @ValidWarehouseID AS WarehouseID,
    @ValidPaymentStatusID AS PaymentStatusID,
    @ValidOrderStatusID AS OrderStatusID,
    @ValidProductID AS ProductID,
    @OrderItemsJSON AS OrderItemsJSON;

CALL sp_CreateNewOrder(
    @ValidCustomerID,
    @ValidSaleRepID,
    @ValidWarehouseID,
    @ValidPaymentStatusID,
    @ValidOrderStatusID,
    @OrderItemsJSON,
    @Out_NewOrderID,
    @Out_StatusMessage
);

SELECT @Out_NewOrderID AS NewOrderID, @Out_StatusMessage AS StatusMessage;
SELECT * FROM Orders WHERE OrderID = @Out_NewOrderID;
SELECT * FROM OrderDetails WHERE OrderID = @Out_NewOrderID;
SELECT * FROM Invoices WHERE OrderID = @Out_NewOrderID;
-- =================================================================================================================
-- ORDER MANAGEMENT - PROCEDURE 1.4: Cập nhật trạng thái đơn hàng tích hợp ghi nhật ký kiểm toán (Audit Trail JSON)
-- =================================================================================================================
USE dms_fertilizer;

DROP PROCEDURE IF EXISTS sp_UpdateOrderStatus;

DELIMITER $$

CREATE PROCEDURE sp_UpdateOrderStatus (
    IN p_OrderID INT,
    IN p_NewOrderStatusID INT,
    IN p_UpdatedByUserID INT,
    OUT p_StatusMessage VARCHAR(255)
)
BEGIN
    -- Khai báo các biến nội bộ (Cú pháp chuẩn MariaDB)
    DECLARE v_OldOrderStatusID INT DEFAULT NULL;
    DECLARE v_OldDataJSON TEXT;
    DECLARE v_NewDataJSON TEXT;

    -- BẪY LỖI TOÀN CỤC: Tự động khôi phục dữ liệu nếu có bất kỳ sự cố nào xảy ra
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_StatusMessage = 'LỖI HỆ THỐNG: Giao dịch thất bại. Đã khôi phục trạng thái cũ (Rollback).';
    END;

    -- 1. Kiểm tra xem đơn hàng và trạng thái mới có tồn tại trong hệ thống không
    IF NOT EXISTS (SELECT 1 FROM `Orders` WHERE OrderID = p_OrderID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LỖI NGHIỆP VỤ: Đơn hàng không tồn tại hoặc đã bị xóa.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM `OrderStatuses` WHERE OrderStatusID = p_NewOrderStatusID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LỖI NGHIỆP VỤ: Mã trạng thái đơn hàng mới không hợp lệ.';
    END IF;

    -- 2. Lấy trạng thái cũ của đơn hàng phục vụ cho việc đối soát Log Audit
    SELECT OrderStatusID INTO v_OldOrderStatusID 
    FROM `Orders` 
    WHERE OrderID = p_OrderID;

    -- BẮT ĐẦU TRANCTION ĐỂ ĐỒNG BỘ HAI BẢNG
    START TRANSACTION;

    -- 3. Tiến hành cập nhật trạng thái mới cho Đơn hàng phân bón
    UPDATE `Orders`
    SET OrderStatusID = p_NewOrderStatusID,
        UpdatedAt = NOW()
    WHERE OrderID = p_OrderID;

    -- 4. Tạo cấu trúc dữ liệu JSON bằng hàm JSON_OBJECT để đưa vào bảng Audit kiểm toán
    SET v_OldDataJSON = JSON_OBJECT('OrderStatusID', v_OldOrderStatusID);
    SET v_NewDataJSON = JSON_OBJECT('OrderStatusID', p_NewOrderStatusID);

    -- 5. Chèn thông tin thao tác của người dùng vào bảng AuditTrails
    INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
    VALUES (p_UpdatedByUserID, 'Orders', 'UPDATE', v_OldDataJSON, v_NewDataJSON, NOW());

    -- Giao dịch thành công -> Lưu vĩnh viễn
    COMMIT;
    SET p_StatusMessage = 'THÀNH CÔNG: Trạng thái đơn hàng đã được cập nhật và ghi log audit.';

END $$

DELIMITER ;

-- ====================================================
-- KỊCH BẢN KIỂM THỬ SP_UPDATEORDERSTATUS (TEST SCRIPT)
-- ====================================================
USE dms_fertilizer;

-- 1. Tự động dò tìm ID hợp lệ trong máy để truyền làm tham số test
SET @TestOrderID = (SELECT OrderID FROM `Orders` ORDER BY CreatedAt DESC LIMIT 1);       -- Lấy đơn hàng mới nhất vừa tạo ở câu 1.3
SET @TestUserID  = (SELECT UserID FROM `Users` WHERE IsDeleted = FALSE LIMIT 1);        -- Lấy 1 User phụ trách thực hiện bấm cập nhật
SET @TestNewStatusID = (SELECT OrderStatusID FROM `OrderStatuses` ORDER BY OrderStatusID DESC LIMIT 1); -- Lấy mã trạng thái tiếp theo để update

-- 2. Khởi tạo biến hứng lời nhắn hệ thống
SET @Out_UpdateMessage = '';

-- 3. Gọi thủ tục cập nhật trạng thái đơn hàng
CALL sp_UpdateOrderStatus(
    @TestOrderID, 
    @TestNewStatusID, 
    @TestUserID, 
    @Out_UpdateMessage
);

-- 4. Bung kết quả thực tế 
SELECT @TestOrderID AS `Mã Đơn Thử Nghiệm`, @Out_UpdateMessage AS `Kết Quả Trả Về`;
-- Xem bảng Orders xem trạng thái đã nhảy sang mã mới chưa
SELECT OrderID, CustomerID, OrderStatusID, UpdatedAt FROM `Orders` WHERE OrderID = @TestOrderID;
-- Xem bảng AuditTrails xem cấu trúc chuỗi JSON_OBJECT đã tự động ghi log chưa
SELECT * FROM `AuditTrails` ORDER BY CreatedAt DESC LIMIT 1;


-- ==================================================================================================================
-- ORDER MANAGEMENT - PROCEDURE 1.5: Quy trình xử lý đơn hàng hoàn trả, tự động cập nhật tăng tồn kho & ghi log audit
-- ==================================================================================================================
USE dms_fertilizer;

DROP PROCEDURE IF EXISTS sp_ProcessReturnOrder;

DELIMITER $$

CREATE PROCEDURE sp_ProcessReturnOrder (
    IN p_ReturnID INT,
    IN p_ProcessedByUserID INT,
    IN p_WarehouseID INT, -- Kho tiếp nhận phân bón hoàn trả (Mặc định thường là kho 1)
    OUT p_StatusMessage VARCHAR(255)
)
BEGIN
    -- Khai báo các biến nội bộ tính toán
    DECLARE v_OrderID INT DEFAULT NULL;
    DECLARE v_AuditDataJSON TEXT;

    -- BẪY LỖI TOÀN CỤC: Tự động khôi phục dữ liệu nếu xảy ra sự cố
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_StatusMessage = 'LỖI HỆ THỐNG: Quá trình hoàn hàng thất bại. Dữ liệu kho được bảo toàn (Rollback).';
    END;

    -- 1. Kiểm tra xem đơn yêu cầu hoàn trả này có tồn tại hợp lệ hay không
    IF NOT EXISTS (SELECT 1 FROM `ReturnRequests` WHERE ReturnID = p_ReturnID AND IsDeleted = FALSE) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LỖI NGHIỆP VỤ: Đơn yêu cầu hoàn trả không tồn tại hoặc đã bị xóa.';
    END IF;

    -- Lấy thông tin Mã đơn hàng gốc từ đơn hoàn trả
    SELECT OrderID INTO v_OrderID 
    FROM `ReturnRequests` 
    WHERE ReturnID = p_ReturnID;

    -- BẮT ĐẦU TRANSACTION QUYẾT ĐỊNH ĐỒNG BỘ
    START TRANSACTION;

    -- 2. TIẾN HÀNH HOÀN KHO: Sử dụng cú pháp UPDATE JOIN 
    -- Tự động cộng lại số lượng bao phân bón vào bảng InventoryItems khớp theo từng ProductID
    UPDATE `InventoryItems` ii
    JOIN `ReturnDetails` rd ON ii.ProductID = rd.ProductID
    SET ii.Quantity = ii.Quantity + rd.Quantity,
        ii.UpdatedAt = NOW()
    WHERE rd.ReturnID = p_ReturnID 
      AND ii.WarehouseID = p_WarehouseID
      AND rd.IsDeleted = FALSE;

    -- 3. Tạo cấu trúc log kiểm toán bằng JSON_OBJECT 
    SET v_AuditDataJSON = JSON_OBJECT(
        'ReturnID', p_ReturnID, 
        'OrderID', v_OrderID, 
        'WarehouseReceivedID', p_WarehouseID
    );

    -- 4. Ghi nhận vết thao tác của người dùng vào hệ thống kiểm toán AuditTrails
    INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
    VALUES (p_ProcessedByUserID, 'ReturnRequests', 'PROCESS', NULL, v_AuditDataJSON, NOW());

    -- Giao dịch thành công hoàn toàn -> Ghi nhận vào ổ cứng
    COMMIT;
    SET p_StatusMessage = CONCAT('THÀNH CÔNG: Đơn hoàn số ', CAST(p_ReturnID AS CHAR), ' đã xử lý xong. Kho đã cập nhật tăng tồn.');

END $$

DELIMITER ;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ SP_PROCESSRETURNORDER (TEST SCRIPT)
-- ============================================================================
USE dms_fertilizer;

-- 1. Tự động dò tìm dữ liệu thực tế đang có sẵn trong máy của bạn để làm tham số test
SET @TestReturnID = (SELECT ReturnID FROM `ReturnRequests` WHERE IsDeleted = FALSE LIMIT 1);
SET @TestUserID   = (SELECT UserID FROM `Users` WHERE IsDeleted = FALSE LIMIT 1);
SET @TestWarehouseID = 1; -- Kho tiếp nhận hàng hoàn

-- 2. Khởi tạo biến hứng thông điệp trả về
SET @Out_ProcessReturnMessage = '';

-- 3. Xem số lượng tồn kho của các sản phẩm TRƯỚC KHI thực hiện hoàn hàng
SELECT ItemID, ProductID, WarehouseID, Quantity AS `Số Tồn Kho Trước Khi Hoàn` 
FROM `InventoryItems` 
WHERE WarehouseID = @TestWarehouseID;

-- 4. Gọi thủ tục xử lý hoàn hàng
CALL sp_ProcessReturnOrder(@TestReturnID, @TestUserID, @TestWarehouseID, @Out_ProcessReturnMessage);

-- 5. Kết quả thông báo giao dịch
SELECT @TestReturnID AS `Đơn Hoàn Thử Nghiệm`, @Out_ProcessReturnMessage AS `Kết Quả Trả Về`;

-- 6. Xem lại số tồn kho SAU KHI hoàn hàng (Số lượng sẽ được cộng tăng lên)
SELECT ItemID, ProductID, WarehouseID, Quantity AS `Số Tồn Kho Sau Khi Hoàn` 
FROM `InventoryItems` 
WHERE WarehouseID = @TestWarehouseID;

-- 7. Kiểm tra vết log kiểm toán JSON trong bảng AuditTrails
SELECT * FROM `AuditTrails` WHERE TableName = 'ReturnRequests' ORDER BY CreatedAt DESC LIMIT 1;

-- ===================================================================================================
-- ORDER MANAGEMENT - VIEW 1.6: Tạo View tổng hợp dữ liệu đơn hàng phục vụ Dashboard bán hàng phân bón
-- ===================================================================================================
USE dms_fertilizer;

-- Xóa view cũ nếu đã tồn tại để tránh xung đột cấu trúc
DROP VIEW IF EXISTS vw_OrderSummary;

CREATE VIEW vw_OrderSummary AS
SELECT 
    o.OrderID AS `Mã Đơn Hàng`,
    c.CustomerID AS `Mã Đại Lý`,
    c.CustomerName AS `Tên Đại Lý / Khách Hàng`,
    c.Phone AS `Số Điện Thoại`,
    DATE_FORMAT(o.OrderDate, '%d/%m/%Y %H:%i') AS `Ngày Đặt Hàng`,
    IFNULL(os.StatusName, 'Chưa xác định') AS `Trạng Thái Đơn Hàng`,
    IFNULL(ps.StatusName, 'Chưa xác định') AS `Trạng Thái Thanh Toán`,
    COUNT(DISTINCT od.OrderDetailID) AS `Số Loại Sản Phẩm Mua`,
    IFNULL(SUM(od.Quantity), 0) AS `Tổng Số Lượng Bao`,
    FORMAT(IFNULL(SUM(od.Quantity * od.UnitPrice), 0), 0) AS `Tổng Giá Trị Đơn (VND)`,
    -- Cột bổ trợ tính toán thô để phục vụ việc lọc số liệu (Không dùng FORMAT để tránh biến thành dạng chuỗi)
    IFNULL(SUM(od.Quantity * od.UnitPrice), 0) AS _RawTotalAmount
FROM `Orders` o
INNER JOIN `Customers` c ON o.CustomerID = c.CustomerID
LEFT JOIN `OrderStatuses` os ON o.OrderStatusID = os.OrderStatusID
LEFT JOIN `PaymentStatuses` ps ON o.PaymentStatusID = ps.PaymentStatusID
LEFT JOIN `OrderDetails` od ON o.OrderID = od.OrderID AND od.IsDeleted = FALSE
WHERE o.IsDeleted = FALSE
GROUP BY 
    o.OrderID, 
    c.CustomerID, 
    c.CustomerName, 
    c.Phone, 
    o.OrderDate, 
    os.StatusName, 
    ps.StatusName;
    
-- ================================================
-- KỊCH BẢN KIỂM THỬ VW_ORDERSUMMARY (TEST SCRIPT)
-- ================================================
USE dms_fertilizer;

-- 1. Truy vấn toàn bộ danh sách đơn hàng thông qua View vừa tạo
SELECT * FROM vw_OrderSummary ORDER BY `Ngày Đặt Hàng` DESC;

-- 2. Thử nghiệm lọc nhanh: Tìm xem các đơn hàng nào có tổng giá trị lớn hơn 0 VND
SELECT 
    `Mã Đơn Hàng`, 
    `Tên Đại Lý / Khách Hàng`, 
    `Trạng Thái Đơn Hàng`, 
    `Tổng Giá Trị Đơn (VND)`
FROM vw_OrderSummary 
WHERE _RawTotalAmount > 0;

-- ============================================================================
-- ORDER MANAGEMENT - TRIGGER 1.7: Tự động ghi nhật ký kiểm toán cho mọi thao tác INSERT, UPDATE, DELETE trên bảng Orders
-- ============================================================================
USE dms_fertilizer;

-- ----------------------------------------------------------------------------
-- [TRIGGER 1]: Theo dõi hành vi THÊM MỚI đơn hàng (AFTER INSERT)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_AuditOrderInsert;
DELIMITER $$
CREATE TRIGGER trg_AuditOrderInsert
AFTER INSERT ON `Orders`
FOR EACH ROW
BEGIN
    INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
    VALUES (
        NEW.SaleRepID, -- Ghi nhận luôn User (SaleRep) tạo đơn
        'Orders', 
        'INSERT', 
        NULL, -- Đơn mới nên không có dữ liệu cũ
        JSON_OBJECT('OrderID', NEW.OrderID, 'CustomerID', NEW.CustomerID, 'OrderStatusID', NEW.OrderStatusID, 'PaymentStatusID', NEW.PaymentStatusID),
        NOW()
    );
END $$
DELIMITER ;

-- ----------------------------------------------------------------------------
-- [TRIGGER 2]: Theo dõi hành vi CẬP NHẬT đơn hàng (AFTER UPDATE)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_AuditOrderUpdate;
DELIMITER $$
CREATE TRIGGER trg_AuditOrderUpdate
AFTER UPDATE ON `Orders`
FOR EACH ROW
BEGIN
    -- Chỉ ghi nhận Log nếu thực sự có sự thay đổi về trạng thái hoặc thông tin cốt lõi
    IF (OLD.OrderStatusID <> NEW.OrderStatusID OR OLD.PaymentStatusID <> NEW.PaymentStatusID OR OLD.IsDeleted <> NEW.IsDeleted) THEN
        INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
        VALUES (
            NEW.SaleRepID, 
            'Orders', 
            'UPDATE', 
            JSON_OBJECT('OrderID', OLD.OrderID, 'OrderStatusID', OLD.OrderStatusID, 'PaymentStatusID', OLD.PaymentStatusID, 'IsDeleted', OLD.IsDeleted),
            JSON_OBJECT('OrderID', NEW.OrderID, 'OrderStatusID', NEW.OrderStatusID, 'PaymentStatusID', NEW.PaymentStatusID, 'IsDeleted', NEW.IsDeleted),
            NOW()
        );
    END IF;
END $$
DELIMITER ;

-- ----------------------------------------------------------------------------
-- [TRIGGER 3]: Theo dõi hành vi XÓA VẬT LÝ đơn hàng (AFTER DELETE)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_AuditOrderDelete;
DELIMITER $$
CREATE TRIGGER trg_AuditOrderDelete
AFTER DELETE ON `Orders`
FOR EACH ROW
BEGIN
    INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
    VALUES (
        OLD.SaleRepID, 
        'Orders', 
        'DELETE', 
        JSON_OBJECT('OrderID', OLD.OrderID, 'CustomerID', OLD.CustomerID, 'OrderStatusID', OLD.OrderStatusID),
        NULL, -- Đã xóa vật lý nên không có dữ liệu mới
        NOW()
    );
END $$
DELIMITER ;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ TRIGGER 1.7 (TEST SCRIPT AUTOMATION)
-- ============================================================================
USE dms_fertilizer;

-- 1. Chuẩn bị các biến ID hợp lệ để chạy test không lo lệch dữ liệu CSV
SET @TestCustomerID = (SELECT CustomerID FROM `Customers` LIMIT 1);
SET @TestSalesRepID = (SELECT UserID FROM `Users` LIMIT 1);
SET @TestPaymentStatusID = (SELECT PaymentStatusID FROM `PaymentStatuses` LIMIT 1);
SET @TestOrderStatusID = (SELECT OrderStatusID FROM `OrderStatuses` LIMIT 1);
SET @TestNewOrderStatusID = (SELECT OrderStatusID FROM `OrderStatuses` ORDER BY OrderStatusID DESC LIMIT 1);

-- 2. THỰC NGHIỆM 1: Thêm một đơn hàng mới tinh để kích hoạt [TRIGGER 1]
INSERT INTO `Orders` (CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@TestCustomerID, @TestSalesRepID, @TestPaymentStatusID, @TestOrderStatusID, NOW(), FALSE, NOW(), NOW());

-- Lấy mã ID của đơn vừa tự sinh ra
SET @JustCreatedOrderID = LAST_INSERT_ID();

-- 3. THỰC NGHIỆM 2: Thay đổi trạng thái đơn hàng vừa tạo để kích hoạt [TRIGGER 2]
UPDATE `Orders` 
SET OrderStatusID = @TestNewOrderStatusID 
WHERE OrderID = @JustCreatedOrderID;

-- 4. ĐỐI SOÁT KẾT QUẢ: Kiểm tra xem bảng AuditTrails có tự động sinh log JSON ngầm hay không
SELECT * FROM `AuditTrails` WHERE TableName = 'Orders' ORDER BY CreatedAt DESC LIMIT 2;

-- ==========================================================================================================================
-- ORDER MANAGEMENT - TRANSACTION 1.8: Thủ tục xử lý giao dịch thanh toán đơn hàng, khóa bi quan (FOR UPDATE) & ghi log audit
-- ==========================================================================================================================
USE dms_fertilizer;

DROP PROCEDURE IF EXISTS sp_ProcessInvoicePayment;

DELIMITER $$

CREATE PROCEDURE sp_ProcessInvoicePayment (
    IN p_InvoiceID INT,
    IN p_AmountPaid DECIMAL(18,2),
    IN p_PaymentMethodID INT,
    IN p_UserID INT,
    OUT p_StatusMessage VARCHAR(255)
)
BEGIN
    -- Khai báo các biến nội bộ phục vụ tính toán
    DECLARE v_InvoiceAmount DECIMAL(18,2) DEFAULT 0.00;
    DECLARE v_OrderID INT DEFAULT NULL;
    DECLARE v_TotalPaidSoFar DECIMAL(18,2) DEFAULT 0.00;
    DECLARE v_AuditDataJSON TEXT;
    
    -- Khai báo biến hứng ID trạng thái để chống lỗi lệch pha chữ cứng từ CSV
    DECLARE v_PaidInvoiceStatusID INT DEFAULT NULL;
    DECLARE v_PaidPaymentStatusID INT DEFAULT NULL;

    -- BẪY LỖI TOÀN CỤC: Tự động giải phóng khóa và ROLLBACK nếu xảy ra bất kỳ sự cố nào
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SET p_StatusMessage = 'LỖI HỆ THỐNG: Giao dịch thanh toán thất bại. Dòng tiền được bảo toàn (Rollback).';
    END;

    -- BẮT ĐẦU TRANSACTION QUYẾT ĐỊNH
    START TRANSACTION;

    -- 1. KHÓA BI QUAN (Pessimistic Locking): Khóa bản ghi hóa đơn này lại để chặn các luồng khác sửa đổi cùng lúc
    SELECT TotalAmount, OrderID INTO v_InvoiceAmount, v_OrderID 
    FROM `Invoices` 
    WHERE InvoiceID = p_InvoiceID AND IsDeleted = FALSE 
    FOR UPDATE;

    -- Kiểm tra nếu hóa đơn không tồn tại thì hủy ngay
    IF v_OrderID IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LỖI NGHIỆP VỤ: Không tìm thấy mã hóa đơn yêu cầu.';
    END IF;

    -- 2. KIỂM TRA SỐ TIỀN THANH TOÁN: Tính tổng số tiền đại lý đã trả cho hóa đơn này từ trước tới nay
    SELECT IFNULL(SUM(AmountPaid), 0.00) INTO v_TotalPaidSoFar 
    FROM `Payments` 
    WHERE InvoiceID = p_InvoiceID;

    -- Nếu số tiền trả lần này + tiền đã trả cũ vượt quá tổng tiền trên hóa đơn -> Chặn đứng dòng tiền sai
    IF (v_TotalPaidSoFar + p_AmountPaid) > v_InvoiceAmount THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'LỖI TÀI CHÍNH: Số tiền thanh toán vượt quá tổng giá trị hóa đơn còn lại!';
    END IF;

    -- 3. GHI NHẬN DÒNG TIỀN: Chèn bản ghi vào bảng Payments
    INSERT INTO `Payments` (InvoiceID, PaymentMethodID, AmountPaid, CreatedAt)
    VALUES (p_InvoiceID, p_PaymentMethodID, p_AmountPaid, NOW());

    -- 4. CẬP NHẬT TRẠNG THÁI TỰ ĐỘNG
    -- Dò tìm ID trạng thái hợp lệ từ bảng danh mục (Lấy ID cuối cùng làm trạng thái "Đã thanh toán / Hoàn thành")
    SELECT InvoiceStatusID INTO v_PaidInvoiceStatusID FROM `InvoiceStatuses` ORDER BY InvoiceStatusID DESC LIMIT 1;
    SELECT PaymentStatusID INTO v_PaidPaymentStatusID FROM `PaymentStatuses` ORDER BY PaymentStatusID DESC LIMIT 1;

    -- Nếu tổng tiền trả đã khớp đủ 100% giá trị hóa đơn -> Tiến hành cập nhật trạng thái "Đã thanh toán"
    IF (v_TotalPaidSoFar + p_AmountPaid) = v_InvoiceAmount THEN
        
        -- Cập nhật bảng Invoices
        UPDATE `Invoices`
        SET InvoiceStatusID = v_PaidInvoiceStatusID,
            UpdatedAt = NOW()
        WHERE InvoiceID = p_InvoiceID;

        -- Cập nhật bảng Orders đồng bộ
        UPDATE `Orders`
        SET PaymentStatusID = v_PaidPaymentStatusID,
            UpdatedAt = NOW()
        WHERE OrderID = v_OrderID;
        
    END IF;

    -- 5. GHI LOG KIỂM TOÁN: Sử dụng cấu trúc JSON_OBJECT chuẩn nâng cao
    SET v_AuditDataJSON = JSON_OBJECT(
        'InvoiceID', p_InvoiceID,
        'AmountPaid', p_AmountPaid,
        'PaymentMethodID', p_PaymentMethodID,
        'OrderSyncID', v_OrderID
    );

    INSERT INTO `AuditTrails` (UserID, TableName, `Action`, OldData, NewData, CreatedAt)
    VALUES (p_UserID, 'Payments', 'INSERT', NULL, v_AuditDataJSON, NOW());

    -- Giao dịch hoàn tất an toàn -> Xác nhận lưu trữ vào ổ cứng
    COMMIT;
    SET p_StatusMessage = CONCAT('THÀNH CÔNG: Đã ghi nhận thanh toán ', FORMAT(p_AmountPaid, 0), ' VND cho Hóa đơn số ', CAST(p_InvoiceID AS CHAR));

END $$

DELIMITER ;

-- ========================================================
-- KỊCH BẢN KIỂM THỬ SP_PROCESSINVOICEPAYMENT (TEST SCRIPT)
-- ========================================================
USE dms_fertilizer;

-- 1. Tự động truy vết lấy ID hóa đơn mới nhất vừa sinh ra từ đơn hàng kiểm thử câu 1.3
SET @TestInvoiceID = (SELECT InvoiceID FROM `Invoices` ORDER BY CreatedAt DESC LIMIT 1);
SET @TestAmount    = (SELECT TotalAmount FROM `Invoices` WHERE InvoiceID = @TestInvoiceID);
SET @TestPaymentMethodID = (SELECT PaymentMethodID FROM `PaymentMethods` LIMIT 1);
SET @TestUserID    = (SELECT UserID FROM `Users` LIMIT 1);

-- Khởi tạo biến hứng thông điệp đầu ra
SET @Out_PaymentMessage = '';

-- [BẢNG HÌNH 1]: Kiểm tra trạng thái Hóa đơn và Đơn hàng TRƯỚC KHI bấm thanh toán
SELECT InvoiceID, OrderID, InvoiceStatusID, TotalAmount AS `Tiền Hóa Đơn` FROM `Invoices` WHERE InvoiceID = @TestInvoiceID;

-- 2. Thực hiện gọi Giao dịch thanh toán tiền thật
CALL sp_ProcessInvoicePayment(
    @TestInvoiceID, 
    @TestAmount,            -- Thanh toán khớp 100% số tiền hóa đơn
    @TestPaymentMethodID, 
    @TestUserID, 
    @Out_PaymentMessage
);

-- [BẢNG HÌNH 2]: Bung kết quả phản hồi từ Giao dịch Transaction
SELECT @TestInvoiceID AS `Hóa Đơn Thử Nghiệm`, @Out_PaymentMessage AS `Kết Quả Trả Về`;

-- [BẢNG HÌNH 3]: Đối soát xem bảng Invoices và bảng Orders đã tự động nhảy số chuyển trạng thái chưa
SELECT InvoiceID, OrderID, InvoiceStatusID, TotalAmount FROM `Invoices` WHERE InvoiceID = @TestInvoiceID;
SELECT OrderID, PaymentStatusID FROM `Orders` WHERE OrderID = (SELECT OrderID FROM `Invoices` WHERE InvoiceID = @TestInvoiceID);

-- [BẢNG HÌNH 4]: Kiểm tra nhật ký kiểm toán sinh ra chuỗi JSON
SELECT * FROM `AuditTrails` WHERE TableName = 'Payments' ORDER BY CreatedAt DESC LIMIT 1;


-- ==========================================================================================================
-- INVENTORY TRACKING - QUERY 2.1: Báo cáo cảnh báo hàng tồn kho chạm hoặc dưới mức tối thiểu (Giao diện ERP)
-- ==========================================================================================================
USE dms_fertilizer;

SELECT 
    w.WarehouseID AS `Mã Kho`,
    w.WarehouseName AS `Tên Kho Bãi`,
    l.LocationName AS `Vùng Miền / Địa Điểm`,
    p.ProductID AS `Mã Sản Phẩm`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    ii.Quantity AS `Số Lượng Tồn Hiện Tại`,
    ii.MinStockLevel AS `Mức Tồn Tối Thiểu`,
    (ii.MinStockLevel - ii.Quantity) AS `Số Lượng Thiếu Hụt`,
    CASE 
        WHEN ii.Quantity = 0 THEN '❌ HẾT HÀNG HOÀN TOÀN'
        WHEN ii.Quantity < (ii.MinStockLevel / 2) THEN '🔴 CỰC KỲ NGUY CẤP'
        ELSE '🟡 CẢNH BÁO THẤP'
    END AS `Cấp Độ Cảnh Báo`
FROM `InventoryItems` ii
JOIN `Products` p ON ii.ProductID = p.ProductID
JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
LEFT JOIN `Locations` l ON w.LocationID = l.LocationID
WHERE ii.Quantity <= ii.MinStockLevel 
  AND ii.IsDeleted = FALSE 
  AND p.IsDeleted = FALSE
  AND w.IsDeleted = FALSE
ORDER BY (ii.MinStockLevel - ii.Quantity) DESC, ii.Quantity ASC;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ TRUY VẾT CẢNH BÁO TỒN KHO
-- ============================================================================
USE dms_fertilizer;

-- 1. Giả định hạ tồn kho của sản phẩm đầu tiên tại kho số 1 xuống bằng 0 (Tạo tình huống cháy hàng giả lập)
-- Dùng subquery để lấy chính xác ID dòng đầu tiên thuộc WarehouseID = 1
SET @FirstItemID = (SELECT ItemID FROM `InventoryItems` WHERE WarehouseID = 1 ORDER BY ItemID ASC LIMIT 1);
UPDATE `InventoryItems` 
SET Quantity = 0, MinStockLevel = 50 
WHERE ItemID = @FirstItemID;

-- 2. Giả định hạ tồn kho của sản phẩm tiếp theo xuống mức nguy cấp (Dưới 1/2 mức tối thiểu)
-- Dùng subquery lấy chính xác ID dòng thứ 2 bằng cách dùng LIMIT 1 OFFSET 1 trong câu lệnh SELECT hợp lệ
SET @SecondItemID = (SELECT ItemID FROM `InventoryItems` WHERE WarehouseID = 1 ORDER BY ItemID ASC LIMIT 1 OFFSET 1);
UPDATE `InventoryItems` 
SET Quantity = 10, MinStockLevel = 60 
WHERE ItemID = @SecondItemID;

-- 3. Thực thi lại câu truy vấn cảnh báo để đón nhận bảng kết quả
SELECT 
    w.WarehouseID AS `Mã Kho`,
    w.WarehouseName AS `Tên Kho Bãi`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    ii.Quantity AS `Số Lượng Tồn Hiện Tại`,
    ii.MinStockLevel AS `Mức Tồn Tối Thiểu`,
    (ii.MinStockLevel - ii.Quantity) AS `Số Lượng Thiếu Hụt`,
    CASE 
        WHEN ii.Quantity = 0 THEN '❌ HẾT HÀNG HOÀN TOÀN'
        WHEN ii.Quantity < (ii.MinStockLevel / 2) THEN '🔴 CỰC KỲ NGUY CẤP'
        ELSE '🟡 CẢNH BÁO THẤP'
    END AS `Cấp Độ Cảnh Báo`
FROM `InventoryItems` ii
JOIN `Products` p ON ii.ProductID = p.ProductID
JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
WHERE ii.Quantity <= ii.MinStockLevel AND ii.IsDeleted = FALSE
ORDER BY `Số Lượng Thiếu Hụt` DESC;


-- ==============================================================================================================
-- INVENTORY TRACKING - QUERY 2.2: Báo cáo tổng hợp biến động nhập - xuất kho bãi theo lý do giao dịch (Bản ERP)
-- ==============================================================================================================
USE dms_fertilizer;

SELECT 
    w.WarehouseName AS `Tên Kho Bãi`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    IFNULL(itt.TypeName, 'Chưa phân loại') AS `Mục Đích Giao Dịch`,
    FORMAT(SUM(CASE WHEN it.QuantityChange > 0 THEN it.QuantityChange ELSE 0 END), 0) AS `Tổng Nhập Kho (Bao)`,
    FORMAT(SUM(CASE WHEN it.QuantityChange < 0 THEN ABS(it.QuantityChange) ELSE 0 END), 0) AS `Tổng Xuất Kho (Bao)`,
    FORMAT(SUM(it.QuantityChange), 0) AS `Biến Động Thuần (Net)`,
    COUNT(it.TransactionID) AS `Tổng Số Lượt Giao Dịch`,
    DATE_FORMAT(MAX(it.CreatedAt), '%d/%m/%Y %H:%i') AS `Thời Gian Giao Dịch Cuối`
FROM `InventoryTransactions` it
JOIN `InventoryItems` ii ON it.ItemID = ii.ItemID
JOIN `Products` p ON ii.ProductID = p.ProductID
JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
LEFT JOIN `InventoryTransactionTypes` itt ON it.TransactionTypeID = itt.TransactionTypeID
GROUP BY 
    w.WarehouseID, 
    w.WarehouseName, 
    p.ProductID, 
    p.ProductName, 
    itt.TypeName
ORDER BY 
    w.WarehouseName ASC, 
    SUM(CASE WHEN it.QuantityChange < 0 THEN ABS(it.QuantityChange) ELSE 0 END) DESC;
    
-- ============================================================================
-- KỊCH BẢN KIỂM THỬ BIẾN ĐỘNG KHO (TEST SCRIPT SIMULATION)
-- ============================================================================
USE dms_fertilizer;

-- 1. Tự động lấy ra mã Item tồn kho đầu tiên để chạy thử nghiệm
SET @TestItemID = (SELECT ItemID FROM `InventoryItems` LIMIT 1);
SET @TypeNhap   = (SELECT TransactionTypeID FROM `InventoryTransactionTypes` WHERE TypeName LIKE '%Nhập%' OR TypeName LIKE '%Import%' LIMIT 1);
SET @TypeXuat   = (SELECT TransactionTypeID FROM `InventoryTransactionTypes` WHERE TypeName LIKE '%Xuất%' OR TypeName LIKE '%Export%' LIMIT 1);

-- Nếu bảng loại giao dịch trống, tự động gán ID tạm là 1 và 2
SET @TypeNhap = IFNULL(@TypeNhap, 1);
SET @TypeXuat = IFNULL(@TypeXuat, 2);

-- 2. Giả lập hành vi 1: Nhập thêm 500 bao phân bón vào kho (Số lượng dương > 0)
INSERT INTO `InventoryTransactions` (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
VALUES (@TestItemID, @TypeNhap, 500, 'Nhập bổ sung từ nhà máy Cà Mau', NOW());

-- 3. Giả lập hành vi 2: Xuất điều phối 200 bao phân bón giao cho đại lý (Số lượng âm < 0)
INSERT INTO `InventoryTransactions` (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
VALUES (@TestItemID, @TypeXuat, -200, 'Xuất kho giao đơn hàng đại lý cấp 1', NOW());

-- 4. Thực thi lại câu truy vấn để chụp ảnh dải tích xanh kèm số liệu nhảy tự động
SELECT 
    w.WarehouseName AS `Tên Kho Bãi`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    itt.TypeName AS `Mục Đích Giao Dịch`,
    SUM(CASE WHEN it.QuantityChange > 0 THEN it.QuantityChange ELSE 0 END) AS `Tổng Nhập Kho (Bao)`,
    SUM(CASE WHEN it.QuantityChange < 0 THEN ABS(it.QuantityChange) ELSE 0 END) AS `Tổng Xuất Kho (Bao)`,
    SUM(it.QuantityChange) AS `Biến Động Thuần (Net)`
FROM `InventoryTransactions` it
JOIN `InventoryItems` ii ON it.ItemID = ii.ItemID
JOIN `Products` p ON ii.ProductID = p.ProductID
JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
LEFT JOIN `InventoryTransactionTypes` itt ON it.TransactionTypeID = itt.TransactionTypeID
WHERE ii.ItemID = @TestItemID
GROUP BY w.WarehouseName, p.ProductName, itt.TypeName;


-- ===================================================================================================================
-- INVENTORY TRACKING - VIEW 2.3: Tạo Báo cáo / View theo dõi trạng thái tồn kho thời gian thực (Real-time Inventory)
-- ===================================================================================================================
USE dms_fertilizer;

-- Xóa view cũ nếu đã tồn tại để tránh xung đột cấu trúc
DROP VIEW IF EXISTS vw_InventoryStatus;

CREATE VIEW vw_InventoryStatus AS
SELECT 
    ii.ItemID AS `Mã Dòng Tồn Kho`,
    p.ProductID AS `Mã Sản Phẩm`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    IFNULL(c.CategoryName, 'Chưa phân loại') AS `Danh Mục`,
    w.WarehouseName AS `Tên Kho Bãi`,
    l.LocationName AS `Vùng Miền / Địa Điểm`,
    FORMAT(ii.Quantity, 0) AS `Số Lượng Tồn Hiện Tại`,
    FORMAT(ii.MinStockLevel, 0) AS `Mức Tối Thiểu`,
    CASE 
        -- Phải đưa điều kiện bằng 0 lên đầu tiên để chặn bẫy logic
        WHEN ii.Quantity = 0 THEN '❌ HẾT HÀNG HOÀN TOÀN'
        WHEN ii.Quantity > 0 AND ii.Quantity <= ii.MinStockLevel THEN '⚠️ SẮP HẾT HÀNG (LOW)'
        ELSE '✅ TỒN KHO AN TOÀN'
    END AS `Trạng Thái Tồn Kho`,
    DATE_FORMAT(ii.UpdatedAt, '%d/%m/%Y %H:%i') AS `Cập Nhật Cuối Cùng`
FROM `InventoryItems` ii
INNER JOIN `Products` p ON ii.ProductID = p.ProductID
LEFT JOIN `Categories` c ON p.CategoryID = c.CategoryID
INNER JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
LEFT JOIN `Locations` l ON w.LocationID = l.LocationID
WHERE ii.IsDeleted = FALSE 
  AND p.IsDeleted = FALSE 
  AND w.IsDeleted = FALSE;
  
-- ============================================================================
-- KỊCH BẢN KIỂM THỬ VW_INVENTORYSTATUS (TEST SCRIPT)
-- ============================================================================
USE dms_fertilizer;

-- 1. Truy vấn toàn bộ tình trạng kho bãi thông qua View ảo
SELECT * FROM vw_InventoryStatus;

-- 2. Thử nghiệm lọc nhanh: Chỉ in ra danh sách các sản phẩm đang rơi vào tình trạng báo động
SELECT * FROM vw_InventoryStatus 
WHERE `Trạng Thái Tồn Kho` IN ('❌ HẾT HÀNG HOÀN TOÀN', '⚠️ SẮP HẾT HÀNG (LOW)');


-- =====================================================================
-- INVENTORY TRACKING - QUERY 2.4: Phân tích xu hướng biến động tồn kho 
-- =====================================================================
USE dms_fertilizer;

WITH InventoryTrend AS (
    SELECT 
        w.WarehouseName AS `Tên Kho Bãi`,
        p.ProductID AS `Mã Sản Phẩm`,
        p.ProductName AS `Tên Sản Phẩm Phân Bón`,
        it.QuantityChange AS `Lượng Biến Động Lần Này`,
        it.CreatedAt,
        -- Bọc IFNULL ngay tại đây để ép giá trị NULL lùi quá khứ về số 0 lập tức cho Query tổng
        IFNULL(
            LAG(it.QuantityChange) OVER (
                PARTITION BY ii.ItemID 
                ORDER BY it.CreatedAt ASC
            ), 
            0
        ) AS `Lượng Biến Động Lần Trước`,
        CASE 
            WHEN it.QuantityChange > 0 THEN '📈 ĐANG TĂNG TRƯỞNG (NHẬP KHO)'
            WHEN it.QuantityChange < 0 THEN '📉 ĐANG TIÊU THỤ (XUẤT KHO)'
            ELSE '➡️ ỔN ĐỊNH'
        END AS `Xu Hướng Giao Dịch`
    FROM `InventoryTransactions` it
    JOIN `InventoryItems` ii ON it.ItemID = ii.ItemID
    JOIN `Products` p ON ii.ProductID = p.ProductID
    JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
    WHERE ii.IsDeleted = FALSE AND p.IsDeleted = FALSE
)
SELECT 
    `Tên Kho Bãi`,
    `Mã Sản Phẩm`,
    `Tên Sản Phẩm Phân Bón`,
    DATE_FORMAT(CreatedAt, '%d/%m/%Y %H:%i') AS `Mốc Thời Gian`,
    FORMAT(`Lượng Biến Động Lần Trước`, 0) AS `Lượng Biến Động Lần Trước`,
    FORMAT(`Lượng Biến Động Lần Này`, 0) AS `Lượng Biến Động Lần Này`,
    `Xu Hướng Giao Dịch`
FROM InventoryTrend
WHERE `Xu Hướng Giao Dịch` IN ('📉 ĐANG TIÊU THỤ (XUẤT KHO)', '📈 ĐANG TĂNG TRƯỞNG (NHẬP KHO)')
ORDER BY `Tên Sản Phẩm Phân Bón` ASC, CreatedAt DESC;


-- ==============================================
-- KỊCH BẢN KIỂM THỬ PHÂN TÍCH XU HƯỚNG TRENDING 
-- ==============================================
USE dms_fertilizer;

-- 1. Bốc ngẫu nhiên ID dòng tồn kho của sản phẩm số 1 để tiến hành thí nghiệm
SET @TestItemID = (SELECT ItemID FROM `InventoryItems` LIMIT 1);
SET @TypeID = (SELECT TransactionTypeID FROM `InventoryTransactionTypes` LIMIT 1);
SET @TypeID = IFNULL(@TypeID, 1);

-- 2. Giả lập chuỗi 3 giao dịch liên tiếp theo dòng thời gian cách nhau để tạo vết cho LAG()
INSERT INTO `InventoryTransactions` (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
VALUES (@TestItemID, @TypeID, 1000, 'Giao dịch mẫu 1: Nhập tổng kho đầu mùa', NOW() - INTERVAL 3 HOUR);

INSERT INTO `InventoryTransactions` (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
VALUES (@TestItemID, @TypeID, -150, 'Giao dịch mẫu 2: Đại lý rút hàng đợt 1', NOW() - INTERVAL 2 HOUR);

INSERT INTO `InventoryTransactions` (ItemID, TransactionTypeID, QuantityChange, Reason, CreatedAt)
VALUES (@TestItemID, @TypeID, -400, 'Giao dịch mẫu 3: Đại lý rút hàng dồn dập đợt 2', NOW() - INTERVAL 1 HOUR);

-- 3. Thực thi câu truy vấn kiểm thừ đối soát 
WITH InventoryTrend AS (
    SELECT 
        w.WarehouseName AS `Tên Kho Bãi`,
        p.ProductName AS `Tên Sản Phẩm Phân Bón`,
        it.QuantityChange AS `Lượng Biến Động Lần Này`,
        it.CreatedAt,
        
        IFNULL(
            LAG(it.QuantityChange) OVER (
                PARTITION BY ii.ItemID 
                ORDER BY it.CreatedAt ASC
            ), 
            0
        ) AS `Lượng Biến Động Lần Trước`,
        CASE 
            WHEN it.QuantityChange > 0 THEN '📈 ĐANG TĂNG TRƯỞNG (NHẬP KHO)'
            WHEN it.QuantityChange < 0 THEN '📉 ĐANG TIÊU THỤ (XUẤT KHO)'
            ELSE '➡️ ỔN ĐỊNH'
        END AS `Xu Hướng Giao Dịch`
    FROM `InventoryTransactions` it
    JOIN `InventoryItems` ii ON it.ItemID = ii.ItemID
    JOIN `Products` p ON ii.ProductID = p.ProductID
    JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
)
SELECT 
    `Tên Kho Bãi`,
    `Tên Sản Phẩm Phân Bón`,
    DATE_FORMAT(CreatedAt, '%d/%m/%Y %H:%i') AS `Mốc Thời Gian`,
    FORMAT(`Lượng Biến Động Lần Trước`, 0) AS `Lượng Biến Động Lần Trước`,
    FORMAT(`Lượng Biến Động Lần Này`, 0) AS `Lượng Biến Động Lần Này`,
    `Xu Hướng Giao Dịch`
FROM InventoryTrend
WHERE `Xu Hướng Giao Dịch` IN ('📉 ĐANG TIÊU THỤ (XUẤT KHO)', '📈 ĐANG TĂNG TRƯỞNG (NHẬP KHO)')
ORDER BY CreatedAt DESC;


-- ====================================================================================================================
-- INVENTORY TRACKING - TRIGGER 2.5: Tự động phát hiện hàng dưới mức an toàn và gửi thông báo cho Quản lý kho (RoleID = 3)
-- ====================================================================================================================
USE dms_fertilizer;

DROP TRIGGER IF EXISTS trg_LowStockNotification;

DELIMITER $$

CREATE TRIGGER trg_LowStockNotification
AFTER UPDATE ON `InventoryItems`
FOR EACH ROW
BEGIN
    DECLARE v_UnreadStatusID INT DEFAULT NULL;

    -- Kiểm tra điều kiện: Nếu số lượng tồn kho mới tụt xuống dưới hoặc bằng mức tối thiểu
    -- và trước đó nó đang ở mức an toàn (hoặc có sự sụt giảm thực tế)
    IF (NEW.Quantity <= NEW.MinStockLevel AND NEW.Quantity < OLD.Quantity) THEN
        
        -- Dò tìm ID trạng thái thông báo "Chưa đọc" hợp lệ đầu tiên từ bảng danh mục
        SELECT NotifStatusID INTO v_UnreadStatusID FROM `NotificationStatuses` LIMIT 1;
        
        -- SỬA LỖI CÚ PHÁP TẠI ĐÂY: Nếu biến bị trống (NULL) thì gán mặc định bằng 1
        IF v_UnreadStatusID IS NULL THEN
            SET v_UnreadStatusID = 1; -- Giá trị dự phòng an toàn
        END IF;

        -- Tiến hành chèn thông báo đích danh cho mọi tài khoản thuộc nhóm Quản lý kho
        INSERT INTO `Notifications` (UserID, NotifStatusID, Message, IsDeleted, CreatedAt, UpdatedAt)
        SELECT 
            ur.UserID,
            v_UnreadStatusID,  -- Trạng thái: Chưa đọc
            CONCAT('⚠️ CẢNH BÁO TỒN KHO: Sản phẩm [', p.ProductName, '] tại [', w.WarehouseName, 
                   '] đã giảm xuống còn ', FORMAT(NEW.Quantity, 0), ' bao (Mức tối thiểu quy định: ', 
                   FORMAT(NEW.MinStockLevel, 0), ' bao). Vui lòng điều phối nhập hàng gấp!'),
            FALSE,
            NOW(),
            NOW()
        FROM `UserRoles` ur
        INNER JOIN `Products` p ON p.ProductID = NEW.ProductID
        INNER JOIN `Warehouses` w ON w.WarehouseID = NEW.WarehouseID
        -- Lọc ra đúng các User giữ vai trò Quản lý kho (RoleID = 3) theo sơ đồ phân quyền
        JOIN Roles r ON ur.RoleID = r.RoleID
        WHERE r.RoleName LIKE '%Warehouse%'
           OR r.RoleName LIKE '%Inventory%'
           OR r.RoleName LIKE '%Kho%';
    END IF;
END $$

DELIMITER ;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ TRIGGER 2.5 (TEST SCRIPT AUTOMATION)
-- ============================================================================
USE dms_fertilizer;

-- 1. Tìm một dòng mặt hàng đang còn nhiều bao (> 5 bao) để chuẩn bị làm thí nghiệm hạ kho tiếp
-- Tớ chủ động đổi điều kiện lọc khác đi để ép hệ thống nhận diện một sự thay đổi mới tinh
SET @TestItemID = (SELECT ItemID FROM `InventoryItems` WHERE Quantity > 5 ORDER BY ItemID DESC LIMIT 1);

-- 2. KÍCH HOẠT TRIGGER: Ép số lượng tồn kho tụt tiếp xuống còn mức cực thấp (2 bao)
UPDATE `InventoryItems` 
SET Quantity = 2, MinStockLevel = 100, UpdatedAt = NOW() 
WHERE ItemID = @TestItemID;

-- 3. ĐỐI SOÁT KẾT QUẢ: Chắc chắn bảng Notifications sẽ bung dữ liệu ra màn hình
SELECT 
    NotificationID AS `Mã Thông Báo`, 
    UserID AS `Mã Người Nhận`, 
    Message AS `Nội Dung Cảnh Báo ERP`, 
    DATE_FORMAT(CreatedAt, '%d/%m/%Y %H:%i:%s') AS `Thời Gian Nhận`
FROM `Notifications` 
ORDER BY CreatedAt DESC 
LIMIT 1;
-- ====================================================================================================================
-- INVENTORY TRACKING - QUERY 2.5.1: Lọc tồn kho theo trạng thái Sắp hết hàng và Hết hàng
-- ====================================================================================================================
USE dms_fertilizer;

SELECT 
    w.WarehouseID AS `Mã Kho`,
    w.WarehouseName AS `Tên Kho Bãi`,
    l.LocationName AS `Vùng Miền / Địa Điểm`,
    p.ProductID AS `Mã Sản Phẩm`,
    p.ProductName AS `Tên Sản Phẩm Phân Bón`,
    ii.Quantity AS `Số Lượng Tồn Hiện Tại`,
    ii.MinStockLevel AS `Mức Tồn Tối Thiểu`,
    CASE 
        WHEN ii.Quantity = 0 THEN '❌ HẾT HÀNG'
        WHEN ii.Quantity > 0 AND ii.Quantity <= ii.MinStockLevel THEN '⚠️ SẮP HẾT HÀNG'
    END AS `Trạng Thái Tồn Kho`
FROM `InventoryItems` ii
JOIN `Products` p ON ii.ProductID = p.ProductID
JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
LEFT JOIN `Locations` l ON w.LocationID = l.LocationID
WHERE ii.IsDeleted = FALSE
  AND p.IsDeleted = FALSE
  AND w.IsDeleted = FALSE
  AND (
        ii.Quantity = 0
        OR (ii.Quantity > 0 AND ii.Quantity <= ii.MinStockLevel)
      )
ORDER BY 
    CASE 
        WHEN ii.Quantity  = 0 THEN 1
        ELSE 2
    END,
    ii.Quantity ASC;
    -- Lọc riêng các sản phẩm hết hàng
SELECT * 
FROM vw_InventoryStatus
WHERE `Trạng Thái Tồn Kho` = '❌ HẾT HÀNG HOÀN TOÀN';
-- Lọc riêng các sản phẩm sắp hết hàng
SELECT * 
FROM vw_InventoryStatus
WHERE `Trạng Thái Tồn Kho` = '⚠️ SẮP HẾT HÀNG (LOW)';

-- ============================================================================
-- INVENTORY TRACKING & ANALYTICS - QUERY 2.6: Top 10 sản phẩm phân bón tiêu thụ nhiều nhất kèm đường trung bình động 7 ngày
-- ============================================================================
USE dms_fertilizer;

-- CTE 1: Tính tổng sản lượng tiêu thụ thực tế của từng sản phẩm theo từng ngày
WITH DailyConsumption AS (
    SELECT 
        DATE(o.OrderDate) AS SaleDate,
        p.ProductID,
        p.ProductName,
        SUM(od.Quantity) AS DailyQuantity
    FROM `Orders` o
    JOIN `OrderDetails` od ON o.OrderID = od.OrderID AND od.IsDeleted = FALSE
    JOIN `Products` p ON od.ProductID = p.ProductID
    WHERE o.IsDeleted = FALSE
    GROUP BY DATE(o.OrderDate), p.ProductID, p.ProductName
),

-- CTE 2: Tính tổng sản lượng từ trước đến nay của mỗi sản phẩm để xếp hạng RANK chính xác
ProductTotalSales AS (
    SELECT 
        ProductID,
        SUM(DailyQuantity) AS LifetimeSales,
        DENSE_RANK() OVER (ORDER BY SUM(DailyQuantity) DESC) AS ConsumptionRank
    FROM DailyConsumption
    GROUP BY ProductID
),

-- CTE 3: Tích hợp đường trung bình động (Moving Average 7 ngày) dựa trên chuỗi thời gian tiêu thụ
MovingAvg AS (
    SELECT 
        dc.SaleDate,
        dc.ProductID,
        dc.ProductName,
        dc.DailyQuantity,
        -- Thuật toán hàm cửa sổ Window Function tính trung bình động 7 ngày (6 ngày trước + ngày hiện tại)
        ROUND(AVG(dc.DailyQuantity) OVER (
            PARTITION BY dc.ProductID 
            ORDER BY dc.SaleDate ASC
            ROWS BETWEEN 6 PRECEDING AND CURRENT ROW
        ), 1) AS MA7Day,
        pts.ConsumptionRank
    FROM DailyConsumption dc
    JOIN ProductTotalSales pts ON dc.ProductID = pts.ProductID
)

-- TRUY VẤN ĐẦU RA CHÍNH XÁC TOP 10 (Sử dụng LIMIT thay cho TOP)
SELECT 
    ConsumptionRank AS `Xếp Hạng Tiêu Thụ`,
    DATE_FORMAT(SaleDate, '%d/%m/%Y') AS `Ngày Ghi Nhận`,
    ProductID AS `Mã Sản Phẩm`,
    ProductName AS `Tên Sản Phẩm Phân Bón`,
    FORMAT(DailyQuantity, 0) AS `Sản Lượng Bán Trong Ngày (Bao)`,
    FORMAT(MA7Day, 1) AS `Trung Bình Động 7 Ngày (MA7)`
FROM MovingAvg
WHERE ConsumptionRank <= 10
ORDER BY ConsumptionRank ASC, SaleDate DESC
LIMIT 10;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ THUẬT TOÁN DOANH SỐ MOVING AVERAGE
-- ============================================================================
USE dms_fertilizer;

-- 1. CHỌN SẢN PHẨM THỬ NGHIỆM: Bốc mã sản phẩm đầu tiên trong danh mục
SET @TestProductID = (SELECT ProductID FROM `Products` LIMIT 1);


-- 2. TẠO CHUỖI THỜI GIAN: Tạo 3 đơn hàng ở 3 ngày khác nhau để tạo chuỗi lịch sử cho đường MA7
-- Đơn hàng ngày số 1: Ngày hôm kia
INSERT INTO `Orders` (CustomerID, SaleRepID, OrderDate, OrderStatusID, PaymentStatusID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (
    (SELECT CustomerID FROM `Customers` LIMIT 1), 
    (SELECT UserID FROM `Users` LIMIT 1), 
    NOW() - INTERVAL 2 DAY, 1, 1, FALSE, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY
);
SET @OrderID_Day1 = LAST_INSERT_ID();

-- Đơn hàng ngày số 2: Ngày hôm qua
INSERT INTO `Orders` (CustomerID, SaleRepID, OrderDate, OrderStatusID, PaymentStatusID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (
    (SELECT CustomerID FROM `Customers` LIMIT 1), 
    (SELECT UserID FROM `Users` LIMIT 1), 
    NOW() - INTERVAL 1 DAY, 1, 1, FALSE, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY
);
SET @OrderID_Day2 = LAST_INSERT_ID();

-- Đơn hàng ngày số 3: Ngày hôm nay
INSERT INTO `Orders` (CustomerID, SaleRepID, OrderDate, OrderStatusID, PaymentStatusID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (
    (SELECT CustomerID FROM `Customers` LIMIT 1), 
    (SELECT UserID FROM `Users` LIMIT 1), 
    NOW(), 1, 1, FALSE, NOW(), NOW()
);
SET @OrderID_Day3 = LAST_INSERT_ID();


-- 3. NẠP SẢN LƯỢNG TIÊU THỤ: Chèn chi tiết giao dịch vào 3 đơn hàng riêng biệt (Lách sạch Unique Index)
-- Ngày thứ 1: Tiêu thụ 100 bao
INSERT INTO `OrderDetails` (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@OrderID_Day1, @TestProductID, 100, 15000, FALSE, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY);

-- Ngày thứ 2: Tiêu thụ 200 bao
INSERT INTO `OrderDetails` (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@OrderID_Day2, @TestProductID, 200, 15000, FALSE, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

-- Ngày thứ 3: Tiêu thụ 300 bao
INSERT INTO `OrderDetails` (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@OrderID_Day3, @TestProductID, 300, 15000, FALSE, NOW(), NOW());


-- 4. THỰC THI TRUY VẤN ĐỐI SOÁT: Tính toán thuật toán hàm cửa sổ Moving Average 7 ngày
WITH DailyConsumption AS (
    SELECT 
        DATE(o.OrderDate) AS SaleDate, 
        p.ProductID, 
        p.ProductName, 
        SUM(od.Quantity) AS DailyQuantity
    FROM `Orders` o
    JOIN `OrderDetails` od ON o.OrderID = od.OrderID AND od.IsDeleted = FALSE
    JOIN `Products` p ON od.ProductID = p.ProductID
    WHERE o.IsDeleted = FALSE
    GROUP BY DATE(o.OrderDate), p.ProductID, p.ProductName
),
ProductTotalSales AS (
    SELECT 
        ProductID, 
        SUM(DailyQuantity) AS LifetimeSales,
        DENSE_RANK() OVER (ORDER BY SUM(DailyQuantity) DESC) AS ConsumptionRank
    FROM DailyConsumption 
    GROUP BY ProductID
),
MovingAvg AS (
    SELECT 
        dc.SaleDate, 
        dc.ProductID, 
        dc.ProductName AS `Tên Sản Phẩm Phân Bón`, -- Fix lỗi 1054 bằng cách gán Alias chuẩn tại đây
        dc.DailyQuantity,
        -- Tính trung bình động tịnh tiến
        ROUND(AVG(dc.DailyQuantity) OVER (
            PARTITION BY dc.ProductID 
            ORDER BY dc.SaleDate ASC 
            ROWS BETWEEN 6 PRECEDING AND CURRENT ROW
        ), 1) AS MA7Day,
        pts.ConsumptionRank
    FROM DailyConsumption dc
    JOIN ProductTotalSales pts ON dc.ProductID = pts.ProductID
)
SELECT 
    ConsumptionRank AS `Hạng Tổng`,
    DATE_FORMAT(SaleDate, '%d/%m/%Y') AS `Ngày Ghi Nhận`,
    `Tên Sản Phẩm Phân Bón`,
    FORMAT(DailyQuantity, 0) AS `Sản Lượng Bán Trong Ngày (Bao)`,
    FORMAT(MA7Day, 1) AS `Đường MA 7 Ngày`
FROM MovingAvg
WHERE ProductID = @TestProductID
ORDER BY SaleDate DESC;

-- ============================================================================
						-- ROUTE PLANNING AND OPTIMIZATION --
-- ============================================================================
-- QUERY 3.1: Báo cáo thống kê hiệu suất khai thác đội xe giao hàng và tổng quãng đường chạy
USE dms_fertilizer;

SELECT 
    v.VehicleID AS `Mã Xe`,
    v.LicensePlate AS `Biển Kiểm Soát`,
    CONCAT(FORMAT(v.Capacity, 0), ' kg') AS `Tải Trọng Thiết Kế`,
    COUNT(DISTINCT va.AssignmentID) AS `Tổng Số Chuyến Đã Chạy`,
    FORMAT(COALESCE(SUM(r.TotalDistance), 0), 1) AS `Tổng Quãng Đường (km)`,
    -- Sử dụng NULLIF để chặn đứng hoàn toàn lỗi Division by Zero khi số chuyến bằng 0
    COALESCE(
        ROUND(
            COALESCE(SUM(r.TotalDistance), 0) / NULLIF(COUNT(DISTINCT va.AssignmentID), 0), 
            1
        ), 
        0.0
    ) AS `Quãng Đường Trung Bình / Chuyến (km)`
FROM `Vehicles` v
LEFT JOIN `VehicleAssignments` va ON v.VehicleID = va.VehicleID AND va.IsDeleted = FALSE
LEFT JOIN `RoutePlans` rp ON va.PlanID = rp.PlanID AND rp.IsDeleted = FALSE
LEFT JOIN `Routes` r ON rp.RouteID = r.RouteID AND r.IsDeleted = FALSE
WHERE v.IsDeleted = FALSE
GROUP BY v.VehicleID, v.LicensePlate, v.Capacity
ORDER BY COALESCE(SUM(r.TotalDistance), 0) DESC, `Tổng Số Chuyến Đã Chạy` DESC;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ PHÂN HỆ LOGISTICS FLEET PERFORMANCE
-- ============================================================================
USE dms_fertilizer;

-- 1. GIẢ LẬP XE NẰM BÃI: Chèn một chiếc xe tải mới tinh chưa phân lịch chạy
INSERT INTO `Vehicles` (LicensePlate, Capacity, IsDeleted, CreatedAt, UpdatedAt)
VALUES ('29C-999.99', 5000, FALSE, NOW(), NOW());
SET @NewVehicleID = LAST_INSERT_ID();

-- 2. GIẢ LẬP XE CHẠY THỰC TẾ: Lấy ra một RoutePlan và phân xe chạy tuyến
SET @SamplePlanID = (SELECT PlanID FROM `RoutePlans` LIMIT 1);
SET @ExistVehicleID = (SELECT VehicleID FROM `Vehicles` WHERE VehicleID <> @NewVehicleID LIMIT 1);

-- Phân cho xe hiện tại chạy chuyến
INSERT INTO `VehicleAssignments` (VehicleID, PlanID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@ExistVehicleID, @SamplePlanID, FALSE, NOW(), NOW());

-- 3. THỰC THI TRUY VẤN ĐỐI SOÁT: Xe mới '29C-999.99' phải hiện số 0 thay vì báo lỗi hệ thống
SELECT 
    v.LicensePlate AS `Biển Kiểm Soát`,
    COUNT(DISTINCT va.AssignmentID) AS `Số Chuyến`,
    FORMAT(COALESCE(SUM(r.TotalDistance), 0), 1) AS `Tổng Đường Chạy (km)`,
    COALESCE(ROUND(COALESCE(SUM(r.TotalDistance), 0) / NULLIF(COUNT(DISTINCT va.AssignmentID), 0), 1), 0.0) AS `Trung Bình/Chuyến`
FROM `Vehicles` v
LEFT JOIN `VehicleAssignments` va ON v.VehicleID = va.VehicleID AND va.IsDeleted = FALSE
LEFT JOIN `RoutePlans` rp ON va.PlanID = rp.PlanID
LEFT JOIN `Routes` r ON rp.RouteID = r.RouteID
WHERE v.IsDeleted = FALSE
GROUP BY v.VehicleID, v.LicensePlate
ORDER BY `Tổng Đường Chạy (km)` DESC;


-- ====================================================================================================================================
-- LOGISTICS & TRANSPORTATION MANAGEMENT - QUERY 3.2: Báo cáo theo dõi chi tiết lộ trình di chuyển và danh sách đơn hàng cần giao
-- ====================================================================================================================================
USE dms_fertilizer;

SELECT 
    va.AssignmentID AS `Mã Chuyến Xe`,
    v.LicensePlate AS `Biển Kiểm Soát`,
    IFNULL(u.FullName, 'Chưa chỉ định tài xế') AS `Tài Xế Phụ Trách`,
    IFNULL(rs.StopOrder, 1) AS `Thứ Tự Điểm Dừng`,
    o.OrderID AS `Mã Đơn Hàng Giao`,
    c.CustomerName AS `Tên Đại Lý / Khách Hàng`,
    c.Phone AS `Số Điện Thoại`,
    c.Address AS `Địa Chỉ Giao Hàng`,
    DATE_FORMAT(o.OrderDate, '%d/%m/%Y') AS `Ngày Lập Đơn`,
    DATE_FORMAT(rs.EstimatedArrival, '%d/%m/%Y %H:%i') AS `Dự Kiến Đến`,
    DATE_FORMAT(rs.ActualArrival, '%d/%m/%Y %H:%i') AS `Thực Tế Đến`
FROM `VehicleAssignments` va
INNER JOIN `Vehicles` v ON va.VehicleID = v.VehicleID
LEFT JOIN `Users` u ON va.DriverID = u.UserID 
INNER JOIN `AssignmentDetails` ad ON va.AssignmentID = ad.AssignmentID
INNER JOIN `Orders` o ON ad.OrderID = o.OrderID
INNER JOIN `Customers` c ON o.CustomerID = c.CustomerID
-- Đổi sang bắt cặp trực tiếp bằng AssignmentID để khớp với Database trên máy bạn
LEFT JOIN `RouteStops` rs ON va.AssignmentID = rs.AssignmentID 
WHERE va.IsDeleted = FALSE  
  AND o.IsDeleted = FALSE
ORDER BY `Mã Chuyến Xe` ASC, `Thứ Tự Điểm Dừng` ASC;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ QUERY 3.2 (BẢN CHUẨN HÓA THEO KHÓA ASSIGNMENTID)
-- ============================================================================
USE dms_fertilizer;

-- 1. CHUẨN BỊ DỮ LIỆU NỀN: Lấy ra các mã ID đang có sẵn trong hệ thống của bạn
SET @SampleVehicleID = (SELECT VehicleID FROM `Vehicles` WHERE IsDeleted = FALSE LIMIT 1);
SET @SampleDriverID = (SELECT UserID FROM `Users` LIMIT 1);
SET @SampleOrderID = (SELECT OrderID FROM `Orders` WHERE IsDeleted = FALSE LIMIT 1);

-- 2. GIẢ LẬP TẠO MỘT CHUYẾN XE MỚI TINH
INSERT INTO `VehicleAssignments` (VehicleID, DriverID, PlanID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@SampleVehicleID, @SampleDriverID, 1, FALSE, NOW(), NOW());
SET @NewAssignmentID = LAST_INSERT_ID();

-- 3. NẠP ĐƠN HÀNG VÀO CHUYẾN XE VỪA TẠO
INSERT INTO `AssignmentDetails` (AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt)
VALUES (@NewAssignmentID, @SampleOrderID, FALSE, NOW(), NOW());

-- 4. GIẢ LẬP TẠO ĐIỂM DỪNG LỘ TRÌNH (Bắt cặp chuẩn theo AssignmentID trên máy bạn)
-- Điểm dừng số 1: Đến lúc 8h sáng, thực tế đến lúc 8h05
INSERT INTO `RouteStops` (AssignmentID, StopOrder, EstimatedArrival, ActualArrival, CreatedAt, UpdatedAt)
VALUES (@NewAssignmentID, 1, NOW() + INTERVAL 8 HOUR, NOW() + INTERVAL 8 HOUR + INTERVAL 5 MINUTE, NOW(), NOW());


-- 5. THỰC THI TRUY VẤN ĐỐI SOÁT ĐẦU RA ĐÍCH DANH CHUYẾN XE VỪA TEST
SELECT 
    va.AssignmentID AS `Mã Chuyến Xe`,
    v.LicensePlate AS `Biển Kiểm Soát`,
    IFNULL(u.FullName, 'Chưa chỉ định tài xế') AS `Tài Xế Phụ Trách`,
    IFNULL(rs.StopOrder, 1) AS `Thứ Tự Điểm Dừng`,
    o.OrderID AS `Mã Đơn Hàng Giao`,
    c.CustomerName AS `Tên Đại Lý / Khách Hàng`,
    c.Phone AS `Số Điện Thoại`,
    c.Address AS `Địa Chỉ Giao Hàng`,
    DATE_FORMAT(o.OrderDate, '%d/%m/%Y') AS `Ngày Lập Đơn`,
    DATE_FORMAT(rs.EstimatedArrival, '%d/%m/%Y %H:%i') AS `Dự Kiến Đến`,
    DATE_FORMAT(rs.ActualArrival, '%d/%m/%Y %H:%i') AS `Thực Tế Đến`
FROM `VehicleAssignments` va
INNER JOIN `Vehicles` v ON va.VehicleID = v.VehicleID
LEFT JOIN `Users` u ON va.DriverID = u.UserID 
INNER JOIN `AssignmentDetails` ad ON va.AssignmentID = ad.AssignmentID
INNER JOIN `Orders` o ON ad.OrderID = o.OrderID
INNER JOIN `Customers` c ON o.CustomerID = c.CustomerID
LEFT JOIN `RouteStops` rs ON va.AssignmentID = rs.AssignmentID 
WHERE va.AssignmentID = @NewAssignmentID;


-- ===================================================================================================================================
-- LOGISTICS & TRANSPORTATION MANAGEMENT - QUERY 3.3:Báo cáo phân tích tối ưu hóa hiệu suất lộ trình và phân nhóm trạng thái tuyến
-- ===================================================================================================================================
USE dms_fertilizer;

-- CTE 1: Tính toán sản lượng phân bón thực tế của từng đơn hàng (Chặn đứng lỗi nhân chéo)
WITH OrderWeights AS (
    SELECT 
        OrderID, 
        SUM(Quantity) AS OrderTotalItems 
    FROM `OrderDetails` 
    WHERE IsDeleted = FALSE 
    GROUP BY OrderID
),

-- CTE 2: Kết nối luồng Logistics và đánh giá chỉ số hiệu suất từng tuyến đường
RouteAnalysis AS (
    SELECT 
        r.RouteID,
        IFNULL(rt.TypeName, 'Chưa phân loại') AS TypeName,
        l1.LocationName AS StartLocation,
        l2.LocationName AS EndLocation,
        r.TotalDistance,
        COUNT(DISTINCT ad.OrderID) AS OrdersInRoute,
        COALESCE(SUM(ow.OrderTotalItems), 0) AS TotalItems,
        -- Tính quãng đường tiêu hao trên mỗi đơn hàng
        ROUND(r.TotalDistance / NULLIF(COUNT(DISTINCT ad.OrderID), 0), 1) AS DistancePerOrder,
        -- Xếp hạng hiệu suất: Quãng đường trên mỗi đơn hàng càng THẤP thì hạng càng CAO (Tối ưu nhất)
        DENSE_RANK() OVER (
            PARTITION BY r.RouteTypeID 
            ORDER BY (r.TotalDistance / NULLIF(COUNT(DISTINCT ad.OrderID), 0)) ASC
        ) AS EfficiencyRank
    FROM `Routes` r
    LEFT JOIN `RouteTypes` rt ON r.RouteTypeID = rt.RouteTypeID
    LEFT JOIN `Locations` l1 ON r.StartLocationID = l1.LocationID
    LEFT JOIN `Locations` l2 ON r.EndLocationID = l2.LocationID
    LEFT JOIN `RoutePlans` rp ON r.RouteID = rp.RouteID AND rp.IsDeleted = FALSE
    LEFT JOIN `VehicleAssignments` va ON rp.PlanID = va.PlanID AND va.IsDeleted = FALSE
    LEFT JOIN `AssignmentDetails` ad ON va.AssignmentID = ad.AssignmentID AND ad.IsDeleted = FALSE
    LEFT JOIN OrderWeights ow ON ad.OrderID = ow.OrderID
    WHERE r.IsDeleted = FALSE
    GROUP BY r.RouteID, rt.TypeName, l1.LocationName, l2.LocationName, r.TotalDistance, r.RouteTypeID
)

-- TRUY VẤN ĐẦU RA PHÂN NHÓM LOGISTICS ĐỒNG BỘ TIẾNG VIỆT
SELECT 
    EfficiencyRank AS `Hạng Hiệu Suất`,
    RouteID AS `Mã Tuyến Lộ Trình`,
    TypeName AS `Loại Hình Tuyến`,
    CONCAT(StartLocation, ' ➡️ ', EndLocation) AS `Lộ Trình Di Chuyển`,
    CONCAT(FORMAT(TotalDistance, 0), ' km') AS `Tổng Quãng Đường`,
    OrdersInRoute AS `Số Đơn Hàng Giao`,
    FORMAT(TotalItems, 0) AS `Tổng Sản Lượng (Bao)`,
    IFNULL(CONCAT(DistancePerOrder, ' km/Đơn'), '---') AS `Suất Tiêu Hao (km/Đơn)`,
    CASE 
        WHEN DistancePerOrder IS NULL THEN '⚠️ XE CHƯA CHẠY (NO DATA)'
        WHEN EfficiencyRank <= 2 THEN '✅ TỐI ƯU (EFFICIENT)'
        WHEN EfficiencyRank <= 4 THEN '➡️ TRUNG BÌNH (AVERAGE)'
        ELSE '❌ CẦN TỐI ƯU HÓA (POOR)'
    END AS `Trạng Thái Tuyến Đường`
FROM RouteAnalysis
ORDER BY TypeName ASC, EfficiencyRank ASC;

-- ============================================================================
-- KỊCH BẢN KIỂM THỬ ĐÁNH GIÁ HIỆU SUẤT TUYẾN ĐƯỜNG (TEST SCRIPT AUTOMATION)
-- ============================================================================
USE dms_fertilizer;

-- 1. CHUẨN BỊ TUYẾN ĐƯỜNG MẪU: Lấy ra RouteTypeID đầu tiên của hệ thống
SET @SampleRouteType = (SELECT RouteTypeID FROM `RouteTypes` LIMIT 1);
SET @SampleRouteType = IFNULL(@SampleRouteType, 1);


-- 2. TẠO 2 TUYẾN ĐƯỜNG MỚI TINH (Sử dụng INSERT IGNORE và dịch mốc OFFSET để tránh lỗi 1062)
-- Tuyến A (120 km): Đi từ địa điểm 1 đến địa điểm cách top cuối 2 dòng
INSERT IGNORE INTO `Routes` (RouteTypeID, StartLocationID, EndLocationID, TotalDistance, IsDeleted, CreatedAt, UpdatedAt)
VALUES (
    @SampleRouteType, 
    (SELECT LocationID FROM `Locations` LIMIT 1), 
    (SELECT LocationID FROM `Locations` ORDER BY LocationID DESC LIMIT 1 OFFSET 2), 
    120, FALSE, NOW(), NOW()
);
-- Dò tìm chính xác ID của tuyến vừa xử lý để gán biến
SET @RouteA = (SELECT RouteID FROM `Routes` WHERE RouteTypeID = @SampleRouteType AND StartLocationID = (SELECT LocationID FROM `Locations` LIMIT 1) AND EndLocationID = (SELECT LocationID FROM `Locations` ORDER BY LocationID DESC LIMIT 1 OFFSET 2) LIMIT 1);

-- Tuyến B (550 km): Đi từ địa điểm 1 đến địa điểm cách top cuối 3 dòng
INSERT IGNORE INTO `Routes` (RouteTypeID, StartLocationID, EndLocationID, TotalDistance, IsDeleted, CreatedAt, UpdatedAt)
VALUES (
    @SampleRouteType, 
    (SELECT LocationID FROM `Locations` LIMIT 1), 
    (SELECT LocationID FROM `Locations` ORDER BY LocationID DESC LIMIT 1 OFFSET 3), 
    550, FALSE, NOW(), NOW()
);
SET @RouteB = (SELECT RouteID FROM `Routes` WHERE RouteTypeID = @SampleRouteType AND StartLocationID = (SELECT LocationID FROM `Locations` LIMIT 1) AND EndLocationID = (SELECT LocationID FROM `Locations` ORDER BY LocationID DESC LIMIT 1 OFFSET 3) LIMIT 1);


-- 3. PHÂN KẾ HOẠCH VÀ CHÈN ĐƠN HÀNG GIẢ LẬP ĐỂ KÍCH HOẠT SỐ LIỆU BIẾN ĐỘNG
INSERT INTO RoutePlans (RouteID, PlanDate, IsDeleted, CreatedAt, UpdatedAt) 
VALUES (@RouteA, CURDATE(), FALSE, NOW(), NOW());
SET @PlanA = LAST_INSERT_ID();

INSERT INTO `VehicleAssignments` (VehicleID, DriverID, PlanID, IsDeleted, CreatedAt, UpdatedAt) 
VALUES ((SELECT VehicleID FROM `Vehicles` LIMIT 1), (SELECT UserID FROM `Users` LIMIT 1), @PlanA, FALSE, NOW(), NOW());
SET @AssignA = LAST_INSERT_ID();

INSERT IGNORE INTO `AssignmentDetails` (AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt) 
VALUES (@AssignA, (SELECT OrderID FROM `Orders` LIMIT 1), FALSE, NOW(), NOW());


INSERT INTO RoutePlans (RouteID, PlanDate, IsDeleted, CreatedAt, UpdatedAt) 
VALUES (@RouteB, CURDATE(), FALSE, NOW(), NOW());
SET @PlanB = LAST_INSERT_ID();

INSERT INTO `VehicleAssignments` (VehicleID, DriverID, PlanID, IsDeleted, CreatedAt, UpdatedAt) 
VALUES ((SELECT VehicleID FROM `Vehicles` LIMIT 1), (SELECT UserID FROM `Users` LIMIT 1), @PlanB, FALSE, NOW(), NOW());
SET @AssignB = LAST_INSERT_ID();

INSERT IGNORE INTO `AssignmentDetails` (AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt) 
VALUES (@AssignB, (SELECT OrderID FROM `Orders` LIMIT 1), FALSE, NOW(), NOW());


-- 4. THỰC THI TRUY VẤN ĐỐI SOÁT PHÂN NHÓM HIỆU SUẤT BIẾN ĐỘNG
WITH OrderWeights AS (
    SELECT OrderID, SUM(Quantity) AS OrderTotalItems FROM `OrderDetails` WHERE IsDeleted = FALSE GROUP BY OrderID
),
RouteAnalysis AS (
    SELECT 
        r.RouteID,
        IFNULL(rt.TypeName, 'Chưa phân loại') AS TypeName,
        l1.LocationName AS StartLocation,
        l2.LocationName AS EndLocation,
        r.TotalDistance,
        COUNT(DISTINCT ad.OrderID) AS OrdersInRoute,
        COALESCE(SUM(ow.OrderTotalItems), 0) AS TotalItems,
        ROUND(r.TotalDistance / NULLIF(COUNT(DISTINCT ad.OrderID), 0), 1) AS DistancePerOrder,
        DENSE_RANK() OVER (
            PARTITION BY r.RouteTypeID 
            ORDER BY (r.TotalDistance / NULLIF(COUNT(DISTINCT ad.OrderID), 0)) ASC
        ) AS EfficiencyRank
    FROM `Routes` r
    LEFT JOIN `RouteTypes` rt ON r.RouteTypeID = rt.RouteTypeID
    LEFT JOIN `Locations` l1 ON r.StartLocationID = l1.LocationID
    LEFT JOIN `Locations` l2 ON r.EndLocationID = l2.LocationID
    LEFT JOIN `RoutePlans` rp ON r.RouteID = rp.RouteID AND rp.IsDeleted = FALSE
    LEFT JOIN `VehicleAssignments` va ON rp.PlanID = va.PlanID AND va.IsDeleted = FALSE
    LEFT JOIN `AssignmentDetails` ad ON va.AssignmentID = ad.AssignmentID AND ad.IsDeleted = FALSE
    LEFT JOIN OrderWeights ow ON ad.OrderID = ow.OrderID
    WHERE r.RouteID IN (@RouteA, @RouteB)
    GROUP BY r.RouteID, rt.TypeName, l1.LocationName, l2.LocationName, r.TotalDistance, r.RouteTypeID
)
SELECT 
    EfficiencyRank AS `Hạng`,
    `TypeName` AS `Loại Tuyến`,
    CONCAT(StartLocation, ' ➡️ ', EndLocation) AS `Lộ Trình Kiểm Thử`,
    OrdersInRoute AS `Số Đơn`,
    CONCAT(TotalDistance, ' km') AS `Tổng Quãng Đường`,
    IFNULL(CONCAT(DistancePerOrder, ' km/Đơn'), '---') AS `Suất Tiêu Hao`,
    CASE 
        WHEN EfficiencyRank = 1 THEN '✅ TỐI ƯU (EFFICIENT)'
        ELSE '❌ CẦN TỐI ƯU HÓA (POOR)'
    END AS `Trạng Thái BI`
FROM RouteAnalysis;
-- ============================================================
-- #18 - ROUTE PLANNING AND OPTIMIZATION
-- PROCEDURE 3.4: Len Ke Hoach Giao Hang
-- ============================================================

DROP PROCEDURE IF EXISTS ScheduleDeliveryRoute;

DELIMITER $$

CREATE PROCEDURE ScheduleDeliveryRoute(
    IN p_RouteID INT,
    IN p_PlanDate DATE,
    IN p_VehicleID INT,
    IN p_DriverID INT,
    IN p_ShipmentStatusID INT,
    IN p_OrderID INT
)
BEGIN
    DECLARE v_PlanID INT;
    DECLARE v_AssignmentID INT;
    DECLARE v_DetailID INT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF NOT EXISTS (SELECT 1 FROM Routes WHERE RouteID = p_RouteID AND IsDeleted = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'RouteID khong ton tai hoac da bi xoa';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM Vehicles WHERE VehicleID = p_VehicleID AND IsDeleted = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'VehicleID khong ton tai hoac da bi xoa';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM Users WHERE UserID = p_DriverID AND IsDeleted = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'DriverID khong ton tai hoac da bi xoa';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM Orders WHERE OrderID = p_OrderID AND IsDeleted = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'OrderID khong ton tai hoac da bi xoa';
    END IF;

    INSERT INTO RoutePlans (RouteID, PlanDate, IsDeleted, CreatedAt, UpdatedAt)
    VALUES (p_RouteID, p_PlanDate, 0, NOW(), NOW());

    SET v_PlanID = LAST_INSERT_ID();

    INSERT INTO VehicleAssignments (
        PlanID, VehicleID, DriverID, ShipmentStatusID, IsDeleted, CreatedAt, UpdatedAt
    )
    VALUES (
        v_PlanID, p_VehicleID, p_DriverID, p_ShipmentStatusID, 0, NOW(), NOW()
    );

    SET v_AssignmentID = LAST_INSERT_ID();

    INSERT INTO AssignmentDetails (
        AssignmentID, OrderID, IsDeleted, CreatedAt, UpdatedAt
    )
    VALUES (
        v_AssignmentID, p_OrderID, 0, NOW(), NOW()
    );

    SET v_DetailID = LAST_INSERT_ID();

    INSERT INTO RouteStops (
        AssignmentID, DetailID, StopOrder, EstimatedArrival, ActualArrival, IsDeleted, CreatedAt, UpdatedAt
    )
    VALUES (
        v_AssignmentID,
        v_DetailID,
        1,
        CONCAT(p_PlanDate, ' 08:00:00'),
        NULL,
        0,
        NOW(),
        NOW()
    );

    COMMIT;

    SELECT 
        v_PlanID AS NewPlanID,
        v_AssignmentID AS NewAssignmentID,
        v_DetailID AS NewDetailID;
END$$

DELIMITER ;

-- Test mau:
CALL ScheduleDeliveryRoute(1, '2024-09-01', 1, 1, 1, 1);


-- ============================================================
-- #19 - ROUTE PLANNING AND OPTIMIZATION
-- VIEW 3.5: Hieu Suat Giao Hang
-- ============================================================

DROP VIEW IF EXISTS vw_DeliveryPerformance;

CREATE VIEW vw_DeliveryPerformance AS
SELECT
    va.AssignmentID,
    rp.PlanDate,
    r.RouteID,
    v.VehicleID,
    v.LicensePlate,
    u.FullName AS DriverName,
    ss.StatusName AS ShipmentStatus,
    COUNT(DISTINCT ad.OrderID) AS TotalOrders,
    COUNT(DISTINCT rs.StopID) AS TotalStops,
    r.TotalDistance,
    MIN(rs.EstimatedArrival) AS FirstEstimatedArrival,
    MAX(rs.ActualArrival) AS LastActualArrival,
    CASE
        WHEN MAX(rs.ActualArrival) IS NULL THEN 'Not Completed'
        WHEN MAX(rs.ActualArrival) <= MAX(rs.EstimatedArrival) THEN 'On Time'
        ELSE 'Delayed'
    END AS DeliveryPerformanceStatus
FROM VehicleAssignments va
LEFT JOIN RoutePlans rp ON va.PlanID = rp.PlanID
LEFT JOIN Routes r ON rp.RouteID = r.RouteID
LEFT JOIN Vehicles v ON va.VehicleID = v.VehicleID
LEFT JOIN Users u ON va.DriverID = u.UserID
LEFT JOIN ShipmentStatuses ss ON va.ShipmentStatusID = ss.ShipmentStatusID
LEFT JOIN AssignmentDetails ad ON va.AssignmentID = ad.AssignmentID
LEFT JOIN RouteStops rs ON va.AssignmentID = rs.AssignmentID
WHERE va.IsDeleted = 0
GROUP BY
    va.AssignmentID,
    rp.PlanDate,
    r.RouteID,
    v.VehicleID,
    v.LicensePlate,
    u.FullName,
    ss.StatusName,
    r.TotalDistance;

-- Test:
-- SELECT * FROM vw_DeliveryPerformance;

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
        WHEN RevenueRank <= 5 THEN 'Normal'
        WHEN RevenueRank <= 15 THEN 'VIP'
        ELSE 'Premium'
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

-- test
USE dms_fertilizer;

SET @DemoUserID = (
    SELECT UserID
    FROM Users
    WHERE IsDeleted = 0
    LIMIT 1
);

SELECT COUNT(*) AS LogBefore
FROM MobileAccessLogs;

INSERT INTO MobileDevices 
(UserID, DeviceName, IsDeleted, CreatedAt, UpdatedAt)
VALUES 
(@DemoUserID, CONCAT('Test Device ', NOW()), 0, NOW(), NOW());

SELECT COUNT(*) AS LogAfter
FROM MobileAccessLogs;

SELECT *
FROM MobileDevices
ORDER BY DeviceID DESC
LIMIT 5;

SELECT *
FROM MobileAccessLogs
ORDER BY LogID DESC
LIMIT 5;
