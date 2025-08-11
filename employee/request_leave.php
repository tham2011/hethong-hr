<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employee') {
    header("Location: ../login.php");
    exit();
}

include '../connect.php';

$user_id = $_SESSION['user_id'];

// Lấy employee_id từ bảng employees
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Không tìm thấy nhân viên tương ứng với tài khoản.");
}

$employee = $result->fetch_assoc();
$employee_id = $employee['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['from_date'];
    $end_date = $_POST['to_date'];
    $reason = $_POST['reason'];

    // Có thể kiểm tra ngày hợp lệ ở đây
    if (strtotime($start_date) > strtotime($end_date)) {
        $error = "Ngày kết thúc phải sau ngày bắt đầu.";
    } else {
        $stmt = $conn->prepare("INSERT INTO leave_requests (employee_id, start_date, end_date, reason, approved) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("isss", $employee_id, $start_date, $end_date, $reason);

        if ($stmt->execute()) {
            $success = true;
        } else {
            $error = "Lỗi khi gửi yêu cầu nghỉ phép: " . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Yêu cầu nghỉ phép</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-4">
        <h3 class="mb-4">Gửi yêu cầu nghỉ phép</h3>
        <a href="dashboard_employee.php" class="btn btn-secondary mb-3">Quay lại</a>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">Đã gửi yêu cầu nghỉ phép thành công.</div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label for="from_date" class="form-label">Từ ngày</label>
                <input type="date" name="from_date" id="from_date" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="to_date" class="form-label">Đến ngày</label>
                <input type="date" name="to_date" id="to_date" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="reason" class="form-label">Lý do</label>
                <textarea name="reason" id="reason" class="form-control" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Gửi yêu cầu</button>
        </form>
    </div>
</body>

</html>