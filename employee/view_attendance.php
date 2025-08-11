<?php
// Kết nối database
include('../connect.php');
// Xử lý đăng nhập
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Lấy thông tin nhân viên
$user_id = $_SESSION['user_id'];
$employee = [];
$sql = "SELECT e.*, u.role, d.name as department_name 
        FROM employees e
        JOIN users u ON e.user_id = u.id
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE e.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();
}

// Xử lý chấm công
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['check_in'])) {
        // Xử lý chấm công vào
        $current_time = date('H:i:s');
        $current_date = date('Y-m-d');
        $late = max(0, (strtotime($current_time) - strtotime('08:00:00')) / 60); // Tính phút trễ

        $sql = "INSERT INTO attendance (employee_id, date, check_in, late_minutes, status)
                VALUES (?, ?, ?, ?, 'Có mặt')
                ON DUPLICATE KEY UPDATE check_in = VALUES(check_in), late_minutes = VALUES(late_minutes)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issi", $employee['id'], $current_date, $current_time, $late);
        $stmt->execute();
    } elseif (isset($_POST['check_out'])) {
        // Xử lý chấm công ra
        $current_time = date('H:i:s');
        $current_date = date('Y-m-d');
        $early = max(0, (strtotime('17:00:00') - strtotime($current_time)) / 60); // Tính phút sớm

        $sql = "UPDATE attendance SET check_out = ?, early_minutes = ? 
                WHERE employee_id = ? AND date = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siis", $current_time, $early, $employee['id'], $current_date);
        $stmt->execute();
    } elseif (isset($_POST['submit_leave'])) {
        // Xử lý xin nghỉ phép
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $reason = $_POST['reason'];

        $sql = "INSERT INTO leave_requests (employee_id, start_date, end_date, reason, approved)
                VALUES (?, ?, ?, ?, 0)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $employee['id'], $start_date, $end_date, $reason);
        $stmt->execute();

        // Cập nhật trạng thái nghỉ trong bảng attendance
        $period = new DatePeriod(
            new DateTime($start_date),
            new DateInterval('P1D'),
            new DateTime(date('Y-m-d', strtotime($end_date . ' +1 day')))
        );

        foreach ($period as $date) {
            $date_str = $date->format('Y-m-d');
            $sql = "INSERT INTO attendance (employee_id, date, status)
                    VALUES (?, ?, 'Nghỉ phép')
                    ON DUPLICATE KEY UPDATE status = VALUES(status)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $employee['id'], $date_str);
            $stmt->execute();
        }
    }
}

// Lấy dữ liệu chấm công
$attendance_data = [];
$sql = "SELECT * FROM attendance 
        WHERE employee_id = ? 
        ORDER BY date DESC 
        LIMIT 30";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $employee['id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $attendance_data[$row['date']] = $row;
}

// Lấy danh sách đơn xin nghỉ
$leave_requests = [];
$sql = "SELECT * FROM leave_requests 
        WHERE employee_id = ?
        ORDER BY start_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $employee['id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $leave_requests[] = $row;
}

