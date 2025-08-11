<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

// Lấy ID user đăng nhập
$manager_user_id = $_SESSION['user_id'];

// Lấy phòng ban mà Manager này quản lý
$stmt = $conn->prepare("
    SELECT id 
    FROM departments 
    WHERE manager_id = ?
    LIMIT 1
");
$stmt->bind_param("i", $manager_user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Bạn chưa được gán quản lý phòng ban nào.");
}
$department_id = $result->fetch_assoc()['id'];
$stmt->close();

$today = date('Y-m-d');

// Tổng nhân viên thuộc phòng ban
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total 
    FROM employees 
    WHERE department_id = ?
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$total_employees = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Đang làm việc hôm nay
$stmt = $conn->prepare("
    SELECT COUNT(*) AS count 
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.date = ? AND a.status = 'Có mặt' AND e.department_id = ?
");
$stmt->bind_param("si", $today, $department_id);
$stmt->execute();
$working = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Nghỉ phép
$stmt = $conn->prepare("
    SELECT COUNT(*) AS count 
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.date = ? AND a.status = 'Nghỉ phép' AND e.department_id = ?
");
$stmt->bind_param("si", $today, $department_id);
$stmt->execute();
$on_leave = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Nghỉ không phép
$stmt = $conn->prepare("
    SELECT COUNT(*) AS count 
    FROM attendance a
    JOIN employees e ON a.employee_id = e.id
    WHERE a.date = ? AND a.status = 'Nghỉ không phép' AND e.department_id = ?
");
$stmt->bind_param("si", $today, $department_id);
$stmt->execute();
$quit = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();

// Thống kê phòng ban (Manager chỉ xem phòng ban của mình)
$departments = [];
$stmt = $conn->prepare("
    SELECT d.name, COUNT(e.id) AS total 
    FROM departments d
    LEFT JOIN employees e ON d.id = e.department_id
    WHERE d.id = ?
    GROUP BY d.name
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $departments[$row['name']] = (int)$row['total'];
}
$stmt->close();

// Dữ liệu giả lập chấm công (line chart) — cái này bạn có thể thay bằng dữ liệu thật sau
$days = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
$on_time = [55, 50, 53, 51, 52, 40, 22];
$late = [3, 5, 4, 6, 5, 9, 15];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Dashboard - Quản lý</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .main-content {
            margin-left: 250px;
            /* đúng bằng chiều rộng sidebar */
            padding: 20px;
        }
    </style>
</head>

<body>

    <?php include 'sidebar.php'; ?>

    <div class="main-content container">
        <h3>Dashboard</h3>

        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card shadow-sm p-3 mb-3 bg-white rounded">
                    <div class="card-stat">
                        <div><b>Tổng nhân viên</b><br><?= $total_employees ?></div>
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3 mb-3 bg-white rounded">
                    <div class="card-stat">
                        <div><b>Đang làm việc</b><br><?= $working ?></div>
                        <i class="bi bi-person-check-fill text-success"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3 mb-3 bg-white rounded">
                    <div class="card-stat">
                        <div><b>Nghỉ phép</b><br><?= $on_leave ?></div>
                        <i class="bi bi-person-dash text-warning"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm p-3 mb-3 bg-white rounded">
                    <div class="card-stat">
                        <div><b>Đã nghỉ việc</b><br><?= $quit ?></div>
                        <i class="bi bi-person-x text-danger"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5>Phân bổ phòng ban</h5>
                        <select class="form-select w-25">
                            <option>Tháng này</option>
                        </select>
                    </div>
                    <canvas id="pieChart"></canvas>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5>Xu hướng chấm công</h5>
                        <select class="form-select w-25">
                            <option>Tuần này</option>
                        </select>
                    </div>
                    <canvas id="lineChart"></canvas>
                </div>
            </div>
        </div>
        <script>
            const pieCtx = document.getElementById('pieChart');
            new Chart(pieCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_keys($departments)) ?>,
                    datasets: [{
                        label: 'Phòng ban',
                        data: <?= json_encode(array_values($departments)) ?>,
                        backgroundColor: [
                            '#3498db', '#2ecc71', '#f39c12', '#9b59b6', '#e74c3c'
                        ],
                        borderWidth: 1
                    }]
                }
            });

            const lineCtx = document.getElementById('lineChart');
            new Chart(lineCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($days) ?>,
                    datasets: [{
                        label: 'Đúng giờ',
                        data: <?= json_encode($on_time) ?>,
                        borderColor: 'green',
                        backgroundColor: 'rgba(0, 255, 0, 0.1)',
                        tension: 0.4
                    }, {
                        label: 'Muộn',
                        data: <?= json_encode($late) ?>,
                        borderColor: 'orange',
                        backgroundColor: 'rgba(255, 165, 0, 0.1)',
                        tension: 0.4
                    }]
                }
            });
        </script>

        <div class="card mt-4">
            <div class="card-body">
                <h5 class="card-title mb-3">Hoạt động gần đây</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>THỜI GIAN</th>
                                <th>HOẠT ĐỘNG</th>
                                <th>NGƯỜI THỰC HIỆN</th>
                                <th>CHI TIẾT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>5 phút trước</td>
                                <td>Khóa tài khoản</td>
                                <td>Admin</td>
                                <td>Tài khoản user123 - vi phạm nội quy</td>
                            </tr>
                            <tr>
                                <td>20 phút trước</td>
                                <td>Thêm phòng ban mới</td>
                                <td>Admin</td>
                                <td>Phòng Kiểm thử</td>
                            </tr>
                            <tr>
                                <td>45 phút trước</td>
                                <td>Cập nhật trạng thái nhân viên</td>
                                <td>Admin</td>
                                <td>Nguyễn Văn B - Đã nghỉ việc</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</body>

</html>