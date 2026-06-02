<?php
include "../includes/admin-auth.php";
include "../includes/db.php";

/* =========================
   Get Selected School / Class
========================= */

$selected_school_id = isset($_GET["school_id"]) ? intval($_GET["school_id"]) : 0;
$selected_class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

$successMessage = "";
$errorMessage = "";

/* =========================
   Update Class Subscription Status
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["subscription_action"])) {
    $subscription_action = $_POST["subscription_action"];
    $post_class_id = isset($_POST["class_id"]) ? intval($_POST["class_id"]) : 0;

    if ($post_class_id <= 0) {
        $errorMessage = "找不到班级资料。";
    } else {
        $new_subscription_status = "";

        if ($subscription_action == "activate_subscription") {
            $new_subscription_status = "active";
        } elseif ($subscription_action == "deactivate_subscription") {
            $new_subscription_status = "inactive";
        }

        if (!empty($new_subscription_status)) {
            $checkSubSql = "SELECT subscription_id FROM subscription WHERE class_id = ? LIMIT 1";
            $checkSubStmt = $conn->prepare($checkSubSql);
            $checkSubStmt->bind_param("i", $post_class_id);
            $checkSubStmt->execute();
            $checkSubResult = $checkSubStmt->get_result();

            if ($checkSubResult->num_rows > 0) {
                $subData = $checkSubResult->fetch_assoc();

                $updateSubSql = "UPDATE subscription 
                                 SET subscription_status = ? 
                                 WHERE subscription_id = ?";

                $updateSubStmt = $conn->prepare($updateSubSql);
                $updateSubStmt->bind_param(
                    "si",
                    $new_subscription_status,
                    $subData["subscription_id"]
                );

                if ($updateSubStmt->execute()) {
                    $successMessage = $new_subscription_status == "active"
                        ? "班级订阅已成功启用。"
                        : "班级订阅已成功停用。";
                } else {
                    $errorMessage = "订阅状态更新失败，请再试一次。";
                }
            } else {
                $insertSubSql = "INSERT INTO subscription 
                                    (class_id, start_date, end_date, subscription_status)
                                 VALUES 
                                    (?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), ?)";

                $insertSubStmt = $conn->prepare($insertSubSql);
                $insertSubStmt->bind_param(
                    "is",
                    $post_class_id,
                    $new_subscription_status
                );

                if ($insertSubStmt->execute()) {
                    $successMessage = $new_subscription_status == "active"
                        ? "班级订阅已成功建立并启用。"
                        : "班级订阅已成功建立为停用状态。";
                } else {
                    $errorMessage = "订阅建立失败，请再试一次。";
                }
            }
        }
    }
}

/* =========================
   Bulk User Status Update
   Teacher + Student
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["bulk_action"])) {
    $bulk_action = $_POST["bulk_action"];

    $student_ids = isset($_POST["student_ids"]) ? $_POST["student_ids"] : [];
    $teacher_ids = isset($_POST["teacher_ids"]) ? $_POST["teacher_ids"] : [];

    $new_status = "";

    if ($bulk_action == "activate_students" || $bulk_action == "activate_teachers") {
        $new_status = "active";
    } elseif ($bulk_action == "deactivate_students" || $bulk_action == "deactivate_teachers") {
        $new_status = "inactive";
    }

    if ($bulk_action == "activate_students" || $bulk_action == "deactivate_students") {
        $selected_ids = $student_ids;
        $role = "student";
        $emptyMessage = "请选择至少一位学生。";
        $successMessageText = $new_status == "active" ? "已成功启用所选学生。" : "已成功停用所选学生。";
    } else {
        $selected_ids = $teacher_ids;
        $role = "teacher";
        $emptyMessage = "请选择至少一位老师。";
        $successMessageText = $new_status == "active" ? "已成功启用所选老师。" : "已成功停用所选老师。";
    }

    if (empty($selected_ids)) {
        $errorMessage = $emptyMessage;
    } elseif (!empty($new_status)) {
        $placeholders = implode(",", array_fill(0, count($selected_ids), "?"));
        $types = str_repeat("i", count($selected_ids));

        $sql = "UPDATE user 
                SET status = ? 
                WHERE user_id IN ($placeholders) 
                AND role = ?";

        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $params = array_merge([$new_status], $selected_ids, [$role]);
            $bindTypes = "s" . $types . "s";

            $stmt->bind_param($bindTypes, ...$params);

            if ($stmt->execute()) {
                $successMessage = $successMessageText;
            } else {
                $errorMessage = "更新失败，请再试一次。";
            }
        } else {
            $errorMessage = "系统暂时无法处理请求。";
        }
    }
}

/* =========================
   Get Schools
========================= */

