<?php
include "../includes/admin-auth.php";
include "../includes/db.php";

/* =========================
   Get Role + Class
========================= */

$role = isset($_GET["role"]) ? $_GET["role"] : "";
$class_id = isset($_GET["class_id"]) ? intval($_GET["class_id"]) : 0;

$allowedRoles = ["student", "teacher"];

if (!in_array($role, $allowedRoles) || $class_id <= 0) {
    header("Location: dashboard.php");
    exit();
}

$roleText = $role == "teacher" ? "老师" : "学生";

/* =========================
   Get Class Info
========================= */

$classSql = "SELECT 
                c.class_id,
                c.class_name,
                c.standard,
                c.school_id,
                s.school_name
             FROM class c
             INNER JOIN school s ON c.school_id = s.school_id
             WHERE c.class_id = ?";

$classStmt = $conn->prepare($classSql);
$classStmt->bind_param("i", $class_id);
$classStmt->execute();
$classResult = $classStmt->get_result();
$classInfo = $classResult->fetch_assoc();

if (!$classInfo) {
    header("Location: dashboard.php");
    exit();
}

$school_id = $classInfo["school_id"];

$errors = [];
$successMessage = "";
$previewRows = [];

/* =========================
   Helper Function
========================= */

function clean_csv_value($value) {
    return trim(str_replace("\xEF\xBB\xBF", "", $value));
}

