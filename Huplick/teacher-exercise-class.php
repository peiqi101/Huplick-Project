<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role != "teacher" && $role != "admin") {
    header("Location: dashboard.php");
    exit();
}

$subject_id = isset($_GET["subject_id"]) ? intval($_GET["subject_id"]) : 0;
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

if ($subject_id <= 0) {
    header("Location: questions.php");
    exit();
}

/* =========================
   Get Subject
========================= */

$subjectSql = "SELECT subject_id, subject_name, subject_code
               FROM subject
               WHERE subject_id = ?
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
   Class Display Helper
========================= */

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

/* =========================
   Get Teacher Classes
========================= */

$classes = [];

if ($role == "teacher") {
    $classSql = "SELECT c.*
                 FROM teacher_class tc
                 INNER JOIN class c ON tc.class_id = c.class_id
                 WHERE tc.teacher_id = ?
                 ORDER BY c.class_id ASC";

    $classStmt = $conn->prepare($classSql);
    $classStmt->bind_param("i", $user_id);
    $classStmt->execute();
    $classResult = $classStmt->get_result();

    while ($row = $classResult->fetch_assoc()) {
        $classes[] = $row;
    }
} else {
    $classSql = "SELECT *
                 FROM class
                 ORDER BY class_id ASC";

    $classResult = $conn->query($classSql);

    while ($row = $classResult->fetch_assoc()) {
        $classes[] = $row;
    }
}

if (empty($classes)) {
    $selectedClass = null;
} else {
    if ($class_id <= 0) {
        $class_id = intval($classes[0]["class_id"]);
    }

    $selectedClass = null;

    foreach ($classes as $classRow) {
        if (intval($classRow["class_id"]) == $class_id) {
            $selectedClass = $classRow;
            break;
        }
    }

    if (!$selectedClass) {
        $selectedClass = $classes[0];
        $class_id = intval($selectedClass["class_id"]);
    }
}

/* =========================
   Get Exercise Sets
   Current system uses exercise_set_id as material_id.
========================= */

$exerciseSets = [];

$exerciseSql = "SELECT 
                    exercise_set_id,
                    subject_id,
                    exercise_title,
                    exercise_description,
                    exercise_status,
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
   Build Exercise Progress
========================= */

$exerciseProgress = [];

