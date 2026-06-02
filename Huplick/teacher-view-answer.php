<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

if ($role != "teacher" && $role != "admin") {
    header("Location: dashboard.php");
    exit();
}

$attempt_id = isset($_GET["attempt_id"]) ? intval($_GET["attempt_id"]) : 0;
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

if ($attempt_id <= 0 || $class_id <= 0) {
    header("Location: questions.php");
    exit();
}

$message = "";
$messageType = "";

/* =========================
   Get Attempt + Student Info
========================= */

$attemptSql = "SELECT 
                    qa.attempt_id,
                    qa.user_id,
                    qa.material_id,
                    qa.attempt_status,
                    qa.score,
                    qa.total_marks,
                    qa.started_at,
                    qa.submitted_at,

                    u.name AS student_name,
                    u.username AS student_username,
                    u.class_id,

                    m.material_name

               FROM question_attempt qa
               INNER JOIN user u ON qa.user_id = u.user_id
               INNER JOIN material m ON qa.material_id = m.material_id
               WHERE qa.attempt_id = ?
               AND u.class_id = ?
               LIMIT 1";

$attemptStmt = $conn->prepare($attemptSql);
$attemptStmt->bind_param("ii", $attempt_id, $class_id);
$attemptStmt->execute();
$attemptResult = $attemptStmt->get_result();
$attempt = $attemptResult->fetch_assoc();

if (!$attempt) {
    die("找不到这个作答记录，或该学生不属于这个班级。");
}

$material_id = intval($attempt["material_id"]);
$student_id = intval($attempt["user_id"]);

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
   Flexible Material Title
========================= */

$materialTitle = "练习";

if (!empty($attempt["material_name"])) {
    $materialTitle = $attempt["material_name"];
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

function getClassDisplayName($classRow) {
    if (!$classRow) {
        return "Class";
    }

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
   Save Subjective Marks
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["save_marks"])) {
    $conn->begin_transaction();

    try {
        if (isset($_POST["subjective_marks"]) && is_array($_POST["subjective_marks"])) {

            foreach ($_POST["subjective_marks"] as $user_answer_id => $markValue) {
                $user_answer_id = intval($user_answer_id);
                $markValue = trim($markValue);

                if ($markValue === "") {
                    $marksAwarded = null;
                } else {
                    $marksAwarded = intval($markValue);
                }

                /* Get max marks for validation */
                $checkSql = "SELECT 
                                ua.user_answer_id,
                                q.marks
                             FROM user_answer ua
                             INNER JOIN question q ON ua.question_id = q.question_id
                             WHERE ua.user_answer_id = ?
                             AND ua.attempt_id = ?
                             AND q.question_type = 'subjective'
                             LIMIT 1";

                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("ii", $user_answer_id, $attempt_id);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                $checkData = $checkResult->fetch_assoc();

                if ($checkData) {
                    $maxMarks = intval($checkData["marks"]);

                    if ($marksAwarded !== null) {
                        if ($marksAwarded < 0) {
                            $marksAwarded = 0;
                        }

                        if ($marksAwarded > $maxMarks) {
                            $marksAwarded = $maxMarks;
                        }
                    }

                    $updateAnswerSql = "UPDATE user_answer
                                        SET marks_awarded = ?,
                                            updated_at = NOW()
                                        WHERE user_answer_id = ?
                                        AND attempt_id = ?";

                    $updateAnswerStmt = $conn->prepare($updateAnswerSql);
                    $updateAnswerStmt->bind_param("iii", $marksAwarded, $user_answer_id, $attempt_id);
                    $updateAnswerStmt->execute();
                }
            }
        }

        /* Recalculate total score */
        $scoreSql = "SELECT 
                        SUM(COALESCE(marks_awarded, 0)) AS total_score
                     FROM user_answer
                     WHERE attempt_id = ?";

        $scoreStmt = $conn->prepare($scoreSql);
        $scoreStmt->bind_param("i", $attempt_id);
        $scoreStmt->execute();
        $scoreResult = $scoreStmt->get_result();
        $scoreData = $scoreResult->fetch_assoc();

        $newScore = $scoreData ? intval($scoreData["total_score"]) : 0;

        $updateAttemptSql = "UPDATE question_attempt
                             SET score = ?
                             WHERE attempt_id = ?";

        $updateAttemptStmt = $conn->prepare($updateAttemptSql);
        $updateAttemptStmt->bind_param("ii", $newScore, $attempt_id);
        $updateAttemptStmt->execute();

        $conn->commit();

        header("Location: teacher-student-attempts.php?student_id=" . $student_id . "&material_id=" . $material_id . "&class_id=" . $class_id . "&saved=1");
        exit();

    } catch (Exception $e) {
        $conn->rollback();

        $message = "保存失败，请再试一次。";
        $messageType = "error";
    }
}

