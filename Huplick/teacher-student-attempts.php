<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role != "teacher" && $role != "admin") {
    header("Location: dashboard.php");
    exit();
}

$student_id = isset($_GET["student_id"]) ? intval($_GET["student_id"]) : 0;
$material_id = isset($_GET["material_id"]) ? intval($_GET["material_id"]) : 0;
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

$successMessage = "";

if (isset($_GET["saved"]) && $_GET["saved"] == "1") {
    $successMessage = "主观题分数已成功保存。";
}

if ($student_id <= 0 || $material_id <= 0 || $class_id <= 0) {
    header("Location: questions.php");
    exit();
}

/* =========================
   Teacher Permission Check
========================= */

if ($role == "teacher") {
    $permissionSql = "SELECT teacher_class_id
                      FROM teacher_class
                      WHERE teacher_id = ?
                      AND class_id = ?
                      LIMIT 1";

    $permissionStmt = $conn->prepare($permissionSql);
    $permissionStmt->bind_param("ii", $user_id, $class_id);
    $permissionStmt->execute();
    $permissionResult = $permissionStmt->get_result();

    if ($permissionResult->num_rows == 0) {
        die("你没有权限查看这个班级。");
    }
}

/* =========================
   Get Student Info
========================= */

$studentSql = "SELECT 
                    user_id,
                    name,
                    username,
                    role,
                    class_id,
                    status
               FROM user
               WHERE user_id = ?
               AND class_id = ?
               AND role = 'student'
               LIMIT 1";

$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("ii", $student_id, $class_id);
$studentStmt->execute();
$studentResult = $studentStmt->get_result();
$student = $studentResult->fetch_assoc();

if (!$student) {
    die("找不到这个学生，或学生不属于这个班级。");
}

/* =========================
   Get Material Info
========================= */

$materialSql = "SELECT * FROM material WHERE material_id = ? LIMIT 1";
$materialStmt = $conn->prepare($materialSql);
$materialStmt->bind_param("i", $material_id);
$materialStmt->execute();
$materialResult = $materialStmt->get_result();
$material = $materialResult->fetch_assoc();

if (!$material) {
    die("找不到这个练习资料。");
}

$materialTitle = "练习";

if (!empty($material["material_name"])) {
    $materialTitle = $material["material_name"];
} elseif (!empty($material["title"])) {
    $materialTitle = $material["title"];
} elseif (!empty($material["name"])) {
    $materialTitle = $material["name"];
} elseif (!empty($material["material_title"])) {
    $materialTitle = $material["material_title"];
}

/* =========================
   Get Class Info
========================= */

$classSql = "SELECT * FROM class WHERE class_id = ? LIMIT 1";
$classStmt = $conn->prepare($classSql);
$classStmt->bind_param("i", $class_id);
$classStmt->execute();
$classResult = $classStmt->get_result();
$classData = $classResult->fetch_assoc();

if (!$classData) {
    die("找不到这个班级。");
}

function getClassDisplayName($classRow) {
    $standard = "";

    if (!empty($classRow["standard"])) {
        $standard = $classRow["standard"];
    } elseif (!empty($classRow["grade"])) {
        $standard = $classRow["grade"];
    }

    $className = "";

    if (!empty($classRow["class_name"])) {
        $className = $classRow["class_name"];
    } elseif (!empty($classRow["name"])) {
        $className = $classRow["name"];
    }

    $display = trim($standard . " · " . $className, " ·");

    if ($display == "") {
        $display = "Class " . $classRow["class_id"];
    }

    return $display;
}

$classDisplayName = getClassDisplayName($classData);

/* =========================
   Get Question Summary
========================= */

$totalQuestions = 0;
$totalMarks = 0;
$mcqQuestions = 0;
$subjectiveQuestions = 0;
$mcqTotalMarks = 0;

$questionSql = "SELECT question_type, marks
                FROM question
                WHERE material_id = ?
                AND question_status = 'active'";

$questionStmt = $conn->prepare($questionSql);
$questionStmt->bind_param("i", $material_id);
$questionStmt->execute();
$questionResult = $questionStmt->get_result();

