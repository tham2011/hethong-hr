<?php
session_start();
require '../connect.php';

// Kiểm tra quyền truy cập
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

// Hàm làm sạch dữ liệu đầu vào
function sanitizeInput($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Lấy và làm sạch tham số lọc
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$filter_dept = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$filter_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$filter_month = isset($_GET['month']) ? sanitizeInput($_GET['month']) : '';

// Lấy danh sách phòng ban
$dept_result = $conn->query("SELECT id, name FROM departments ORDER BY name");

// Xây dựng câu truy vấn SQL với đầy đủ các trường
$sql = "SELECT e.id AS emp_id, e.employee_code, e.name, e.status, d.name AS dept_name,
               e.salary AS base_salary, 
               s.id AS salary_id, s.allowance_transport, s.bonus, 
               s.overtime, s.overtime_hours, s.insurance, s.penalty_amount, 
               s.total_salary, s.pay_month
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        LEFT JOIN salaries s ON e.id = s.employee_id
        WHERE 1=1";

$params = [];
$types = "";

// Thêm điều kiện tìm kiếm
if (!empty($search)) {
    $sql .= " AND (e.name LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

// Thêm bộ lọc phòng ban
if ($filter_dept > 0) {
    $sql .= " AND e.department_id = ?";
    $params[] = $filter_dept;
    $types .= "i";
}

// Thêm bộ lọc trạng thái
if (!empty($filter_status) && in_array($filter_status, ['Đang làm', 'Nghỉ việc'])) {
    $sql .= " AND e.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

// Thêm bộ lọc tháng
if (!empty($filter_month)) {
    $sql .= " AND DATE_FORMAT(s.pay_month, '%Y-%m') = ?";
    $params[] = $filter_month;
    $types .= "s";
}

// Thực thi truy vấn
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Xử lý cập nhật lương
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_salary'])) {
    $salary_id = (int)$_POST['salary_id'];
    $emp_id = (int)$_POST['emp_id'];

    // Lấy lương cơ bản từ bảng employees
    $stmt_base = $conn->prepare("SELECT salary FROM employees WHERE id = ?");
    $stmt_base->bind_param("i", $emp_id);
    $stmt_base->execute();
    $res_base = $stmt_base->get_result();
    $row_base = $res_base->fetch_assoc();
    $base = (float)$row_base['salary'];

    // Các trường khác lấy từ form
    $allowance = (float)$_POST['allowance_transport'];
    $bonus = (float)$_POST['bonus'];
    $overtime = (float)$_POST['overtime'];
    $overtime_hours = (float)$_POST['overtime_hours'];
    $insurance = (float)$_POST['insurance'];
    $penalty_amount = (float)$_POST['penalty_amount'];
    $month = $_POST['pay_month'] . '-01'; // Định dạng ngày tháng đầu tháng

    // Tính tổng lương
    $total_salary = $base + $allowance + $bonus + $overtime - $insurance - $penalty_amount;

    if ($salary_id > 0) {
        // Cập nhật bản ghi hiện có
        $update = $conn->prepare("UPDATE salaries SET 
            allowance_transport=?, bonus=?, 
            overtime=?, overtime_hours=?, insurance=?, 
            penalty_amount=?, total_salary=?, pay_month=?
            WHERE id=?");
        $update->bind_param(
            "dddddddsi",
            $allowance,
            $bonus,
            $overtime,
            $overtime_hours,
            $insurance,
            $penalty_amount,
            $total_salary,
            $month,
            $salary_id
        );
        $update->execute();
    } else {
        // Thêm bản ghi mới
        $insert = $conn->prepare("INSERT INTO salaries 
            (employee_id, allowance_transport, bonus, 
             overtime, overtime_hours, insurance, penalty_amount,
             total_salary, pay_month) 
            VALUES (?,?,?,?,?,?,?,?,?)");
        $insert->bind_param(
            "iddddddds",
            $emp_id,
            $allowance,
            $bonus,
            $overtime,
            $overtime_hours,
            $insurance,
            $penalty_amount,
            $total_salary,
            $month
        );
        $insert->execute();
    }

    $_SESSION['message'] = "Cập nhật lương thành công!";
    header("Location: manage_salary.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Quản Lý Lương Nhân Viên</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" />
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .form-control-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }

        .table th {
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content container">
        <h2 class="mb-4">Quản Lý Lương Chi Tiết</h2>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-info alert-dismissible fade show">
                <?= $_SESSION['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php unset($_SESSION['message']);
        endif; ?>

        <!-- Form lọc dữ liệu -->
        <form method="GET" class="row g-3 mb-4 bg-light p-3 rounded">
            <div class="col-md-3">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control"
                    placeholder="Tìm theo tên hoặc mã NV" />
            </div>

            <div class="col-md-2">
                <select name="department" class="form-select">
                    <option value="">Tất cả phòng ban</option>
                    <?php while ($dept = $dept_result->fetch_assoc()): ?>
                        <option value="<?= $dept['id'] ?>" <?= $filter_dept == $dept['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Đang làm" <?= $filter_status == 'Đang làm' ? 'selected' : '' ?>>Đang làm</option>
                    <option value="Nghỉ việc" <?= $filter_status == 'Nghỉ việc' ? 'selected' : '' ?>>Nghỉ việc</option>
                </select>
            </div>

            <div class="col-md-2">
                <input type="month" name="month" value="<?= htmlspecialchars($filter_month) ?>" class="form-control" />
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel"></i> Lọc dữ liệu
                </button>
                <a href="manage_salary.php" class="btn btn-outline-secondary flex-grow-1">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </a>
            </div>
        </form>

        <!-- Bảng dữ liệu lương -->
        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
                        <th>Phòng ban</th>
                        <th>Trạng thái</th>
                        <th>Lương cơ bản</th>
                        <th>Phụ cấp</th>
                        <th>Thưởng</th>
                        <th>Giờ tăng ca</th>
                        <th>Tiền tăng ca</th>
                        <th>Bảo hiểm</th>
                        <th>Tiền phạt</th>
                        <th>Tổng lương</th>
                        <th>Tháng</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <form method="POST" class="m-0 p-0">
                                <td><?= htmlspecialchars($row['employee_code']) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['dept_name']) ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>

                                <td>
                                    <?= number_format($row['base_salary'] ?? 0, 0, ',', '.') ?> đ
                                </td>

                                <td>
                                    <input type="number" step="1000" name="allowance_transport"
                                        value="<?= htmlspecialchars($row['allowance_transport'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td>
                                    <input type="number" step="1000" name="bonus"
                                        value="<?= htmlspecialchars($row['bonus'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td>
                                    <input type="number" step="0.5" name="overtime_hours"
                                        value="<?= htmlspecialchars($row['overtime_hours'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td>
                                    <input type="number" step="1000" name="overtime"
                                        value="<?= htmlspecialchars($row['overtime'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td>
                                    <input type="number" step="1000" name="insurance"
                                        value="<?= htmlspecialchars($row['insurance'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td>
                                    <input type="number" step="1000" name="penalty_amount"
                                        value="<?= htmlspecialchars($row['penalty_amount'] ?? 0) ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td class="fw-bold">
                                    <?= number_format($row['total_salary'] ?? 0, 0, ',', '.') ?> đ
                                </td>

                                <td>
                                    <input type="month" name="pay_month"
                                        value="<?= $row['pay_month'] ? date('Y-m', strtotime($row['pay_month'])) : date('Y-m') ?>"
                                        class="form-control form-control-sm" />
                                </td>

                                <td class="text-nowrap">
                                    <input type="hidden" name="emp_id" value="<?= $row['emp_id'] ?>" />
                                    <input type="hidden" name="salary_id" value="<?= $row['salary_id'] ?? '' ?>" />
                                    <button type="submit" name="update_salary" class="btn btn-success btn-sm">
                                        <i class="bi bi-save"></i> Lưu
                                    </button>
                                </td>
                            </form>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tính toán tự động tiền tăng ca khi số giờ thay đổi
        document.addEventListener('DOMContentLoaded', function() {
            const overtimeRate = 50000; // Mức lương tăng ca mỗi giờ (điều chỉnh theo hệ thống)

            document.querySelectorAll('input[name="overtime_hours"]').forEach(input => {
                input.addEventListener('change', function() {
                    const row = this.closest('tr');
                    const hours = parseFloat(this.value) || 0;
                    const overtimeInput = row.querySelector('input[name="overtime"]');
                    overtimeInput.value = hours * overtimeRate;
                });
            });
        });
    </script>
</body>

</html>