
<?php
require_once "config/db.php";

$message = "";

// ==========================
// เพิ่ม / แก้ไขรายวิชา
// ==========================
if (isset($_POST['save'])) {

    $id = (int)($_POST['course_id'] ?? 0);
    $code = trim($_POST['course_code']);
    $name = trim($_POST['course_name']);
    $credit = (int)$_POST['credit'];

    $teacher = ($_POST['teacher_id'] ?? '') === ''
        ? null
        : (int)$_POST['teacher_id'];

    if ($code == "" || $name == "" || $credit <= 0) {

        $message = "กรุณากรอกข้อมูลที่จำเป็นให้ครบ";

    } else {

        if ($id == 0) {

            // เพิ่มรายวิชา
            $sql = "INSERT INTO courses
                    (course_code, course_name, credit, teacher_id)
                    VALUES (?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssii",
                $code, $name, $credit, $teacher
            );

        } else {

            // แก้ไขรายวิชา
            $sql = "UPDATE courses SET
                    course_code = ?,
                    course_name = ?,
                    credit = ?,
                    teacher_id = ?
                    WHERE course_id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssiii",
                $code, $name, $credit, $teacher, $id
            );
        }

        if (mysqli_stmt_execute($stmt)) {

            header("Location: courses.php?success=1");
            exit;

        } else {

            $message = "บันทึกไม่สำเร็จ กรุณาตรวจสอบรหัสวิชา";
        }
    }
}

// ==========================
// ลบรายวิชา
// ==========================
if (isset($_POST['delete'])) {

    $id = (int)$_POST['course_id'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM courses WHERE course_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {

        header("Location: courses.php?deleted=1");
        exit;

    } else {

        $message = "ไม่สามารถลบรายวิชาได้ อาจมีข้อมูลการลงทะเบียนที่เกี่ยวข้อง";
    }
}

// ==========================
// แจ้งเตือน
// ==========================
if (isset($_GET['success'])) {
    $message = "บันทึกรายวิชาเรียบร้อยแล้ว";
}

if (isset($_GET['deleted'])) {
    $message = "ลบรายวิชาเรียบร้อยแล้ว";
}

// ==========================
// โหลดข้อมูลแก้ไข
// ==========================
$editData = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM courses WHERE course_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    if (!$editData) {
        header("Location: courses.php");
        exit;
    }
}

// ==========================
// โหลดรายชื่ออาจารย์
// ==========================
$teachers = mysqli_query(
    $conn,
    "SELECT teacher_id, teacher_code, first_name, last_name
     FROM teachers
     ORDER BY first_name"
);

// ==========================
// ค้นหารายวิชา
// ==========================
$search = $_GET['search'] ?? '';

$sql = "SELECT
            courses.*,
            teachers.teacher_code,
            teachers.first_name,
            teachers.last_name
        FROM courses
        LEFT JOIN teachers
        ON courses.teacher_id = teachers.teacher_id
        WHERE courses.course_code LIKE ?
        OR courses.course_name LIKE ?
        ORDER BY courses.course_id DESC";

$stmt = mysqli_prepare($conn, $sql);

$keyword = "%$search%";

mysqli_stmt_bind_param(
    $stmt,
    "ss",
    $keyword,
    $keyword
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// ป้องกัน HTML injection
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

    <title>จัดการรายวิชา</title>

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
    <a href="courses.php" class="active">จัดการรายวิชา</a>
    <a href="enrollments.php">ลงทะเบียนเรียน</a>
    <a href="reports.php">รายงานผลการเรียน</a>

</div>

<!-- MAIN -->

<div class="main">

    <h1>จัดการข้อมูลรายวิชา</h1>
    <p>Course Management</p>

    <div class="content">

        <?php if ($message != ""): ?>

            <p class="success-message">
                <?php echo e($message); ?>
            </p>

        <?php endif; ?>

        <!-- FORM ADD / EDIT -->

        <?php if ((isset($_GET['action']) && $_GET['action'] == 'add') || $editData): ?>

            <h2>
                <?php echo $editData ? "แก้ไขรายวิชา" : "เพิ่มรายวิชา"; ?>
            </h2>

            <form method="POST" class="student-form">

                <input type="hidden"
                    name="course_id"
                    value="<?php echo e($editData['course_id'] ?? ''); ?>">

                <div class="form-grid">

                    <div class="form-group">

                        <label>รหัสวิชา *</label>

                        <input type="text"
                            name="course_code"
                            placeholder="เช่น CT101"
                            value="<?php echo e($editData['course_code'] ?? ''); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label>ชื่อรายวิชา *</label>

                        <input type="text"
                            name="course_name"
                            placeholder="ชื่อรายวิชา"
                            value="<?php echo e($editData['course_name'] ?? ''); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label>จำนวนหน่วยกิต *</label>

                        <input type="number"
                            name="credit"
                            min="1"
                            value="<?php echo e($editData['credit'] ?? '3'); ?>"
                            required>

                    </div>

                    <div class="form-group">

                        <label>อาจารย์ผู้สอน</label>

                        <select name="teacher_id">

                            <option value="">ยังไม่กำหนดอาจารย์</option>

                            <?php while ($t = mysqli_fetch_assoc($teachers)): ?>

                                <option
                                    value="<?php echo $t['teacher_id']; ?>"
                                    <?php echo (($editData['teacher_id'] ?? '') == $t['teacher_id'] && isset($editData['teacher_id'])) ? 'selected' : ''; ?>>

                                    <?php
                                    echo e(
                                        $t['teacher_code'] . " - " .
                                        $t['first_name'] . " " .
                                        $t['last_name']
                                    );
                                    ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" name="save" class="btn-add">

                        <?php echo $editData ? "บันทึกการแก้ไข" : "บันทึกข้อมูล"; ?>

                    </button>

                    <a href="courses.php" class="btn-cancel">
                        ยกเลิก
                    </a>

                </div>

            </form>

        <?php else: ?>

            <!-- COURSE TABLE -->

            <div class="toolbar">

                <form method="GET" class="search-form">

                    <input type="text"
                        name="search"
                        placeholder="ค้นหารหัสวิชาหรือชื่อวิชา..."
                        value="<?php echo e($search); ?>">

                    <button type="submit">ค้นหา</button>

                </form>

                <a href="courses.php?action=add" class="btn-add">
                    + เพิ่มรายวิชา
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>ลำดับ</th>
                            <th>รหัสวิชา</th>
                            <th>ชื่อรายวิชา</th>
                            <th>หน่วยกิต</th>
                            <th>อาจารย์ผู้สอน</th>
                            <th>จัดการ</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $i = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td><?php echo $i++; ?></td>

                                <td><?php echo e($row['course_code']); ?></td>

                                <td><?php echo e($row['course_name']); ?></td>

                                <td><?php echo e($row['credit']); ?></td>

                                <td>
                                    <?php
                                    echo $row['teacher_id']
                                        ? e($row['first_name'] . ' ' . $row['last_name'])
                                        : 'ยังไม่กำหนด';
                                    ?>
                                </td>

                                <td>

                                    <a class="btn-edit"
                                        href="courses.php?edit=<?php echo (int)$row['course_id']; ?>">
                                        แก้ไข
                                    </a>

                                    <form method="POST"
                                        style="display:inline"
                                        onsubmit="return confirm('ยืนยันการลบรายวิชานี้?')">

                                        <input type="hidden"
                                            name="course_id"
                                            value="<?php echo (int)$row['course_id']; ?>">

                                        <button type="submit"
                                            name="delete"
                                            class="btn-delete">
                                            ลบ
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" style="text-align:center">
                                ไม่พบข้อมูลรายวิชา
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
