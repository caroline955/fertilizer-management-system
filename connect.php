<?php
// ======================================================
// LÕI KẾT NỐI CƠ SỞ DỮ LIỆU TẬP TRUNG (DMS - PVCFC)
// VAI TRÒ: CẦU NỐI TRUNG GIAN CHO TẤT CẢ 8 PHÂN HỆ
// ======================================================

// Bật hiển thị lỗi tối đa phục vụ quá trình debug/chạy thử hệ thống
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Cấu hình tham số kết nối đến MySQL XAMPP
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'dms_fertilizer');
try {
    // Khởi tạo thực thể PDO (PHP Data Objects) kết nối tập trung
    $pdo = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    
    // Thiết lập các thuộc tính cấu hình CSDL nâng cao
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Ném exception khi có lỗi SQL để kích hoạt ROLLBACK
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // Trả dữ liệu về dạng mảng kết hợp (Associative Array)
    $pdo->exec("SET NAMES utf8mb4"); // Hỗ trợ hiển thị tiếng Việt có dấu chuẩn Enterprise
    
} catch(PDOException $e) {
    // Ngăn chặn rò rỉ thông tin cấu hình nhạy cảm khi hệ thống gặp sự cố
    die("HỆ THỐNG DMS LỖI KẾT NỐI CSDL: " . $e->getMessage());
}
?>