while ($question = $questionResult->fetch_assoc()) {
    $totalQuestions++;
    $marks = intval($question["marks"]);
    $totalMarks += $marks;

    if ($question["question_type"] == "mcq") {
        $mcqQuestions++;
        $mcqTotalMarks += $marks;
    } else {
        $subjectiveQuestions++;
    }
}

/* =========================
   Get All Submitted Attempts
========================= */

$attempts = [];

$attemptSql = "SELECT 
                    attempt_id,
                    user_id,
                    material_id,
                    attempt_status,
                    score,
                    total_marks,
                    started_at,
                    submitted_at
               FROM question_attempt
               WHERE user_id = ?
               AND material_id = ?
               AND attempt_status = 'submitted'
               ORDER BY submitted_at DESC, attempt_id DESC";

$attemptStmt = $conn->prepare($attemptSql);
$attemptStmt->bind_param("ii", $student_id, $material_id);
$attemptStmt->execute();
$attemptResult = $attemptStmt->get_result();

while ($attempt = $attemptResult->fetch_assoc()) {
    $attemptId = intval($attempt["attempt_id"]);

    $pendingSql = "SELECT COUNT(*) AS total
                   FROM user_answer ua
                   INNER JOIN question q ON ua.question_id = q.question_id
                   WHERE ua.attempt_id = ?
                   AND q.question_type = 'subjective'
                   AND ua.marks_awarded IS NULL";

    $pendingStmt = $conn->prepare($pendingSql);
    $pendingStmt->bind_param("i", $attemptId);
    $pendingStmt->execute();
    $pendingResult = $pendingStmt->get_result();
    $pendingData = $pendingResult->fetch_assoc();

    $attempt["pending_subjective_count"] = $pendingData ? intval($pendingData["total"]) : 0;

    $attempts[] = $attempt;
}

/* =========================
   Summary
========================= */

$totalAttempts = count($attempts);
$latestScore = "-";
$latestSubmittedAt = "-";
$bestScore = "-";

if ($totalAttempts > 0) {
    $latestScore = intval($attempts[0]["score"]) . " / " . intval($attempts[0]["total_marks"]);
    $latestSubmittedAt = !empty($attempts[0]["submitted_at"]) ? $attempts[0]["submitted_at"] : "-";

    $best = null;

    foreach ($attempts as $attempt) {
        $score = intval($attempt["score"]);

        if ($best === null || $score > $best) {
            $best = $score;
        }
    }

    $bestScore = $best . " / " . intval($attempts[0]["total_marks"]);
}

$backLink = "teacher-exercise-submissions.php?material_id=" . $material_id . "&class_id=" . $class_id;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>学生作答记录 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="/huplick/assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<?php if (!empty($successMessage)) { ?>
    <div class="toast-message toast-success" id="toastMessage">
        <?php echo htmlspecialchars($successMessage); ?>
    </div>
<?php } ?>

