<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

// Lấy thống kê thật từ CSDL
// Thống kê số lượng tài khoản theo vai trò
$totalUsers = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$totalAdmins = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'Admin'")->fetch_assoc()['total'];
$totalManagers = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'Manager'")->fetch_assoc()['total'];
$totalEmployees = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'Employee'")->fetch_assoc()['total'];
$total_employees = 0;
$working = 0;
$on_leave = 0;
$quit = 0;

$today = date('Y-m-d');

// Tổng nhân viên
$res = $conn->query("SELECT COUNT(*) AS total FROM employees");
if ($res) {
    $total_employees = $res->fetch_assoc()['total'];
}

// Đang làm việc
$stmt = $conn->prepare("SELECT COUNT(*) AS count FROM attendance WHERE date = ? AND status = 'Có mặt'");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $working = $res->fetch_assoc()['count'];
}
$stmt->close();

// Nghỉ phép
$stmt = $conn->prepare("SELECT COUNT(*) AS count FROM attendance WHERE date = ? AND status = 'Nghỉ phép'");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $on_leave = $res->fetch_assoc()['count'];
}
$stmt->close();

// Nghỉ không phép
$stmt = $conn->prepare("SELECT COUNT(*) AS count FROM attendance WHERE date = ? AND status = 'Nghỉ không phép'");
$stmt->bind_param("s", $today);
$stmt->execute();
$res = $stmt->get_result();
if ($res) {
    $quit = $res->fetch_assoc()['count'];
}
$stmt->close();
// Thống kê phòng ban (Pie chart)
$departments = [];
$dept_result = $conn->query("SELECT d.name, COUNT(e.id) as total FROM departments d LEFT JOIN employees e ON d.id = e.department_id GROUP BY d.name");
while ($row = $dept_result->fetch_assoc()) {
    $departments[$row['name']] = (int)$row['total'];
}
$departments = [];
$dept_result = $conn->query("SELECT d.name, COUNT(e.id) as total FROM departments d 
    LEFT JOIN employees e ON d.id = e.department_id 
    GROUP BY d.name");
while ($row = $dept_result->fetch_assoc()) {
    $departments[$row['name']] = (int)$row['total'];
}


// Dữ liệu giả lập chấm công theo ngày (line chart)
$days = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
$on_time = [55, 50, 53, 51, 52, 40, 22];
$late = [3, 5, 4, 6, 5, 9, 15];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .main-content {
            margin-left: 250px;
            /* đúng bằng chiều rộng sidebar */
            padding: 20px;
        }


        .card-stat {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-stat i {
            font-size: 24px;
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