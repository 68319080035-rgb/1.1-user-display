<?php
// fetch_user_data.php - ไฟล์นี้ถูกเรียกผ่าน AJAX จาก index.php (หรือหน้า Admin Dashboard)

session_start();

// *** ความปลอดภัย: ตรวจสอบสิทธิ์ Admin ***
// ต้องมี role เป็น 'admin' เท่านั้นถึงจะประมวลผลต่อ
if (!isset($_SESSION['cus_id']) || (($_SESSION['role'] ?? 'user') !== 'admin')) {
    http_response_code(403); 
    echo "Access Denied. Admin privileges required.";
    exit();
}

// ---------------------------------------------------------------------
// *** ส่วนที่ 1: การเชื่อมต่อฐานข้อมูล ***
// ---------------------------------------------------------------------
$db_host = 'localhost';
$db_user = 'root'; 
$db_pass = '';     
$db_name = 'wee'; // ชื่อฐานข้อมูล 'wee' ตามที่คุณยืนยัน
// ---------------------------------------------------------------------

// ใช้ mysqli ในการเชื่อมต่อ
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// ตรวจสอบการเชื่อมต่อ 
if ($conn->connect_error) { 
    http_response_code(500);
    echo "Database Connection Failed! Please check DB name, user, and password. Error: " . $conn->connect_error;
    exit();
}
// ตั้งค่าภาษาและ character set
$conn->set_charset("utf8mb4");

// ---------------------------------------------------------------------
// *** ส่วนที่ 2: การดึงข้อมูลจากตาราง users (ใช้คอลัมน์ที่มีอยู่จริงตามที่ผู้ใช้ส่งรูปมา) ***
// ---------------------------------------------------------------------

// รับค่า filter (index.php ส่งมาเป็น role แต่เราใช้ status ใน DB)
$filter_value = $_GET['role'] ?? 'user'; 
$status_column = 'status'; // คอลัมน์สถานะ (ยืนยันว่าชื่อ 'status')
$phone_column = 'phone';   // คอลัมน์เบอร์โทรศัพท์ (จากภาพ)

// ใช้ Prepared Statement เพื่อป้องกัน SQL Injection
// แก้ไข: ลบคอลัมน์วันที่ที่ไม่ปรากฏในตารางจริงออก
// ดึงข้อมูล: cus_id, username, password, fullname, phone, status
$sql = "SELECT cus_id, username, fullname, {$phone_column}, {$status_column} FROM users WHERE {$status_column} = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    // แจ้ง Error ให้ชัดเจนขึ้น
    echo "SQL Prepare Failed. Possible reasons: Missing 'users' table or missing one of the listed columns. Error: " . $conn->error;
    exit();
}

// ผูกพารามิเตอร์
$stmt->bind_param("s", $filter_value);
$stmt->execute();
$result = $stmt->get_result();
$data = [];

// ดึงข้อมูลทั้งหมด
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

$stmt->close();
$conn->close();

// ---------------------------------------------------------------------
// *** ส่วนที่ 3: สร้างตาราง HTML (ปรับให้แสดงคอลัมน์ 'เบอร์โทรศัพท์' แทน 'วันที่สมัคร') ***
// ---------------------------------------------------------------------

$html = '<div class="table-responsive">';
$html .= '<table class="table table-striped table-hover table-bordered caption-top">';
$html .= '<caption>ข้อมูลผู้ใช้งาน (Status: ' . htmlspecialchars($filter_value) . ') - ดึงจากตาราง users</caption>';
// ปรับหัวตารางให้แสดงคอลัมน์ที่มีอยู่จริง
$html .= '<thead><tr><th>User ID</th><th>Username</th><th>ชื่อเต็ม</th><th>เบอร์โทรศัพท์</th><th>Status</th></tr></thead>';
$html .= '<tbody>';

if (empty($data)) {
    $html .= '<tr><td colspan="5" class="text-center text-muted fst-italic">ไม่พบรายการผู้ใช้งาน</td></tr>';
} else {
    foreach ($data as $row) {
        $current_status = $row[$status_column];
        $badge_color = ($current_status == 'admin') ? 'danger' : 'secondary';
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($row['cus_id']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['username']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row['fullname']) . '</td>';
        $html .= '<td>' . htmlspecialchars($row[$phone_column]) . '</td>'; // แสดงเบอร์โทรศัพท์
        $html .= '<td><span class="badge bg-' . $badge_color . '">' . htmlspecialchars($current_status) . '</span></td>';
        $html .= '</tr>';
    }
}

$html .= '</tbody></table>';
$html .= '</div>';

echo $html;

?>