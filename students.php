
<?php
require_once "config/db.php";

$message = "";
$editData = null;

// ==========================
// เพิ่ม / แก้ไขข้อมูล
// ==========================
if (isset($_POST['save'])) {

    $id = $_POST['student_id'] ?? '';
    $code = trim($_POST['student_code']);
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $gender = $_POST['gender'];
    $birth = $_POST['birth_date'] ?: null;
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $department = (int)$_POST['department_id'];
    $enrollment = $_POST['enrollment_date'] ?: null;

    if ($code == "" || $first == "" || $last == "" || $department <= 0) {
        $message = "กรุณากรอกข้อมูลที่จำเป็นให้ครบ";
    } else {

        if ($id == "") {

            // เพิ่มข้อมูล
            $sql = "INSERT INTO students
            (student_code, first_name, last_name, gender,
            birth_date, phone, email, address,
            department_id, enrollment_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt, "ssssssssis",
                $code, $first, $last, $gender,
                $birth, $phone, $email, $address,
                $department, $enrollment
            );  

        } else {

            // แก้ไขข้อมูล
            $sql = "UPDATE students SET
            student_code = ?,
            first_name = ?,
            last_name = ?,
            gender = ?,
            birth_date = ?,
            phone = ?,
            email = ?,
            address = ?,
            department_id = ?,
            enrollment_date = ?
            WHERE student_id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt, "sssssssis si",
                $code, $first, $last, $gender,
                $birth, $phone, $email, $address,
                $department, $enrollment, $id
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            header("Location: students.php?success=1");
            exit;
        } else {
            $message = "บันทึกไม่สำเร็จ กรุณาตรวจสอบรหัสนักศึกษา";
        }
    }
}

// ==========================
// ลบข้อมูล
// ==========================
if (isset($_POST['delete'])) {

    $id = (int)$_POST['student_id'];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM students WHERE student_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: students.php?deleted=1");
        exit;
    } else {
        $message = "ไม่สามารถลบได้ เนื่องจากอาจมีข้อมูลการลงทะเบียนที่เกี่ยวข้อง";
    }
}

// ==========================
// แจ้งเตือน
// ==========================
if (isset($_GET['success'])) {
    $message = "บันทึกข้อมูลเรียบร้อยแล้ว";
}

if (isset($_GET['deleted'])) {
    $message = "ลบข้อมูลเรียบร้อยแล้ว";
}

// ==========================
// โหลดข้อมูลสำหรับแก้ไข
// ==========================
if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM students WHERE student_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

// ==========================
// โหลดข้อมูลคณะ
// ==========================
$departments = mysqli_query(
    $conn,
    "SELECT * FROM departments ORDER BY department_name"
);

// ==========================
// ค้นหานักศึกษา
// ==========================
$search = $_GET['search'] ?? '';

$sql = "SELECT students.*, departments.department_name
        FROM students
        LEFT JOIN departments
        ON students.department_id = departments.department_id
        WHERE students.student_code LIKE ?
        OR students.first_name LIKE ?
        OR students.last_name LIKE ?
        ORDER BY students.student_id DESC";

$stmt = mysqli_prepare($conn, $sql);

$keyword = "%$search%";

mysqli_stmt_bind_param(
    $stmt, "sss",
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
    <title>จัดการนักศึกษา</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="sidebar">

    <h2>STUDENT</h2>
    <p>Management System</p>

    <a href="index.php">Dashboard</a>
    <a href="students.php" class="active">จัดการนักศึกษา</a>
    <a href="teachers.php">จัดการอาจารย์</a>
    <a href="courses.php">จัดการรายวิชา</a>
    <a href="enrollments.php">ลงทะเบียนเรียน</a>
    <a href="reports.php">รายงานผลการเรียน</a>

</div>

<div class="main">

    <h1>จัดการข้อมูลนักศึกษา</h1>
    <p>Student Management System</p>

    <div class="content">

        <?php if ($message != ""): ?>
            <p class="success-message">
                <?php echo e($message); ?>
            </p>
        <?php endif; ?>

        <!-- แบบฟอร์มเพิ่ม / แก้ไข -->

        <?php if (isset($_GET['action']) && $_GET['action'] == 'add' || $editData): ?>

            <h2>
                <?php echo $editData ? "แก้ไขข้อมูลนักศึกษา" : "เพิ่มนักศึกษา"; ?>
            </h2>

            <form method="POST" class="student-form">

                <input type="hidden" name="student_id"
                    value="<?php echo e($editData['student_id'] ?? ''); ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>รหัสนักศึกษา *</label>
                        <input type="text" name="student_code"
                            value="<?php echo e($editData['student_code'] ?? ''); ?>"
                            required>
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
                        <label>เพศ</label>
                        <select name="gender">
                            <option value="">เลือกเพศ</option>

                            <?php foreach (['ชาย','หญิง','อื่น ๆ'] as $g): ?>
                                <option value="<?php echo e($g); ?>"
                                    <?php echo (($editData['gender'] ?? '') == $g) ? 'selected' : ''; ?>>
                                    <?php echo e($g); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>วันเกิด</label>
                        <input type="date" name="birth_date"
                            value="<?php echo e($editData['birth_date'] ?? ''); ?>">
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

                            <?php
                            mysqli_data_seek($departments, 0);
                            while ($d = mysqli_fetch_assoc($departments)):
                            ?>

                                <option value="<?php echo $d['department_id']; ?>"
                                    <?php echo (($editData['department_id'] ?? '') == $d['department_id']) ? 'selected' : ''; ?>>

                                    <?php echo e($d['department_name']); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label>วันที่เข้าศึกษา</label>
                        <input type="date" name="enrollment_date"
                            value="<?php echo e($editData['enrollment_date'] ?? ''); ?>">
                    </div>

                    <div class="form-group full-width">
                        <label>ที่อยู่</label>
                        <textarea name="address"><?php echo e($editData['address'] ?? ''); ?></textarea>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" name="save" class="btn-add">
                        <?php echo $editData ? "บันทึกการแก้ไข" : "บันทึกข้อมูล"; ?>
                    </button>

                    <a href="students.php" class="btn-cancel">
                        ยกเลิก
                    </a>

                </div>

            </form>

        <?php else: ?>

            <!-- ตารางแสดงนักศึกษา -->

            <div class="toolbar">

                <form method="GET" class="search-form">

                    <input type="text" name="search"
                        placeholder="ค้นหานักศึกษา..."
                        value="<?php echo e($search); ?>">

                    <button type="submit">ค้นหา</button>

                </form>

                <a href="students.php?action=add" class="btn-add">
                    + เพิ่มนักศึกษา
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ลำดับ</th>
                            <th>รหัสนักศึกษา</th>
                            <th>ชื่อ - นามสกุล</th>
                            <th>เพศ</th>
                            <th>เบอร์โทร</th>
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

                                <td><?php echo e($row['student_code']); ?></td>

                                <td>
                                    <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?>
                                </td>

                                <td><?php echo e($row['gender']); ?></td>

                                <td><?php echo e($row['phone']); ?></td>

                                <td><?php echo e($row['department_name']); ?></td>

                                <td>

                                    <a class="btn-edit"
                                        href="students.php?edit=<?php echo (int)$row['student_id']; ?>">
                                        แก้ไข
                                    </a>

                                    <form method="POST"
                                        style="display:inline"
                                        onsubmit="return confirm('ยืนยันการลบข้อมูล?')">

                                        <input type="hidden"
                                            name="student_id"
                                            value="<?php echo (int)$row['student_id']; ?>">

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
                                ไม่พบข้อมูลนักศึกษา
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
