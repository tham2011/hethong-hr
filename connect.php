<?php
$host = 'localhost';        // Hoặc IP database server
$dbname = 'hr_system';      // Tên CSDL
$username = 'root';         // Tên đăng nhập MySQL
$password = '123456';             // Mật khẩu MySQL (thường rỗng trên localhost)

// Tạo kết nối
$conn = new mysqli($host, $username, $password, $dbname);

// Kiểm tra lỗi kết nối
if ($conn->connect_error) {
    die("Kết nối đến CSDL thất bại: " . $conn->connect_error);
}

// Thiết lập charset UTF-8
$conn->set_charset("utf8mb4");
