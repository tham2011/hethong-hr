<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

require '../connect.php';

// Nếu có lọc phòng ban
$filter_dept = $_GET['department'] ?? '';
$dept_condition = "";
$params = [];
$types = "";

if (!empty($filter_dept)) {
    $dept_condition = " WHERE e.department_id = ? ";
    $params[] = $filter_dept;
    $types .= "i";
}

// Danh sách phòng ban để chọn lọc
$dept_result = $conn->query("SELECT id, name FROM departments");

// Lấy tổng số nhân viên
$sql_count = "SELECT COUNT(*) AS total_emp FROM employees e";
if (!empty($dept_condition)) {
    $sql_count .= $dept_condition;
}
$stmt = $conn->prepare($sql_count);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$total_emp = $stmt->get_result()->fetch_assoc()['total_emp'];

// Tổng quỹ lương tháng hiện tại
$current_month = date('Y-m');
$sql_salary_total = "SELECT SUM(s.total_salary) AS total_salary
                     FROM salaries s 
                     JOIN employees e ON s.employee_id = e.id
                     WHERE DATE_FORMAT(s.pay_month, '%Y-%m') = ?";
if (!empty($filter_dept)) {
    $sql_salary_total .= " AND e.department_id = ?";
}
$stmt = $conn->prepare($sql_salary_total);
if (!empty($filter_dept)) {
    $stmt->bind_param("si", $current_month, $filter_dept);
} else {
    $stmt->bind_param("s", $current_month);
}
$stmt->execute();
$total_salary_month = $stmt->get_result()->fetch_assoc()['total_salary'] ?? 0;

// Biểu đồ lương 6 tháng gần nhất
$sql_chart = "SELECT DATE_FORMAT(s.pay_month, '%m/%Y') AS month_label, 
                     SUM(s.total_salary) AS total,
                     MAX(s.pay_month) AS max_date
              FROM salaries s 
              JOIN employees e ON s.employee_id = e.id";
if (!empty($filter_dept)) {
    $sql_chart .= " WHERE e.department_id = ?";
}
$sql_chart .= " GROUP BY month_label
                ORDER BY max_date DESC
                LIMIT 6";

$stmt = $conn->prepare($sql_chart);
if (!empty($filter_dept)) {
    $stmt->bind_param("i", $filter_dept);
}
$stmt->execute();
$chart_result = $stmt->get_result();

$chart_labels = [];
$chart_values = [];
while ($row = $chart_result->fetch_assoc()) {
    $chart_labels[] = $row['month_label'];
    $chart_values[] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Báo cáo tổng hợp</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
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
        <h2>Báo cáo tổng hợp</h2>

        <!-- Form lọc -->
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-3">
                <select name="department" class="form-select">
                    <option value="">-- Tất cả phòng ban --</option>
                    <?php while ($dept = $dept_result->fetch_assoc()): ?>
                        <option value="<?= $dept['id'] ?>" <?= ($filter_dept == $dept['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary">Lọc</button>
                <a href="dashboard_reports.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>

        <!-- Thống kê -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="p-3 bg-light border rounded">
                    <h5>Tổng số nhân viên</h5>
                    <h3><?= $total_emp ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light border rounded">
                    <h5>Tổng quỹ lương tháng <?= date('m/Y') ?></h5>
                    <h3><?= number_format($total_salary_month, 0, ',', '.') ?> đ</h3>
                </div>
            </div>
        </div>

        <!-- Biểu đồ -->
        <div class="card p-3">
            <h5>Biểu đồ quỹ lương 6 tháng gần nhất</h5>
            <canvas id="salaryChart" height="100"></canvas>
        </div>

        <script>
            const ctx = document.getElementById('salaryChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_reverse($chart_labels)) ?>,
                    datasets: [{
                        label: 'Tổng quỹ lương',
                        data: <?= json_encode(array_reverse($chart_values)) ?>,
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        fill: true,
                        tension: 0.3
                    }]
                }
            });
        </script>
    </div>
</body>

</html>