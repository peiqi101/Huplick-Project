<?php
include "../includes/admin-auth.php";
include "../includes/db.php";

/* =========================
   Get Role + Class
========================= */

$role = isset($_GET["role"]) ? $_GET["role"] : "";
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

$allowedRoles = ["student", "teacher"];

if (!in_array($role, $allowedRoles) || $class_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

$roleText = $role == "teacher" ? "老师" : "学生";

/* =========================
   Get Class Info
========================= */

$classInfo = null;

$classSql = "SELECT 
                c.class_id,
                c.class_name,
                c.standard,
                c.school_id,
                s.school_name
             FROM class c
             INNER JOIN school s ON c.school_id = s.school_id
             WHERE c.class_id = ?";

$classStmt = $conn->prepare($classSql);
$classStmt->bind_param("i", $class_id);
$classStmt->execute();
$classResult = $classStmt->get_result();
$classInfo = $classResult->fetch_assoc();

if (!$classInfo) {
    header("Location: dashboard.php");
    exit();
}

$school_id = $classInfo["school_id"];

$message = "";
$messageType = "";

/* =========================
   Create User
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);
    $status = $_POST["status"];

    if (empty($name) || empty($username) || empty($password)) {
        $message = "请填写所有必填资料。";
        $messageType = "error";
    } elseif (strlen($password) < 6) {
        $message = "密码至少需要 6 个字符。";
        $messageType = "error";
    } elseif ($status !== "active" && $status !== "inactive") {
        $message = "账号状态不正确。";
        $messageType = "error";
    } else {
        /* Check duplicate username */
        $checkSql = "SELECT user_id FROM user WHERE username = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $username);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            $message = "这个用户名已经存在，请使用其他用户名。";
            $messageType = "error";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertSql = "INSERT INTO user 
                            (name, username, password, role, status, school_id, class_id, created_at)
                          VALUES 
                            (?, ?, ?, ?, ?, ?, ?, NOW())";

            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param(
                "sssssii",
                $name,
                $username,
                $hashedPassword,
                $role,
                $status,
                $school_id,
                $class_id
            );

            if ($insertStmt->execute()) {
                $new_user_id = $insertStmt->insert_id;

                /* If teacher, also link teacher to class */
                if ($role == "teacher") {
                    $teacherClassSql = "INSERT IGNORE INTO teacher_class (teacher_id, class_id)
                                        VALUES (?, ?)";

                    $teacherClassStmt = $conn->prepare($teacherClassSql);

                    if ($teacherClassStmt) {
                        $teacherClassStmt->bind_param("ii", $new_user_id, $class_id);
                        $teacherClassStmt->execute();
                    }
                }

                header("Location: manage-school-classes.php?school_id=" . $school_id . "&class_id=" . $class_id . "&created=success");
                exit();
            } else {
                $message = "新增失败，请再试一次。";
                $messageType = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>添加<?php echo $roleText; ?> | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "../includes/header.php"; ?>

<main class="admin-form-main">

    <section class="admin-hero compact-hero">
        <div>
            <p class="welcome-label">账号管理</p>
            <h1>添加<?php echo $roleText; ?></h1>
            <p>
                <?php echo htmlspecialchars($classInfo["school_name"]); ?> · 
                <?php echo htmlspecialchars($classInfo["standard"]); ?> · 
                <?php echo htmlspecialchars($classInfo["class_name"]); ?>
            </p>
        </div>

        <div class="admin-hero-badge">
            <div class="hero-icon"><?php echo $role == "teacher" ? "👩‍🏫" : "🎒"; ?></div>
            <div>
                <strong>新增<?php echo $roleText; ?>账号</strong>
                <span>请填写账号资料后保存。</span>
            </div>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <h2><?php echo $roleText; ?>资料</h2>
                <p>新增后，该账号会自动加入目前选择的班级。</p>
            </div>

            <a 
                href="manage-school-classes.php?school_id=<?php echo $school_id; ?>&class_id=<?php echo $class_id; ?>" 
                class="admin-small-btn"
            >
                ← 返回班级
            </a>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="<?php echo $messageType == 'error' ? 'message' : 'toast-message'; ?>">
                <?php echo $message; ?>
            </div>
        <?php } ?>

        <form method="POST" action="create-user.php?role=<?php echo $role; ?>&class_id=<?php echo $class_id; ?>" class="admin-form">

            <div class="form-grid">
                <div class="form-group">
                    <label for="name">姓名</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        placeholder="请输入<?php echo $roleText; ?>姓名"
                        value="<?php echo isset($_POST["name"]) ? htmlspecialchars($_POST["name"]) : ""; ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="username">用户名</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="例如：ali001"
                        value="<?php echo isset($_POST["username"]) ? htmlspecialchars($_POST["username"]) : ""; ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">密码</label>
                    <input 
                        type="text" 
                        id="password" 
                        name="password" 
                        placeholder="例如：1234pass"
                        value="1234pass"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="status">账号状态</label>
                    <select id="status" name="status" required>
                        <option value="active" selected>启用中</option>
                        <option value="inactive">已停用</option>
                    </select>
                </div>
            </div>

            <div class="readonly-class-box">
                <div>
                    <span>学校</span>
                    <strong><?php echo htmlspecialchars($classInfo["school_name"]); ?></strong>
                </div>

                <div>
                    <span>班级</span>
                    <strong>
                        <?php echo htmlspecialchars($classInfo["standard"]); ?> · 
                        <?php echo htmlspecialchars($classInfo["class_name"]); ?>
                    </strong>
                </div>

                <div>
                    <span>身份</span>
                    <strong><?php echo $roleText; ?></strong>
                </div>
            </div>

            <div class="form-action-row">
                <a 
                    href="manage-school-classes.php?school_id=<?php echo $school_id; ?>&class_id=<?php echo $class_id; ?>" 
                    class="secondary-btn"
                >
                    取消
                </a>

                <button type="submit" class="save-btn">
                    保存<?php echo $roleText; ?>账号
                </button>
            </div>

        </form>
    </section>

</main>

<?php include "../includes/footer.php"; ?>

</body>
</html>