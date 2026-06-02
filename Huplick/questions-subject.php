<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

$subject_id = isset($_GET["subject_id"]) ? intval($_GET["subject_id"]) : 0;

if ($role == "teacher") {
    header("Location: teacher-exercise-class.php?subject_id=" . $subject_id);
    exit();
}

if ($subject_id <= 0) {
    header("Location: questions.php");
    exit();
}

/* =========================
   Get Subject Info
========================= */

$subjectSql = "SELECT 
                    subject_id,
                    subject_name,
                    subject_code
               FROM subject
               WHERE subject_id = ?
               AND subject_status = 'active'
               LIMIT 1";

$subjectStmt = $conn->prepare($subjectSql);
$subjectStmt->bind_param("i", $subject_id);
$subjectStmt->execute();
$subjectResult = $subjectStmt->get_result();
$subject = $subjectResult->fetch_assoc();

if (!$subject) {
    header("Location: questions.php");
    exit();
}

/* =========================
   Subject Icon Helper
========================= */

function getSubjectIcon($subjectCode) {
    if ($subjectCode == "chinese") {
        return "📕";
    } elseif ($subjectCode == "bm") {
        return "📗";
    } elseif ($subjectCode == "english") {
        return "📘";
    } elseif ($subjectCode == "math") {
        return "🔢";
    } elseif ($subjectCode == "science") {
        return "🔬";
    } elseif ($subjectCode == "history") {
        return "🏛️";
    } elseif ($subjectCode == "moral") {
        return "💛";
    } elseif ($subjectCode == "rbt") {
        return "🛠️";
    } elseif ($subjectCode == "art") {
        return "🎨";
    } elseif ($subjectCode == "music") {
        return "🎵";
    } elseif ($subjectCode == "pe_health") {
        return "🏃";
    } else {
        return "📘";
    }
}

$subjectIcon = getSubjectIcon($subject["subject_code"]);

/* =========================
   Check Subscription Access
========================= */

$hasSubscriptionAccess = false;

if ($role == "admin") {
    $hasSubscriptionAccess = true;
} elseif ($role == "student") {
    $accessSql = "SELECT 
                    sub.subscription_status
                  FROM user u
                  LEFT JOIN subscription sub ON u.class_id = sub.class_id
                  WHERE u.user_id = ?
                  AND u.role = 'student'
                  LIMIT 1";

    $accessStmt = $conn->prepare($accessSql);
    $accessStmt->bind_param("i", $user_id);
    $accessStmt->execute();
    $accessResult = $accessStmt->get_result();
    $accessData = $accessResult->fetch_assoc();

    if ($accessData && $accessData["subscription_status"] == "active") {
        $hasSubscriptionAccess = true;
    }
} elseif ($role == "teacher") {
    $accessSql = "SELECT 
                    COUNT(*) AS active_class_count
                  FROM teacher_class tc
                  INNER JOIN subscription sub ON tc.class_id = sub.class_id
                  WHERE tc.teacher_id = ?
                  AND sub.subscription_status = 'active'";

    $accessStmt = $conn->prepare($accessSql);
    $accessStmt->bind_param("i", $user_id);
    $accessStmt->execute();
    $accessResult = $accessStmt->get_result();
    $accessData = $accessResult->fetch_assoc();

    if ($accessData && $accessData["active_class_count"] > 0) {
        $hasSubscriptionAccess = true;
    }
}

/* =========================
   Get Exercise Sets
========================= */

$exerciseSets = [];

$exerciseSql = "SELECT 
                    exercise_set_id,
                    exercise_title,
                    exercise_description,
                    created_at
                FROM exercise_set
                WHERE subject_id = ?
                AND exercise_status = 'active'
                ORDER BY exercise_set_id ASC";

$exerciseStmt = $conn->prepare($exerciseSql);
$exerciseStmt->bind_param("i", $subject_id);
$exerciseStmt->execute();
$exerciseResult = $exerciseStmt->get_result();

while ($row = $exerciseResult->fetch_assoc()) {
    $exerciseSets[] = $row;
}

/* =========================
   Subscription Message
========================= */

$subscriptionMessage = "此功能需要订阅后才能使用。";

