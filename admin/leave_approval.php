<?php
// admin/leave_approval.php
session_start();

// Kiểm tra quyền Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../login.php");
    exit();
}

// Kết nối database
include('../connect.php');

// Xử lý phê duyệt/từ chối đơn
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve'])) {
        $request_id = $_POST['request_id'];
        $sql = "UPDATE leave_requests SET approved = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();

        // Cập nhật trạng thái trong bảng attendance
        $sql = "UPDATE attendance SET status = 'Nghỉ phép' 
                WHERE employee_id = (SELECT employee_id FROM leave_requests WHERE id = ?)
                AND date BETWEEN (SELECT start_date FROM leave_requests WHERE id = ?) 
                AND (SELECT end_date FROM leave_requests WHERE id = ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $request_id, $request_id, $request_id);
        $stmt->execute();
    } elseif (isset($_POST['reject'])) {
        $request_id = $_POST['request_id'];
        $sql = "UPDATE leave_requests SET approved = 2 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();

        // Xóa trạng thái nghỉ trong bảng attendance
        $sql = "DELETE FROM attendance 
                WHERE employee_id = (SELECT employee_id FROM leave_requests WHERE id = ?)
                AND date BETWEEN (SELECT start_date FROM leave_requests WHERE id = ?) 
                AND (SELECT end_date FROM leave_requests WHERE id = ?)
                AND status = 'Nghỉ phép'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iii", $request_id, $request_id, $request_id);
        $stmt->execute();
    }
}

// Lấy danh sách đơn chờ duyệt
$sql = "SELECT lr.*, e.name as employee_name, e.employee_code, d.name as department_name
        FROM leave_requests lr
        JOIN employees e ON lr.employee_id = e.id
        JOIN departments d ON e.department_id = d.id
        WHERE lr.approved = 0
        ORDER BY lr.start_date ASC";
$pending_requests = $conn->query($sql);

// Lấy danh sách đơn đã xử lý
$sql = "SELECT lr.*, e.name as employee_name, e.employee_code, d.name as department_name
        FROM leave_requests lr
        JOIN employees e ON lr.employee_id = e.id
        JOIN departments d ON e.department_id = d.id
        WHERE lr.approved != 0
        ORDER BY lr.start_date DESC";
$processed_requests = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn nghỉ phép - Admin</title>
    <style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 20px;
        background-color: #f5f5f5;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    h1 {
        color: #333;
        border-bottom: 2px solid #4CAF50;
        padding-bottom: 10px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
    }

    th,
    td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    th {
        background-color: #f8f9fa;
        font-weight: bold;
    }

    tr:hover {
        background-color: #f5f5f5;
    }

    .status-pending {
        color: #FFC107;
        font-weight: bold;
    }

    .status-approved {
        color: #4CAF50;
        font-weight: bold;
    }

    .status-rejected {
        color: #F44336;
        font-weight: bold;
    }

    .btn {
        padding: 6px 12px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
    }

    .btn-approve {
        background-color: #4CAF50;
        color: white;
    }

    .btn-reject {
        background-color: #F44336;
        color: white;
        margin-left: 5px;
    }

    .tabs {
        display: flex;
        margin-bottom: 20px;
        border-bottom: 1px solid #ddd;
    }

    .tab {
        padding: 10px 20px;
        cursor: pointer;
        background-color: #f1f1f1;
        margin-right: 5px;
        border-radius: 5px 5px 0 0;
    }

    .tab.active {
        background-color: #4CAF50;
        color: white;
    }

    .tab-content {
        display: none;
    }

    .tab-content.active {
        display: block;
    }
    </style>
</head>


<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phê duyệt đơn nghỉ phép</title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 20px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th,
    td {
        padding: 10px;
        border: 1px solid #ddd;
        text-align: left;
    }

    th {
        background-color: #f2f2f2;
    }

    .btn {
        padding: 5px 10px;
        color: white;
        border: none;
        border-radius: 3px;
        cursor: pointer;
    }

    .approve {
        background-color: #4CAF50;
    }

    .reject {
        background-color: #f44336;
    }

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
        <h1>Đơn xin nghỉ phép chờ duyệt</h1>

        <table>
            <tr>
                <th>Mã NV</th>
                <th>Tên nhân viên</th>
                <th>Từ ngày</th>
                <th>Đến ngày</th>
                <th>Số ngày</th>
                <th>Lý do</th>
                <th>Thao tác</th>
            </tr>
            <?php while ($request = $pending_requests->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($request['employee_code']) ?></td>
                <td><?= htmlspecialchars($request['employee_name']) ?></td>
                <td><?= date('d/m/Y', strtotime($request['start_date'])) ?></td>
                <td><?= date('d/m/Y', strtotime($request['end_date'])) ?></td>
                <td><?= (strtotime($request['end_date']) - strtotime($request['start_date'])) / (60 * 60 * 24) + 1 ?>
                </td>
                <td><?= htmlspecialchars($request['reason']) ?></td>
                <td>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                        <button type="submit" name="approve" class="btn approve">Duyệt</button>
                        <button type="submit" name="reject" class="btn reject">Từ chối</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>


    </div>
</body>

</html>