<?php
session_start();

// Kết nối DB
include '../connect.php';

$sql = "SELECT id, username, department_id FROM users WHERE role = 'Manager' AND status = 'Active'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $user_id = $row['id'];
        $username = $row['username'];
        $department_id = $row['department_id'];

        // Kiểm tra user đã có trong employees chưa
        $check = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
        $check->bind_param("i", $user_id);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows == 0) {
            // Thêm vào bảng employees
            $employee_code = 'NV' . str_pad($user_id, 3, '0', STR_PAD_LEFT);
            $position = 'Quản lý';
            $status = 'Đang làm';
            $name = $username;

            $insert = $conn->prepare("INSERT INTO employees (user_id, department_id, name, salary, status, position, employee_code) VALUES (?, ?, ?, 0, ?, ?, ?)");
            $insert->bind_param("iissss", $user_id, $department_id, $name, $status, $position, $employee_code);
            $insert->execute();
        }
    }
    echo "Đồng bộ quản lý vào bảng employees thành công.";
} else {
    echo "Không tìm thấy user quản lý nào.";
}

// Lấy dữ liệu tìm kiếm & lọc
$search = $_GET['search'] ?? '';
$filter_dept = $_GET['department'] ?? '';
$filter_status = $_GET['status'] ?? '';

// Truy vấn tất cả nhân viên (bao gồm cả quản lý)
$sql = "SELECT e.id, e.name, e.position, e.status, e.salary, d.name AS department_name
        FROM employees e
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE 1=1";

$params = [];
$types = "";

// Tìm kiếm theo tên hoặc mã NV
if (!empty($search)) {
    $sql .= " AND (e.name LIKE ? OR e.id LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= "ss";
}

// Lọc theo phòng ban
if (!empty($filter_dept)) {
    $sql .= " AND e.department_id = ?";
    $params[] = $filter_dept;
    $types .= "i";
}

// Lọc theo trạng thái
if (!empty($filter_status)) {
    $sql .= " AND e.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Lấy danh sách phòng ban
$departments = $conn->query("SELECT * FROM departments");
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <title>Quản lý nhân viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        .main-content {
            margin-left: 250px;
            /* đúng bằng chiều rộng sidebar */
            padding: 20px;
        }

        h2 {
            margin-bottom: 20px;
            color: #333;
            user-select: none;
        }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .top-bar a.btn {
            background-color: #007bff;
            color: #fff;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.3s ease;
        }

        .top-bar a.btn:hover {
            background-color: #0056b3;
        }

        .filters {
            margin-bottom: 25px;
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filters input,
        .filters select {
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid #ccc;
            min-width: 220px;
            font-size: 14px;
        }

        .filters button {
            padding: 10px 20px;
            background-color: #007bff;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            color: white;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.07);
        }

        th,
        td {
            padding: 14px 18px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 14px;
        }

        th {
            background-color: #f8f9fa;
            font-weight: 700;
            color: #444;
        }

        tbody tr:hover {
            background-color: #f1f9ff;
        }

        .status-label {
            padding: 6px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            color: #fff;
            display: inline-block;
        }

        .status-working {
            background-color: #28a745;
        }

        .status-left {
            background-color: #dc3545;
        }

        .position-manager {
            color: #ff5733;
            font-weight: bold;
        }

        .position-employee {
            color: #007bff;
        }

        .actions a {
            margin-right: 12px;
            text-decoration: none;
            font-size: 18px;
        }

        .actions a.btn-edit {
            color: #007bff;
        }

        .actions a.btn-delete {
            color: #dc3545;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content container">
        <main class="main" role="main">
            <div class="top-bar">
                <h2>Quản lý nhân viên</h2>
                <a href="add_employee.php" class="btn"><i class="fas fa-plus"></i> Thêm nhân viên</a>
            </div>

            <form method="GET" class="filters" role="search" aria-label="Tìm kiếm và lọc nhân viên">
                <input type="text" name="search" placeholder="Tìm kiếm theo tên hoặc mã NV"
                    value="<?= htmlspecialchars($search) ?>" aria-label="Tìm kiếm nhân viên">

                <select name="department">
                    <option value="">-- Tất cả phòng ban --</option>
                    <?php while ($dept = $departments->fetch_assoc()) : ?>
                        <option value="<?= $dept['id'] ?>" <?= ($filter_dept == $dept['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($dept['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <select name="status">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="Đang làm" <?= ($filter_status == 'Đang làm') ? 'selected' : '' ?>>Đang làm</option>
                    <option value="Nghỉ việc" <?= ($filter_status == 'Nghỉ việc') ? 'selected' : '' ?>>Nghỉ việc
                    </option>
                </select>

                <button type="submit">Lọc</button>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>MÃ NV</th>
                        <th>HỌ TÊN</th>
                        <th>PHÒNG BAN</th>
                        <th>CHỨC VỤ</th>
                        <th>TRẠNG THÁI</th>
                        <th>THAO TÁC</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0) : ?>
                        <?php while ($row = $result->fetch_assoc()) : ?>
                            <tr>
                                <td>NV<?= str_pad($row['id'], 3, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['department_name']) ?></td>
                                <td
                                    class="<?= (stripos($row['position'], 'quản lý') !== false) ? 'position-manager' : 'position-employee' ?>">
                                    <?= htmlspecialchars($row['position']) ?>
                                </td>
                                <td>
                                    <span
                                        class="status-label <?= ($row['status'] == 'Đang làm') ? 'status-working' : 'status-left' ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <a href="edit_employee.php?id=<?= $row['id'] ?>" class="btn-edit" title="Sửa">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <a href="delete_employee.php?id=<?= $row['id'] ?>"
                                        onclick="return confirm('Bạn có chắc chắn muốn xoá nhân viên này?')" class="btn-delete"
                                        title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="6" style="text-align:center; font-style: italic; color: #777;">
                                Không tìm thấy nhân viên nào.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>

</html>