if ($role == "student") {
    $subscriptionMessage = "你的班级目前尚未启用订阅，因此暂时无法进入题库练习。请联系老师或学校管理员开通订阅。";
} elseif ($role == "teacher") {
    $subscriptionMessage = "你目前负责的班级尚未启用订阅，因此暂时无法进入题库练习。请联系学校管理员开通订阅。";
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($subject["subject_name"]); ?>练习 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="exercise-main">

    <section class="exercise-hero">
        <div>
            <p class="welcome-label">eExercise</p>
            <h1>
                <?php echo $subjectIcon; ?>
                <?php echo htmlspecialchars($subject["subject_name"]); ?>题库练习
            </h1>
            <p>请选择一期练习开始作答。完成后可以查看你的学习成果。</p>
        </div>

        <div class="exercise-hero-badge">
            <div class="hero-icon"><?php echo $subjectIcon; ?></div>
            <div>
                <strong><?php echo htmlspecialchars($subject["subject_name"]); ?>练习</strong>
                <span>每一期练习都会帮助你复习不同重点。</span>
            </div>
        </div>
    </section>

    <section class="exercise-section">
        <div class="exercise-section-heading">
            <div>
                <h2>请选择练习</h2>
                <p>点击一期练习进入题目页面。</p>
            </div>

            <div class="admin-button-group">
                <a href="questions.php" class="admin-small-btn">
                    ← 返回科目
                </a>

                <?php if ($role == "admin") { ?>
                    <a 
                        href="admin/create-exercise-set.php?subject_id=<?php echo $subject_id; ?>" 
                        class="admin-small-btn"
                    >
                        + 添加练习
                    </a>
                <?php } ?>
            </div>
        </div>

        <?php if (!empty($exerciseSets)) { ?>
            <div class="exercise-set-grid">

                <?php foreach ($exerciseSets as $index => $exercise) { ?>

                    <?php if ($hasSubscriptionAccess) { ?>
                        <a 
                            class="exercise-set-card"
                            href="exercise-attempt.php?set_id=<?php echo $exercise["exercise_set_id"]; ?>"
                        >
                            <div class="exercise-set-number">
                                <?php echo str_pad($index + 1, 2, "0", STR_PAD_LEFT); ?>
                            </div>

                            <div class="exercise-set-content">
                                <h3><?php echo htmlspecialchars($exercise["exercise_title"]); ?></h3>
                                <p><?php echo htmlspecialchars($exercise["exercise_description"]); ?></p>
                            </div>

                            <span class="exercise-set-action">
                                开始作答
                            </span>
                        </a>
                    <?php } else { ?>
                        <button 
                            type="button"
                            class="exercise-set-card locked-exercise-set"
                            onclick="openSubscriptionModal()"
                        >
                            <div class="exercise-set-number">
                                <?php echo str_pad($index + 1, 2, "0", STR_PAD_LEFT); ?>
                            </div>

                            <div class="exercise-set-content">
                                <h3><?php echo htmlspecialchars($exercise["exercise_title"]); ?></h3>
                                <p><?php echo htmlspecialchars($exercise["exercise_description"]); ?></p>
                            </div>

                            <span class="exercise-set-lock">
                                🔒 需要订阅
                            </span>
                        </button>
                    <?php } ?>

                <?php } ?>

            </div>
        <?php } else { ?>
            <div class="empty-profile-box">
                这个科目暂时还没有练习。
            </div>
        <?php } ?>

    </section>

</main>

<!-- Subscription Modal -->
<div class="subscription-modal-overlay" id="subscriptionModal">
    <div class="subscription-modal">
        <div class="subscription-modal-icon">🔒</div>

        <h2>需要订阅后才能使用</h2>

        <p>
            <?php echo htmlspecialchars($subscriptionMessage); ?>
        </p>

        <div class="subscription-modal-actions">
            <button type="button" onclick="closeSubscriptionModal()" class="save-btn">
                知道了
            </button>

            <a href="dashboard.php" class="secondary-btn">
                返回首页
            </a>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>

<script>
function openSubscriptionModal() {
    const modal = document.getElementById("subscriptionModal");

    if (modal) {
        modal.classList.add("show");
    }
}

function closeSubscriptionModal() {
    const modal = document.getElementById("subscriptionModal");

    if (modal) {
        modal.classList.remove("show");
    }
}

document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
        closeSubscriptionModal();
    }
});

const subscriptionModal = document.getElementById("subscriptionModal");

if (subscriptionModal) {
    subscriptionModal.addEventListener("click", function(event) {
        if (event.target === this) {
            closeSubscriptionModal();
        }
    });
}
</script>

</body>
</html>