<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}
include '../connect.php';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Cài đặt hệ thống</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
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
        <h2 class="mb-5 text-center">Cài đặt hệ thống</h2>

        <div class="row g-4">
            <!-- Thông tin cá nhân -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        Thông tin cá nhân
                    </div>
                    <div class="card-body">
                        <form method="post" action="update_profile.php" novalidate>
                            <div class="mb-4">
                                <label for="username" class="form-label">Tên người dùng</label>
                                <input type="text" id="username" name="username" class="form-control"
                                    value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Mật khẩu mới</label>
                                <input type="password" id="password" name="password" class="form-control"
                                    placeholder="Nhập mật khẩu mới nếu muốn đổi">
                                <div class="form-text">Để trống nếu không muốn đổi mật khẩu.</div>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Cập nhật</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cài đặt chung -->
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        Cài đặt chung
                    </div>
                    <div class="card-body">
                        <form method="post" action="update_settings.php" novalidate>
                            <div class="mb-4">
                                <label for="start_time" class="form-label">Thời gian bắt đầu làm việc</label>
                                <input type="time" id="start_time" name="start_time" class="form-control" value="08:00"
                                    required>
                            </div>
                            <div class="mb-4">
                                <label for="end_time" class="form-label">Thời gian kết thúc làm việc</label>
                                <input type="time" id="end_time" name="end_time" class="form-control" value="17:00"
                                    required>
                            </div>
                            <div class="mb-4">
                                <label for="leave_days" class="form-label">Số ngày nghỉ phép / năm</label>
                                <input type="number" id="leave_days" name="leave_days" class="form-control" min="0"
                                    max="365" value="12" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Lưu cài đặt</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS bundle (Popper + Bootstrap JS) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>

</html>