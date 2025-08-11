<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Employee') {
    // Nếu chưa đăng nhập hoặc không phải nhân viên
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

$user_id = $_SESSION['user_id'];  // giả sử bạn lưu user_id lúc login

// Lấy thông tin nhân viên tương ứng với user_id
$sql_emp = "SELECT e.id, e.employee_code, e.name, d.name AS dept_name, e.status
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE e.user_id = ?";
$stmt_emp = $conn->prepare($sql_emp);
$stmt_emp->bind_param("i", $user_id);
$stmt_emp->execute();
$result_emp = $stmt_emp->get_result();

if ($result_emp->num_rows === 0) {
    echo "Không tìm thấy thông tin nhân viên.";
    exit();
}

$employee = $result_emp->fetch_assoc();

// Lấy danh sách lương của nhân viên
$sql_salary = "SELECT base_salary, allowance_transport, bonus, overtime, insurance, pay_month
               FROM salaries
               WHERE employee_id = ?
               ORDER BY pay_month DESC";
$stmt_sal = $conn->prepare($sql_salary);
$stmt_sal->bind_param("i", $employee['id']);
$stmt_sal->execute();
$result_sal = $stmt_sal->get_result();

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Xem lương cá nhân</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body>
    <div class="container mt-4">
        <h2>Thông tin lương của nhân viên: <?= htmlspecialchars($employee['name']) ?>
            (<?= htmlspecialchars($employee['employee_code']) ?>)</h2>
        <p>Phòng ban: <?= htmlspecialchars($employee['dept_name']) ?> | Trạng thái:
            <?= htmlspecialchars($employee['status']) ?></p>

        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Tháng</th>
                    <th>Lương cơ bản</th>
                    <th>Phụ cấp</th>
                    <th>Thưởng</th>
                    <th>Tăng ca</th>
                    <th>Bảo hiểm</th>
                    <th>Tổng lương</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_sal->fetch_assoc()):
                    $total_salary = $row['base_salary'] + $row['allowance_transport'] + $row['bonus'] + $row['overtime'] - $row['insurance'];
                ?>
                <tr>
                    <td><?= date('Y-m', strtotime($row['pay_month'])) ?></td>
                    <td><?= number_format($row['base_salary'], 0, ',', '.') ?> đ</td>
                    <td><?= number_format($row['allowance_transport'], 0, ',', '.') ?> đ</td>
                    <td><?= number_format($row['bonus'], 0, ',', '.') ?> đ</td>
                    <td><?= number_format($row['overtime'], 0, ',', '.') ?> đ</td>
                    <td><?= number_format($row['insurance'], 0, ',', '.') ?> đ</td>
                    <td><strong><?= number_format($total_salary, 0, ',', '.') ?> đ</strong></td>
                </tr>
                <?php endwhile; ?>
                <?php if ($result_sal->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="text-center">Chưa có dữ liệu lương</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>

</html>