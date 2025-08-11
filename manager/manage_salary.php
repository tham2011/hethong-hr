<?php
session_start();
require '../connect.php';

// Kiểm tra quyền truy cập
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}

$manager_id = $_SESSION['user_id'] ?? 0;

// Lấy phòng ban do Manager quản lý
$stmt = $conn->prepare("SELECT id, name FROM departments WHERE manager_id = ?");
$stmt->bind_param("i", $manager_id);
$stmt->execute();
$dept_res = $stmt->get_result();
$department = $dept_res->fetch_assoc();

if (!$department) {
    die("Bạn chưa được gán làm trưởng phòng cho phòng ban nào.");
}
$department_id = $department['id'];

// Hàm làm sạch dữ liệu đầu vào
function sanitizeInput($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Lấy và làm sạch tham số lọc
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
$filter_month = isset($_GET['month']) ? sanitizeInput($_GET['month']) : '';

// Xây dựng câu truy vấn lấy danh sách nhân viên + lương trong phòng ban của manager
$sql = "SELECT e.id AS emp_id, e.employee_code, e.name, e.status, e.salary AS base_salary,
               s.id AS salary_id, s.allowance_transport, s.bonus, s.overtime, s.overtime_hours,
               s.insurance, s.penalty_amount, s.total_salary, s.pay_month
        FROM employees e
        LEFT JOIN salaries s ON e.id = s.employee_id
        WHERE e.department_id = ?";

$params = [$department_id];
$types = "i";

// Thêm điều kiện tìm kiếm
if (!empty($search)) {
    $sql .= " AND (e.name LIKE ? OR e.employee_code LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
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

$sql .= " ORDER BY e.employee_code, s.pay_month DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Xử lý cập nhật hoặc thêm mới lương
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_salary'])) {
    $salary_id = isset($_POST['salary_id']) && $_POST['salary_id'] !== '' ? (int)$_POST['salary_id'] : 0;
    $emp_id = (int)$_POST['emp_id'];

    // Lấy lương cơ bản từ employees, không cho sửa
    $res_base = $conn->prepare("SELECT salary FROM employees WHERE id = ? AND department_id = ?");
    $res_base->bind_param("ii", $emp_id, $department_id);
    $res_base->execute();
    $res_base = $res_base->get_result();
    $row_base = $res_base->fetch_assoc();
    if (!$row_base) {
        $_SESSION['message'] = "Nhân viên không thuộc phòng ban của bạn.";
        header("Location: manage_salary.php");
        exit();
    }
    $base_salary = (float)$row_base['salary'];

    $allowance = (float)$_POST['allowance_transport'];
    $bonus = (float)$_POST['bonus'];
    $overtime = (float)$_POST['overtime'];
    $overtime_hours = (float)$_POST['overtime_hours'];
    $insurance = (float)$_POST['insurance'];
    $penalty_amount = (float)$_POST['penalty_amount'];
    $pay_month = $_POST['pay_month'] . '-01';

    // Tính tổng lương
    $total_salary = $base_salary + $allowance + $bonus + $overtime - $insurance - $penalty_amount;

    if ($salary_id > 0) {
        $update = $conn->prepare("UPDATE salaries SET 
            allowance_transport=?, bonus=?, overtime=?, overtime_hours=?, 
            insurance=?, penalty_amount=?, total_salary=?, pay_month=?
            WHERE id=?");
        $update->bind_param(
            "dddddddis",
            $allowance,
            $bonus,
            $overtime,
            $overtime_hours,
            $insurance,
            $penalty_amount,
            $total_salary,
            $pay_month,
            $salary_id
        );
        $update->execute();
    } else {
        $insert = $conn->prepare("INSERT INTO salaries 
            (employee_id, allowance_transport, bonus, overtime, overtime_hours, insurance, penalty_amount, total_salary, pay_month)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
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
            $pay_month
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
    <title>Quản Lý Lương Nhân Viên - Trưởng phòng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet" />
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

    input[readonly] {
        background-color: #e9ecef;
    }
    </style>
</head>

<body>
    <?php include '../manager/sidebar.php'; ?>

    <div class="main-content container">
        <h2 class="mb-4">Quản Lý Lương Nhân Viên - Phòng <?= htmlspecialchars($department['name']) ?></h2>

        <?php if (isset($_SESSION['message'])) : ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= $_SESSION['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['message']);
        endif; ?>

        <form method="GET" class="row g-3 mb-4 bg-light p-3 rounded">
            <div class="col-md-4">
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control"
                    placeholder="Tìm theo tên hoặc mã NV" />
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Đang làm" <?= $filter_status == 'Đang làm' ? 'selected' : '' ?>>Đang làm</option>
                    <option value="Nghỉ việc" <?= $filter_status == 'Nghỉ việc' ? 'selected' : '' ?>>Nghỉ việc</option>
                </select>
            </div>
            <div class="col-md-3">
                <input type="month" name="month" value="<?= htmlspecialchars($filter_month) ?>" class="form-control" />
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-funnel"></i> Lọc dữ liệu</button>
                <a href="manage_salary.php" class="btn btn-outline-secondary flex-grow-1"><i
                        class="bi bi-arrow-counterclockwise"></i> Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Mã NV</th>
                        <th>Họ tên</th>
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
                    <?php while ($row = $result->fetch_assoc()) : ?>
                    <tr>
                        <form method="POST">
                            <td><?= htmlspecialchars($row['employee_code']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>

                            <td>
                                <input type="number" step="1000" name="base_salary"
                                    value="<?= number_format($row['base_salary'], 0, ',', '.') ?>"
                                    class="form-control form-control-sm" readonly />
                            </td>

                            <td>
                                <input type="number" step="1000" name="allowance_transport"
                                    value="<?= $row['allowance_transport'] ?? 0 ?>"
                                    class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="number" step="1000" name="bonus" value="<?= $row['bonus'] ?? 0 ?>"
                                    class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="number" step="0.5" name="overtime_hours"
                                    value="<?= $row['overtime_hours'] ?? 0 ?>" class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="number" step="1000" name="overtime" value="<?= $row['overtime'] ?? 0 ?>"
                                    class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="number" step="1000" name="insurance" value="<?= $row['insurance'] ?? 0 ?>"
                                    class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="number" step="1000" name="penalty_amount"
                                    value="<?= $row['penalty_amount'] ?? 0 ?>" class="form-control form-control-sm" />
                            </td>

                            <td class="fw-bold"><?= number_format($row['total_salary'] ?? 0, 0, ',', '.') ?> đ</td>

                            <td>
                                <input type="month" name="pay_month"
                                    value="<?= $row['pay_month'] ? date('Y-m', strtotime($row['pay_month'])) : date('Y-m') ?>"
                                    class="form-control form-control-sm" />
                            </td>

                            <td>
                                <input type="hidden" name="emp_id" value="<?= $row['emp_id'] ?>" />
                                <input type="hidden" name="salary_id" value="<?= $row['salary_id'] ?? '' ?>" />
                                <button type="submit" name="update_salary" class="btn btn-success btn-sm"><i
                                        class="bi bi-save"></i> Lưu</button>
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
    document.addEventListener('DOMContentLoaded', () => {
        const overtimeRate = 50000; // Mức lương tăng ca mỗi giờ (có thể chỉnh)
        document.querySelectorAll('input[name="overtime_hours"]').forEach(input => {
            input.addEventListener('input', () => {
                const row = input.closest('tr');
                const hours = parseFloat(input.value) || 0;
                const overtimeInput = row.querySelector('input[name="overtime"]');
                overtimeInput.value = hours * overtimeRate;
            });
        });
    });
    </script>
</body>

</html>