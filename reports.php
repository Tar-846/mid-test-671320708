
<?php
require_once __DIR__ . "/config/db.php";

// ฟังก์ชันป้องกันการแสดง HTML ที่ไม่ปลอดภัย
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// รับค่าค้นหา
$search = trim($_GET['search'] ?? '');
$semesterId = (int)($_GET['semester_id'] ?? 0);

// ดึงข้อมูลภาคเรียนสำหรับตัวเลือก
$semesters = $conn->query("
    SELECT semester_id, semester_number, academic_year
    FROM semesters
    ORDER BY academic_year DESC, semester_number ASC
");

// ค้นหาผลการเรียน
$sql = "
    SELECT
        e.enrollment_id,
        s.student_code,
        s.first_name,
        s.last_name,
        c.course_code,
        c.course_name,
        sm.semester_number,
        sm.academic_year,
        e.enrollment_date,
        e.grade
    FROM enrollments e
    INNER JOIN students s ON e.student_id = s.student_id
    INNER JOIN courses c ON e.course_id = c.course_id
    INNER JOIN semesters sm ON e.semester_id = sm.semester_id
    WHERE
        (
            ? = ''
            OR s.student_code LIKE ?
            OR s.first_name LIKE ?
            OR s.last_name LIKE ?
        )
        AND (? = 0 OR e.semester_id = ?)
    ORDER BY s.student_code ASC, c.course_code ASC
";

$stmt = $conn->prepare($sql);

$like = "%" . $search . "%";

$stmt->bind_param(
    "ssssii",
    $search,
    $like,
    $like,
    $like,
    $semesterId,
    $semesterId
);

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานผลการเรียน</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>STUDENT</h2>
    <p>Management System</p>

    <a href="index.php">Dashboard</a>
    <a href="students.php">จัดการนักศึกษา</a>
    <a href="teachers.php">จัดการอาจารย์</a>
    <a href="courses.php">จัดการรายวิชา</a>
    <a href="enrollments.php">ลงทะเบียนเรียน</a>
    <a href="reports.php" class="active">รายงานผลการเรียน</a>
</div>

<!-- MAIN CONTENT -->
<div class="main">

    <h1>รายงานผลการเรียน</h1>
    <p>Student Grade Report</p>

    <div class="content">

        <!-- แบบฟอร์มค้นหา -->
        <form method="GET">

            <label>ค้นหานักศึกษา</label>

            <input
                type="text"
                name="search"
                placeholder="รหัสนักศึกษา หรือชื่อ"
                value="<?= e($search) ?>"
            >

            <label>เลือกภาคเรียน</label>

            <select name="semester_id">
                <option value="0">ทุกภาคเรียน</option>

                <?php while ($sm = $semesters->fetch_assoc()): ?>
                    <option
                        value="<?= $sm['semester_id'] ?>"
                        <?= $semesterId == $sm['semester_id'] ? 'selected' : '' ?>
                    >
                        ภาคเรียนที่ <?= e($sm['semester_number']) ?>
                        ปีการศึกษา <?= e($sm['academic_year']) ?>
                    </option>
                <?php endwhile; ?>

            </select>

            <button type="submit">ค้นหา</button>
            <a href="reports.php">ล้างการค้นหา</a>

        </form>

        <!-- ตารางผลการเรียน -->
        <h2>ข้อมูลผลการเรียน</h2>

        <div class="table-container">

            <table>
                <thead>
                    <tr>
                        <th>รหัสนักศึกษา</th>
                        <th>ชื่อ - นามสกุล</th>
                        <th>รหัสวิชา</th>
                        <th>ชื่อวิชา</th>
                        <th>ภาคเรียน</th>
                        <th>ปีการศึกษา</th>
                        <th>วันที่ลงทะเบียน</th>
                        <th>เกรด</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result->num_rows > 0): ?>

                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= e($row['student_code']) ?></td>

                                <td>
                                    <?= e($row['first_name'] . ' ' . $row['last_name']) ?>
                                </td>

                                <td><?= e($row['course_code']) ?></td>

                                <td><?= e($row['course_name']) ?></td>

                                <td><?= e($row['semester_number']) ?></td>

                                <td><?= e($row['academic_year']) ?></td>

                                <td><?= e($row['enrollment_date']) ?></td>

                                <td>
                                    <?= e($row['grade'] ?: 'ยังไม่ประกาศ') ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" style="text-align:center">
                                ไม่พบข้อมูลผลการเรียน
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
