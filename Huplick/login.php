<?php
session_start();
include "includes/db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $sql = "SELECT * FROM user WHERE username = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["role"] = $user["role"];
            $_SESSION["school_id"] = $user["school_id"];
            $_SESSION["class_id"] = $user["class_id"];
            $_SESSION["profile_image"] = $user["profile_image"];

            if ($user["role"] == "admin") {
                header("Location: admin/dashboard.php");
                exit();
            } else {
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $message = "密码不正确，请再试一次。";
        }
    } else {
        $message = "找不到这个用户名，或账号已被停用。";
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>用户登录 | Huplick</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="page-center">
    <div class="login-wrapper">

        <div class="left-panel">
            <div class="bubble one"></div>
            <div class="bubble two"></div>
            <div class="bubble three"></div>

            <h1>欢迎回来，<br>小小学习家！</h1>
            <p>
                登录后就可以观看有趣课程、完成练习题，继续你的学习旅程。
            </p>

            <div class="student-card">
                <div class="student-icon">📚</div>
                <div>
                    <strong>准备好学习了吗？</strong>
                    <span>请输入老师或学校提供给你的用户名和密码。</span>
                </div>
            </div>
        </div>

        <div class="right-panel">

    <div class="login-brand">
        <div class="login-brand-logo">知</div>
        <div>
            <h3>eZhishi Malaysia</h3>
            <p>Smart Teaching & Learning</p>
        </div>
    </div>

    <h2>学生登录</h2>
            <p class="subtitle">请输入用户名和密码开始学习。</p>

            <?php if (!empty($message)) { ?>
                <div class="message">
                    <?php echo $message; ?>
                </div>
            <?php } ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">用户名</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="例如：ali001"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password">密码</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="请输入密码"
                        required
                    >
                </div>

                <button type="submit" class="btn-primary">
                    开始学习 🚀
                </button>
            </form>

            <div class="helper-text">
                忘记密码？<br>
                请向你的 <span>老师</span> 或 <span>学校管理员</span> 查询。
            </div>

            <div class="mini-icons">
                <div>✏️</div>
                <div>🎒</div>
                <div>⭐</div>
            </div>
        </div>

    </div>
</div>

</body>
</html>