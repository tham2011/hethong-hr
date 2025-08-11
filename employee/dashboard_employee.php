<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

include '../connect.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Lấy thông tin nhân viên (đã bỏ cột avatar)
$stmt = $conn->prepare("SELECT e.name, e.position, e.status, d.name AS department_name
                        FROM employees e
                        LEFT JOIN departments d ON e.department_id = d.id
                        WHERE e.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

// Set avatar mặc định (vì không có trong database)
$avatar = 'default-avatar.jpg'; // Bạn có thể thay bằng đường dẫn ảnh mặc định
try {
    // Truy vấn thông tin nhân viên (như trước)

    // THỐNG KÊ NHANH - Lấy dữ liệu theo cấu trúc bảng của bạn
    // 1. Số ngày đi làm (Có mặt) trong tháng
    $stmt_workdays = $conn->prepare("SELECT COUNT(*) AS work_days 
                                    FROM attendance 
                                    WHERE employee_id = (
                                        SELECT id FROM employees WHERE user_id = ?
                                    )
                                    AND MONTH(date) = MONTH(CURRENT_DATE())
                                    AND YEAR(date) = YEAR(CURRENT_DATE())
                                    AND status = 'Có mặt'");
    $stmt_workdays->bind_param("i", $user_id);
    $stmt_workdays->execute();
    $work_days = $stmt_workdays->get_result()->fetch_assoc()['work_days'];
    $stmt_workdays->close();

    // 2. Số ngày nghỉ phép được chấp thuận trong tháng
    $stmt_leaves = $conn->prepare("SELECT COUNT(*) AS leave_days 
                                  FROM leave_requests 
                                  WHERE employee_id = (
                                      SELECT id FROM employees WHERE user_id = ?
                                  )
                                  AND MONTH(start_date) = MONTH(CURRENT_DATE())
                                  AND YEAR(start_date) = YEAR(CURRENT_DATE())
                                  AND approved = 1");
    $stmt_leaves->bind_param("i", $user_id);
    $stmt_leaves->execute();
    $leave_days = $stmt_leaves->get_result()->fetch_assoc()['leave_days'];
    $stmt_leaves->close();

    // 3. Số lần đi muộn trong tháng (late_minutes > 0)
    $stmt_late = $conn->prepare("SELECT COUNT(*) AS late_days 
                                FROM attendance 
                                WHERE employee_id = (
                                    SELECT id FROM employees WHERE user_id = ?
                                )
                                AND MONTH(date) = MONTH(CURRENT_DATE())
                                AND YEAR(date) = YEAR(CURRENT_DATE())
                                AND late_minutes > 0");
    $stmt_late->bind_param("i", $user_id);
    $stmt_late->execute();
    $late_days = $stmt_late->get_result()->fetch_assoc()['late_days'];
    $stmt_late->close();

    // 4. Tính % hoàn thành công việc (giả định)
    // Trong trường hợp bạn chưa có bảng tasks, có thể tính theo số ngày đi làm/tổng ngày làm việc
    $total_working_days = date('t'); // Số ngày trong tháng
    $attendance_rate = ($work_days > 0)
        ? round(($work_days / ($total_working_days - $leave_days)) * 100)
        : 0;
    $attendance_rate = min($attendance_rate, 100); // Đảm bảo không vượt quá 100%

} catch (Exception $e) {
    $error_message = "Lỗi hệ thống: " . $e->getMessage();
}


?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Nhân Viên | Hệ Thống Quản Lý Nhân Sự</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #2ecc71;
            --light-bg: #f8f9fa;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .profile-card {
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }

        .profile-card:hover {
            transform: translateY(-5px);
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
            margin-top: -70px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            background-color: #eee;
            /* Màu nền cho avatar mặc định */
            display: flex;
            align-items: center;
            justify-content: center;
            color: #777;
            font-size: 2.5rem;
        }

        .feature-card {
            border-radius: 12px;
            transition: all 0.3s;
            border: none;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 500;
        }

        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
        }

        .logout-btn {
            transition: all 0.3s;
        }

        .logout-btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>

<body>
    <div class="container py-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-0" style="color: var(--secondary-color);">Trang Nhân Viên</h2>
                <p class="text-muted mb-0">Xin chào quay trở lại!</p>
            </div>
            <a href="../logout.php" class="btn btn-danger logout-btn">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </div>

        <!-- Profile Card -->
        <div class="card profile-card mb-5">
            <div class="profile-header text-center">
                <h3 class="fw-bold mb-0">HỆ THỐNG QUẢN LÝ NHÂN SỰ</h3>
            </div>

            <div class="card-body text-center pt-5 pb-4">
                <div class="avatar mx-auto">
                    <?= strtoupper(substr($employee['name'], 0, 1)) ?>
                </div>
                <h4 class="fw-bold mb-2 mt-3"><?= htmlspecialchars($employee['name']) ?></h4>
                <p class="text-muted mb-3">@<?= htmlspecialchars($username) ?></p>

                <div class="d-flex justify-content-center gap-4 mb-3">
                    <div>
                        <p class="mb-1 fw-bold">Phòng ban</p>
                        <p class="mb-0"><?= htmlspecialchars($employee['department_name']) ?></p>
                    </div>
                    <div>
                        <p class="mb-1 fw-bold">Chức vụ</p>
                        <p class="mb-0"><?= htmlspecialchars($employee['position']) ?></p>
                    </div>
                </div>

                <span class="status-badge bg-<?= $employee['status'] === 'Đang làm' ? 'success' : 'secondary' ?>">
                    <i class="bi bi-circle-fill me-1"></i> <?= $employee['status'] ?>
                </span>
            </div>
        </div>

        <!-- Features Grid -->
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card feature-card h-100 text-center p-4">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <h5 class="card-title fw-bold">Chấm công</h5>
                        <p class="card-text text-muted">Xem lịch sử chấm công hàng ngày</p>
                        <a href="view_attendance.php" class="btn btn-outline-primary stretched-link">Truy cập</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card feature-card h-100 text-center p-4">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="bi bi-send"></i>
                        </div>
                        <h5 class="card-title fw-bold">Nghỉ phép</h5>
                        <p class="card-text text-muted">Gửi yêu cầu nghỉ phép</p>
                        <a href="request_leave.php" class="btn btn-outline-primary stretched-link">Truy cập</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card feature-card h-100 text-center p-4">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <h5 class="card-title fw-bold">Lương thưởng</h5>
                        <p class="card-text text-muted">Xem bảng lương và thưởng</p>
                        <a href="view_salary.php" class="btn btn-outline-primary stretched-link">Truy cập</a>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="card feature-card h-100 text-center p-4">
                    <div class="card-body">
                        <div class="feature-icon">
                            <i class="bi bi-person-gear"></i>
                        </div>
                        <h5 class="card-title fw-bold">Hồ sơ</h5>
                        <p class="card-text text-muted">Cập nhật thông tin cá nhân</p>
                        <a href="edit_profile.php" class="btn btn-outline-primary stretched-link">Truy cập</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats (optional) -->
        <!-- Phần Thống kê nhanh với dữ liệu thực -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Thống kê nhanh - Tháng <?= date('m/Y') ?></h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6 col-md-3 border-end py-3">
                        <h3 class="fw-bold text-primary"><?= $work_days ?? 0 ?></h3>
                        <p class="text-muted mb-0">Ngày đi làm</p>
                    </div>
                    <div class="col-6 col-md-3 border-end py-3">
                        <h3 class="fw-bold text-success"><?= $leave_days ?? 0 ?></h3>
                        <p class="text-muted mb-0">Nghỉ phép</p>
                    </div>
                    <div class="col-6 col-md-3 border-end py-3">
                        <h3 class="fw-bold text-warning"><?= $late_days ?? 0 ?></h3>
                        <p class="text-muted mb-0">Đi muộn</p>
                    </div>
                    <div class="col-6 col-md-3 py-3">
                        <h3 class="fw-bold text-info"><?= $attendance_rate ?? 0 ?>%</h3>
                        <p class="text-muted mb-0">Tỷ lệ chuyên cần</p>
                    </div>
                </div>

                <!-- Thêm phần thống kê phụ nếu cần -->
                <div class="mt-3 text-muted small text-center">
                    <i class="bi bi-info-circle"></i> Thống kê tính từ ngày 01/<?= date('m/Y') ?>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>