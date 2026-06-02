<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];

/* =========================
   Get User Profile
========================= */

$sql = "SELECT 
            u.user_id,
            u.name,
            u.username,
            u.role,
            u.status,
            u.created_at,
            u.profile_image,
            u.school_id,
            u.class_id,
            s.school_name,
            c.class_name,
            c.standard
        FROM user u
        LEFT JOIN school s ON u.school_id = s.school_id
        LEFT JOIN class c ON u.class_id = c.class_id
        WHERE u.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$_SESSION["profile_image"] = $user["profile_image"];

$roleText = "学生";

if ($user["role"] == "teacher") {
    $roleText = "老师";
} elseif ($user["role"] == "admin") {
    $roleText = "管理员";
}

/* =========================
   Toast Messages
========================= */

$uploadMessage = "";
$passwordMessage = "";

if (isset($_GET["upload"])) {
    if ($_GET["upload"] == "success") {
        $uploadMessage = "头像已成功更新。";
    } elseif ($_GET["upload"] == "type") {
        $uploadMessage = "只允许上传 JPG、PNG 或 WEBP 图片。";
    } elseif ($_GET["upload"] == "size") {
        $uploadMessage = "图片大小不能超过 2MB。";
    } else {
        $uploadMessage = "头像上传失败，请再试一次。";
    }
}

/* =========================
   Change Password
   Teacher + Admin only
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["change_password"])) {
    if ($user["role"] == "teacher" || $user["role"] == "admin") {
        $current_password = $_POST["current_password"];
        $new_password = $_POST["new_password"];
        $confirm_password = $_POST["confirm_password"];

        $password_sql = "SELECT password FROM user WHERE user_id = ?";
        $password_stmt = $conn->prepare($password_sql);
        $password_stmt->bind_param("i", $user_id);
        $password_stmt->execute();
        $password_result = $password_stmt->get_result();
        $password_user = $password_result->fetch_assoc();

        if (!password_verify($current_password, $password_user["password"])) {
            $passwordMessage = "目前密码不正确，请再试一次。";
        } elseif (strlen($new_password) < 6) {
            $passwordMessage = "新密码至少需要 6 个字符。";
        } elseif ($new_password !== $confirm_password) {
            $passwordMessage = "两次输入的新密码不一致。";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

            $update_sql = "UPDATE user SET password = ? WHERE user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $hashed_password, $user_id);

            if ($update_stmt->execute()) {
                $passwordMessage = "密码已成功更新。";
            } else {
                $passwordMessage = "密码更新失败，请再试一次。";
            }
        }
    }
}

/* =========================
   Teacher Classes
========================= */

$teacherClasses = [];

