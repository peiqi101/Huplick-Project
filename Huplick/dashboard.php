<?php
include "includes/auth.php";
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>学习首页 | eZhishi Malaysia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="dashboard-body">

<?php include "includes/header.php"; ?>

<main class="dashboard-main">

    <section class="dashboard-hero">
        <div>
            <p class="welcome-label">欢迎回来</p>
            <h1>
                <?php echo $_SESSION["name"]; ?>，今天想学习什么呢？
            </h1>
            <p>
                请选择你想进入的学习项目，观看课程、完成练习，并继续累积你的学习成果。
            </p>
        </div>

        <div class="hero-badge">
            <div class="hero-icon">⭐</div>
            <div>
                <strong>学习小提醒</strong>
                <span>每天进步一点点，就是最棒的开始！</span>
            </div>
        </div>
    </section>

    <section class="recent-section">
        <div class="recent-heading">
            <div>
                <h2>最新上传</h2>
                <p>这里会自动显示最近新增的视频课程和练习题。</p>
            </div>
            <span class="live-badge">● 实时更新</span>
        </div>

        <div id="latestMaterials" class="recent-grid">
            <div class="loading-card">正在载入最新内容...</div>
        </div>
    </section>

    <section class="program-section">
        <div class="section-heading">
            <h2>请选择你想进入的项目：</h2>
            <p>所有学习内容会根据你的班级订阅开放。</p>
        </div>

        <div class="program-grid">

            <a class="program-card" href="materials.php?type=lesson">
                <div class="program-illustration">📘</div>
                <div class="program-en">eLesson</div>
                <h3>课文同步</h3>
                <p>跟着课程内容，一步一步学习重点。</p>
            </a>

            <a class="program-card" href="videos.php">
                <div class="program-illustration">🎬</div>
                <div class="program-en">eVideo</div>
                <h3>视频课程</h3>
                <p>观看老师准备的学习视频。</p>
            </a>

            <a class="program-card" href="questions.php">
                <div class="program-illustration">📝</div>
                <div class="program-en">eExercise</div>
                <h3>题库练习</h3>
                <p>完成选择题与主观题练习。</p>
            </a>

            <a class="program-card" href="result.php">
                <div class="program-illustration">🏆</div>
                <div class="program-en">eResult</div>
                <h3>成绩记录</h3>
                <p>查看你的练习分数与学习表现。</p>
            </a>

            <a class="program-card" href="materials.php?subject=reading">
                <div class="program-illustration">📖</div>
                <div class="program-en">eReading</div>
                <h3>分级阅读</h3>
                <p>阅读适合程度的文章与故事。</p>
            </a>

            <a class="program-card" href="materials.php?type=classic">
                <div class="program-illustration">🌟</div>
                <div class="program-en">eClassic</div>
                <h3>经典阅读</h3>
                <p>探索有趣又有意义的阅读内容。</p>
            </a>

        </div>
    </section>

</main>

<?php include "includes/footer.php"; ?>

<script>
function loadLatestMaterials() {
    fetch("api/latest-materials.php")
        .then(response => response.text())
        .then(text => {
            console.log("API response:", text);

            let data;
            try {
                data = JSON.parse(text);
            } catch (error) {
                document.getElementById("latestMaterials").innerHTML = `
                    <div class="empty-card">
                        无法读取最新内容，请检查 api/latest-materials.php。
                    </div>
                `;
                return;
            }

            const container = document.getElementById("latestMaterials");
            container.innerHTML = "";

            if (data.length === 0) {
                container.innerHTML = `
                    <div class="empty-card">
                        目前还没有新的学习内容。
                    </div>
                `;
                return;
            }

            data.forEach(item => {
                let icon = item.material_type === "video" ? "🎬" : "📝";
                let typeText = item.material_type === "video" ? "视频课程" : "练习题";

                let link = item.material_type === "video"
                    ? `videos.php?material_id=${item.material_id}`
                    : `questions.php?material_id=${item.material_id}`;

                const card = document.createElement("a");
                card.className = "recent-card";
                card.href = link;

                card.innerHTML = `
                    <div class="recent-icon">${icon}</div>
                    <div class="recent-info">
                        <span class="recent-type">${typeText}</span>
                        <h3>${item.material_name}</h3>
                        <p>${item.subject ?? "综合"} · ${item.standard ?? "全年级"}</p>
                        <small>上传时间：${item.created_at}</small>
                    </div>
                `;

                container.appendChild(card);
            });
        })
        .catch(error => {
            console.error("Error loading latest materials:", error);

            document.getElementById("latestMaterials").innerHTML = `
                <div class="empty-card">
                    系统暂时无法载入最新内容。
                </div>
            `;
        });
}

loadLatestMaterials();
setInterval(loadLatestMaterials, 10000);
</script>

</body>
</html>