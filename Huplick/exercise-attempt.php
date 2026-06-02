<?php
include "includes/auth.php";
include "includes/db.php";

$user_id = $_SESSION["user_id"];
$role = $_SESSION["role"];

/*
    This page supports both:
    exercise-attempt.php?material_id=1
    exercise-attempt.php?set_id=1

    Your current database uses material_id.
*/

$material_id = 0;

if (isset($_GET["material_id"])) {
    $material_id = intval($_GET["material_id"]);
} elseif (isset($_GET["set_id"])) {
    $material_id = intval($_GET["set_id"]);
}

if ($material_id <= 0) {
    header("Location: questions.php");
    exit();
}

$errorMessage = "";
$successMessage = "";

$submittedView = isset($_GET["submitted"]) && $_GET["submitted"] == "1";
$submittedAttemptId = isset($_GET["attempt_id"]) ? intval($_GET["attempt_id"]) : 0;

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
    die("找不到这个练习资料。请确认 material_id 是否存在。");
}

/* =========================
   Get Back Subject Link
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

$backExerciseListLink = "questions.php";

if ($backSubjectId > 0) {
    $backExerciseListLink = "questions-subject.php?subject_id=" . $backSubjectId;
}

/* =========================
   Flexible Material Display
========================= */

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

$materialDescription = "请认真作答，完成后提交。";

if (!empty($material["description"])) {
    $materialDescription = $material["description"];
} elseif (!empty($material["material_description"])) {
    $materialDescription = $material["material_description"];
}

/* =========================
   Subscription Access Check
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

if (!$hasSubscriptionAccess) {
    header("Location: questions.php");
    exit();
}

/* =========================
   Get Questions
========================= */

$questions = [];

$questionSql = "SELECT 
                    question_id,
                    material_id,
                    question,
                    question_type,
                    choice1,
                    choice2,
                    choice3,
                    choice4,
                    correct_answer,
                    suggested_answer,
                    marks,
                    sort_order,
                    question_status
                FROM question
                WHERE material_id = ?
                AND question_status = 'active'
                ORDER BY sort_order ASC, question_id ASC";

$questionStmt = $conn->prepare($questionSql);
$questionStmt->bind_param("i", $material_id);
$questionStmt->execute();
$questionResult = $questionStmt->get_result();

while ($row = $questionResult->fetch_assoc()) {
    $questions[] = $row;
}

$noQuestion = empty($questions);

/* =========================
   Count Questions
========================= */

$mcqCount = 0;
$subjectiveCount = 0;
$totalMarks = 0;

foreach ($questions as $question) {
    $totalMarks += intval($question["marks"]);

    if ($question["question_type"] == "mcq") {
        $mcqCount++;
    } else {
        $subjectiveCount++;
    }
}

/* =========================
   Load Submitted Attempt View
========================= */

$submittedAttempt = null;

if ($submittedView && $submittedAttemptId > 0) {
    $submittedSql = "SELECT 
                        attempt_id,
                        user_id,
                        material_id,
                        attempt_status,
                        score,
                        total_marks,
                        started_at,
                        submitted_at
                     FROM question_attempt
                     WHERE attempt_id = ?
                     AND user_id = ?
                     AND material_id = ?
                     LIMIT 1";

    $submittedStmt = $conn->prepare($submittedSql);
    $submittedStmt->bind_param("iii", $submittedAttemptId, $user_id, $material_id);
    $submittedStmt->execute();
    $submittedResult = $submittedStmt->get_result();
    $submittedAttempt = $submittedResult->fetch_assoc();

    if ($submittedAttempt) {
        $successMessage = "你已成功提交作答！选择题已自动批改，主观题可参考答案自行订正。";
    }
}

/* =========================
   Create / Get Current Attempt
========================= */

$attempt_id = 0;