<main class="teacher-submission-main">

    <section class="teacher-submission-hero">
        <div>
            <p class="welcome-label">老师模式 · 学生作答记录</p>

            <h1>
                <?php echo htmlspecialchars($student["name"]); ?>
            </h1>

            <p>
                班级：
                <strong><?php echo htmlspecialchars($classDisplayName); ?></strong>
                · 练习：
                <strong><?php echo htmlspecialchars($materialTitle); ?></strong>
            </p>
        </div>

        <div class="teacher-submit-rate-card">
            <strong><?php echo $totalAttempts; ?></strong>
            <span>提交次数</span>
        </div>
    </section>

    <section class="teacher-submission-summary-grid">

        <div class="teacher-submission-summary-card">
            <span>提交次数</span>
            <strong><?php echo $totalAttempts; ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>最新成绩</span>
            <strong><?php echo htmlspecialchars($latestScore); ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>最高成绩</span>
            <strong><?php echo htmlspecialchars($bestScore); ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>总题数</span>
            <strong><?php echo $totalQuestions; ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>最近提交</span>
            <strong class="small-summary-text"><?php echo htmlspecialchars($latestSubmittedAt); ?></strong>
        </div>

    </section>

    <section class="teacher-submission-panel">

        <div class="teacher-submission-heading">
            <div>
                <h2>作答记录</h2>
                <p>
                    这里显示该学生对此练习的所有已提交记录。未完成的重新作答不会显示在这里。
                </p>
            </div>

            <a href="<?php echo $backLink; ?>" class="secondary-btn compact-secondary-btn">
                ← 返回学生名单
            </a>
        </div>

        <div class="teacher-question-mini-summary">
            <div>
                <strong><?php echo $totalQuestions; ?></strong>
                <span>总题数</span>
            </div>

            <div>
                <strong><?php echo $mcqQuestions; ?></strong>
                <span>选择题</span>
            </div>

            <div>
                <strong><?php echo $subjectiveQuestions; ?></strong>
                <span>主观题</span>
            </div>

            <div>
                <strong><?php echo $mcqTotalMarks; ?></strong>
                <span>选择题总分</span>
            </div>
        </div>

        <?php if (empty($attempts)) { ?>

            <div class="empty-profile-box">
                这个学生暂时还没有提交过此练习。
            </div>

        <?php } else { ?>

            <div class="teacher-attempt-list refined-attempt-list">

    <?php foreach ($attempts as $index => $attempt) { ?>
        <?php
            $attemptNo = $totalAttempts - $index;
            $scoreDisplay = intval($attempt["score"]) . " / " . intval($attempt["total_marks"]);
            $pendingCount = intval($attempt["pending_subjective_count"]);
            $submittedAt = !empty($attempt["submitted_at"])
                ? date("Y-m-d H:i:s", strtotime($attempt["submitted_at"]))
                : "-";

            $percentage = 0;

            if (intval($attempt["total_marks"]) > 0) {
                $percentage = round((intval($attempt["score"]) / intval($attempt["total_marks"])) * 100);
            }
        ?>

        <div class="attempt-history-card">

            <div class="attempt-history-top">

                <div class="attempt-title-group">
                    <div class="attempt-number-badge">
                        <?php echo $attemptNo; ?>
                    </div>

                    <div>
                        <h3>第 <?php echo $attemptNo; ?> 次提交</h3>
                        <p>提交时间：<?php echo htmlspecialchars($submittedAt); ?></p>
                    </div>
                </div>

                <?php if ($pendingCount > 0) { ?>
    <a 
        href="teacher-view-answer.php?attempt_id=<?php echo intval($attempt["attempt_id"]); ?>&class_id=<?php echo $class_id; ?>" 
        class="attempt-view-btn"
    >
        批改答案 →
    </a>
<?php } else { ?>
    <a 
        href="teacher-view-answer.php?attempt_id=<?php echo intval($attempt["attempt_id"]); ?>&class_id=<?php echo $class_id; ?>" 
        class="attempt-view-btn attempt-view-btn-soft"
    >
        查看已批改 →
    </a>
<?php } ?>

            </div>

            <div class="attempt-history-bottom">

                <div class="attempt-mini-stat">
                    <span>选择题得分</span>
                    <strong><?php echo htmlspecialchars($scoreDisplay); ?></strong>
                </div>

                <div class="attempt-mini-stat">
                    <span>正确率</span>
                    <strong><?php echo $percentage; ?>%</strong>
                </div>

                <div class="attempt-mini-stat">
                    <span>待批改</span>
                    <strong><?php echo $pendingCount; ?> 题</strong>
                </div>

                <div class="attempt-mini-status">
                    <span class="badge badge-active">已提交</span>
                </div>

            </div>

        </div>

    <?php } ?>

</div>

        <?php } ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toast = document.getElementById("toastMessage");

    if (toast) {
        setTimeout(function () {
            toast.classList.add("toast-hide");
        }, 3000);

        setTimeout(function () {
            toast.remove();
        }, 3800);
    }
});
</script>
</body>
</html>