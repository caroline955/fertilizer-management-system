<?php
// 1. KẾT NỐI CƠ SỞ DỮ LIỆU BẰNG PDO
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'PVCFC_DMS');

try {
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    // Bật chế độ ném Exception khi có lỗi SQL để kích hoạt Rollback
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
} catch(PDOException $e) {
    die("LỖI KẾT NỐI: " . $e->getMessage());
}

// 2. KIỂM TRA REQUEST LÀ POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Thu thập dữ liệu từ Form gửi lên
    $customer_id = intval($_POST['customer_id']);
    $salerep_id = intval($_POST['salerep_id']);
    $order_status_id = intval($_POST['order_status_id']);
    $payment_status_id = intval($_POST['payment_status_id']);

    /* * TRONG THỰC TẾ: Mảng sản phẩm sẽ được gửi từ giỏ hàng (Cart) qua thẻ <input name="products[]">
     * Ở đây tôi giả lập một giỏ hàng mảng tĩnh gồm 2 sản phẩm đại lý vừa chọn
     */
    $cart_items = [
        ['product_id' => 1, 'quantity' => 100], // 100 bao Đạm Cà Mau
        ['product_id' => 3, 'quantity' => 50]   // 50 bao NPK Cà Mau
    ];

    try {
        // ==============================================================================
        // BƯỚC 1: KHỞI TẠO TRANSACTION (Bắt đầu khóa các bảng liên quan)
        // ==============================================================================
        $pdo->beginTransaction();

        // ------------------------------------------------------------------------------
        // BƯỚC 2: INSERT VÀO BẢNG `Orders` (Bảng Cha)
        // ------------------------------------------------------------------------------
        $sql_order = "INSERT INTO Orders (CustomerID, SaleRepID, PaymentStatusID, OrderStatusID, OrderDate, IsDeleted, CreatedAt, UpdatedAt) 
                      VALUES (:CustomerID, :SaleRepID, :PaymentStatusID, :OrderStatusID, NOW(), 0, NOW(), NOW())";
        
        // Sử dụng Prepared Statement để chống SQL Injection tuyệt đối
        $stmt_order = $pdo->prepare($sql_order);
        $stmt_order->execute([
            ':CustomerID' => $customer_id,
            ':SaleRepID' => $salerep_id,
            ':PaymentStatusID' => $payment_status_id,
            ':OrderStatusID' => $order_status_id
        ]);

        // LẤY OrderID VỪA ĐƯỢC TẠO TỰ ĐỘNG ĐỂ LÀM KHÓA NGOẠI CHO BẢNG OrderDetails
        $new_order_id = $pdo->lastInsertId();

        // ------------------------------------------------------------------------------
        // BƯỚC 3: INSERT VÀO BẢNG `OrderDetails` (Bảng Con) - Xử lý Snapshot Giá
        // ------------------------------------------------------------------------------
        $sql_detail = "INSERT INTO OrderDetails (OrderID, ProductID, Quantity, UnitPrice, IsDeleted, CreatedAt, UpdatedAt) 
                       VALUES (:OrderID, :ProductID, :Quantity, :UnitPrice, 0, NOW(), NOW())";
        $stmt_detail = $pdo->prepare($sql_detail);

        // Lặp qua từng sản phẩm trong giỏ hàng để insert
        foreach ($cart_items as $item) {
            $prod_id = $item['product_id'];
            $qty = $item['quantity'];

            // Kỹ thuật Snapshot: Lấy giá gốc TẠI THỜI ĐIỂM HIỆN TẠI từ bảng Products
            // (Đảm bảo giá trong đơn hàng không bị đổi nếu sau này công ty cập nhật bảng giá)
            $stmt_price = $pdo->prepare("SELECT BasePrice FROM Products WHERE ProductID = ? AND IsDeleted = 0");
            $stmt_price->execute([$prod_id]);
            $current_price = $stmt_price->fetchColumn();

            if (!$current_price) {
                // Nếu sản phẩm không tồn tại, ném lỗi để hủy toàn bộ quá trình
                throw new Exception("Sản phẩm ID {$prod_id} không tồn tại hoặc đã ngừng kinh doanh.");
            }

            // Ghi chi tiết đơn hàng
            $stmt_detail->execute([
                ':OrderID' => $new_order_id,
                ':ProductID' => $prod_id,
                ':Quantity' => $qty,
                ':UnitPrice' => $current_price // Ghi chết mức giá (Snapshot) vào lúc này
            ]);
        }

        // ==============================================================================
        // BƯỚC 4: XÁC NHẬN TRANSACTION (COMMIT) - Lưu toàn bộ dữ liệu vào ổ cứng
        // ==============================================================================
        $pdo->commit();

        // Chuyển hướng về trang danh sách với thông báo thành công
        header("Location: orders.php?msg=success&newid=" . $new_order_id);
        exit();

    } catch (Exception $e) {
        // ==============================================================================
        // BƯỚC 5: HỦY BỎ TRANSACTION (ROLLBACK) NẾU CÓ LỖI
        // ==============================================================================
        // Nếu có lỗi ở BẤT KỲ ĐÂU (chẳng hạn lưu OrderDetails lỗi), lệnh Rollback 
        // sẽ tự động xóa luôn cái Order đã insert ở Bước 2. Trả CSDL về trạng thái ban đầu.
        $pdo->rollBack();
        
        // Trả về trang lỗi
        die("LỖI GIAO DỊCH (TRANSACTION ABORTED): Đã hoàn tác toàn bộ thao tác. Lỗi chi tiết: " . $e->getMessage());
    }

} else {
    // Nếu truy cập file này trực tiếp trên URL mà không qua nút Submit
    header("Location: orders.php");
    exit();
}
?>