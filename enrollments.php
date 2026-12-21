
<?php
require_once __DIR__ . "/config/db.php";

// ======================================
// 1. แก้ไขข้อมูลการลงทะเบียน
// ======================================
if (isset($_POST['update'])) {

    $id = (int)$_POST['enrollment_id'];
    $student_id = (int)$_POST['student_id'];
    $course_id = (int)$_POST['course_id'];
    $semester_id = (int)$_POST['semester_id'];
    $enrollment_date = $_POST['enrollment_date'];
    $grade = trim($_POST['grade'] ?? '');

    if ($grade === '') {
        $grade = null;
    }

    try {
        $stmt = $conn->prepare("
            UPDATE enrollments
            SET student_id = ?,
                course_id = ?,
                semester_id = ?,
                enrollment_date = ?,
                grade = ?
            WHERE enrollment_id = ?
        ");

        $stmt->bind_param(
            "iiissi",
            $student_id,
            $course_id,
            $semester_id,
            $enrollment_date,
            $grade,
            $id
        );

        $stmt->execute();

        header("Location: enrollments.php?updated=1");
        exit;

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1062) {
            $error = "ข้อมูลลงทะเบียนซ้ำกับรายการที่มีอยู่แล้ว";
        } else {
            $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}

// ======================================
// 2. ยกเลิกการลงทะเบียน
// ======================================
if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare("
        DELETE FROM enrollments
        WHERE enrollment_id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: enrollments.php?deleted=1");
    exit;
}

// ======================================
// 3. เพิ่มข้อมูลการลงทะเบียน
// ======================================
if (isset($_POST['save'])) {

    $student_id = (int)$_POST['student_id'];
    $course_id = (int)$_POST['course_id'];
    $semester_id = (int)$_POST['semester_id'];
    $enrollment_date = $_POST['enrollment_date'];

    try {
        $stmt = $conn->prepare("
            INSERT INTO enrollments
            (student_id, course_id, semester_id, enrollment_date)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "iiis",
            $student_id,
            $course_id,
            $semester_id,
            $enrollment_date
        );

        $stmt->execute();

        header("Location: enrollments.php?success=1");
        exit;

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1062) {
            $error = "นักศึกษาลงทะเบียนรายวิชานี้ในภาคเรียนนี้แล้ว";
        } else {
            $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}

// ======================================
// 4. ดึงข้อมูลที่ต้องการแก้ไข
// ======================================
$editData = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = $conn->prepare("
        SELECT *
        FROM enrollments
        WHERE enrollment_id = ?
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editData = $stmt->get_result()->fetch_assoc();
}

// ======================================
// 5. ดึงรายชื่อนักศึกษา
// ======================================
$studentOptions = $conn->query("
    SELECT student_id, student_code, first_name, last_name
    FROM students
    ORDER BY student_code ASC
");

// ======================================
// 6. ดึงรายวิชา
// ======================================
$courseOptions = $conn->query("
    SELECT course_id, course_code, course_name
    FROM courses
    ORDER BY course_code ASC
");

// ======================================
// 7. ดึงข้อมูลภาคเรียน
// ======================================
$semesterOptions = $conn->query("
    SELECT semester_id, semester_number, academic_year
    FROM semesters
    ORDER BY academic_year DESC, semester_number ASC
");

// ======================================
// 8. ดึงข้อมูลการลงทะเบียนทั้งหมด
// ======================================
$sql = "
    SELECT
        e.enrollment_id,
        e.student_id,
        e.course_id,
        e.semester_id,
        e.enrollment_date,
        e.grade,
        sm.semester_number,
        sm.academic_year,
        s.student_code,
        s.first_name,
        s.last_name,
        c.course_code,
        c.course_name
    FROM enrollments e
    INNER JOIN students s
        ON e.student_id = s.student_id
    INNER JOIN courses c
        ON e.course_id = c.course_id
    INNER JOIN semesters sm
        ON e.semester_id = sm.semester_id
    ORDER BY e.enrollment_id DESC
";

$enrollments = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>จัดการลงทะเบียนเรียน</title>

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
    <a href="enrollments.php" class="active">ลงทะเบียนเรียน</a>
    <a href="reports.php">รายงานผลการเรียน</a>

</div>

<!-- MAIN CONTENT -->
<div class="main">

<div class="container">

    <h1>ระบบจัดการลงทะเบียนเรียน</h1>
    <p>Enrollment Management</p>

    <h2>
        <?= $editData ? 'แก้ไขข้อมูลการลงทะเบียน' : 'ลงทะเบียนเรียน' ?>
    </h2>

    <!-- ข้อความแจ้งเตือน -->

    <?php if (isset($_GET['success'])): ?>
        <p style="color:green;">
            บันทึกการลงทะเบียนสำเร็จ!
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <p style="color:green;">
            แก้ไขข้อมูลสำเร็จ!
        </p>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <p style="color:green;">
            ยกเลิกการลงทะเบียนเรียบร้อยแล้ว
        </p>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>


    <!-- แบบฟอร์มลงทะเบียน -->

    <form method="POST">

        <?php if ($editData): ?>
            <input type="hidden"
                   name="enrollment_id"
                   value="<?= $editData['enrollment_id'] ?>">
        <?php endif; ?>


        <!-- เลือกนักศึกษา -->

        <label>เลือกนักศึกษา</label>

        <select name="student_id" required>

            <option value="">-- เลือกนักศึกษา --</option>

            <?php while ($s = $studentOptions->fetch_assoc()): ?>

                <option
                    value="<?= $s['student_id'] ?>"
                    <?= ($editData && $editData['student_id'] == $s['student_id']) ? 'selected' : '' ?>
                >

                    <?= htmlspecialchars(
                        $s['student_code'] . " - " .
                        $s['first_name'] . " " .
                        $s['last_name']
                    ) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <br><br>


        <!-- เลือกรายวิชา -->

        <label>เลือกรายวิชา</label>

        <select name="course_id" required>

            <option value="">-- เลือกรายวิชา --</option>

            <?php while ($c = $courseOptions->fetch_assoc()): ?>

                <option
                    value="<?= $c['course_id'] ?>"
                    <?= ($editData && $editData['course_id'] == $c['course_id']) ? 'selected' : '' ?>
                >

                    <?= htmlspecialchars(
                        $c['course_code'] . " - " .
                        $c['course_name']
                    ) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <br><br>


        <!-- เลือกภาคเรียน -->

        <label>เลือกภาคเรียน</label>

        <select name="semester_id" required>

            <option value="">-- เลือกภาคเรียน --</option>

            <?php while ($sm = $semesterOptions->fetch_assoc()): ?>

                <option
                    value="<?= $sm['semester_id'] ?>"
                    <?= ($editData && $editData['semester_id'] == $sm['semester_id']) ? 'selected' : '' ?>
                >

                    ภาคเรียนที่ <?= $sm['semester_number'] ?>

                    ปีการศึกษา <?= $sm['academic_year'] ?>

                </option>

            <?php endwhile; ?>

        </select>

        <br><br>


        <!-- วันที่ลงทะเบียน -->

        <label>วันที่ลงทะเบียน</label>

        <input
            type="date"
            name="enrollment_date"
            value="<?= htmlspecialchars(
                $editData['enrollment_date'] ?? date('Y-m-d')
            ) ?>"
            required
        >

        <br><br>


        <!-- เกรด -->

        <label>เกรด</label>

        <input
            type="text"
            name="grade"
            value="<?= htmlspecialchars($editData['grade'] ?? '') ?>"
            placeholder="เช่น A, B+, C"
        >

        <br><br>


        <!-- ปุ่มบันทึก -->

        <?php if ($editData): ?>

            <button type="submit" name="update">
                บันทึกการแก้ไข
            </button>

            <a href="enrollments.php">
                ยกเลิกการแก้ไข
            </a>

        <?php else: ?>

            <button type="submit" name="save">
                บันทึกการลงทะเบียน
            </button>

        <?php endif; ?>

    </form>


    <!-- ตารางข้อมูลการลงทะเบียน -->

    <h2>ข้อมูลการลงทะเบียน</h2>

    <table>

        <thead>

            <tr>
                <th>รหัสนักศึกษา</th>
                <th>ชื่อนักศึกษา</th>
                <th>รหัสวิชา</th>
                <th>รายวิชา</th>
                <th>ภาคเรียน</th>
                <th>ปีการศึกษา</th>
                <th>วันที่ลงทะเบียน</th>
                <th>เกรด</th>
                <th>จัดการ</th>
            </tr>

        </thead>

        <tbody>

            <?php if ($enrollments && $enrollments->num_rows > 0): ?>

                <?php while ($row = $enrollments->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($row['student_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row['first_name'] . ' ' . $row['last_name']
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['course_code']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['course_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['semester_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['academic_year']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['enrollment_date']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['grade'] ?? '-') ?>
                        </td>

                        <td>

                            <a href="enrollments.php?edit=<?= $row['enrollment_id'] ?>">
                                แก้ไข
                            </a>

                            |

                            <a
                                href="enrollments.php?delete=<?= $row['enrollment_id'] ?>"
                                onclick="return confirm('ยืนยันการยกเลิกการลงทะเบียน?')"
                            >
                                ยกเลิก
                            </a>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="9">
                        ยังไม่มีข้อมูลการลงทะเบียน
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</div>

</div>

</body>
</html>
