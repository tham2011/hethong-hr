<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: ../login.php");
    exit();
}
require '../connect.php';

$manager_id = $_SESSION['user_id'];

// Lấy phòng ban mà Manager đang quản lý
$stmt = $conn->prepare("SELECT department_id FROM users WHERE id = ?");
$stmt->bind_param("i", $manager_id);
$stmt->execute();
$dept = $stmt->get_result()->fetch_assoc();
$stmt->close();

$department_id = $dept['department_id'];
$message = "";

// Xử lý thêm nhân viên
if (isset($_POST['add'])) {
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);

    if ($name) {
        $stmt = $conn->prepare("INSERT INTO employees (name, position, department_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $position, $department_id);
        if ($stmt->execute()) {
            $message = "Thêm nhân viên thành công!";
        } else {
            $message = "Lỗi khi thêm nhân viên.";
        }
        $stmt->close();
    } else {
        $message = "Vui lòng nhập họ tên.";
    }
}

// Xử lý sửa nhân viên
if (isset($_POST['edit'])) {
    $id = $_POST['id'];
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);

    $stmt = $conn->prepare("UPDATE employees SET name=?, position=? WHERE id=? AND department_id=?");
    $stmt->bind_param("ssii", $name, $position, $id, $department_id);
    if ($stmt->execute()) {
        $message = "Cập nhật nhân viên thành công!";
    } else {
        $message = "Lỗi khi cập nhật.";
    }
    $stmt->close();
}

// Xử lý xóa nhân viên
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM employees WHERE id=? AND department_id=?");
    $stmt->bind_param("ii", $id, $department_id);
    if ($stmt->execute()) {
        $message = "Xóa nhân viên thành công!";
    } else {
        $message = "Lỗi khi xóa.";
    }
    $stmt->close();
}

// Lấy danh sách nhân viên thuộc phòng ban
$stmt = $conn->prepare("SELECT * FROM employees WHERE department_id = ?");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$employees = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý nhân viên</title>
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
        <h3 class="mb-4">👥 Quản lý nhân viên phòng ban</h3>
        <?php if (!empty($message)): ?>
            <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- Form thêm nhân viên -->
        <div class="card p-4 mb-4">
            <h5>➕ Thêm nhân viên</h5>
            <form method="POST">
                <div class="row g-2">
                    <div class="col-md-4"><input type="text" name="name" class="form-control" placeholder="Họ tên">
                    </div>
                    <div class="col-md-4"><input type="text" name="position" class="form-control" placeholder="Chức vụ">
                    </div>
                    <div class="col-md-4"><button type="submit" name="add" class="btn btn-primary w-100">Thêm</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bảng danh sách nhân viên -->
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Họ tên</th>
                        <th>Chức vụ</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $stt = 1;
                    while ($row = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?= $stt++ ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['position']) ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="name" value="<?= htmlspecialchars($row['name']) ?>">
                                    <input type="hidden" name="position" value="<?= htmlspecialchars($row['position']) ?>">
                                    <button type="submit" name="edit" class="btn btn-sm btn-warning">✏️ Sửa</button>
                                </form>
                                <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Xóa nhân viên này?')">🗑 Xóa</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>

</html>