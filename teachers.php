
<?php
require_once "config/db.php";

$message = "";

// ==========================
// เพิ่ม / แก้ไขอาจารย์
// ==========================
if (isset($_POST['save'])) {

    $id = (int)($_POST['teacher_id'] ?? 0);
    $code = trim($_POST['teacher_code']);
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $department = (int)$_POST['department_id'];

    if ($code == "" || $first == "" || $last == "" || $department <= 0) {
        $message = "กรุณากรอกข้อมูลที่จำเป็นให้ครบ";
    } else {

        if ($id == 0) {

            // เพิ่มอาจารย์
            $sql = "INSERT INTO teachers
                    (teacher_code, first_name, last_name,
                     phone, email, department_id)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $code, $first, $last,
                $phone, $email, $department
            );

        } else {

            // แก้ไขอาจารย์
            $sql = "UPDATE teachers SET
                    teacher_code = ?,
                    first_name = ?,
                    last_name = ?,
                    phone = ?,
                    email = ?,
                    department_id = ?
                    WHERE teacher_id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sssssii",
                $code, $first, $last,
                $phone, $email, $department, $id
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            header("Location: teachers.php?success=1");
            exit;
        } else {
            $message = "บันทึกไม่สำเร็จ กรุณาตรวจสอบรหัสอาจารย์";
        }
    }
}

// ==========================
// ลบอาจารย์
// ==========================
if (isset($_POST['delete'])) {

    $id = (int)$_POST['teacher_id'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM teachers WHERE teacher_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: teachers.php?deleted=1");
        exit;
    } else {
        $message = "ไม่สามารถลบอาจารย์ได้ อาจมีรายวิชาที่อ้างอิงอาจารย์คนนี้อยู่";
    }
}

// ==========================
// แจ้งเตือน
// ==========================
if (isset($_GET['success'])) {
    $message = "บันทึกข้อมูลอาจารย์เรียบร้อยแล้ว";
}

if (isset($_GET['deleted'])) {
    $message = "ลบข้อมูลอาจารย์เรียบร้อยแล้ว";
}

// ==========================
// โหลดข้อมูลแก้ไข
// ==========================
$editData = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM teachers WHERE teacher_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    if (!$editData) {
        header("Location: teachers.php");
        exit;
    }
}

// ==========================
// โหลดข้อมูลคณะ
// ==========================
$departments = mysqli_query(
    $conn,
    "SELECT * FROM departments ORDER BY department_name"
);

// ==========================
// ค้นหาอาจารย์
// ==========================
$search = $_GET['search'] ?? '';

$sql = "SELECT teachers.*, departments.department_name
        FROM teachers
        LEFT JOIN departments
        ON teachers.department_id = departments.department_id
        WHERE teachers.teacher_code LIKE ?
        OR teachers.first_name LIKE ?
        OR teachers.last_name LIKE ?
        ORDER BY teachers.teacher_id DESC";

$stmt = mysqli_prepare($conn, $sql);

$keyword = "%$search%";

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $keyword, $keyword, $keyword
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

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
    <title>จัดการอาจารย์</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="sidebar">

    <h2>STUDENT</h2>
    <p>Management System</p>

    <a href="index.php">Dashboard</a>
    <a href="students.php">จัดการนักศึกษา</a>
    <a href="teachers.php" class="active">จัดการอาจารย์</a>
    <a href="courses.php">จัดการรายวิชา</a>
    <a href="enrollments.php">ลงทะเบียนเรียน</a>
    <a href="reports.php">รายงานผลการเรียน</a>
</div>

<div class="main">

    <h1>จัดการข้อมูลอาจารย์</h1>
    <p>Teacher Management</p>

    <div class="content">

        <?php if ($message != ""): ?>
            <p class="success-message">
                <?php echo e($message); ?>
            </p>
        <?php endif; ?>

        <!-- แบบฟอร์มเพิ่ม / แก้ไข -->

        <?php if (isset($_GET['action']) && $_GET['action'] == 'add' || $editData): ?>

            <h2>
                <?php echo $editData ? "แก้ไขข้อมูลอาจารย์" : "เพิ่มอาจารย์"; ?>
            </h2>

            <form method="POST" class="student-form">

                <input type="hidden" name="teacher_id"
                    value="<?php echo e($editData['teacher_id'] ?? ''); ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>รหัสอาจารย์ *</label>
                        <input type="text" name="teacher_code"
                            value="<?php echo e($editData['teacher_code'] ?? ''); ?>"
                            placeholder="เช่น T003" required>
                    </div>

                    <div class="form-group">
                        <label>ชื่อ *</label>
                        <input type="text" name="first_name"
                            value="<?php echo e($editData['first_name'] ?? ''); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>นามสกุล *</label>
                        <input type="text" name="last_name"
                            value="<?php echo e($editData['last_name'] ?? ''); ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label>เบอร์โทรศัพท์</label>
                        <input type="text" name="phone"
                            value="<?php echo e($editData['phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>อีเมล</label>
                        <input type="email" name="email"
                            value="<?php echo e($editData['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>คณะ / แผนก *</label>
                        <select name="department_id" required>

                            <option value="">เลือกคณะ</option>

                            <?php while ($d = mysqli_fetch_assoc($departments)): ?>

                                <option value="<?php echo $d['department_id']; ?>"
                                    <?php echo (($editData['department_id'] ?? '') == $d['department_id']) ? 'selected' : ''; ?>>

                                    <?php echo e($d['department_name']); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" name="save" class="btn-add">
                        <?php echo $editData ? "บันทึกการแก้ไข" : "บันทึกข้อมูล"; ?>
                    </button>

                    <a href="teachers.php" class="btn-cancel">
                        ยกเลิก
                    </a>

                </div>

            </form>

        <?php else: ?>

            <!-- ตารางแสดงอาจารย์ -->

            <div class="toolbar">

                <form method="GET" class="search-form">

                    <input type="text" name="search"
                        placeholder="ค้นหารหัสหรือชื่ออาจารย์..."
                        value="<?php echo e($search); ?>">

                    <button type="submit">ค้นหา</button>

                </form>

                <a href="teachers.php?action=add" class="btn-add">
                    + เพิ่มอาจารย์
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ลำดับ</th>
                            <th>รหัสอาจารย์</th>
                            <th>ชื่อ - นามสกุล</th>
                            <th>เบอร์โทร</th>
                            <th>อีเมล</th>
                            <th>คณะ / แผนก</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $i = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>

                                <td><?php echo $i++; ?></td>

                                <td><?php echo e($row['teacher_code']); ?></td>

                                <td>
                                    <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?>
                                </td>

                                <td><?php echo e($row['phone']); ?></td>

                                <td><?php echo e($row['email']); ?></td>

                                <td><?php echo e($row['department_name']); ?></td>

                                <td>

                                    <a class="btn-edit"
                                        href="teachers.php?edit=<?php echo (int)$row['teacher_id']; ?>">
                                        แก้ไข
                                    </a>

                                    <form method="POST"
                                        style="display:inline"
                                        onsubmit="return confirm('ยืนยันการลบอาจารย์คนนี้?')">

                                        <input type="hidden"
                                            name="teacher_id"
                                            value="<?php echo (int)$row['teacher_id']; ?>">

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
                            <td colspan="7" style="text-align:center">
                                ไม่พบข้อมูลอาจารย์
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
