<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy thông tin admin từ session
$adminName = $_SESSION['username'] ?? 'Chưa đăng nhập';
$adminRole = $_SESSION['role'] ?? 'Vui lòng đăng nhập';

// Danh sách menu Admin
$menuItems = [
    ['icon' => 'fa-tachometer-alt', 'title' => 'Dashboard', 'link' => 'dashboard_admin.php'],

    ['icon' => 'fa-users-cog', 'title' => 'Quản lý nhân viên', 'link' => 'manage_employees.php'],
    ['icon' => 'fa-building', 'title' => 'Quản lý phòng ban', 'link' => 'manage_departments.php'],
    ['icon' => 'fa-user', 'title' => 'Quản lý tài khoản', 'link' => 'manage_accounts.php'],
    ['icon' => 'fa-calendar-check', 'title' => 'Quản lý chấm công', 'link' => 'manage_attendance.php'],
    ['icon' => 'fa-calendar-check', 'title' => 'Duyệt nghỉ phép', 'link' => 'leave_approval.php'],
    ['icon' => 'fa-file-invoice-dollar', 'title' => 'Quản lý lương', 'link' => 'manage_salary.php'],
    ['icon' => 'fa-chart-bar', 'title' => 'Báo cáo', 'link' => 'manage_reports.php'],
    ['icon' => 'fa-cog', 'title' => 'Cài đặt', 'link' => 'settings.php'],
    ['icon' => 'fa-sign-out-alt', 'title' => 'Đăng xuất', 'link' => '../logout.php'],

];

// File hiện tại để active menu
$currentFile = basename($_SERVER['PHP_SELF']);
?>

<style>
    .sidebar {
        width: 250px;
        height: 100vh;
        background-color: #155ea7;
        color: white;
        position: fixed;
        top: 0;
        left: 0;
        font-family: Arial, sans-serif;
    }

    .sidebar .logo-container {
        padding: 10px 0;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .sidebar .logo-container img {
        width: 80px;
        height: auto;
    }

    .sidebar .logo-title {
        font-size: 18px;
        font-weight: bold;
        margin-top: 5px;
        color: white;
    }

    .sidebar .user-info {
        padding: 15px;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }

    .sidebar .user-info i {
        font-size: 40px;
        margin-bottom: 5px;
    }

    .sidebar .user-info .name {
        font-weight: bold;
        font-size: 16px;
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
</style>

<div class="sidebar">
    <div class="logo-container">
        <img src="../img/logohr.png" alt="Logo SmartHR">
        <div class="logo-title">Hệ thống HR</div>
    </div>
    <div class="user-info">
        <i class="fas fa-user-circle"></i>
        <div class="name"><?= htmlspecialchars($adminName) ?></div>
        <div class="role"><?= htmlspecialchars($adminRole) ?></div>
    </div>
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

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">