if ($selectedClass) {
    foreach ($exerciseSets as $exercise) {
        $material_id = intval($exercise["exercise_set_id"]);

        /* Total students */
        $studentCount = 0;

        $studentSql = "SELECT COUNT(*) AS total
                       FROM user
                       WHERE class_id = ?
                       AND role = 'student'";

        $studentStmt = $conn->prepare($studentSql);
        $studentStmt->bind_param("i", $class_id);
        $studentStmt->execute();
        $studentResult = $studentStmt->get_result();
        $studentData = $studentResult->fetch_assoc();

        if ($studentData) {
            $studentCount = intval($studentData["total"]);
        }

        /* Submitted students count */
        $submittedCount = 0;

        $submittedSql = "SELECT COUNT(DISTINCT qa.user_id) AS total
                         FROM question_attempt qa
                         INNER JOIN user u ON qa.user_id = u.user_id
                         WHERE qa.material_id = ?
                         AND qa.attempt_status = 'submitted'
                         AND u.class_id = ?
                         AND u.role = 'student'";

        $submittedStmt = $conn->prepare($submittedSql);
        $submittedStmt->bind_param("ii", $material_id, $class_id);
        $submittedStmt->execute();
        $submittedResult = $submittedStmt->get_result();
        $submittedData = $submittedResult->fetch_assoc();

        if ($submittedData) {
            $submittedCount = intval($submittedData["total"]);
        }

        /*
           Average score
           Important:
           Use only each student's latest submitted attempt.
           This prevents repeated attempts from affecting the average unfairly.
        */
        $averageScore = null;

        $avgSql = "SELECT AVG(latest_attempt.score) AS avg_score
                   FROM (
                        SELECT qa1.user_id, qa1.score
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
                   INNER JOIN user u ON latest_attempt.user_id = u.user_id
                   WHERE u.class_id = ?
                   AND u.role = 'student'";

        $avgStmt = $conn->prepare($avgSql);
        $avgStmt->bind_param("ii", $material_id, $class_id);
        $avgStmt->execute();
        $avgResult = $avgStmt->get_result();
        $avgData = $avgResult->fetch_assoc();

        if ($avgData && $avgData["avg_score"] !== null) {
            $averageScore = round(floatval($avgData["avg_score"]), 1);
        }

        /*
           Pending marking count
           Important:
           Count students, not questions.
           Also only check each student's latest submitted attempt.
        */
        $pendingMarkCount = 0;

        $pendingSql = "SELECT COUNT(DISTINCT qa.user_id) AS total
                       FROM question_attempt qa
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
                       ON qa.attempt_id = latest.latest_submitted_attempt_id
                       INNER JOIN user u ON qa.user_id = u.user_id
                       INNER JOIN user_answer ua ON qa.attempt_id = ua.attempt_id
                       INNER JOIN question q ON ua.question_id = q.question_id
                       WHERE qa.material_id = ?
                       AND u.class_id = ?
                       AND u.role = 'student'
                       AND q.question_type = 'subjective'
                       AND ua.marks_awarded IS NULL";

        $pendingStmt = $conn->prepare($pendingSql);
        $pendingStmt->bind_param("iii", $material_id, $material_id, $class_id);
        $pendingStmt->execute();
        $pendingResult = $pendingStmt->get_result();
        $pendingData = $pendingResult->fetch_assoc();

        if ($pendingData) {
            $pendingMarkCount = intval($pendingData["total"]);
        }

        $exerciseProgress[] = [
            "exercise" => $exercise,
            "material_id" => $material_id,
            "student_count" => $studentCount,
            "submitted_count" => $submittedCount,
            "not_submitted_count" => max($studentCount - $submittedCount, 0),
            "average_score" => $averageScore,
            "pending_mark_count" => $pendingMarkCount
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>老师练习管理 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="/huplick/assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="teacher-exercise-main">

    <section class="teacher-exercise-hero">
        <div>
            <p class="welcome-label">老师模式 · eExercise</p>

            <h1>
                <?php echo $subjectIcon; ?>
                <?php echo htmlspecialchars($subject["subject_name"]); ?>题库管理
            </h1>

            <p>选择班级后，你可以查看学生提交情况、预览题目与批改主观题。</p>
        </div>

        <div class="teacher-hero-badge">
            <div class="hero-icon">👩‍🏫</div>
            <div>
                <strong>练习监控</strong>
                <span>查看提交进度、平均分与待批改学生。</span>
            </div>
        </div>
    </section>

    <section class="teacher-exercise-layout">

        <aside class="teacher-class-sidebar">
            <div class="teacher-side-card">
                <h2>我的班级</h2>
                <p>请选择你要查看的班级。</p>

                <a href="questions.php" class="back-school-link">
                    ← 返回科目
                </a>

                <?php if (!empty($classes)) { ?>
                    <div class="teacher-class-list">
                        <?php foreach ($classes as $classRow) { ?>
                            <?php
                                $currentClassId = intval($classRow["class_id"]);
                                $isActive = $currentClassId == $class_id;
                            ?>

                            <a 
                                href="teacher-exercise-class.php?subject_id=<?php echo $subject_id; ?>&class_id=<?php echo $currentClassId; ?>"
                                class="teacher-side-class <?php echo $isActive ? 'active' : ''; ?>"
                            >
                                <strong><?php echo htmlspecialchars(getClassDisplayName($classRow)); ?></strong>
                                <span>点击查看练习进度</span>
                            </a>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="empty-profile-box">
                        暂时还没有负责的班级。
                    </div>
                <?php } ?>
            </div>
        </aside>

        <section class="teacher-exercise-content">

            <?php if (!$selectedClass) { ?>

                <div class="teacher-panel">
                    <div class="empty-profile-box">
                        暂时没有可查看的班级。
                    </div>
                </div>

            <?php } else { ?>

                <section class="teacher-class-banner">
                    <div>
                        <p class="welcome-label">当前班级</p>

                        <h2><?php echo htmlspecialchars(getClassDisplayName($selectedClass)); ?></h2>

                        <p>
                            以下显示这个班级在
                            <?php echo htmlspecialchars($subject["subject_name"]); ?>
                            练习中的学习进度。
                        </p>
                    </div>

                    <div class="teacher-class-mini">
                        <strong><?php echo count($exerciseProgress); ?></strong>
                        <span>练习数量</span>
                    </div>
                </section>

                <section class="teacher-panel">
                    <div class="teacher-panel-heading">
                        <div>
                            <h2>练习列表</h2>
                            <p>老师可以预览题目、查看提交情况与批改主观题。</p>
                        </div>
                    </div>

                    <?php if (!empty($exerciseProgress)) { ?>

                        <div class="teacher-exercise-list">

                            <?php foreach ($exerciseProgress as $index => $item) { ?>
                                <?php
                                    $exercise = $item["exercise"];
                                    $submitted = $item["submitted_count"];
                                    $totalStudents = $item["student_count"];
                                    $progressPercent = $totalStudents > 0 ? round(($submitted / $totalStudents) * 100) : 0;
                                ?>

                                <div class="teacher-exercise-card">

                                    <div class="teacher-exercise-number">
                                        <?php echo str_pad($index + 1, 2, "0", STR_PAD_LEFT); ?>
                                    </div>

                                    <div class="teacher-exercise-info">
                                        <h3><?php echo htmlspecialchars($exercise["exercise_title"]); ?></h3>

                                        <p>
                                            <?php echo htmlspecialchars($exercise["exercise_description"]); ?>
                                        </p>

                                        <div class="teacher-progress-bar">
                                            <div style="width: <?php echo $progressPercent; ?>%;"></div>
                                        </div>

                                        <div class="teacher-stat-grid">
                                            <div>
                                                <strong><?php echo $submitted; ?> / <?php echo $totalStudents; ?></strong>
                                                <span>已提交</span>
                                            </div>

                                            <div>
                                                <strong><?php echo $item["not_submitted_count"]; ?></strong>
                                                <span>未提交</span>
                                            </div>

                                            <div>
                                                <strong>
                                                    <?php echo $item["average_score"] !== null ? $item["average_score"] : "-"; ?>
                                                </strong>
                                                <span>平均分</span>
                                            </div>

                                            <div>
                                                <strong><?php echo $item["pending_mark_count"]; ?></strong>
                                                <span>待批改学生</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="teacher-exercise-actions">
                                        <a 
                                            href="exercise-attempt.php?material_id=<?php echo $item["material_id"]; ?>" 
                                            class="admin-small-btn"
                                        >
                                            预览题目
                                        </a>

                                        <a 
                                            href="teacher-exercise-submissions.php?material_id=<?php echo $item["material_id"]; ?>&class_id=<?php echo $class_id; ?>" 
                                            class="admin-small-btn"
                                        >
                                            查看学生
                                        </a>
                                    </div>

                                </div>

                            <?php } ?>

                        </div>

                    <?php } else { ?>

                        <div class="empty-profile-box">
                            这个科目暂时还没有练习。
                        </div>

                    <?php } ?>

                </section>

            <?php } ?>

        </section>

    </section>

</main>

<?php include "includes/footer.php"; ?>

</body>
</html>