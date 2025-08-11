<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

// Gán biến session
$user_role = $_SESSION['role'];
$username = $_SESSION['username'];
$manager_user_id = $_SESSION['user_id'];

// Lấy thông tin phòng ban của Manager
$stmt = $conn->prepare("SELECT id, name FROM departments WHERE manager_id = ? LIMIT 1");
$stmt->bind_param("i", $manager_user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Bạn chưa được gán quản lý phòng ban nào.");
}
$department = $result->fetch_assoc();
$department_id = $department['id'];
$department_name = $department['name'];
$stmt->close();

// ======================= XỬ LÝ THÊM =======================
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $employee_id = intval($_POST['employee_id']);
    $date = $_POST['date'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $late_minutes = intval($_POST['late_minutes']);
    $early_minutes = intval($_POST['early_minutes']);
    $note = $_POST['note'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, check_in, check_out, late_minutes, early_minutes, note, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssiiss", $employee_id, $date, $check_in, $check_out, $late_minutes, $early_minutes, $note, $status);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_attendance.php");
    exit();
}

// ======================= XỬ LÝ SỬA =======================
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $attendance_id = intval($_POST['attendance_id']);
    $date = $_POST['date'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $late_minutes = intval($_POST['late_minutes']);
    $early_minutes = intval($_POST['early_minutes']);
    $note = $_POST['note'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE attendance SET date=?, check_in=?, check_out=?, late_minutes=?, early_minutes=?, note=?, status=? WHERE id=?");
    $stmt->bind_param("sssiiisi", $date, $check_in, $check_out, $late_minutes, $early_minutes, $note, $status, $attendance_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_attendance.php");
    exit();
}

// ======================= XỬ LÝ XÓA =======================
if (isset($_GET['delete'])) {
    $attendance_id = intval($_GET['delete']);
    $stmt = $conn->prepare("
        DELETE a FROM attendance a
        INNER JOIN employees e ON a.employee_id = e.id
        WHERE a.id=? AND e.department_id=?
    ");
    $stmt->bind_param("ii", $attendance_id, $department_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_attendance.php");
    exit();
}

// ======================= LẤY DANH SÁCH CHẤM CÔNG =======================
$stmt = $conn->prepare("
    SELECT a.id, a.date, a.check_in, a.check_out, a.late_minutes, a.early_minutes, a.note, a.status,
           e.name AS employee_name
    FROM attendance a
    INNER JOIN employees e ON a.employee_id = e.id
    WHERE e.department_id = ?
    ORDER BY a.date DESC
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$attendances = $stmt->get_result();
$stmt->close();

// Lấy danh sách nhân viên để thêm mới
$stmt = $conn->prepare("SELECT id, name FROM employees WHERE department_id = ? AND status='Đang làm'");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$employees_list = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý chấm công</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/manager.css">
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
        <h3>Quản lý chấm công - <?= htmlspecialchars($department_name) ?></h3>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">+ Thêm chấm công</button>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Nhân viên</th>
                    <th>Ngày</th>
                    <th>Giờ vào</th>
                    <th>Giờ ra</th>
                    <th>Đi muộn</th>
                    <th>Về sớm</th>
                    <th>Ghi chú</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $attendances->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['employee_name']) ?></td>
                        <td><?= htmlspecialchars($row['date']) ?></td>
                        <td><?= htmlspecialchars($row['check_in']) ?></td>
                        <td><?= htmlspecialchars($row['check_out']) ?></td>
                        <td><?= htmlspecialchars($row['late_minutes']) ?> phút</td>
                        <td><?= htmlspecialchars($row['early_minutes']) ?> phút</td>
                        <td><?= htmlspecialchars($row['note']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td>
                            <a href="#" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $row['id'] ?>">Sửa</a>
                            <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Xóa bản ghi này?')"
                                class="btn btn-danger btn-sm">Xóa</a>
                        </td>
                    </tr>

                    <!-- Modal Sửa -->
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Sửa chấm công</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="attendance_id" value="<?= $row['id'] ?>">
                                    <div class="mb-3">
                                        <label>Ngày</label>
                                        <input type="date" name="date" value="<?= $row['date'] ?>" class="form-control"
                                            required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Giờ vào</label>
                                        <input type="time" name="check_in" value="<?= $row['check_in'] ?>"
                                            class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label>Giờ ra</label>
                                        <input type="time" name="check_out" value="<?= $row['check_out'] ?>"
                                            class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label>Đi muộn (phút)</label>
                                        <input type="number" name="late_minutes" value="<?= $row['late_minutes'] ?>"
                                            class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label>Về sớm (phút)</label>
                                        <input type="number" name="early_minutes" value="<?= $row['early_minutes'] ?>"
                                            class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label>Ghi chú</label>
                                        <input type="text" name="note" value="<?= htmlspecialchars($row['note']) ?>"
                                            class="form-control">
                                    </div>
                                    <div class="mb-3">
                                        <label>Trạng thái</label>
                                        <select name="status" class="form-control">
                                            <option value="Có mặt" <?= $row['status'] === 'Có mặt' ? 'selected' : '' ?>>Có
                                                mặt</option>
                                            <option value="Nghỉ phép"
                                                <?= $row['status'] === 'Nghỉ phép' ? 'selected' : '' ?>>Nghỉ phép</option>
                                            <option value="Nghỉ không phép"
                                                <?= $row['status'] === 'Nghỉ không phép' ? 'selected' : '' ?>>Nghỉ không
                                                phép</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                    <button class="btn btn-primary" type="submit">Lưu</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Thêm -->
    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm chấm công</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label>Nhân viên</label>
                        <select name="employee_id" class="form-control" required>
                            <?php while ($emp = $employees_list->fetch_assoc()): ?>
                                <option value="<?= $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Ngày</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Giờ vào</label>
                        <input type="time" name="check_in" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Giờ ra</label>
                        <input type="time" name="check_out" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Đi muộn (phút)</label>
                        <input type="number" name="late_minutes" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Về sớm (phút)</label>
                        <input type="number" name="early_minutes" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Ghi chú</label>
                        <input type="text" name="note" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Trạng thái</label>
                        <select name="status" class="form-control">
                            <option value="Có mặt">Có mặt</option>
                            <option value="Nghỉ phép">Nghỉ phép</option>
                            <option value="Nghỉ không phép">Nghỉ không phép</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button class="btn btn-success" type="submit">Thêm</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>