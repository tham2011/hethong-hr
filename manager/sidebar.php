<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dữ liệu người dùng (ví dụ lấy từ session)
$managerName = $_SESSION['username'] ?? 'Chưa đăng nhập';
$managerRole = $_SESSION['role'] ?? 'Vui lòng đăng nhập';


// Danh sách menu với icon Font Awesome và link tương ứng
$menuItems = [
    ['icon' => 'fa-tachometer-alt', 'title' => 'Dashboard', 'link' => 'dashboard_manager.php'],
    ['icon' => 'fa-users', 'title' => 'Nhân viên', 'link' => 'dashboard_employees.php'],
    ['icon' => 'fa-user-cog', 'title' => 'Quản lý tài khoản', 'link' => 'dashboard_accounts.php'],
    ['icon' => 'fa-calendar-check', 'title' => 'Chấm công', 'link' => 'dashboard_attendance.php'],
    ['icon' => 'fa-file-invoice-dollar', 'title' => 'Quản lý lương', 'link' => 'manage_salary.php'],
    ['icon' => 'fa-chart-bar', 'title' => 'Báo cáo', 'link' => 'dashboard_reports.php'],
    ['icon' => 'fa-cog', 'title' => 'Cài đặt', 'link' => 'settings.php'],
    ['icon' => 'fa-sign-out-alt', 'title' => 'Đăng xuất', 'link' => 'logout.php'],
];

// Lấy file hiện tại để đánh dấu menu active
$currentFile = basename($_SERVER['PHP_SELF']);
?>

<style>
    .sidebar {
        width: 250px;
        height: 100vh;
        background-color: #155ea7;
        color: white;
        position: fixed;
        padding-top: 20px;
        font-family: Arial, sans-serif;
    }

    .sidebar .user-info {
        padding: 15px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        margin-bottom: 20px;
        text-align: center;
    }

    .sidebar .user-info i {
        font-size: 48px;
        margin-bottom: 10px;
    }

    .sidebar .user-info .name {
        font-weight: bold;
        font-size: 18px;
    }

    .sidebar .user-info .role {
        font-size: 14px;
        color: #a3c2e2;
    }

    .sidebar ul.menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar ul.menu li {
        padding: 12px 20px;
        border-left: 4px solid transparent;
        transition: background-color 0.3s, border-left-color 0.3s;
    }

    .sidebar ul.menu li.active,
    .sidebar ul.menu li:hover {
        background-color: #0e4ca3;
        border-left-color: #00c4ff;
    }

    .sidebar ul.menu li a {
        color: white;
        text-decoration: none;
        display: flex;
        align-items: center;
    }

    .sidebar ul.menu li a i {
        width: 24px;
        text-align: center;
        margin-right: 12px;
        font-size: 18px;
    }

    .sidebar .logo-container {
        padding: 3px 0;
        /* Giảm tối đa khoảng cách trên dưới */
        margin-top: 0;
        /* Không có khoảng trống trên */
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        text-align: center;
    }


    .sidebar .logo-img {
        width: 100px;
        /* Bạn có thể tăng lên 100px nếu muốn */
        height: 80px;
    }
</style>
<div class="sidebar">
    <!-- Logo ở trên cùng -->
    <div class="logo-container text-center">
        <img src="../img/logohr.png" class="logo-img" alt="Logo SmartHR">
    </div>

    <!-- Thông tin người dùng -->
    <div class="user-info">
        <i class="fas fa-user-circle"></i>
        <div class="name"><?= htmlspecialchars($managerName) ?></div>
        <div class="role"><?= htmlspecialchars($managerRole) ?></div>
    </div>

    <!-- Menu -->
    <ul class="menu">
        <?php foreach ($menuItems as $item):
            $activeClass = ($currentFile === $item['link']) ? 'active' : '';
        ?>
            <li class="<?= $activeClass ?>">
                <a href="<?= $item['link'] ?>">
                    <i class="fas <?= $item['icon'] ?>"></i>
                    <span><?= $item['title'] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">