$schools = [];

$schoolSql = "SELECT 
                s.school_id,
                s.school_name,
                s.state,
                s.address,
                COUNT(DISTINCT c.class_id) AS total_classes,
                COUNT(DISTINCT u.user_id) AS total_students
              FROM school s
              LEFT JOIN class c ON s.school_id = c.school_id
              LEFT JOIN user u ON c.class_id = u.class_id AND u.role = 'student'
              GROUP BY s.school_id
              ORDER BY s.school_name";

$schoolResult = $conn->query($schoolSql);

if ($schoolResult) {
    while ($row = $schoolResult->fetch_assoc()) {
        $schools[] = $row;
    }
}

if ($selected_school_id == 0 && !empty($schools)) {
    $selected_school_id = $schools[0]["school_id"];
}

/* =========================
   Get Selected School Info
========================= */

$selectedSchool = null;

if ($selected_school_id > 0) {
    $selectedSchoolSql = "SELECT * FROM school WHERE school_id = ?";
    $selectedSchoolStmt = $conn->prepare($selectedSchoolSql);
    $selectedSchoolStmt->bind_param("i", $selected_school_id);
    $selectedSchoolStmt->execute();
    $selectedSchoolResult = $selectedSchoolStmt->get_result();
    $selectedSchool = $selectedSchoolResult->fetch_assoc();
}

/* =========================
   Get Classes for Selected School
========================= */

$classes = [];

if ($selected_school_id > 0) {
    $classSql = "SELECT 
                    c.class_id,
                    c.class_name,
                    c.standard,
                    COUNT(DISTINCT u.user_id) AS total_students
                 FROM class c
                 LEFT JOIN user u ON c.class_id = u.class_id AND u.role = 'student'
                 WHERE c.school_id = ?
                 GROUP BY c.class_id
                 ORDER BY c.standard, c.class_name";

    $classStmt = $conn->prepare($classSql);
    $classStmt->bind_param("i", $selected_school_id);
    $classStmt->execute();
    $classResult = $classStmt->get_result();

    while ($row = $classResult->fetch_assoc()) {
        $classes[] = $row;
    }
}

/* =========================
   Group Classes by Standard
========================= */

$classesByStandard = [];

foreach ($classes as $class) {
    $standardKey = $class["standard"];
    $classesByStandard[$standardKey][] = $class;
}

/* =========================
   Get Selected Class Info
========================= */

$selectedClass = null;

if ($selected_class_id > 0) {
    $selectedClassSql = "SELECT 
                        c.class_id,
                        c.class_name,
                        c.standard,
                        s.school_id,
                        s.school_name,
                        sub.subscription_id,
                        sub.subscription_status,
                        sub.start_date,
                        sub.end_date
                     FROM class c
                     INNER JOIN school s ON c.school_id = s.school_id
                     LEFT JOIN subscription sub ON c.class_id = sub.class_id
                     WHERE c.class_id = ?
                     LIMIT 1";

    $selectedClassStmt = $conn->prepare($selectedClassSql);
    $selectedClassStmt->bind_param("i", $selected_class_id);
    $selectedClassStmt->execute();
    $selectedClassResult = $selectedClassStmt->get_result();
    $selectedClass = $selectedClassResult->fetch_assoc();
}

/* =========================
   Get Teachers for Selected Class
========================= */

