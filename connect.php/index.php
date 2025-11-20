<?php
session_start();
// ตรวจสอบการเข้าสู่ระบบ
if (!isset($_SESSION['cus_id'])) {
    // ถ้ายังไม่ล็อกอิน ให้ไปที่ login.php
    echo "<script>window.location='login.php';</script>";
    exit();
}

// *** ตรวจสอบสิทธิ์ Admin (สำคัญมาก) ***
// ตรวจสอบว่า role ใน session เป็น 'admin' เท่านั้น
if (($_SESSION['role'] ?? 'user') !== 'admin') {
    // ถ้าไม่เป็น admin ก็ให้แสดงหน้าผู้ใช้ทั่วไป หรือจัดการตามที่กำหนด
    // ในตัวอย่างนี้ ถ้าไม่ใช่ Admin ก็ยังอยู่หน้า index.php ซึ่งอาจจะเป็นหน้า Home ของผู้ใช้ทั่วไป
    // แต่ควรเปลี่ยนไปหน้าอื่นเพื่อความปลอดภัย ในที่นี้ใช้ window.location='index.php' ซึ่งปกติจะไม่ทำแบบนี้ แต่ทำเพื่อแสดงจุดตรวจสอบ
    echo "<div class='alert alert-danger'>คุณไม่มีสิทธิ์เข้าถึงหน้าผู้ดูแลระบบ</div>"; // แสดงข้อความแทนการ Redirect ซ้ำซ้อน
    // หรือ
    // echo "<script>window.location='user_home.php';</script>";
    // exit();
}

$admin_name = htmlspecialchars($_SESSION['fullname'] ?? 'ผู้ดูแลระบบ');

// *** DEBUG: ดึงค่า Role เพื่อแสดงในหน้าจอชั่วคราวสำหรับการตรวจสอบ (ช่วยในการ Debug เรื่องสิทธิ์) ***
$current_role = htmlspecialchars($_SESSION['role'] ?? 'NOT SET'); 
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | ข้อมูลกิจกรรม</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Noto Sans Thai', sans-serif;
            background-color: #f0f2f5;
            padding-top: 56px; 
            min-height: 100vh;
        }
        .navbar-custom { background-color: #1877f2; }
        .admin-card {
            max-width: 900px;
            margin: 20px auto;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="#"><i class="bi bi-shield-lock-fill"></i> ADMIN PANEL</a>
            <div class="d-flex align-items-center">
                <span class="navbar-text text-white me-3">สวัสดี, <?php echo $admin_name; ?></span>
                <!-- *** DEBUG STATUS DISPLAY (แถบสีเหลือง) *** -->
                <span class="badge bg-warning text-dark me-3">ROLE: <?php echo $current_role; ?></span>
                <!-- *** END DEBUG STATUS *** -->
                <a class="btn btn-outline-light btn-sm" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> ออก
                </a>
            </div>
        </div>
    </nav>
    
    <div class="admin-card">
        <h2 class="fw-bold"><i class="bi bi-person-lines-fill"></i> ข้อมูลกิจกรรมผู้ใช้งาน</h2>
        
        <hr>

        <!-- ปุ่มดึงข้อมูล -->
        <button class="btn btn-success btn-lg mb-4" id="fetchDataBtn">
            <i class="bi bi-database-check"></i> ดึงข้อมูล Status: User
        </button>

        <!-- พื้นที่แสดงตาราง -->
        <div id="dataOutput">
            <div class="alert alert-info text-center" role="alert">
                คลิกปุ่มด้านบนเพื่อแสดงข้อมูล
            </div>
        </div>
    </div>

    <!-- JavaScript & Custom Script -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('fetchDataBtn').addEventListener('click', function() {
            const outputDiv = document.getElementById('dataOutput');
            const button = this;

            // 1. แสดงสถานะโหลด
            outputDiv.innerHTML = `<div class="text-center p-3"><div class="spinner-border text-primary" role="status"></div><p class="mt-2 text-muted">กำลังดึงข้อมูล...</p></div>`;
            button.disabled = true;

            // 2. เรียก AJAX
            fetch('fetch_user_data.php?status=user')
                .then(response => {
                    // ตรวจสอบสถานะการเข้าถึง
                    if (response.status === 403) { throw new Error('การเข้าถึงถูกปฏิเสธ (ไม่มีสิทธิ์ Admin)'); }
                    if (!response.ok) { throw new Error(`HTTP Error! Status: ${response.status}`); }
                    return response.text();
                })
                .then(data => {
                    // 3. แสดงผลตาราง
                    outputDiv.innerHTML = data.trim() === '' 
                        ? `<div class="alert alert-warning text-center" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> ไม่พบข้อมูล</div>`
                        : data;
                })
                .catch(error => {
                    // 4. แสดงข้อผิดพลาด
                    console.error('Fetch error:', error);
                    outputDiv.innerHTML = `<div class="alert alert-danger text-center" role="alert">**ข้อผิดพลาด** ${error.message}</div>`;
                })
                .finally(() => {
                    button.disabled = false;
                });
        });
    </script>
</body>
</html>