if ($user["role"] == "teacher") {
    $teacher_class_sql = "SELECT 
                            c.class_id,
                            c.class_name,
                            c.standard
                          FROM teacher_class tc
                          INNER JOIN class c ON tc.class_id = c.class_id
                          WHERE tc.teacher_id = ?
                          ORDER BY c.standard, c.class_name";

    $teacher_class_stmt = $conn->prepare($teacher_class_sql);

    if ($teacher_class_stmt) {
        $teacher_class_stmt->bind_param("i", $user_id);
        $teacher_class_stmt->execute();
        $teacher_class_result = $teacher_class_stmt->get_result();

        while ($row = $teacher_class_result->fetch_assoc()) {
            $teacherClasses[] = $row;
        }
    }

    // Fallback if teacher_class has no records yet
    if (empty($teacherClasses) && !empty($user["class_id"])) {
        $teacherClasses[] = [
            "class_id" => $user["class_id"],
            "class_name" => $user["class_name"],
            "standard" => $user["standard"]
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>个人中心 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<?php if (!empty($uploadMessage)) { ?>
    <div class="toast-message auto-fade-message">
        <?php echo $uploadMessage; ?>
    </div>
<?php } ?>

<?php if (!empty($passwordMessage)) { ?>
    <div class="toast-message auto-fade-message">
        <?php echo $passwordMessage; ?>
    </div>
<?php } ?>

<main class="profile-main">

    <aside class="profile-sidebar">

        <div class="profile-mini-card">

            <form 
                class="avatar-upload-form" 
                action="upload-profile-picture.php" 
                method="POST" 
                enctype="multipart/form-data"
            >
                <label class="profile-avatar-upload" for="profile_image">
                    <?php if (!empty($user["profile_image"])) { ?>
                        <img 
                            src="<?php echo htmlspecialchars($user["profile_image"]); ?>?v=<?php echo time(); ?>" 
                            alt="个人头像"
                        >
                    <?php } else { ?>
                        <span><?php echo mb_substr($user["name"], 0, 1, "UTF-8"); ?></span>
                    <?php } ?>

                    <div class="avatar-overlay">
                        <span>📷</span>
                        <strong>更换头像</strong>
                    </div>
                </label>

                <input 
                    type="file" 
                    id="profile_image" 
                    name="profile_image" 
                    accept="image/jpeg,image/png,image/webp"
                    onchange="this.form.submit()"
                    hidden
                >
            </form>

            <h3><?php echo htmlspecialchars($user["name"]); ?></h3>
            <p><?php echo $roleText; ?></p>
        </div>

        <nav class="profile-menu">
            <a href="#profile" class="active">👤 个人资料</a>

            <?php if ($user["role"] !== "admin") { ?>
                <a href="#class">🏫 我的班级</a>
            <?php } ?>

            <a href="#security">🔐 账号安全</a>
        </nav>

    </aside>

    <section class="profile-content">

        <!-- Personal Information -->
        <section id="profile" class="profile-card">
            <div class="profile-card-heading">
                <div>
                    <h1>个人资料</h1>
                    <p>这里显示你的基本账号资料。</p>
                </div>

                <span class="profile-badge"><?php echo $roleText; ?></span>
            </div>

            <div class="profile-info-grid">
                <div class="info-box">
                    <span>姓名</span>
                    <strong><?php echo htmlspecialchars($user["name"]); ?></strong>
                </div>

                <div class="info-box">
                    <span>用户名</span>
                    <strong><?php echo htmlspecialchars($user["username"]); ?></strong>
                </div>

                <div class="info-box">
                    <span>账号身份</span>
                    <strong><?php echo $roleText; ?></strong>
                </div>

                <div class="info-box">
                    <span>账号状态</span>
                    <strong>
                        <?php echo $user["status"] == "active" ? "启用中" : "已停用"; ?>
                    </strong>
                </div>

                <div class="info-box">
                    <span>注册日期</span>
                    <strong><?php echo date("Y-m-d", strtotime($user["created_at"])); ?></strong>
                </div>
            </div>
        </section>

        <!-- Class Information: Student + Teacher only -->
        <?php if ($user["role"] !== "admin") { ?>
            <section id="class" class="profile-card">
                <div class="profile-card-heading">
                    <div>
                        <h2>我的班级</h2>
                        <p>
                            <?php echo $user["role"] == "teacher" 
                                ? "这里显示你负责的班级。"
                                : "这里显示你所属的学校与班级。"; 
                            ?>
                        </p>
                    </div>
                </div>

                <?php if ($user["role"] == "teacher") { ?>

                    <?php if (!empty($teacherClasses)) { ?>
                        <div class="teacher-class-list">
                            <?php foreach ($teacherClasses as $classItem) { ?>
                                <a 
                                    class="teacher-class-button" 
                                    href="teacher/class-grade.php?class_id=<?php echo $classItem["class_id"]; ?>"
                                >
                                    <div class="teacher-class-icon">🏫</div>

                                    <div class="teacher-class-info">
                                        <span>负责班级</span>
                                        <strong>
                                            <?php echo htmlspecialchars($classItem["standard"]); ?> · 
                                            <?php echo htmlspecialchars($classItem["class_name"]); ?>
                                        </strong>
                                    </div>

                                    <div class="teacher-class-arrow">查看成绩 →</div>
                                </a>
                            <?php } ?>
                        </div>
                    <?php } else { ?>
                        <div class="empty-profile-box">
                            🏫 暂时还没有分配负责班级。
                        </div>
                    <?php } ?>

                <?php } else { ?>

                    <div class="profile-info-grid">
                        <div class="info-box">
                            <span>学校</span>
                            <strong>
                                <?php echo $user["school_name"] ? htmlspecialchars($user["school_name"]) : "暂未分配"; ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <span>班级</span>
                            <strong>
                                <?php echo $user["class_name"] ? htmlspecialchars($user["class_name"]) : "暂未分配"; ?>
                            </strong>
                        </div>

                        <div class="info-box">
                            <span>年级</span>
                            <strong>
                                <?php echo $user["standard"] ? htmlspecialchars($user["standard"]) : "暂未分配"; ?>
                            </strong>
                        </div>
                    </div>

                <?php } ?>
            </section>
        <?php } ?>

        <!-- Account Security -->
        <section id="security" class="profile-card">
            <div class="profile-card-heading">
                <div>
                    <h2>账号安全</h2>
                    <p>
                        <?php echo ($user["role"] == "teacher" || $user["role"] == "admin")
                            ? "你可以在这里更改自己的登录密码。"
                            : "如需更改密码，请联系老师或学校管理员。"; 
                        ?>
                    </p>
                </div>
            </div>

            <?php if ($user["role"] == "teacher" || $user["role"] == "admin") { ?>

                <form method="POST" action="#security">
                    <input type="hidden" name="change_password" value="1">

                    <div class="form-group">
                        <label for="current_password">目前密码</label>
                        <input 
                            type="password" 
                            id="current_password" 
                            name="current_password" 
                            placeholder="请输入目前密码"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="new_password">新密码</label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            placeholder="请输入新密码"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">确认新密码</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="请再次输入新密码"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">
                        更新密码 🔐
                    </button>
                </form>

            <?php } else { ?>

                <div class="security-note">
                    🔐 为了保护账号安全，学生账号暂时不开放自行更改密码。
                </div>

            <?php } ?>
        </section>

    </section>

</main>

<?php include "includes/footer.php"; ?>

</body>
</html>