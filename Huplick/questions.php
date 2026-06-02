<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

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
   Get Subjects
========================= */

$subjects = [];

$subjectSql = "SELECT 
                subject_id,
                subject_name,
                subject_code
               FROM subject
               WHERE subject_status = 'active'
               ORDER BY subject_id ASC";

$subjectResult = $conn->query($subjectSql);

if ($subjectResult) {
    while ($row = $subjectResult->fetch_assoc()) {
        $subjects[] = $row;
    }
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

/* =========================
   Subscription Popup Message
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
    <title>题库练习 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="exercise-main">

    <section class="exercise-hero">
        <div>
            <p class="welcome-label">eExercise</p>
            <h1>题库练习</h1>
            <p>选择科目后，你可以进入练习页面，完成题目并查看学习成果。</p>
        </div>

        <div class="exercise-hero-badge">
            <div class="hero-icon">📝</div>
            <div>
                <strong>选择科目</strong>
                <span>所有学习内容会根据班级订阅开放。</span>
            </div>
        </div>
    </section>

    <section class="exercise-section">
        <div class="exercise-section-heading">
            <div>
                <h2>请选择科目</h2>
                <p>点击科目进入相关练习。</p>
            </div>

            <?php if ($role == "admin") { ?>
                <a href="admin/create-subject.php" class="admin-small-btn">
                    + 添加科目
                </a>
            <?php } ?>
        </div>

        <?php if (!empty($subjects)) { ?>
            <div class="subject-grid">

                <?php foreach ($subjects as $subject) { ?>
                    <?php 
                        $subjectIcon = getSubjectIcon($subject["subject_code"]); 
                    ?>

                    <?php if ($hasSubscriptionAccess) { ?>

                        <a 
    class="subject-card" 
    href="questions-subject.php?subject_id=<?php echo $subject["subject_id"]; ?>"
>
    <div class="subject-icon">
        <?php echo $subjectIcon; ?>
    </div>

    <h3><?php echo htmlspecialchars($subject["subject_name"]); ?></h3>

    <p>
        进入<?php echo htmlspecialchars($subject["subject_name"]); ?>题库练习。
    </p>

    <span class="subject-arrow">开始练习</span>
</a>

                    <?php } else { ?>

                        <button 
    type="button" 
    class="subject-card locked-subject-card"
    onclick="openSubscriptionModal()"
>
    <div class="subject-icon">
        <?php echo $subjectIcon; ?>
    </div>

    <h3><?php echo htmlspecialchars($subject["subject_name"]); ?></h3>

    <p>
        进入<?php echo htmlspecialchars($subject["subject_name"]); ?>题库练习。
    </p>

    <span class="subject-lock">🔒 需要订阅</span>
</button>

                    <?php } ?>

                <?php } ?>

            </div>
        <?php } else { ?>
            <div class="empty-profile-box">
                暂时还没有科目。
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