if (!$noQuestion && $role == "student" && !$submittedAttempt) {
    $attemptSql = "SELECT 
                        attempt_id
                   FROM question_attempt
                   WHERE user_id = ?
                   AND material_id = ?
                   AND attempt_status = 'in_progress'
                   ORDER BY attempt_id DESC
                   LIMIT 1";

    $attemptStmt = $conn->prepare($attemptSql);
    $attemptStmt->bind_param("ii", $user_id, $material_id);
    $attemptStmt->execute();
    $attemptResult = $attemptStmt->get_result();
    $attemptData = $attemptResult->fetch_assoc();

    if ($attemptData) {
        $attempt_id = $attemptData["attempt_id"];
    } else {
        $insertAttemptSql = "INSERT INTO question_attempt
                                (user_id, material_id, attempt_status, score, total_marks, started_at)
                             VALUES
                                (?, ?, 'in_progress', 0, ?, NOW())";

        $insertAttemptStmt = $conn->prepare($insertAttemptSql);
        $insertAttemptStmt->bind_param("iii", $user_id, $material_id, $totalMarks);
        $insertAttemptStmt->execute();

        $attempt_id = $insertAttemptStmt->insert_id;
    }
}

/* =========================
   Load Saved Answers
========================= */

$savedAnswers = [];
$answerAttemptId = $submittedAttempt ? $submittedAttempt["attempt_id"] : $attempt_id;

if ($answerAttemptId > 0) {
    $savedSql = "SELECT 
                    question_id,
                    selected_answer,
                    subjective_answer,
                    is_correct,
                    marks_awarded
                 FROM user_answer
                 WHERE attempt_id = ?";

    $savedStmt = $conn->prepare($savedSql);
    $savedStmt->bind_param("i", $answerAttemptId);
    $savedStmt->execute();
    $savedResult = $savedStmt->get_result();

    while ($row = $savedResult->fetch_assoc()) {
        $savedAnswers[$row["question_id"]] = [
            "selected_answer" => $row["selected_answer"],
            "subjective_answer" => $row["subjective_answer"],
            "is_correct" => $row["is_correct"],
            "marks_awarded" => $row["marks_awarded"]
        ];
    }
}

