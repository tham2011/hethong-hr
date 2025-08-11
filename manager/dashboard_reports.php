<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

$manager_user_id = $_SESSION['user_id'];

// Lấy thông tin phòng ban của Manager
$stmt = $conn->prepare("SELECT id, name FROM departments WHERE manager_id = ? LIMIT 1");
$stmt->bind_param("i", $manager_user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Bạn chưa được gán quản lý phòng ban nào.");
}
$department = $result->fetch_assoc();
$department_id = $department['id'];
$department_name = $department['name'];
$stmt->close();

// Lấy báo cáo chấm công
$stmt = $conn->prepare("
    SELECT e.name AS employee_name, a.date, a.check_in, a.check_out, a.late_minutes, a.early_minutes, a.status
    FROM attendance a
    INNER JOIN employees e ON a.employee_id = e.id
    WHERE e.department_id = ?
    ORDER BY a.date DESC
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$attendance_reports = $stmt->get_result();
$stmt->close();

// Lấy báo cáo nghỉ phép
$stmt = $conn->prepare("
    SELECT e.name AS employee_name, l.start_date, l.end_date, l.reason, l.approved
    FROM leave_requests l
    INNER JOIN employees e ON l.employee_id = e.id
    WHERE e.department_id = ?
    ORDER BY l.start_date DESC
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$leave_reports = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Báo cáo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
        <h3>Báo cáo - <?= htmlspecialchars($department_name) ?></h3>

        <h4 class="mt-4">📅 Chấm công</h4>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Nhân viên</th>
                    <th>Ngày</th>
                    <th>Giờ vào</th>
                    <th>Giờ ra</th>
                    <th>Đi trễ (phút)</th>
                    <th>Về sớm (phút)</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $attendance_reports->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['employee_name']) ?></td>
                        <td><?= htmlspecialchars($row['date']) ?></td>
                        <td><?= htmlspecialchars($row['check_in']) ?></td>
                        <td><?= htmlspecialchars($row['check_out']) ?></td>
                        <td><?= (int)$row['late_minutes'] ?></td>
                        <td><?= (int)$row['early_minutes'] ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <h4 class="mt-5">📝 Nghỉ phép</h4>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Nhân viên</th>
                    <th>Từ ngày</th>
                    <th>Đến ngày</th>
                    <th>Lý do</th>
                    <th>Duyệt</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $leave_reports->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['employee_name']) ?></td>
                        <td><?= htmlspecialchars($row['start_date']) ?></td>
                        <td><?= htmlspecialchars($row['end_date']) ?></td>
                        <td><?= htmlspecialchars($row['reason']) ?></td>
                        <td><?= $row['approved'] ? '✅ Đã duyệt' : '❌ Chưa duyệt' ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>

</html>