// Tạo trạng thái theo giờ (giả lập)
$hourly_status = array_fill(0, 24, 'Vắng mặt');
$current_hour = date('G');
for ($i = 8; $i <= 17; $i++) {
    $hourly_status[$i] = ($i <= $current_hour) ? 'Có mặt' : 'Chưa đến giờ';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống chấm công - <?= htmlspecialchars($employee['name'] ?? '') ?></title>
    <style>
    body {
        font-family: Arial, sans-serif;
        margin: 0;
        padding: 20px;
        background-color: #f5f5f5;
    }

    .container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        padding: 20px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    th,
    td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }

    th {
        background-color: #f2f2f2;
    }

    .time-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        margin-top: 15px;
    }

    .time-slot {
        padding: 8px;
        border-radius: 4px;
        text-align: center;
        font-size: 13px;
    }

    .present {
        background-color: #d4edda;
    }

    .absent {
        background-color: #f8d7da;
    }

    .future {
        background-color: #e2e3e5;
    }

    .btn {
        padding: 10px 15px;
        margin: 5px;
        background-color: #4CAF50;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
    }

    .btn-out {
        background-color: #f44336;
    }

    .btn-leave {
        background-color: #2196F3;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 1;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 15% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 500px;
    }

    .tab {
        overflow: hidden;
        border: 1px solid #ccc;
        background-color: #f1f1f1;
        border-radius: 4px 4px 0 0;
    }

    .tab button {
        background-color: inherit;
        float: left;
        border: none;
        outline: none;
        cursor: pointer;
        padding: 10px 16px;
        transition: 0.3s;
    }

    .tab button:hover {
        background-color: #ddd;
    }

    .tab button.active {
        background-color: #4CAF50;
        color: white;
    }

    .tabcontent {
        display: none;
        padding: 15px;
        border: 1px solid #ccc;
        border-top: none;
        border-radius: 0 0 4px 4px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 8px;
        box-sizing: border-box;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    </style>
</head>

<body>
    <div style="max-width: 1200px; margin: 0 auto;">
        <h1>Hệ thống chấm công</h1>
        <p>Xin chào, <strong><?= htmlspecialchars($employee['name'] ?? '') ?></strong> |
            Mã NV: <?= htmlspecialchars($employee['employee_code'] ?? '') ?> |
            Phòng: <?= htmlspecialchars($employee['department_name'] ?? '') ?></p>
    </div>

    <div class="container">
        <!-- Cột trái -->
        <div class="card">
            <h2>Chấm công hôm nay: <?= date('d/m/Y') ?></h2>
            <div style="margin: 15px 0;">
                <form method="POST" style="display: inline;">
                    <button type="submit" name="check_in" class="btn">Chấm công vào</button>
                </form>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="check_out" class="btn btn-out">Chấm công ra</button>
                </form>
                <button onclick="openModal()" class="btn btn-leave">Xin nghỉ phép</button>
            </div>

            <h3>Trạng thái theo giờ:</h3>
            <div class="time-grid">
                <?php for ($i = 0; $i < 24; $i++): ?>
                <div class="time-slot <?=
                                            $hourly_status[$i] === 'Có mặt' ? 'present' : ($hourly_status[$i] === 'Chưa đến giờ' ? 'future' : 'absent')
                                            ?>">
                    <?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>:00<br>
                    <?= $hourly_status[$i] ?>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Cột phải -->
        <div class="card">
            <div class="tab">
                <button class="tablinks active" onclick="openTab(event, 'attendance')">Lịch sử chấm công</button>
                <button class="tablinks" onclick="openTab(event, 'leave')">Đơn xin nghỉ</button>
            </div>

            <div id="attendance" class="tabcontent" style="display: block;">
                <table>
                    <tr>
                        <th>Ngày</th>
                        <th>Vào</th>
                        <th>Ra</th>
                        <th>Trạng thái</th>
                        <th>Trễ (phút)</th>
                    </tr>
                    <?php foreach ($attendance_data as $date => $record): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($date)) ?></td>
                        <td><?= $record['check_in'] ? substr($record['check_in'], 0, 5) : '--:--' ?></td>
                        <td><?= $record['check_out'] ? substr($record['check_out'], 0, 5) : '--:--' ?></td>
                        <td><?= $record['status'] ?></td>
                        <td><?= $record['late_minutes'] ?? 0 ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <div id="leave" class="tabcontent">
                <table>
                    <tr>
                        <th>Từ ngày</th>
                        <th>Đến ngày</th>
                        <th>Lý do</th>
                        <th>Trạng thái</th>
                    </tr>
                    <?php foreach ($leave_requests as $request): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($request['start_date'])) ?></td>
                        <td><?= date('d/m/Y', strtotime($request['end_date'])) ?></td>
                        <td><?= htmlspecialchars($request['reason']) ?></td>
                        <td><?= $request['approved'] ? 'Đã duyệt' : 'Chờ duyệt' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal xin nghỉ phép -->
    <div id="leaveModal" class="modal">
        <div class="modal-content">
            <span style="float: right; cursor: pointer;" onclick="closeModal()">&times;</span>
            <h2>Đơn xin nghỉ phép</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="start_date">Từ ngày:</label>
                    <input type="date" id="start_date" name="start_date" required>
                </div>
                <div class="form-group">
                    <label for="end_date">Đến ngày:</label>
                    <input type="date" id="end_date" name="end_date" required>
                </div>
                <div class="form-group">
                    <label for="reason">Lý do:</label>
                    <textarea id="reason" name="reason" rows="3" required></textarea>
                </div>
                <button type="submit" name="submit_leave" class="btn btn-leave">Gửi đơn</button>
            </form>
        </div>
    </div>

    <script>
    // Tab functionality
    function openTab(evt, tabName) {
        var i, tabcontent, tablinks;
        tabcontent = document.getElementsByClassName("tabcontent");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }
        tablinks = document.getElementsByClassName("tablinks");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";
    }

    // Modal functionality
    function openModal() {
        document.getElementById('leaveModal').style.display = 'block';
        // Set default dates
        let today = new Date().toISOString().split('T')[0];
        document.getElementById('start_date').value = today;
        document.getElementById('end_date').value = today;
    }

    function closeModal() {
        document.getElementById('leaveModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target == document.getElementById('leaveModal')) {
            closeModal();
        }
    }
    </script>
    <div>
        <a href="dashboard_employee.php" class="btn btn-dashboard">Quay lại Dashboard</a>
    </div>
</body>

</html>