/* =========================
   Upload CSV
========================= */

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["user_file"])) {
    $file = $_FILES["user_file"];

    if ($file["error"] !== UPLOAD_ERR_OK) {
        $errors[] = "文件上传失败，请再试一次。";
    } else {
        $fileName = $file["name"];
        $fileTmp = $file["tmp_name"];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExt !== "csv") {
            $errors[] = "请上传 CSV 文件。请先在 Excel 里另存为 CSV UTF-8 格式。";
        } else {
            $handle = fopen($fileTmp, "r");

            if (!$handle) {
                $errors[] = "无法读取文件，请检查文件是否损坏。";
            } else {
                $header = fgetcsv($handle);

                if (!$header) {
                    $errors[] = "文件为空，请检查内容。";
                } else {
                    $header = array_map("clean_csv_value", $header);

                    $requiredHeaders = ["name", "username", "password", "status"];
                    $missingHeaders = [];

                    foreach ($requiredHeaders as $requiredHeader) {
                        if (!in_array($requiredHeader, $header)) {
                            $missingHeaders[] = $requiredHeader;
                        }
                    }

                    if (!empty($missingHeaders)) {
                        $errors[] = "文件缺少以下栏位：" . implode(", ", $missingHeaders);
                    } else {
                        $nameIndex = array_search("name", $header);
                        $usernameIndex = array_search("username", $header);
                        $passwordIndex = array_search("password", $header);
                        $statusIndex = array_search("status", $header);

                        $rowNumber = 1;
                        $fileUsernames = [];
                        $validRows = [];

                        while (($row = fgetcsv($handle)) !== false) {
                            $rowNumber++;

                            $name = isset($row[$nameIndex]) ? clean_csv_value($row[$nameIndex]) : "";
                            $username = isset($row[$usernameIndex]) ? clean_csv_value($row[$usernameIndex]) : "";
                            $password = isset($row[$passwordIndex]) ? clean_csv_value($row[$passwordIndex]) : "";
                            $status = isset($row[$statusIndex]) ? clean_csv_value($row[$statusIndex]) : "";

                            if ($name == "" && $username == "" && $password == "" && $status == "") {
                                continue;
                            }

                            if ($password == "") {
                                $password = "1234pass";
                            }

                            if ($status == "") {
                                $status = "active";
                            }

                            $rowErrors = [];

                            if ($name == "") {
                                $rowErrors[] = "姓名不能为空";
                            }

                            if ($username == "") {
                                $rowErrors[] = "用户名不能为空";
                            }

                            if (strlen($password) < 6) {
                                $rowErrors[] = "密码至少需要 6 个字符";
                            }

                            if ($status !== "active" && $status !== "inactive") {
                                $rowErrors[] = "状态必须是 active 或 inactive";
                            }

                            if ($username != "") {
                                if (in_array($username, $fileUsernames)) {
                                    $rowErrors[] = "文件内用户名重复";
                                } else {
                                    $fileUsernames[] = $username;
                                }

                                $checkSql = "SELECT user_id FROM user WHERE username = ?";
                                $checkStmt = $conn->prepare($checkSql);
                                $checkStmt->bind_param("s", $username);
                                $checkStmt->execute();
                                $checkResult = $checkStmt->get_result();

                                if ($checkResult->num_rows > 0) {
                                    $rowErrors[] = "用户名已存在";
                                }
                            }

                            if (!empty($rowErrors)) {
                                $errors[] = "第 {$rowNumber} 行错误：" . implode("；", $rowErrors);
                            } else {
                                $validRows[] = [
                                    "row_number" => $rowNumber,
                                    "name" => $name,
                                    "username" => $username,
                                    "password" => $password,
                                    "status" => $status
                                ];
                            }
                        }

                        if (empty($validRows) && empty($errors)) {
                            $errors[] = "文件没有可导入的资料。";
                        }

                        if (empty($errors)) {
                            $conn->begin_transaction();

                            try {
                                foreach ($validRows as $validRow) {
                                    $hashedPassword = password_hash($validRow["password"], PASSWORD_DEFAULT);

                                    $insertSql = "INSERT INTO user 
                                                    (name, username, password, role, status, school_id, class_id, created_at)
                                                  VALUES 
                                                    (?, ?, ?, ?, ?, ?, ?, NOW())";

                                    $insertStmt = $conn->prepare($insertSql);
                                    $insertStmt->bind_param(
                                        "sssssii",
                                        $validRow["name"],
                                        $validRow["username"],
                                        $hashedPassword,
                                        $role,
                                        $validRow["status"],
                                        $school_id,
                                        $class_id
                                    );

                                    if (!$insertStmt->execute()) {
                                        throw new Exception("第 " . $validRow["row_number"] . " 行导入失败。");
                                    }

                                    $new_user_id = $insertStmt->insert_id;

                                    if ($role == "teacher") {
                                        $teacherClassSql = "INSERT IGNORE INTO teacher_class (teacher_id, class_id)
                                                            VALUES (?, ?)";

                                        $teacherClassStmt = $conn->prepare($teacherClassSql);
                                        $teacherClassStmt->bind_param("ii", $new_user_id, $class_id);

                                        if (!$teacherClassStmt->execute()) {
                                            throw new Exception("第 " . $validRow["row_number"] . " 行老师班级绑定失败。");
                                        }
                                    }
                                }

                                $conn->commit();

                                $successMessage = "成功导入 " . count($validRows) . " 位" . $roleText . "。";
                            } catch (Exception $e) {
                                $conn->rollback();
                                $errors[] = $e->getMessage();
                            }
                        }

                        $previewRows = $validRows;
                    }
                }

                fclose($handle);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>导入<?php echo $roleText; ?> | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "../includes/header.php"; ?>

<main class="admin-form-main">

    <section class="admin-hero compact-hero">
        <div>
            <p class="welcome-label">批量导入</p>
            <h1>导入<?php echo $roleText; ?></h1>
            <p>
                <?php echo htmlspecialchars($classInfo["school_name"]); ?> · 
                <?php echo htmlspecialchars($classInfo["standard"]); ?> · 
                <?php echo htmlspecialchars($classInfo["class_name"]); ?>
            </p>
        </div>

        <div class="admin-hero-badge">
            <div class="hero-icon">📄</div>
            <div>
                <strong>CSV 批量导入</strong>
                <span>请根据指定格式上传文件。</span>
            </div>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <h2>上传文件</h2>
                <p>请上传从 Excel 另存为 CSV UTF-8 的文件。</p>
            </div>

            <a 
                href="manage-school-classes.php?school_id=<?php echo $school_id; ?>&class_id=<?php echo $class_id; ?>" 
                class="admin-small-btn"
            >
                ← 返回班级
            </a>
        </div>

        <?php if (!empty($successMessage)) { ?>
            <div class="success-box">
                <?php echo $successMessage; ?>
            </div>
        <?php } ?>

        <?php if (!empty($errors)) { ?>
            <div class="error-box">
                <strong>导入失败，请检查以下问题：</strong>

                <ul>
                    <?php foreach ($errors as $error) { ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <div class="upload-format-box">
            <h3>Excel / CSV 格式</h3>
            <p>第一行必须是以下栏位名称：</p>

            <div class="format-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>name</th>
                            <th>username</th>
                            <th>password</th>
                            <th>status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Ali Tan</td>
                            <td>ali001</td>
                            <td>1234pass</td>
                            <td>active</td>
                        </tr>
                        <tr>
                            <td>Mei Ling</td>
                            <td>mei001</td>
                            <td>1234pass</td>
                            <td>inactive</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="format-note">
                status 只能填写 <strong>active</strong> 或 <strong>inactive</strong>。如果 password 为空，系统会自动使用 <strong>1234pass</strong>。
            </p>
        </div>

        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <div class="form-group">
                <label for="user_file">选择 CSV 文件</label>
                <input 
                    type="file" 
                    id="user_file" 
                    name="user_file" 
                    accept=".csv"
                    required
                >
            </div>

            <div class="readonly-class-box">
                <div>
                    <span>学校</span>
                    <strong><?php echo htmlspecialchars($classInfo["school_name"]); ?></strong>
                </div>

                <div>
                    <span>班级</span>
                    <strong>
                        <?php echo htmlspecialchars($classInfo["standard"]); ?> · 
                        <?php echo htmlspecialchars($classInfo["class_name"]); ?>
                    </strong>
                </div>

                <div>
                    <span>导入身份</span>
                    <strong><?php echo $roleText; ?></strong>
                </div>
            </div>

            <div class="form-action-row">
                <a 
                    href="manage-school-classes.php?school_id=<?php echo $school_id; ?>&class_id=<?php echo $class_id; ?>" 
                    class="secondary-btn"
                >
                    取消
                </a>

                <button type="submit" class="save-btn">
                    开始导入<?php echo $roleText; ?>
                </button>
            </div>
        </form>
    </section>

</main>

<?php include "../includes/footer.php"; ?>

</body>
</html>