/* =========================
   Submit Answers
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["submit_attempt"])) {

    if ($role != "student") {
        $errorMessage = "只有学生账号可以提交作答。";
    } elseif ($attempt_id <= 0) {
        $errorMessage = "找不到作答记录，请刷新页面后再试。";
    } else {

        /* =========================
           Mandatory Answer Check
        ========================= */

        $emptyQuestions = [];

        foreach ($questions as $index => $question) {
            $question_id = intval($question["question_id"]);
            $answerKey = "answer_" . $question_id;
            $studentAnswer = isset($_POST[$answerKey]) ? trim($_POST[$answerKey]) : "";

            if ($studentAnswer === "") {
                $emptyQuestions[] = $index + 1;
            }
        }

        if (!empty($emptyQuestions)) {
            $errorMessage = "请完成所有题目后再提交。尚未作答的题目：第 " . implode("、", $emptyQuestions) . " 题。";
        } else {

            $conn->begin_transaction();

        try {
            $deleteSql = "DELETE FROM user_answer WHERE attempt_id = ?";
            $deleteStmt = $conn->prepare($deleteSql);
            $deleteStmt->bind_param("i", $attempt_id);
            $deleteStmt->execute();

            $finalScore = 0;

            foreach ($questions as $question) {
                $question_id = intval($question["question_id"]);
                $question_type = $question["question_type"];
                $question_marks = intval($question["marks"]);
                $correct_answer = strtoupper(trim($question["correct_answer"] ?? ""));

                $answerKey = "answer_" . $question_id;
                $studentAnswer = isset($_POST[$answerKey]) ? trim($_POST[$answerKey]) : "";

                if ($question_type == "mcq") {
                    $selectedAnswer = strtoupper($studentAnswer);
                    $isCorrect = 0;
                    $marksAwarded = 0;

                    if ($selectedAnswer != "" && $selectedAnswer == $correct_answer) {
                        $isCorrect = 1;
                        $marksAwarded = $question_marks;
                        $finalScore += $question_marks;
                    }

                    $answerSql = "INSERT INTO user_answer
                                    (attempt_id, question_id, selected_answer, subjective_answer, is_correct, marks_awarded, created_at, updated_at)
                                  VALUES
                                    (?, ?, ?, NULL, ?, ?, NOW(), NOW())";

                    $answerStmt = $conn->prepare($answerSql);
                    $answerStmt->bind_param(
                        "iisii",
                        $attempt_id,
                        $question_id,
                        $selectedAnswer,
                        $isCorrect,
                        $marksAwarded
                    );
                    $answerStmt->execute();

                } else {
                    $subjectiveAnswer = $studentAnswer;
                    $isCorrect = null;
                    $marksAwarded = null;

                    $answerSql = "INSERT INTO user_answer
                                    (attempt_id, question_id, selected_answer, subjective_answer, is_correct, marks_awarded, created_at, updated_at)
                                  VALUES
                                    (?, ?, NULL, ?, NULL, NULL, NOW(), NOW())";

                    $answerStmt = $conn->prepare($answerSql);
                    $answerStmt->bind_param(
                        "iis",
                        $attempt_id,
                        $question_id,
                        $subjectiveAnswer
                    );
                    $answerStmt->execute();
                }
            }

            $updateAttemptSql = "UPDATE question_attempt
                                 SET 
                                    attempt_status = 'submitted',
                                    score = ?,
                                    total_marks = ?,
                                    submitted_at = NOW()
                                 WHERE attempt_id = ?";

            $updateAttemptStmt = $conn->prepare($updateAttemptSql);
            $updateAttemptStmt->bind_param("iii", $finalScore, $totalMarks, $attempt_id);
            $updateAttemptStmt->execute();

            $conn->commit();

            header("Location: exercise-attempt.php?material_id=" . $material_id . "&submitted=1&attempt_id=" . $attempt_id);
            exit();

        } catch (Exception $e) {
                $conn->rollback();
                $errorMessage = "提交失败，请再试一次。";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($materialTitle); ?> | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="/huplick/assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="attempt-main">

    <section class="attempt-hero">
        <div>
            <p class="welcome-label">eExercise</p>
            <h1>📕 <?php echo htmlspecialchars($materialTitle); ?></h1>
            <p><?php echo htmlspecialchars($materialDescription); ?></p>
        </div>

        <div class="attempt-summary-card">
            <strong>练习概览</strong>

            <div class="attempt-summary-grid">
                <div>
                    <span><?php echo count($questions); ?></span>
                    <small>总题数</small>
                </div>

                <div>
                    <span><?php echo $mcqCount; ?></span>
                    <small>选择题</small>
                </div>

                <div>
                    <span><?php echo $subjectiveCount; ?></span>
                    <small>主观题</small>
                </div>
            </div>
        </div>
    </section>

    <section class="attempt-section">

        <div class="attempt-section-heading">
            <div>
                <h2>请完成以下题目</h2>
                <p>选择题会自动批改，主观题提交后会显示参考答案。</p>
            </div>

            <a href="<?php echo $backExerciseListLink; ?>" class="secondary-btn compact-secondary-btn">
    ← 返回练习列表
</a>
        </div>

        <?php if (!empty($successMessage)) { ?>
            <div class="success-box">
                <?php echo htmlspecialchars($successMessage); ?>

                <?php if ($submittedAttempt) { ?>
                    <br><br>
                    选择题得分：
                    <strong>
                        <?php echo intval($submittedAttempt["score"]); ?> /
                        <?php echo intval($submittedAttempt["total_marks"]); ?>
                    </strong>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if (!empty($errorMessage)) { ?>
            <div class="error-box">
                <?php echo htmlspecialchars($errorMessage); ?>
            </div>
        <?php } ?>

        <?php if ($noQuestion) { ?>

            <div class="empty-profile-box">
                这个练习暂时还没有题目。
            </div>

        <?php } else { ?>

            <form method="POST" class="attempt-form">

                <?php foreach ($questions as $index => $question) { ?>
                    <?php
                        $question_id = $question["question_id"];
                        $questionType = $question["question_type"];
                        $correctAnswer = strtoupper(trim($question["correct_answer"] ?? ""));

                        $savedSelectedAnswer = "";
                        $savedSubjectiveAnswer = "";

                        if (isset($savedAnswers[$question_id])) {
                            $savedSelectedAnswer = $savedAnswers[$question_id]["selected_answer"] ?? "";
                            $savedSubjectiveAnswer = $savedAnswers[$question_id]["subjective_answer"] ?? "";
                        }

                        $displaySavedAnswer = $questionType == "mcq" ? $savedSelectedAnswer : $savedSubjectiveAnswer;
                    ?>

                    <div class="question-card">

                        <div class="question-top">
                            <div class="question-number">
                                <?php echo $index + 1; ?>
                            </div>

                            <div class="question-info">
                                <div class="question-meta">
                                    <span>
                                        <?php echo $questionType == "mcq" ? "选择题" : "主观题"; ?>
                                    </span>

                                    <span>
                                        <?php echo intval($question["marks"]); ?> 分
                                    </span>
                                </div>

                                <h3><?php echo htmlspecialchars($question["question"]); ?></h3>
                            </div>
                        </div>

                        <?php if ($questionType == "mcq") { ?>

                            <div class="mcq-grid">
                                <?php
                                    $options = [
                                        "A" => $question["choice1"],
                                        "B" => $question["choice2"],
                                        "C" => $question["choice3"],
                                        "D" => $question["choice4"]
                                    ];
                                ?>

                                <?php foreach ($options as $optionKey => $optionText) { ?>
                                    <?php if ($optionText !== null && $optionText !== "") { ?>
                                        <?php
                                            $optionClass = "";

                                            if ($submittedAttempt) {
                                                if ($optionKey == $correctAnswer) {
                                                    $optionClass = "correct-option";
                                                } elseif ($savedSelectedAnswer == $optionKey && $savedSelectedAnswer != $correctAnswer) {
                                                    $optionClass = "wrong-option";
                                                }
                                            }
                                        ?>

                                        <label class="mcq-option">
                                            <input 
    type="radio"
    name="answer_<?php echo $question_id; ?>"
    value="<?php echo $optionKey; ?>"
    <?php echo $savedSelectedAnswer == $optionKey ? "checked" : ""; ?>
    <?php echo !$submittedAttempt ? "required" : ""; ?>
    <?php echo $submittedAttempt ? "disabled" : ""; ?>
>

                                            <span class="<?php echo $optionClass; ?>">
                                                <strong><?php echo $optionKey; ?>.</strong>
                                                <?php echo htmlspecialchars($optionText); ?>
                                            </span>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <?php if ($submittedAttempt) { ?>
                                <div class="answer-feedback-box">
                                    <strong>正确答案：</strong>
                                    <?php echo htmlspecialchars($correctAnswer); ?>.

                                    <?php if ($savedSelectedAnswer == $correctAnswer) { ?>
                                        <span class="feedback-correct">回答正确 ✅</span>
                                    <?php } else { ?>
                                        <span class="feedback-wrong">
                                            你的答案：
                                            <?php echo $savedSelectedAnswer != "" ? htmlspecialchars($savedSelectedAnswer) : "未作答"; ?>
                                            ❌
                                        </span>
                                    <?php } ?>
                                </div>
                            <?php } ?>

                        <?php } else { ?>

                            <div class="subjective-answer-box">
                                <textarea 
    name="answer_<?php echo $question_id; ?>"
    placeholder="请输入你的答案..."
    <?php echo !$submittedAttempt ? "required" : ""; ?>
    <?php echo $submittedAttempt ? "disabled" : ""; ?>
><?php echo htmlspecialchars($displaySavedAnswer); ?></textarea>
                            </div>

                            <?php if ($submittedAttempt) { ?>
                                <div class="answer-feedback-box suggested-answer-box">
                                    <strong>参考答案：</strong>

                                    <p>
                                        <?php 
                                            echo !empty($question["suggested_answer"])
                                                ? htmlspecialchars($question["suggested_answer"])
                                                : "暂无参考答案。";
                                        ?>
                                    </p>
                                </div>
                            <?php } ?>

                        <?php } ?>

                    </div>
                <?php } ?>

                <div class="attempt-submit-bar">
                    <a href="<?php echo $backExerciseListLink; ?>" class="secondary-btn">
    ← 返回练习列表
</a>

                    <?php if ($role == "student" && !$submittedAttempt) { ?>
                        <button type="submit" name="submit_attempt" class="save-btn">
                            提交作答
                        </button>
                    <?php } elseif ($role != "student") { ?>
                        <button type="button" class="save-btn" disabled>
                            预览模式
                        </button>
                    <?php } else { ?>
                        <button type="button" class="save-btn" disabled>
                            已提交
                        </button>
                    <?php } ?>
                </div>

            </form>

        <?php } ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>

</body>
</html>