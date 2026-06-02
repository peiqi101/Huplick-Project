<?php
include "../includes/admin-auth.php";
include "../includes/db.php";

$message = "";
$messageType = "";

/* =========================
   Create Subject
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $subject_name = trim($_POST["subject_name"]);
    $subject_code = trim($_POST["subject_code"]);
    $subject_status = $_POST["subject_status"];

    if (empty($subject_name) || empty($subject_code)) {
        $message = "请填写科目名称和科目代码。";
        $messageType = "error";
    } elseif (!preg_match("/^[a-z0-9_]+$/", $subject_code)) {
        $message = "科目代码只能使用小写英文字母、数字或底线，例如：science 或 standard_4_math。";
        $messageType = "error";
    } elseif ($subject_status !== "active" && $subject_status !== "inactive") {
        $message = "科目状态不正确。";
        $messageType = "error";
    } else {
        /* Check duplicate subject code */
        $checkSql = "SELECT subject_id FROM subject WHERE subject_code = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $subject_code);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            $message = "这个科目代码已经存在，请使用其他代码。";
            $messageType = "error";
        } else {
            $insertSql = "INSERT INTO subject 
                            (subject_name, subject_code, subject_status, created_at)
                          VALUES 
                            (?, ?, ?, NOW())";

            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param(
                "sss",
                $subject_name,
                $subject_code,
                $subject_status
            );

            if ($insertStmt->execute()) {
                header("Location: ../questions.php?subject_created=success");
                exit();
            } else {
                $message = "新增科目失败，请再试一次。";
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
    <title>添加科目 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "../includes/header.php"; ?>

<main class="admin-form-main">

    <section class="admin-hero compact-hero">
        <div>
            <p class="welcome-label">eExercise 管理</p>
            <h1>添加科目</h1>
            <p>新增科目后，它会显示在题库练习页面中。</p>
        </div>

        <div class="admin-hero-badge">
            <div class="hero-icon">📝</div>
            <div>
                <strong>科目资料</strong>
                <span>请填写科目名称与代码。</span>
            </div>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <h2>科目资料</h2>
                <p>科目代码建议使用英文小写，方便系统识别。</p>
            </div>

            <a href="../questions.php" class="admin-small-btn">
                ← 返回题库练习
            </a>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="<?php echo $messageType === 'error' ? 'error-box' : 'success-box'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST" action="create-subject.php" class="admin-form">

            <div class="form-grid">
                <div class="form-group">
                    <label for="subject_name">科目名称</label>
                    <input 
                        type="text" 
                        id="subject_name" 
                        name="subject_name" 
                        placeholder="例如：科学"
                        value="<?php echo isset($_POST["subject_name"]) ? htmlspecialchars($_POST["subject_name"]) : ""; ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="subject_code">科目代码</label>
                    <input 
                        type="text" 
                        id="subject_code" 
                        name="subject_code" 
                        placeholder="例如：science"
                        value="<?php echo isset($_POST["subject_code"]) ? htmlspecialchars($_POST["subject_code"]) : ""; ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="subject_status">科目状态</label>
                    <select id="subject_status" name="subject_status" required>
                        <option value="active" selected>启用中</option>
                        <option value="inactive">已停用</option>
                    </select>
                </div>
            </div>

            <div class="upload-format-box">
                <h3>填写建议</h3>
                <p>科目代码不会直接显示给学生为主要标题，但会用于系统识别和图标判断。</p>

                <div class="format-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>科目名称</th>
                                <th>科目代码</th>
                                <th>显示图标</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>华文</td>
                                <td>chinese</td>
                                <td>📕</td>
                            </tr>
                            <tr>
                                <td>国文</td>
                                <td>bm</td>
                                <td>📗</td>
                            </tr>
                            <tr>
                                <td>英文</td>
                                <td>english</td>
                                <td>📘</td>
                            </tr>
                            <tr>
                                <td>数学</td>
                                <td>math</td>
                                <td>🔢</td>
                            </tr>
                            <tr>
                                <td>科学</td>
                                <td>science</td>
                                <td>🔬</td>
                            </tr>
                            <tr>
                                <td>历史</td>
                                <td>history</td>
                                <td>🏛️</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="format-note">
                    如果你新增的科目代码不在以上列表，系统会默认显示 📘 图标。之后可以再调整 questions.php 的图标规则。
                </p>
            </div>

            <div class="form-action-row">
                <a href="../questions.php" class="secondary-btn">
                    取消
                </a>

                <button type="submit" class="save-btn">
                    保存科目
                </button>
            </div>

        </form>
    </section>

</main>

<?php include "../includes/footer.php"; ?>

</body>
</html>