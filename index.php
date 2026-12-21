
<?php
require_once "config/db.php";

// ========================
// นับจำนวนข้อมูล
// ========================

function countData($conn, $table) {
    $allowed = ['students', 'teachers', 'courses', 'departments', 'enrollments'];

    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM `$table`"
    );

    return mysqli_fetch_assoc($result)['total'] ?? 0;
}

$totalStudents = countData($conn, 'students');
$totalTeachers = countData($conn, 'teachers');
$totalCourses = countData($conn, 'courses');
$totalDepartments = countData($conn, 'departments');
$totalEnrollments = countData($conn, 'enrollments');

// ========================
// นักศึกษาที่เพิ่มล่าสุด
// ========================

$sqlRecent = "
    SELECT students.*, departments.department_name
    FROM students
    LEFT JOIN departments
    ON students.department_id = departments.department_id
    ORDER BY students.student_id DESC
    LIMIT 5
";

$recentStudents = mysqli_query($conn, $sqlRecent);

// ========================
// จำนวนนักศึกษาแต่ละคณะ
// ========================

$sqlDepartment = "
    SELECT
        departments.department_name,
        COUNT(students.student_id) AS total
    FROM departments
    LEFT JOIN students
    ON departments.department_id = students.department_id
    GROUP BY departments.department_id, departments.department_name
    ORDER BY total DESC
";

$departmentData = mysqli_query($conn, $sqlDepartment);

function e($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Student System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <h2>STUDENT</h2>
    <p>Management System</p>

    <a href="index.php" class="active">Dashboard</a>
    <a href="students.php">จัดการนักศึกษา</a>
    <a href="teachers.php">จัดการอาจารย์</a>
    <a href="courses.php">จัดการรายวิชา</a>
    <a href="enrollments.php">ลงทะเบียนเรียน</a>
    <a href="reports.php">รายงานผลการเรียน</a>

</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="dashboard-header">
        <div>
            <h1>Dashboard</h1>
            <p>ภาพรวมระบบจัดการนักศึกษา</p>
        </div>

        <div class="header-date">
            Student Management System
        </div>
    </div>

    <!-- STATISTICS -->

    <div class="dashboard-cards">

        <div class="stat-card blue">
            <div class="stat-icon">👨‍🎓</div>
            <p>นักศึกษาทั้งหมด</p>
            <h2><?php echo $totalStudents; ?></h2>
            <span>Students</span>
        </div>

        <div class="stat-card green">
            <div class="stat-icon">🏢</div>
            <p>คณะ / แผนก</p>
            <h2><?php echo $totalDepartments; ?></h2>
            <span>Departments</span>
        </div>

        <div class="stat-card purple">
            <div class="stat-icon">👨‍🏫</div>
            <p>อาจารย์ทั้งหมด</p>
            <h2><?php echo $totalTeachers; ?></h2>
            <span>Teachers</span>
        </div>

        <div class="stat-card orange">
            <div class="stat-icon">📚</div>
            <p>รายวิชาทั้งหมด</p>
            <h2><?php echo $totalCourses; ?></h2>
            <span>Courses</span>
        </div>

        <div class="stat-card red">
            <div class="stat-icon">📝</div>
            <p>การลงทะเบียน</p>
            <h2><?php echo $totalEnrollments; ?></h2>
            <span>Enrollments</span>
        </div>

    </div>

    <!-- QUICK ACTIONS -->

    <div class="dashboard-section">
        <h2>เมนูด่วน</h2>

        <div class="quick-actions">

            <a href="students.php?action=add">
                <span>➕</span>
                เพิ่มนักศึกษา
            </a>

            <a href="students.php">
                <span>👨‍🎓</span>
                ข้อมูลนักศึกษา
            </a>

            <a href="students.php">
                <span>🔍</span>
                ค้นหานักศึกษา
            </a>

            <a href="teachers.php?action=add">
                <span>👨‍🏫</span>
                เพิ่มอาจารย์
            </a>

        </div>
    </div>

    <!-- RECENT STUDENTS -->

    <div class="dashboard-section">

        <div class="section-heading">
            <h2>นักศึกษาที่เพิ่มล่าสุด</h2>
            <a href="students.php">ดูทั้งหมด →</a>
        </div>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>รหัสนักศึกษา</th>
                        <th>ชื่อ - นามสกุล</th>
                        <th>คณะ / แผนก</th>
                        <th>เบอร์โทร</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (mysqli_num_rows($recentStudents) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($recentStudents)): ?>

                        <tr>
                            <td><?php echo e($row['student_code']); ?></td>

                            <td>
                                <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?>
                            </td>

                            <td>
                                <?php echo e($row['department_name'] ?? 'ไม่ระบุ'); ?>
                            </td>

                            <td><?php echo e($row['phone']); ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" style="text-align:center">
                            ยังไม่มีข้อมูลนักศึกษา
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>
    </div>

    <!-- DEPARTMENT SUMMARY -->

    <div class="dashboard-section">

        <h2>จำนวนนักศึกษาแยกตามคณะ</h2>

        <div class="department-list">

            <?php while ($dept = mysqli_fetch_assoc($departmentData)): ?>

                <div class="department-item">

                    <span>
                        <?php echo e($dept['department_name']); ?>
                    </span>

                    <strong>
                        <?php echo $dept['total']; ?> คน
                    </strong>

                </div>

            <?php endwhile; ?>

        </div>

    </div>

</div>

</body>
</html>