if (isset($_GET["saved"]) && $_GET["saved"] == "1") {
    $message = "分数已成功保存。";
    $messageType = "success";
}

/* =========================
   Get Answers
========================= */

$answers = [];

$answerSql = "SELECT 
                    ua.user_answer_id,
                    ua.attempt_id,
                    ua.question_id,
                    ua.selected_answer,
                    ua.subjective_answer,
                    ua.is_correct,
                    ua.marks_awarded,

                    q.question,
                    q.question_type,
                    q.choice1,
                    q.choice2,
                    q.choice3,
                    q.choice4,
                    q.correct_answer,
                    q.suggested_answer,
                    q.marks,
                    q.sort_order

              FROM user_answer ua
              INNER JOIN question q ON ua.question_id = q.question_id
              WHERE ua.attempt_id = ?
              ORDER BY q.sort_order ASC, q.question_id ASC";

$answerStmt = $conn->prepare($answerSql);
$answerStmt->bind_param("i", $attempt_id);
$answerStmt->execute();
$answerResult = $answerStmt->get_result();

while ($row = $answerResult->fetch_assoc()) {
    $answers[] = $row;
}

/* =========================
   Recalculate Display Summary
========================= */

$mcqScore = 0;
$mcqTotal = 0;
$subjectiveScore = 0;
$subjectiveTotal = 0;
$pendingSubjective = 0;
$totalScore = 0;
$totalMarks = 0;

foreach ($answers as $answer) {
    $questionMarks = intval($answer["marks"]);
    $awarded = $answer["marks_awarded"] === null ? null : intval($answer["marks_awarded"]);

    $totalMarks += $questionMarks;

    if ($answer["question_type"] == "mcq") {
        $mcqTotal += $questionMarks;
        $mcqScore += $awarded !== null ? $awarded : 0;
    } else {
        $subjectiveTotal += $questionMarks;

        if ($awarded === null) {
            $pendingSubjective++;
        } else {
            $subjectiveScore += $awarded;
        }
    }
}

$totalScore = $mcqScore + $subjectiveScore;

