<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

include '../connect.php';

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $position = $_POST['position'];

    $stmt = $conn->prepare("UPDATE employees SET name = ?, position = ? WHERE user_id = ?");
    $stmt->bind_param("ssi", $name, $position, $user_id);
    $stmt->execute();

    $updated = true;
}

$stmt = $conn->prepare("SELECT name, position FROM employees WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$employee = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật thông tin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h3 class="mb-4">✏️ Cập nhật thông tin cá nhân</h3>
    <a href="dashboard_employee.php" class="btn btn-secondary mb-3">Quay lại</a>

    <?php if (!empty($updated)): ?>
        <div class="alert alert-success">Cập nhật thành công!</div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label for="name" class="form-label">Họ tên</label>
            <input type="text" name="name" id="name" value="<?= htmlspecialchars($employee['name']) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="position" class="form-label">Chức vụ</label>
            <input type="text" name="position" id="position" value="<?= htmlspecialchars($employee['position']) ?>" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
    </form>
</div>
</body>
</html>
