<?php
include '../connect.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] === 'employee') {
    header("Location: manage_employees.php");
    exit;
}

$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Xử lý dữ liệu form
    $employee_code = trim($_POST['employee_code'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $dept = intval($_POST['department_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $salary = floatval($_POST['salary'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password_raw = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    // Validate dữ liệu
    if (empty($employee_code)) $errors[] = "Mã nhân viên không được để trống";
    if (empty($name)) $errors[] = "Tên nhân viên không được để trống";
    if (!in_array($position, ['manager', 'employee'])) $errors[] = "Chức vụ không hợp lệ";
    if ($dept <= 0) $errors[] = "Vui lòng chọn phòng ban";
    if (!in_array($status, ['Đang làm', 'Nghỉ việc'])) $errors[] = "Trạng thái không hợp lệ";
    if ($salary <= 0) $errors[] = "Lương phải lớn hơn 0";
    if (empty($username)) $errors[] = "Username không được để trống";
    if (empty($password_raw)) $errors[] = "Password không được để trống";
    if (empty($role)) $errors[] = "Vui lòng chọn vai trò";

    if (empty($errors)) {
        // Thêm tài khoản users
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, status, department_id) VALUES (?, ?, ?, 'Active', ?)");
        $stmt->bind_param("sssi", $username, $password_raw, $role, $dept);

        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;

            // Thêm nhân viên
            $stmt2 = $conn->prepare("INSERT INTO employees (user_id, employee_code, name, position, department_id, status, salary) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("ississd", $user_id, $employee_code, $name, $position, $dept, $status, $salary);

            if ($stmt2->execute()) {
                $message = "Thêm nhân viên và tài khoản thành công!";
                $_POST = []; // reset form
            } else {
                $errors[] = "Lỗi khi thêm nhân viên: " . $stmt2->error;
            }
            $stmt2->close();
        } else {
            $errors[] = "Lỗi khi tạo tài khoản: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Lấy danh sách phòng ban
$dept_result = $conn->query("SELECT * FROM departments");
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Thêm nhân viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    :root {
        --primary-color: #4e73df;
        --secondary-color: #f8f9fc;
        --success-color: #1cc88a;
    }

    body {
        background-color: #f8f9fc;
        font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    .card {
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        border: none;
    }

    .form-control,
    .form-select {
        padding: 12px 15px;
        border-radius: 8px;
        border: 1px solid #d1d3e2;
        transition: all 0.3s;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
    }

    .btn-primary {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
        padding: 12px 20px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn-primary:hover {
        background-color: #3a5ccc;
        transform: translateY(-2px);
    }

    .section-title {
        position: relative;
        padding-bottom: 10px;
        margin-bottom: 20px;
        color: var(--primary-color);
    }

    .section-title:after {
        content: '';
        position: absolute;
        left: 0;
        bottom: 0;
        width: 50px;
        height: 3px;
        background-color: var(--primary-color);
    }

    .alert {
        border-radius: 8px;
    }

    .required-field:after {
        content: " *";
        color: red;
    }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h2 class="fw-bold">
                                <i class="bi bi-person-plus-fill text-primary"></i> Thêm nhân viên mới
                            </h2>
                            <p class="text-muted">Vui lòng điền đầy đủ thông tin bên dưới</p>
                        </div>

                        <?php if ($errors): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <strong>Lỗi!</strong> Vui lòng kiểm tra lại thông tin:
                            <ul class="mb-0 mt-2">
                                <?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php elseif ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="bi bi-check-circle-fill"></i>
                            <?= $message ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <form method="post" novalidate>
                            <h4 class="section-title">Thông tin cá nhân</h4>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="employee_code" class="form-label required-field">Mã nhân viên</label>
                                    <input type="text" id="employee_code" name="employee_code" class="form-control"
                                        required value="<?= htmlspecialchars($_POST['employee_code'] ?? '') ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label required-field">Họ và tên</label>
                                    <input type="text" id="name" name="name" class="form-control" required
                                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="position" class="form-label required-field">Chức vụ</label>
                                    <select id="position" name="position" class="form-select" required>
                                        <option value="">-- Chọn chức vụ --</option>
                                        <option value="manager"
                                            <?= ($_POST['position'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager
                                        </option>
                                        <option value="employee"
                                            <?= ($_POST['position'] ?? '') === 'employee' ? 'selected' : '' ?>>Employee
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="department_id" class="form-label required-field">Phòng ban</label>
                                    <select id="department_id" name="department_id" class="form-select" required>
                                        <option value="">-- Chọn phòng ban --</option>
                                        <?php while ($dept = $dept_result->fetch_assoc()): ?>
                                        <option value="<?= $dept['id'] ?>"
                                            <?= ($_POST['department_id'] ?? '') == $dept['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($dept['name']) ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label required-field">Trạng thái</label>
                                    <select id="status" name="status" class="form-select" required>
                                        <option value="">-- Chọn trạng thái --</option>
                                        <option value="Đang làm"
                                            <?= ($_POST['status'] ?? '') === 'Đang làm' ? 'selected' : '' ?>>Đang làm
                                        </option>
                                        <option value="Nghỉ việc"
                                            <?= ($_POST['status'] ?? '') === 'Nghỉ việc' ? 'selected' : '' ?>>Nghỉ việc
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="salary" class="form-label required-field">Lương (VND)</label>
                                    <input type="number" step="100000" id="salary" name="salary" class="form-control"
                                        required value="<?= htmlspecialchars($_POST['salary'] ?? '') ?>">
                                </div>
                            </div>

                            <h4 class="section-title mt-4">Tài khoản đăng nhập</h4>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label required-field">Username</label>
                                    <input type="text" id="username" name="username" class="form-control" required
                                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label required-field">Password</label>
                                    <input type="password" id="password" name="password" class="form-control" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="role" class="form-label required-field">Vai trò hệ thống</label>
                                <select id="role" name="role" class="form-select" required>
                                    <option value="">-- Chọn vai trò --</option>

                                    <option value="manager"
                                        <?= ($_POST['role'] ?? '') === 'manager' ? 'selected' : '' ?>>Manager</option>
                                    <option value="employee"
                                        <?= ($_POST['role'] ?? '') === 'employee' ? 'selected' : '' ?>>Employee</option>
                                </select>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <a href="manage_employees.php" class="btn btn-outline-secondary me-md-2">
                                    <i class="bi bi-arrow-left"></i> Quay lại
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save-fill"></i> Lưu thông tin
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Tự động ẩn thông báo sau 5 giây
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            new bootstrap.Alert(alert).close();
        });
    }, 5000);
    </script>
</body>

</html>