<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

require '../connect.php';

// Lọc ngày
$selected_date = $_GET['date'] ?? date('Y-m-d');

// Trạng thái chấm công
$statuses = ['Có mặt', 'Muộn', 'Nghỉ phép', 'Nghỉ không phép', 'Chưa chấm'];

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['status'] as $employee_id => $status) {
        $stmt = $conn->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
        $stmt->bind_param("is", $employee_id, $selected_date);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $att_id = $row['id'];
            $update = $conn->prepare("UPDATE attendance SET status = ? WHERE id = ?");
            $update->bind_param("si", $status, $att_id);
            $update->execute();
        } else {
            $insert = $conn->prepare("INSERT INTO attendance (employee_id, date, status) VALUES (?, ?, ?)");
            $insert->bind_param("iss", $employee_id, $selected_date, $status);
            $insert->execute();
        }
    }

    header("Location: manage_attendance.php?date=$selected_date");
    exit();
}

// Lấy dữ liệu
$employees = $conn->query("SELECT id, name FROM employees");
$attendance = [];
$res = $conn->prepare("SELECT employee_id, status FROM attendance WHERE date = ?");
$res->bind_param("s", $selected_date);
$res->execute();
$data = $res->get_result();
while ($row = $data->fetch_assoc()) {
    $attendance[$row['employee_id']] = $row['status'];
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý chấm công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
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
        <h3>Chấm công nhân viên</h3>

        <form method="GET" class="row g-3 mb-4">
            <div class="col-auto">
                <label for="date" class="col-form-label">Chọn ngày:</label>
            </div>
            <div class="col-auto">
                <input type="date" name="date" id="date" class="form-control" value="<?= $selected_date ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary">Lọc</button>
            </div>
        </form>

        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="date" value="<?= $selected_date ?>">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>STT</th>
                                <th>Họ tên</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1;
                            while ($emp = $employees->fetch_assoc()):
                                $emp_id = $emp['id'];
                                $current_status = $attendance[$emp_id] ?? 'Chưa chấm';
                            ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td><?= htmlspecialchars($emp['name']) ?></td>
                                <td>
                                    <select name="status[<?= $emp_id ?>]" class="form-select">
                                        <?php foreach ($statuses as $st): ?>
                                        <option value="<?= $st ?>" <?= ($st === $current_status) ? 'selected' : '' ?>>
                                            <?= $st ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <button type="submit" class="btn btn-success">Lưu chấm công</button>
                </form>
            </div>
        </div>
    </div>

</body>

</html>