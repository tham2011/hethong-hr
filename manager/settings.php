<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

$user_id = $_SESSION['user_id'];
$message = "";

// Lấy thông tin tài khoản hiện tại
$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($new_username)) {
        $message = "Tên đăng nhập không được để trống.";
    } else {
        if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!password_verify($current_password, $row['password'])) {
                $message = "Mật khẩu hiện tại không đúng.";
            } elseif ($new_password !== $confirm_password) {
                $message = "Mật khẩu mới và xác nhận không khớp.";
            } elseif (strlen($new_password) < 6) {
                $message = "Mật khẩu mới phải có ít nhất 6 ký tự.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
                $stmt->bind_param("ssi", $new_username, $hashed_password, $user_id);
                if ($stmt->execute()) {
                    $_SESSION['username'] = $new_username;
                    $message = "Cập nhật thành công!";
                } else {
                    $message = "Lỗi khi cập nhật.";
                }
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare("UPDATE users SET username = ? WHERE id = ?");
            $stmt->bind_param("si", $new_username, $user_id);
            if ($stmt->execute()) {
                $_SESSION['username'] = $new_username;
                $message = "Cập nhật thành công!";
            } else {
                $message = "Lỗi khi cập nhật.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Cài đặt tài khoản</title>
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

        <h3 class="mb-4">⚙️ Cài đặt tài khoản</h3>
        <div class="card p-4">
            <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" name="username" class="form-control"
                        value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <hr>
                <h5>🔑 Đổi mật khẩu</h5>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu hiện tại</label>
                    <input type="password" name="current_password" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="new_password" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label">Xác nhận mật khẩu mới</label>
                    <input type="password" name="confirm_password" class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">💾 Cập nhật</button>
            </form>
        </div>
    </div>
</body>

</html>