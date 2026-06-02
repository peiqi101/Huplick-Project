<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role != "teacher" && $role != "admin") {
    header("Location: dashboard.php");
    exit();
}

$material_id = isset($_GET["material_id"]) ? intval($_GET["material_id"]) : 0;
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

if ($material_id <= 0 || $class_id <= 0) {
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

$questionSql = "SELECT 
                    question_type, 
                    marks
                FROM question
                WHERE material_id = ?
                AND question_status = 'active'";

$questionCountStmt = $conn->prepare($questionSql);
$questionCountStmt->bind_param("i", $material_id);
$questionCountStmt->execute();
$questionCountResult = $questionCountStmt->get_result();

while ($questionRow = $questionCountResult->fetch_assoc()) {
    $totalQuestions++;

    $marks = intval($questionRow["marks"]);
    $totalMarks += $marks;

    if ($questionRow["question_type"] == "mcq") {
        $mcqQuestions++;
        $mcqTotalMarks += $marks;
    } else {
        $subjectiveQuestions++;
    }
}

/* =========================
   Get Students + Latest Submitted Attempt
   Important:
   If student starts a new redo but does not submit,
   teacher will still see the latest submitted attempt.
========================= */

$students = [];

$studentSql = "SELECT 
                    u.user_id,
                    u.name,
                    u.username,
                    u.status,

                    latest_attempt.attempt_id,
                    latest_attempt.attempt_status,
                    latest_attempt.score,
                    latest_attempt.total_marks,
                    latest_attempt.started_at,
                    latest_attempt.submitted_at

               FROM user u

               LEFT JOIN (
                    SELECT qa1.*
                    FROM question_attempt qa1
                    INNER JOIN (
                        SELECT 
                            user_id,
                            material_id,
                            MAX(attempt_id) AS latest_submitted_attempt_id
                        FROM question_attempt
                        WHERE material_id = ?
                        AND attempt_status = 'submitted'
                        GROUP BY user_id, material_id
                    ) latest
                    ON qa1.attempt_id = latest.latest_submitted_attempt_id
               ) latest_attempt
               ON latest_attempt.user_id = u.user_id

               WHERE u.class_id = ?
               AND u.role = 'student'
               ORDER BY u.name ASC, u.user_id ASC";

$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("ii", $material_id, $class_id);
$studentStmt->execute();
$studentResult = $studentStmt->get_result();

while ($row = $studentResult->fetch_assoc()) {
    $students[] = $row;
}

/* =========================
   Build Summary + Marking Status
   Sorting priority:
   1. Pending marking students
   2. Fully marked students
   3. Not submitted students
========================= */

$totalStudents = count($students);
$submittedCount = 0;
$notSubmittedCount = 0;
$pendingMarkStudentCount = 0;

foreach ($students as $index => $student) {
    $attemptId = !empty($student["attempt_id"]) ? intval($student["attempt_id"]) : 0;
    $isSubmitted = $attemptId > 0 && $student["attempt_status"] == "submitted";

    $students[$index]["is_submitted"] = $isSubmitted;
    $students[$index]["pending_subjective_count"] = 0;
    $students[$index]["marking_status"] = "not_submitted";
    $students[$index]["sort_priority"] = 3;

    if ($isSubmitted) {
        $submittedCount++;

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

        $studentPendingCount = $pendingData ? intval($pendingData["total"]) : 0;

        $students[$index]["pending_subjective_count"] = $studentPendingCount;

        if ($studentPendingCount > 0) {
            $pendingMarkStudentCount++;
            $students[$index]["marking_status"] = "pending_mark";
            $students[$index]["sort_priority"] = 1;
        } else {
            $students[$index]["marking_status"] = "marked";
            $students[$index]["sort_priority"] = 2;
        }
    } else {
        $notSubmittedCount++;
    }
}

/* Sort students by marking status */
usort($students, function ($a, $b) {
    if ($a["sort_priority"] == $b["sort_priority"]) {
        return strcmp($a["name"], $b["name"]);
    }

    return $a["sort_priority"] - $b["sort_priority"];
});

$submitRate = $totalStudents > 0 ? round(($submittedCount / $totalStudents) * 100) : 0;

/* =========================
   Back Link to Exercise List
========================= */

$backSubjectId = 0;

if (isset($material["subject_id"]) && !empty($material["subject_id"])) {
    $backSubjectId = intval($material["subject_id"]);
} else {
    $backSubjectSql = "SELECT subject_id 
                       FROM exercise_set 
                       WHERE exercise_set_id = ? 
                       LIMIT 1";

    $backSubjectStmt = $conn->prepare($backSubjectSql);
    $backSubjectStmt->bind_param("i", $material_id);
    $backSubjectStmt->execute();
    $backSubjectResult = $backSubjectStmt->get_result();
    $backSubjectData = $backSubjectResult->fetch_assoc();

    if ($backSubjectData) {
        $backSubjectId = intval($backSubjectData["subject_id"]);
    }
}

$backLink = "questions.php";

if ($backSubjectId > 0) {
    $backLink = "teacher-exercise-class.php?subject_id=" . $backSubjectId . "&class_id=" . $class_id;
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>学生提交情况 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="/huplick/assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="teacher-submission-main">

    <section class="teacher-submission-hero">
        <div>
            <p class="welcome-label">老师模式 · 学生提交情况</p>

            <h1><?php echo htmlspecialchars($materialTitle); ?></h1>

            <p>
                当前班级：
                <strong><?php echo htmlspecialchars($classDisplayName); ?></strong>
                · 查看学生是否完成练习与最新提交情况。
            </p>
        </div>

        <div class="teacher-submit-rate-card">
            <strong><?php echo $submitRate; ?>%</strong>
            <span>提交率</span>
        </div>
    </section>

    <section class="teacher-submission-summary-grid">

        <div class="teacher-submission-summary-card">
            <span>学生总数</span>
            <strong><?php echo $totalStudents; ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>已提交</span>
            <strong><?php echo $submittedCount; ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>未提交</span>
            <strong><?php echo $notSubmittedCount; ?></strong>
        </div>

        <div class="teacher-submission-summary-card">
            <span>待批改学生</span>
            <strong><?php echo $pendingMarkStudentCount; ?></strong>
        </div>

    </section>

    <section class="teacher-submission-panel">

        <div class="teacher-submission-heading">
            <div>
                <h2>学生名单</h2>
                <p>
                    这里显示每位学生的提交状态。点击“查看记录”后，可查看该学生所有提交次数、成绩与提交日期。
                </p>
            </div>

            <a href="<?php echo $backLink; ?>" class="secondary-btn compact-secondary-btn">
                ← 返回练习列表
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

        <?php if (empty($students)) { ?>

            <div class="empty-profile-box">
                这个班级暂时还没有学生。
            </div>

        <?php } else { ?>

            <div class="teacher-student-list">

                <?php foreach ($students as $student) { ?>
    <?php
        $attemptId = !empty($student["attempt_id"]) ? intval($student["attempt_id"]) : 0;
        $isSubmitted = !empty($student["is_submitted"]);
        $pendingCount = intval($student["pending_subjective_count"]);
        $markingStatus = $student["marking_status"];

        $latestSubmitTime = "-";

        if ($isSubmitted && !empty($student["submitted_at"])) {
            $latestSubmitTime = date("Y-m-d H:i", strtotime($student["submitted_at"]));
        }

        $rowClass = "not-submitted-row";
        $statusBadge = '<span class="mark-status-badge badge-not-submitted">未提交</span>';
        $pendingText = "-";
        $actionButton = '<span class="admin-small-btn disabled-action">尚未提交</span>';

        if ($markingStatus == "pending_mark") {
            $rowClass = "pending-mark-row";
            $statusBadge = '<span class="mark-status-badge badge-pending-mark">待批改</span>';
            $pendingText = $pendingCount . " 题待批改";

            $actionButton = '
                <a 
                    href="teacher-student-attempts.php?student_id=' . intval($student["user_id"]) . '&material_id=' . $material_id . '&class_id=' . $class_id . '" 
                    class="admin-small-btn mark-action-btn"
                >
                    批改答案 →
                </a>
            ';
        } elseif ($markingStatus == "marked") {
            $rowClass = "marked-row";
            $statusBadge = '<span class="mark-status-badge badge-marked">已批改</span>';
            $pendingText = "已完成批改";

            $actionButton = '
                <a 
                    href="teacher-student-attempts.php?student_id=' . intval($student["user_id"]) . '&material_id=' . $material_id . '&class_id=' . $class_id . '" 
                    class="admin-small-btn checked-action-btn"
                >
                    查看已批改 →
                </a>
            ';
        }
    ?>

    <div class="teacher-student-row clean-student-overview <?php echo $rowClass; ?>">

        <div class="student-avatar-circle">
            <?php echo mb_substr($student["name"], 0, 1, "UTF-8"); ?>
        </div>

        <div class="teacher-student-info">
            <h3><?php echo htmlspecialchars($student["name"]); ?></h3>
            <p><?php echo htmlspecialchars($student["username"]); ?></p>
        </div>

        <div class="overview-status-block">
            <?php echo $statusBadge; ?>
        </div>

        <div class="overview-info-block">
            <strong><?php echo htmlspecialchars($latestSubmitTime); ?></strong>
            <span>最新提交</span>
        </div>

        <div class="overview-info-block">
            <strong><?php echo htmlspecialchars($pendingText); ?></strong>
            <span>批改状态</span>
        </div>

        <div class="teacher-student-action">
            <?php echo $actionButton; ?>
        </div>

    </div>

<?php } ?>

            </div>

        <?php } ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>

</body>
</html>