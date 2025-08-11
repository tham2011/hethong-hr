<?php
include '../connect.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] === 'employee') {
    header("Location: employees.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header("Location: manage_employees.php");
    exit;
}

$departments = $conn->query("SELECT id, name FROM departments");

// Lấy dữ liệu nhân viên hiện tại
$stmt = $conn->prepare("SELECT id, name, position, status, salary, department_id FROM employees WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();

if (!$employee) {
    header("Location: employees.php");
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $status = $_POST['status'];
    $salary = floatval($_POST['salary']);
    $department_id = intval($_POST['department_id']);

    // Validate cơ bản
    if (!$name) $errors[] = "Tên không được để trống";
    if (!$position) $errors[] = "Chức vụ không được để trống";
    if (!$status) $errors[] = "Trạng thái không được để trống";
    if ($salary <= 0) $errors[] = "Lương phải lớn hơn 0";
    if ($department_id <= 0) $errors[] = "Phòng ban không hợp lệ";

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE employees SET name=?, position=?, status=?, salary=?, department_id=? WHERE id=?");
        $stmt->bind_param("sssdis", $name, $position, $status, $salary, $department_id, $id);
        $stmt->execute();
        header("Location: manage_employees.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Chỉnh sửa nhân viên</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f8f9fa;
        }

        .form-container {
            max-width: 600px;
            margin: 40px auto;
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);
        }

        h2 {
            margin-bottom: 25px;
            font-weight: 600;
            color: #343a40;
        }

        .btn-primary {
            width: 100%;
        }

        .error-list {
            background-color: #f8d7da;
            border: 1px solid #f5c2c7;
            padding: 15px;
            border-radius: 5px;
            color: #842029;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="form-container">
        <h2>Chỉnh sửa nhân viên</h2>

        <?php if ($errors): ?>
            <div class="error-list">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <label for="name" class="form-label">Tên</label>
                <input type="text" id="name" name="name" class="form-control"
                    value="<?= htmlspecialchars($employee['name']) ?>" required />
            </div>

            <div class="mb-3">
                <label for="position" class="form-label">Chức vụ</label>
                <input type="text" id="position" name="position" class="form-control"
                    value="<?= htmlspecialchars($employee['position']) ?>" required />
            </div>

            <div class="mb-3">
                <label for="status" class="form-label">Trạng thái</label>
                <select id="status" name="status" class="form-select" required>
                    <option value="Đang làm" <?= $employee['status'] === 'Đang làm' ? 'selected' : '' ?>>Đang làm
                    </option>
                    <option value="Nghỉ việc" <?= $employee['status'] === 'Nghỉ việc' ? 'selected' : '' ?>>Nghỉ việc
                    </option>
                </select>
            </div>

            <div class="mb-3">
                <label for="salary" class="form-label">Lương</label>
                <input type="number" step="0.01" id="salary" name="salary" class="form-control"
                    value="<?= $employee['salary'] ?>" required />
            </div>

            <div class="mb-4">
                <label for="department_id" class="form-label">Phòng ban</label>
                <select id="department_id" name="department_id" class="form-select" required>
                    <option value="">-- Chọn phòng ban --</option>
                    <?php
                    // Reset departments pointer to start to avoid "no rows" if already fetched above
                    $departments->data_seek(0);
                    while ($d = $departments->fetch_assoc()): ?>
                        <option value="<?= $d['id'] ?>" <?= $d['id'] == $employee['department_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Cập nhật</button>
        </form>

        <p class="mt-3">
            <a class="back-link" href="manage_employees.php">⬅ Quay lại danh sách</a>
        </p>
    </div>

    <!-- Bootstrap 5 JS Bundle (optional, for components like dropdown) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>