$classTeachers = [];

if ($selected_class_id > 0) {
    $teacherSql = "SELECT DISTINCT
                    u.user_id,
                    u.name,
                    u.username,
                    u.status,
                    u.created_at
                   FROM teacher_class tc
                   INNER JOIN user u ON tc.teacher_id = u.user_id
                   WHERE tc.class_id = ?
                   AND u.role = 'teacher'
                   ORDER BY u.name";

    $teacherStmt = $conn->prepare($teacherSql);

    if ($teacherStmt) {
        $teacherStmt->bind_param("i", $selected_class_id);
        $teacherStmt->execute();
        $teacherResult = $teacherStmt->get_result();

        while ($row = $teacherResult->fetch_assoc()) {
            $classTeachers[] = $row;
        }
    }

    // Fallback if teacher_class has no record yet
    if (empty($classTeachers)) {
        $fallbackTeacherSql = "SELECT 
                                user_id,
                                name,
                                username,
                                status,
                                created_at
                               FROM user
                               WHERE class_id = ?
                               AND role = 'teacher'
                               ORDER BY name";

        $fallbackTeacherStmt = $conn->prepare($fallbackTeacherSql);
        $fallbackTeacherStmt->bind_param("i", $selected_class_id);
        $fallbackTeacherStmt->execute();
        $fallbackTeacherResult = $fallbackTeacherStmt->get_result();

        while ($row = $fallbackTeacherResult->fetch_assoc()) {
            $classTeachers[] = $row;
        }
    }
}

/* =========================
   Get Students for Selected Class
========================= */

$classStudents = [];

