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

// ======================= XỬ LÝ THÊM TÀI KHOẢN =======================
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $username_post = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $status = $_POST['status'];

    // Thêm vào bảng users
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, status, department_id) VALUES (?, ?, 'Employee', ?, ?)");
    $stmt->bind_param("sssi", $username_post, $password, $status, $department_id);
    $stmt->execute();
    $new_user_id = $stmt->insert_id;
    $stmt->close();

    // Thêm vào bảng employees
    $stmt = $conn->prepare("INSERT INTO employees (user_id, name, position, department_id, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issis", $new_user_id, $name, $position, $department_id, $status);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_accounts.php");
    exit();
}

// ======================= XỬ LÝ SỬA TÀI KHOẢN =======================
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $user_id = intval($_POST['user_id']);
    $username_post = trim($_POST['username']);
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $status = $_POST['status'];

    // Cập nhật bảng users
    $stmt = $conn->prepare("UPDATE users SET username=?, status=? WHERE id=? AND role='Employee' AND department_id=?");
    $stmt->bind_param("ssii", $username_post, $status, $user_id, $department_id);
    $stmt->execute();
    $stmt->close();

    // Cập nhật bảng employees
    $stmt = $conn->prepare("UPDATE employees SET name=?, position=?, status=? WHERE user_id=? AND department_id=?");
    $stmt->bind_param("sssii", $name, $position, $status, $user_id, $department_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_accounts.php");
    exit();
}

// ======================= XỬ LÝ XÓA TÀI KHOẢN =======================
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);

    // Xóa nhân viên
    $stmt = $conn->prepare("DELETE FROM employees WHERE user_id=? AND department_id=?");
    $stmt->bind_param("ii", $user_id, $department_id);
    $stmt->execute();
    $stmt->close();

    // Xóa tài khoản
    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='Employee' AND department_id=?");
    $stmt->bind_param("ii", $user_id, $department_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard_accounts.php");
    exit();
}

// ======================= LẤY DANH SÁCH TÀI KHOẢN =======================
$stmt = $conn->prepare("
    SELECT u.id AS user_id, u.username, u.role, u.status,
           e.name AS employee_name, e.position, e.status AS emp_status
    FROM users u
    INNER JOIN employees e ON u.id = e.user_id
    WHERE e.department_id = ? AND u.role = 'Employee'
");
$stmt->bind_param("i", $department_id);
$stmt->execute();
$accounts = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Quản lý tài khoản</title>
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
        <h3>Quản lý tài khoản - <?= htmlspecialchars($department_name) ?></h3>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addModal">+ Thêm tài khoản</button>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Nhân viên</th>
                    <th>Vị trí</th>
                    <th>Tài khoản</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $accounts->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['employee_name']) ?></td>
                        <td><?= htmlspecialchars($row['position']) ?></td>
                        <td><?= htmlspecialchars($row['username']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td>
                            <a href="#" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#editModal<?= $row['user_id'] ?>">Sửa</a>
                            <a href="?delete=<?= $row['user_id'] ?>" onclick="return confirm('Xóa tài khoản này?')"
                                class="btn btn-danger btn-sm">Xóa</a>
                        </td>
                    </tr>

                    <!-- Modal Sửa -->
                    <div class="modal fade" id="editModal<?= $row['user_id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Sửa tài khoản</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="user_id" value="<?= $row['user_id'] ?>">
                                    <div class="mb-3">
                                        <label>Tài khoản</label>
                                        <input type="text" name="username" class="form-control"
                                            value="<?= htmlspecialchars($row['username']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Tên nhân viên</label>
                                        <input type="text" name="name" class="form-control"
                                            value="<?= htmlspecialchars($row['employee_name']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label>Vị trí</label>
                                        <input type="text" name="position" class="form-control"
                                            value="<?= htmlspecialchars($row['position']) ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label>Trạng thái</label>
                                        <select name="status" class="form-control">
                                            <option value="Active" <?= $row['status'] === 'Active' ? 'selected' : '' ?>>
                                                Active</option>
                                            <option value="Inactive" <?= $row['status'] === 'Inactive' ? 'selected' : '' ?>>
                                                Inactive</option>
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
                    <h5 class="modal-title">Thêm tài khoản</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label>Tài khoản</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Tên nhân viên</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Vị trí</label>
                        <input type="text" name="position" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Trạng thái</label>
                        <select name="status" class="form-control">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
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