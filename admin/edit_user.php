<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) {
    header("Location: manage_accounts.php");
    exit();
}

// Lấy user theo id
$stmt = $conn->prepare("SELECT id, username, role, status FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("Tài khoản không tồn tại");
}

// Đếm số Admin hiện tại
$adminCountResult = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='Admin'");
$adminCount = $adminCountResult->fetch_assoc()['total'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    $status = $_POST['status'];

    // Ràng buộc duy nhất 1 Admin
    if ($user['role'] === 'Admin' && $role !== 'Admin' && $adminCount === 1) {
        $error = "Không thể đổi vai trò của Admin duy nhất.";
    } elseif ($user['role'] !== 'Admin' && $role === 'Admin' && $adminCount >= 1) {
        $error = "Đã tồn tại 1 Admin. Không thể tạo thêm.";
    } else {
        $update = $conn->prepare("UPDATE users SET username = ?, role = ?, status = ? WHERE id = ?");
        $update->bind_param("sssi", $username, $role, $status, $id);
        if ($update->execute()) {
            header("Location: manage_accounts.php");
            exit();
        } else {
            $error = "Lỗi cập nhật dữ liệu.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <title>Chỉnh sửa tài khoản</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>

<body class="container mt-5">
    <h3>Chỉnh sửa tài khoản</h3>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="mt-4">
        <div class="mb-3">
            <label class="form-label">Tên đăng nhập</label>
            <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" class="form-control"
                required>
        </div>

        <div class="mb-3">
            <label class="form-label">Vai trò</label>
            <select name="role" class="form-select"
                <?= ($user['role'] === 'Admin' && $adminCount === 1) ? 'disabled' : '' ?>>
                <option value="Admin" <?= ($user['role'] === 'Admin') ? 'selected' : '' ?>>Admin</option>
                <option value="Manager" <?= ($user['role'] === 'Manager') ? 'selected' : '' ?>>Manager</option>
                <option value="Employee" <?= ($user['role'] === 'Employee') ? 'selected' : '' ?>>Employee</option>
            </select>
            <?php if ($user['role'] === 'Admin' && $adminCount === 1): ?>
                <input type="hidden" name="role" value="Admin" />
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label class="form-label">Trạng thái</label>
            <select name="status" class="form-select">
                <option value="Active" <?= ($user['status'] === 'Active') ? 'selected' : '' ?>>Active</option>
                <option value="Blocked" <?= ($user['status'] === 'Blocked') ? 'selected' : '' ?>>Blocked</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        <a href="manage_accounts.php" class="btn btn-secondary ms-2">Hủy</a>
    </form>
</body>

</html>