if ($selected_class_id > 0) {
    $studentSql = "SELECT 
                    user_id,
                    name,
                    username,
                    status,
                    created_at
                   FROM user
                   WHERE class_id = ?
                   AND role = 'student'
                   ORDER BY name";

    $studentStmt = $conn->prepare($studentSql);
    $studentStmt->bind_param("i", $selected_class_id);
    $studentStmt->execute();
    $studentResult = $studentStmt->get_result();

    while ($row = $studentResult->fetch_assoc()) {
        $classStudents[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>班级管理 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "../includes/header.php"; ?>

<?php if (!empty($successMessage)) { ?>
    <div class="toast-message auto-fade-message">
        <?php echo $successMessage; ?>
    </div>
<?php } ?>

<?php if (!empty($errorMessage)) { ?>
    <div class="toast-message auto-fade-message error-toast">
        <?php echo $errorMessage; ?>
    </div>
<?php } ?>

<main class="school-class-main">

    <aside class="school-sidebar">
        <div class="school-sidebar-card">

            <?php if ($selected_class_id > 0 && !empty($classes)) { ?>

                <div class="school-sidebar-heading">
                    <div>
                        <h2>班级列表</h2>
                        <p>选择班级查看老师与学生。</p>
                    </div>
                </div>

                <a 
                    class="back-school-link" 
                    href="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>"
                >
                    ← 返回学校列表
                </a>

                <div class="sidebar-standard-list">
                    <?php foreach ($classesByStandard as $standard => $standardClasses) { ?>
                        <div class="sidebar-standard-group">
                            <div class="sidebar-standard-title">
                                <?php echo htmlspecialchars($standard); ?>
                            </div>

                            <div class="sidebar-class-list">
                                <?php foreach ($standardClasses as $class) { ?>
                                    <a 
                                        class="sidebar-class-item <?php echo $class["class_id"] == $selected_class_id ? "active" : ""; ?>"
                                        href="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>&class_id=<?php echo $class["class_id"]; ?>"
                                    >
                                        <strong><?php echo htmlspecialchars($class["class_name"]); ?></strong>
                                        <span><?php echo $class["total_students"]; ?> 位学生</span>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>

            <?php } else { ?>

                <div class="school-sidebar-heading">
                    <div>
                        <h2>学校列表</h2>
                        <p>选择学校查看班级。</p>
                    </div>
                </div>

                <div class="school-search-box">
                    <input type="text" id="schoolSearch" placeholder="搜索学校...">
                </div>

                <div class="school-list" id="schoolList">
                    <?php if (!empty($schools)) { ?>
                        <?php foreach ($schools as $school) { ?>
                            <a 
                                class="school-list-item <?php echo $school["school_id"] == $selected_school_id ? "active" : ""; ?>"
                                href="manage-school-classes.php?school_id=<?php echo $school["school_id"]; ?>"
                            >
                                <strong><?php echo htmlspecialchars($school["school_name"]); ?></strong>
                                <span>
                                    <?php echo $school["total_classes"]; ?> 个班级 · 
                                    <?php echo $school["total_students"]; ?> 位学生
                                </span>
                            </a>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="empty-profile-box">
                            暂无学校资料。
                        </div>
                    <?php } ?>
                </div>

            <?php } ?>

        </div>
    </aside>

    <section class="school-class-content">

        <?php if ($selected_class_id == 0) { ?>

            <section class="admin-hero compact-hero">
                <div>
                    <p class="welcome-label">班级管理</p>
                    <h1>
                        <?php echo $selectedSchool ? htmlspecialchars($selectedSchool["school_name"]) : "暂无学校"; ?>
                    </h1>
                    <p>
                        <?php if ($selectedSchool) { ?>
                            <?php echo htmlspecialchars($selectedSchool["state"]); ?> · 
                            <?php echo htmlspecialchars($selectedSchool["address"]); ?>
                        <?php } else { ?>
                            请先建立学校资料。
                        <?php } ?>
                    </p>
                </div>

                <div class="admin-hero-badge">
                    <div class="hero-icon">🏫</div>
                    <div>
                        <strong>选择班级</strong>
                        <span>点击班级后可查看老师与学生名单。</span>
                    </div>
                </div>
            </section>

            <section class="admin-section">
                <div class="admin-section-heading">
                    <div>
                        <h2>班级列表</h2>
                        <p>请选择你要管理的班级。</p>
                    </div>

                    <a href="create-class.php?school_id=<?php echo $selected_school_id; ?>" class="admin-small-btn">
                        + 新增班级
                    </a>
                </div>

                <?php if (!empty($classes)) { ?>
                    <div class="class-long-list">
                        <?php foreach ($classes as $class) { ?>
                            <a 
                                class="class-long-button"
                                href="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>&class_id=<?php echo $class["class_id"]; ?>"
                            >
                                <div class="class-long-icon">🏫</div>

                                <div class="class-long-info">
                                    <span>班级</span>
                                    <strong>
                                        <?php echo htmlspecialchars($class["standard"]); ?> · 
                                        <?php echo htmlspecialchars($class["class_name"]); ?>
                                    </strong>
                                </div>

                                <div class="class-long-count">
                                    <?php echo $class["total_students"]; ?> 位学生
                                </div>

                                <div class="class-long-arrow">
                                    查看班级 →
                                </div>
                            </a>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="empty-profile-box">
                        这个学校暂时还没有班级。
                    </div>
                <?php } ?>
            </section>

        <?php } else { ?>

            <?php if ($selectedClass) { ?>

                <section class="admin-hero compact-hero">
                    <div>
                        <p class="welcome-label">班级资料</p>
                        <h1>
                            <?php echo htmlspecialchars($selectedClass["standard"]); ?> · 
                            <?php echo htmlspecialchars($selectedClass["class_name"]); ?>
                        </h1>
                        <p><?php echo htmlspecialchars($selectedClass["school_name"]); ?></p>
                    </div>

                    <div class="admin-hero-badge">
                        <div class="hero-icon">🎒</div>
                        <div>
                            <strong>班级成员</strong>
                            <span>管理负责老师与学生名单。</span>
                        </div>
                    </div>
                </section>

                <section class="admin-section class-member-section">

                    <div class="admin-section-heading">
                        <div>
                            <h2>班级成员管理</h2>
                            <p>
                                管理 
                                <?php echo htmlspecialchars($selectedClass["standard"]); ?> · 
                                <?php echo htmlspecialchars($selectedClass["class_name"]); ?> 
                                的负责老师与学生名单。
                            </p>
                        </div>
                    </div>

                    <div class="subscription-control-box">
    <div>
        <span>班级订阅状态</span>

        <?php if (!empty($selectedClass["subscription_status"]) && $selectedClass["subscription_status"] == "active") { ?>
            <strong class="subscription-active">启用中</strong>
        <?php } elseif (!empty($selectedClass["subscription_status"]) && $selectedClass["subscription_status"] == "inactive") { ?>
            <strong class="subscription-inactive">已停用</strong>
        <?php } else { ?>
            <strong class="subscription-inactive">暂无订阅</strong>
        <?php } ?>

        <p>
            <?php if (!empty($selectedClass["start_date"]) && !empty($selectedClass["end_date"])) { ?>
                订阅期限：
                <?php echo htmlspecialchars($selectedClass["start_date"]); ?>
                至
                <?php echo htmlspecialchars($selectedClass["end_date"]); ?>
            <?php } else { ?>
                这个班级目前还没有订阅期限资料。
            <?php } ?>
        </p>
    </div>

    <form 
        method="POST" 
        action="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>&class_id=<?php echo $selected_class_id; ?>"
        class="subscription-action-form"
    >
        <input type="hidden" name="class_id" value="<?php echo $selectedClass["class_id"]; ?>">

        <button 
            type="submit" 
            name="subscription_action" 
            value="activate_subscription" 
            class="bulk-btn activate-btn"
        >
            启用订阅
        </button>

        <button 
            type="submit" 
            name="subscription_action" 
            value="deactivate_subscription" 
            class="bulk-btn deactivate-btn"
        >
            停用订阅
        </button>
    </form>
</div>

                    <!-- Teacher Group -->
                    <div class="member-group">
                        <div class="member-group-heading">
                            <div>
                                <h3>负责老师</h3>
                                <p>选择老师后可以批量启用或停用账号。</p>
                            </div>

                            <div class="admin-button-group">
                                <a href="create-user.php?role=teacher&class_id=<?php echo $selectedClass["class_id"]; ?>" class="admin-small-btn">
                                    + 添加老师
                                </a>

                                <a href="upload-users.php?role=teacher&class_id=<?php echo $selectedClass["class_id"]; ?>" class="admin-small-btn">
                                    导入老师 →
                                </a>
                            </div>
                        </div>

                        <form method="POST" action="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>&class_id=<?php echo $selected_class_id; ?>">

                            <div class="student-bulk-bar">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="selectAllTeachers">
                                    全选老师
                                </label>

                                <div class="admin-button-group">
                                    <button type="submit" name="bulk_action" value="activate_teachers" class="bulk-btn activate-btn">
                                        启用所选
                                    </button>

                                    <button type="submit" name="bulk_action" value="deactivate_teachers" class="bulk-btn deactivate-btn">
                                        停用所选
                                    </button>
                                </div>
                            </div>

                            <div class="table-wrapper">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>选择</th>
                                            <th>老师姓名</th>
                                            <th>用户名</th>
                                            <th>状态</th>
                                            <th>建立日期</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (!empty($classTeachers)) { ?>
                                            <?php foreach ($classTeachers as $teacher) { ?>
                                                <tr>
                                                    <td>
                                                        <input 
                                                            type="checkbox" 
                                                            class="teacher-checkbox"
                                                            name="teacher_ids[]" 
                                                            value="<?php echo $teacher["user_id"]; ?>"
                                                        >
                                                    </td>

                                                    <td><?php echo htmlspecialchars($teacher["name"]); ?></td>

                                                    <td><?php echo htmlspecialchars($teacher["username"]); ?></td>

                                                    <td>
                                                        <?php if ($teacher["status"] == "active") { ?>
                                                            <span class="badge badge-active">启用中</span>
                                                        <?php } else { ?>
                                                            <span class="badge badge-inactive">已停用</span>
                                                        <?php } ?>
                                                    </td>

                                                    <td><?php echo date("Y-m-d", strtotime($teacher["created_at"])); ?></td>
                                                </tr>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <tr>
                                                <td colspan="5" style="text-align:center;">暂时还没有分配老师。</td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                        </form>
                    </div>

                    <!-- Student Group -->
                    <div class="member-group">
                        <div class="member-group-heading">
                            <div>
                                <h3>学生名单</h3>
                                <p>选择学生后可以批量启用或停用账号。</p>
                            </div>

                            <div class="admin-button-group">
                                <a href="create-user.php?role=student&class_id=<?php echo $selectedClass["class_id"]; ?>" class="admin-small-btn">
                                    + 添加学生
                                </a>

                                <a href="upload-users.php?role=student&class_id=<?php echo $selectedClass["class_id"]; ?>" class="admin-small-btn">
                                    导入学生 →
                                </a>
                            </div>
                        </div>

                        <form method="POST" action="manage-school-classes.php?school_id=<?php echo $selected_school_id; ?>&class_id=<?php echo $selected_class_id; ?>">

                            <div class="student-bulk-bar">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="selectAllStudents">
                                    全选学生
                                </label>

                                <div class="admin-button-group">
                                    <button type="submit" name="bulk_action" value="activate_students" class="bulk-btn activate-btn">
                                        启用所选
                                    </button>

                                    <button type="submit" name="bulk_action" value="deactivate_students" class="bulk-btn deactivate-btn">
                                        停用所选
                                    </button>
                                </div>
                            </div>

                            <div class="table-wrapper">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>选择</th>
                                            <th>学生姓名</th>
                                            <th>用户名</th>
                                            <th>状态</th>
                                            <th>建立日期</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (!empty($classStudents)) { ?>
                                            <?php foreach ($classStudents as $student) { ?>
                                                <tr>
                                                    <td>
                                                        <input 
                                                            type="checkbox" 
                                                            class="student-checkbox"
                                                            name="student_ids[]" 
                                                            value="<?php echo $student["user_id"]; ?>"
                                                        >
                                                    </td>

                                                    <td><?php echo htmlspecialchars($student["name"]); ?></td>

                                                    <td><?php echo htmlspecialchars($student["username"]); ?></td>

                                                    <td>
                                                        <?php if ($student["status"] == "active") { ?>
                                                            <span class="badge badge-active">启用中</span>
                                                        <?php } else { ?>
                                                            <span class="badge badge-inactive">已停用</span>
                                                        <?php } ?>
                                                    </td>

                                                    <td><?php echo date("Y-m-d", strtotime($student["created_at"])); ?></td>
                                                </tr>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <tr>
                                                <td colspan="5" style="text-align:center;">这个班级暂时还没有学生。</td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>

                        </form>
                    </div>

                </section>

            <?php } else { ?>
                <section class="admin-section">
                    <div class="empty-profile-box">
                        找不到这个班级。
                    </div>
                </section>
            <?php } ?>

        <?php } ?>

    </section>

</main>

<?php include "../includes/footer.php"; ?>

<script>
const searchInput = document.getElementById("schoolSearch");
const schoolItems = document.querySelectorAll(".school-list-item");

if (searchInput) {
    searchInput.addEventListener("input", function () {
        const keyword = this.value.toLowerCase();

        schoolItems.forEach(item => {
            const text = item.innerText.toLowerCase();
            item.style.display = text.includes(keyword) ? "block" : "none";
        });
    });
}

function setupSelectAll(masterId, checkboxClass) {
    const masterCheckbox = document.getElementById(masterId);
    const checkboxes = document.querySelectorAll("." + checkboxClass);

    if (masterCheckbox) {
        masterCheckbox.addEventListener("change", function () {
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
}

setupSelectAll("selectAllTeachers", "teacher-checkbox");
setupSelectAll("selectAllStudents", "student-checkbox");
</script>

</body>
</html>