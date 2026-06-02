<?php
include "../includes/admin-auth.php";
include "../includes/db.php";

/* =========================
   Dashboard Summary Counts
========================= */

$totalUsers = 0;
$totalSubjects = 0;
$totalMaterials = 0;
$totalActiveSubscriptions = 0;

$userQuery = $conn->query("SELECT COUNT(*) AS total FROM user");
if ($userQuery) {
    $totalUsers = $userQuery->fetch_assoc()["total"];
}

$subjectQuery = $conn->query("SELECT COUNT(*) AS total FROM subject WHERE subject_status = 'active'");
if ($subjectQuery) {
    $totalSubjects = $subjectQuery->fetch_assoc()["total"];
}

$materialQuery = $conn->query("SELECT COUNT(*) AS total FROM material");
if ($materialQuery) {
    $totalMaterials = $materialQuery->fetch_assoc()["total"];
}

$subscriptionQuery = $conn->query("SELECT COUNT(*) AS total FROM subscription WHERE subscription_status = 'active'");
if ($subscriptionQuery) {
    $totalActiveSubscriptions = $subscriptionQuery->fetch_assoc()["total"];
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>管理员后台 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "../includes/header.php"; ?>

<main class="admin-main">

    <section class="admin-hero">
        <div>
            <p class="welcome-label">管理员后台</p>
            <h1>欢迎回来，<?php echo htmlspecialchars($_SESSION["name"]); ?>！</h1>
            <p>你可以在这里管理用户、题库练习、视频课程与口试内容。</p>
        </div>

        <div class="admin-hero-badge">
            <div class="hero-icon">🛠</div>
            <div>
                <strong>系统管理中心</strong>
                <span>请谨慎操作用户、订阅与学习资料。</span>
            </div>
        </div>
    </section>

    <section class="admin-summary-grid admin-summary-grid-four">

        <div class="admin-summary-card">
            <div class="summary-icon">👥</div>
            <div>
                <span>用户总数</span>
                <strong><?php echo $totalUsers; ?></strong>
            </div>
        </div>

        <div class="admin-summary-card">
            <div class="summary-icon">📝</div>
            <div>
                <span>科目数量</span>
                <strong><?php echo $totalSubjects; ?></strong>
            </div>
        </div>

        <div class="admin-summary-card">
            <div class="summary-icon">📚</div>
            <div>
                <span>学习资料</span>
                <strong><?php echo $totalMaterials; ?></strong>
            </div>
        </div>

        <div class="admin-summary-card">
            <div class="summary-icon">✅</div>
            <div>
                <span>启用订阅</span>
                <strong><?php echo $totalActiveSubscriptions; ?></strong>
            </div>
        </div>

    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <h2>管理功能</h2>
                <p>请选择你要管理的项目。</p>
            </div>
        </div>

        <div class="admin-action-grid admin-action-grid-four">

            <a class="admin-action-card" href="manage-school-classes.php">
                <div class="admin-action-icon">👥</div>
                <h3>用户管理</h3>
                <p>管理学校、班级、老师与学生账号。</p>
            </a>

            <a class="admin-action-card" href="../questions.php">
                <div class="admin-action-icon">📝</div>
                <h3>eExercise</h3>
                <p>管理科目、题库练习与学生作答内容。</p>
            </a>

            <a class="admin-action-card" href="manage-videos.php">
                <div class="admin-action-icon">🎬</div>
                <h3>eVideo</h3>
                <p>上传和管理视频课程内容。</p>
            </a>

            <a class="admin-action-card" href="manage-oral.php">
                <div class="admin-action-icon">🎤</div>
                <h3>eOral</h3>
                <p>管理口试练习、录音与互动题目。</p>
            </a>

        </div>
    </section>

</main>

<?php include "../includes/footer.php"; ?>

</body>
</html>