-- ==========================================================================================================
-- INVENTORY TRACKING - QUERY 2.1 (BỘ LỌC CHO BUTTON TRÊN UI)
-- ==========================================================================================================
USE dms_fertilizer;

-- Thay đổi giữa 3 giá trị: 'ALL', 'EMPTY', hoặc 'CRITICAL' để xem bảng dữ liệu tự động lọc 
SET @FilterStatus = 'ALL'; 

WITH PreparedAlerts AS (
    SELECT 
        w.WarehouseID AS `Mã Kho`,
        w.WarehouseName AS `Tên Kho Bãi`,
        l.LocationName AS `Vùng Miền / Địa Điểm`,
        p.ProductID AS `Mã Sản Phẩm`,
        p.ProductName AS `Tên Sản Phẩm Phân Bón`,
        ii.Quantity AS `Số Lượng Tồn Hiện Tại`,
        ii.MinStockLevel AS `Mức Tồn Tối Thiểu`,
        (ii.MinStockLevel - ii.Quantity) AS `Số Lượng Thiếu Hụt`,
        -- Giữ nguyên logic phân loại cấp độ để hiển thị lên bảng
        CASE 
            WHEN ii.Quantity = 0 THEN '❌ HẾT HÀNG HOÀN TOÀN'
            WHEN ii.Quantity < (ii.MinStockLevel / 2) THEN '🔴 CỰC KỲ NGUY CẤP'
            ELSE '🟡 CẢNH BÁO THẤP'
        END AS `Cấp Độ Cảnh Báo`,
        -- Tạo thêm một cột mã ẩn (Code) để phục vụ logic lọc của các Button
        CASE 
            WHEN ii.Quantity = 0 THEN 'EMPTY'
            WHEN ii.Quantity < (ii.MinStockLevel / 2) THEN 'CRITICAL'
            ELSE 'LOW'
        END AS `StatusCode`
    FROM `InventoryItems` ii
    JOIN `Products` p ON ii.ProductID = p.ProductID
    JOIN `Warehouses` w ON ii.WarehouseID = w.WarehouseID
    LEFT JOIN `Locations` l ON w.LocationID = l.LocationID
    WHERE ii.Quantity <= ii.MinStockLevel 
      AND ii.IsDeleted = FALSE 
      AND p.IsDeleted = FALSE
      AND w.IsDeleted = FALSE
)
SELECT 
    `Mã Kho`,
    `Tên Kho Bãi`,
    `Vùng Miền / Địa Điểm`,
    `Mã Sản Phẩm`,
    `Tên Sản Phẩm Phân Bón`,
    `Số Lượng Tồn Hiện Tại`,
    `Mức Tồn Tối Thiểu`,
    `Số Lượng Thiếu Hụt`,
    `Cấp Độ Cảnh Báo`
FROM PreparedAlerts
-- LOGIC KẾT NỐI BUTTON: 
-- Nếu bấm nút 'ALL' -> Lấy sạch. 
-- Nếu bấm các nút khác -> Chỉ lấy các dòng có StatusCode trùng với nút bấm
WHERE @FilterStatus = 'ALL' OR `StatusCode` = @FilterStatus
ORDER BY `Số Lượng Thiếu Hụt` DESC, `Số Lượng Tồn Hiện Tại` ASC;