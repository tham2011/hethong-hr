<?php
include('../connect.php');
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

$error = '';
$success = '';

// Thêm phòng ban
if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $manager_id = $_POST['manager_id'];

    $stmt = $conn->prepare("INSERT INTO departments (name, manager_id) VALUES (?, ?)");
    $stmt->bind_param("si", $name, $manager_id);

    if ($stmt->execute()) {
        $department_id = $conn->insert_id;

        // Cập nhật phòng ban cho user quản lý
        $stmt2 = $conn->prepare("UPDATE users SET department_id = ? WHERE id = ?");
        $stmt2->bind_param("ii", $department_id, $manager_id);
        $stmt2->execute();

        $success = "Thêm phòng ban thành công và đồng bộ trưởng phòng.";
    } else {
        $error = "Lỗi khi thêm phòng ban: " . $stmt->error;
    }
}

// Cập nhật phòng ban
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $manager_id = $_POST['manager_id'];

    $stmt = $conn->prepare("UPDATE departments SET name=?, manager_id=? WHERE id=?");
    $stmt->bind_param("sii", $name, $manager_id, $id);

    if ($stmt->execute()) {
        // Đồng bộ lại phòng ban cho trưởng phòng
        $stmt2 = $conn->prepare("UPDATE users SET department_id = ? WHERE id = ?");
        $stmt2->bind_param("ii", $id, $manager_id);
        $stmt2->execute();

        $success = "Cập nhật phòng ban thành công và đồng bộ trưởng phòng.";
    } else {
        $error = "Lỗi khi cập nhật phòng ban: " . $stmt->error;
    }
}

// Xóa phòng ban
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Kiểm tra có nhân viên thuộc phòng ban không
    $stmt_check = $conn->prepare("SELECT COUNT(*) AS cnt FROM employees WHERE department_id = ?");
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    $row_check = $res_check->fetch_assoc();

    if ($row_check['cnt'] > 0) {
        $error = "Không thể xóa phòng ban vì còn " . $row_check['cnt'] . " nhân viên thuộc phòng ban này.";
    } else {
        $stmt = $conn->prepare("DELETE FROM departments WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Xóa phòng ban thành công.";
        } else {
            $error = "Lỗi khi xóa phòng ban: " . $stmt->error;
        }
    }
}

// Lấy danh sách phòng ban kèm tên trưởng phòng và chức vụ trưởng phòng (không lấy d.position)
$sql = "SELECT d.id, d.name, u.username AS manager_name, e.position AS manager_position,
        (SELECT COUNT(*) FROM employees e2 WHERE e2.department_id = d.id) AS employee_count
        FROM departments d
        LEFT JOIN users u ON d.manager_id = u.id
        LEFT JOIN employees e ON e.user_id = d.manager_id";
$result = $conn->query($sql);

// Lấy danh sách quản lý để chọn trong form
$managers = $conn->query("SELECT id, username FROM users WHERE role = 'Manager'");
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý phòng ban</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
    .main-content {
        margin-left: 250px;
        padding: 20px;
    }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content container">
        <h3 class="mb-4">Quản lý phòng ban</h3>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Form thêm mới phòng ban -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="POST" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <input type="text" name="name" class="form-control" placeholder="Tên phòng ban" required>
                    </div>
                    <div class="col-md-5">
                        <select name="manager_id" class="form-select" required>
                            <option value="">-- Chọn trưởng phòng --</option>
                            <?php
                            $managers->data_seek(0);
                            while ($m = $managers->fetch_assoc()): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['username']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="add" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Thêm
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bảng danh sách phòng ban -->
        <div class="card">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Mã PB</th>
                            <th>Tên phòng ban</th>
                            <th>Trưởng phòng</th>
                            <th>Chức vụ trưởng phòng</th>
                            <th>Số nhân viên</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <form method="POST" style="margin-bottom:0;">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <td><?= $row['id'] ?></td>
                                <td>
                                    <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>"
                                        required>
                                </td>
                                <td>
                                    <select name="manager_id" required>
                                        <?php
                                            $managers->data_seek(0);
                                            while ($m = $managers->fetch_assoc()):
                                            ?>
                                        <option value="<?= $m['id'] ?>"
                                            <?= ($m['username'] == $row['manager_name']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($m['username']) ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </td>
                                <td><?= htmlspecialchars($row['manager_position'] ?? 'Chưa có') ?></td>
                                <td><?= $row['employee_count'] ?></td>
                                <td>
                                    <button type="submit" name="update" class="action-btn text-success" title="Sửa">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <a href="?delete=<?= $row['id'] ?>"
                                        onclick="return confirm('Bạn có chắc muốn xoá?')" class="action-btn text-danger"
                                        title="Xóa">
                                        <i class="bi bi-trash-fill"></i>
                                    </a>
                                </td>
                            </form>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>

</html>