$backLink = "teacher-student-attempts.php?student_id=" . $student_id . "&material_id=" . $material_id . "&class_id=" . $class_id;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>查看学生答案 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="/huplick/assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="teacher-answer-main">

    <section class="teacher-answer-hero">
        <div>
            <p class="welcome-label">老师模式 · 查看学生答案</p>

            <h1><?php echo htmlspecialchars($attempt["student_name"]); ?></h1>

            <p>
                班级：
                <strong><?php echo htmlspecialchars($classDisplayName); ?></strong>
                · 练习：
                <strong><?php echo htmlspecialchars($materialTitle); ?></strong>
            </p>

            <p class="teacher-answer-date">
                提交时间：
                <?php 
                    echo !empty($attempt["submitted_at"]) 
                        ? htmlspecialchars(date("Y-m-d H:i:s", strtotime($attempt["submitted_at"]))) 
                        : "-"; 
                ?>
            </p>
        </div>

        <div class="teacher-answer-grade-card">
            <strong><?php echo $totalScore; ?> / <?php echo $totalMarks; ?></strong>
            <span>当前总分</span>
        </div>
    </section>

    <section class="teacher-answer-summary-grid">

        <div class="teacher-answer-summary-card">
            <span>选择题</span>
            <strong><?php echo $mcqScore; ?> / <?php echo $mcqTotal; ?></strong>
        </div>

        <div class="teacher-answer-summary-card">
            <span>主观题</span>
            <strong><?php echo $subjectiveScore; ?> / <?php echo $subjectiveTotal; ?></strong>
        </div>

        <div class="teacher-answer-summary-card">
            <span>待批改</span>
            <strong><?php echo $pendingSubjective; ?></strong>
        </div>

        <div class="teacher-answer-summary-card">
            <span>题目数量</span>
            <strong><?php echo count($answers); ?></strong>
        </div>

    </section>

    <section class="teacher-answer-panel">

        <div class="teacher-answer-heading">
            <div>
                <h2>学生答案</h2>
                <p>选择题只供查看，主观题可输入分数后保存。</p>
            </div>

            <a href="<?php echo $backLink; ?>" class="secondary-btn compact-secondary-btn">
                ← 返回作答记录
            </a>
        </div>

        <?php if (!empty($message)) { ?>
            <div class="<?php echo $messageType == 'success' ? 'success-box' : 'error-box'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if (empty($answers)) { ?>

            <div class="empty-profile-box">
                这个作答记录暂时没有答案。
            </div>

        <?php } else { ?>

            <form method="POST" class="teacher-mark-form">

                <?php foreach ($answers as $index => $answer) { ?>
                    <?php
                        $questionNo = $index + 1;
                        $questionType = $answer["question_type"];
                        $isMcq = $questionType == "mcq";
                        $correctAnswer = strtoupper(trim($answer["correct_answer"] ?? ""));
                        $selectedAnswer = strtoupper(trim($answer["selected_answer"] ?? ""));
                        $isCorrect = intval($answer["is_correct"]) == 1;

                        $options = [
                            "A" => $answer["choice1"],
                            "B" => $answer["choice2"],
                            "C" => $answer["choice3"],
                            "D" => $answer["choice4"]
                        ];
                    ?>

                    <div class="teacher-answer-card">

                        <div class="teacher-answer-question-top">
                            <div class="teacher-answer-question-number">
                                <?php echo $questionNo; ?>
                            </div>

                            <div class="teacher-answer-question-info">
                                <div class="question-meta">
                                    <span><?php echo $isMcq ? "选择题" : "主观题"; ?></span>
                                    <span><?php echo intval($answer["marks"]); ?> 分</span>
                                </div>

                                <h3><?php echo htmlspecialchars($answer["question"]); ?></h3>
                            </div>
                        </div>

                        <?php if ($isMcq) { ?>

                            <div class="teacher-mcq-option-list">
                                <?php foreach ($options as $optionKey => $optionText) { ?>
                                    <?php if ($optionText !== null && $optionText !== "") { ?>
                                        <?php
                                            $optionClass = "";

                                            if ($optionKey == $correctAnswer) {
                                                $optionClass = "teacher-correct-option";
                                            }

                                            if ($optionKey == $selectedAnswer && $selectedAnswer != $correctAnswer) {
                                                $optionClass = "teacher-wrong-option";
                                            }
                                        ?>

                                        <div class="teacher-mcq-option <?php echo $optionClass; ?>">
                                            <strong><?php echo $optionKey; ?>.</strong>
                                            <span><?php echo htmlspecialchars($optionText); ?></span>

                                            <?php if ($optionKey == $selectedAnswer) { ?>
                                                <em>学生选择</em>
                                            <?php } ?>

                                            <?php if ($optionKey == $correctAnswer) { ?>
                                                <em>正确答案</em>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <div class="teacher-answer-feedback <?php echo $isCorrect ? 'correct' : 'wrong'; ?>">
                                <?php if ($isCorrect) { ?>
                                    学生回答正确 ✅
                                <?php } else { ?>
                                    学生回答错误 ❌
                                    <br>
                                    学生答案：<?php echo htmlspecialchars($selectedAnswer); ?>
                                    · 正确答案：<?php echo htmlspecialchars($correctAnswer); ?>
                                <?php } ?>
                            </div>

                        <?php } else { ?>

                            <div class="teacher-subjective-answer-box">
                                <label>学生答案</label>
                                <div class="teacher-student-written-answer">
                                    <?php 
                                        echo !empty($answer["subjective_answer"])
                                            ? nl2br(htmlspecialchars($answer["subjective_answer"]))
                                            : "学生没有填写答案。";
                                    ?>
                                </div>
                            </div>

                            <div class="teacher-subjective-answer-box">
                                <label>参考答案</label>
                                <div class="teacher-suggested-answer">
                                    <?php 
                                        echo !empty($answer["suggested_answer"])
                                            ? nl2br(htmlspecialchars($answer["suggested_answer"]))
                                            : "暂无参考答案。";
                                    ?>
                                </div>
                            </div>

                            <div class="teacher-mark-box">
                                <label>
                                    老师评分
                                    <span>满分 <?php echo intval($answer["marks"]); ?> 分</span>
                                </label>

                                <input 
                                    type="number"
                                    name="subjective_marks[<?php echo intval($answer["user_answer_id"]); ?>]"
                                    min="0"
                                    max="<?php echo intval($answer["marks"]); ?>"
                                    value="<?php echo $answer["marks_awarded"] !== null ? intval($answer["marks_awarded"]) : ""; ?>"
                                    placeholder="输入分数"
                                >
                            </div>

                        <?php } ?>

                    </div>

                <?php } ?>

                <div class="teacher-mark-submit-bar">
                    <a href="<?php echo $backLink; ?>" class="secondary-btn">
                        取消
                    </a>

                    <button type="submit" name="save_marks" class="save-btn">
                        保存主观题分数
                    </button>
                </div>

            </form>

        <?php } ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>

</body>
</html>