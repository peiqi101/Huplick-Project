<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = isset($_SESSION["role"]) ? $_SESSION["role"] : "";

$homeLink = "/huplick/dashboard.php";
$logoutLink = "/huplick/logout.php";
$profileLink = "/huplick/profile.php";

if ($role === "admin") {
    $homeLink = "/huplick/admin/dashboard.php";
}

/* =========================
   Feature Search Items
========================= */

$features = [];

if ($role === "admin") {
    $features = [
        [
            "title" => "用户管理",
            "subtitle" => "管理学校、班级、老师与学生",
            "keywords" => "用户 user student teacher 学生 老师 学校 班级 class school",
            "url" => "/huplick/admin/manage-school-classes.php",
            "icon" => "👥"
        ],
        [
            "title" => "eExercise 题库管理",
            "subtitle" => "管理科目、练习与题目",
            "keywords" => "exercise question questions 题库 练习 科目 subject",
            "url" => "/huplick/questions.php",
            "icon" => "📝"
        ],
        [
            "title" => "添加科目",
            "subtitle" => "新增 eExercise 科目",
            "keywords" => "add subject 添加科目 新增科目 科目",
            "url" => "/huplick/admin/create-subject.php",
            "icon" => "➕"
        ],
        [
            "title" => "eVideo 视频管理",
            "subtitle" => "上传和管理视频课程",
            "keywords" => "video 视频 课程 upload 上传",
            "url" => "/huplick/admin/manage-videos.php",
            "icon" => "🎬"
        ],
        [
            "title" => "eOral 口试管理",
            "subtitle" => "管理口试练习与互动题",
            "keywords" => "oral 口试 speaking 朗读",
            "url" => "/huplick/admin/manage-oral.php",
            "icon" => "🎤"
        ],
        [
            "title" => "个人资料",
            "subtitle" => "查看或更新账号资料",
            "keywords" => "profile account password 个人资料 账号 密码",
            "url" => "/huplick/profile.php",
            "icon" => "👤"
        ]
    ];
} elseif ($role === "teacher") {
    $features = [
        [
            "title" => "首页",
            "subtitle" => "回到老师首页",
            "keywords" => "home 首页 dashboard",
            "url" => "/huplick/dashboard.php",
            "icon" => "🏠"
        ],
        [
            "title" => "学习资料",
            "subtitle" => "查看学习资料",
            "keywords" => "materials 学习资料 资料 lesson",
            "url" => "/huplick/materials.php",
            "icon" => "📚"
        ],
        [
            "title" => "视频课程",
            "subtitle" => "查看视频课程",
            "keywords" => "video 视频 课程",
            "url" => "/huplick/videos.php",
            "icon" => "🎬"
        ],
        [
            "title" => "题库练习",
            "subtitle" => "查看练习题",
            "keywords" => "exercise questions 题库 练习",
            "url" => "/huplick/questions.php",
            "icon" => "📝"
        ],
        [
            "title" => "个人资料",
            "subtitle" => "查看账号与班级资料",
            "keywords" => "profile account password 个人资料 账号 密码",
            "url" => "/huplick/profile.php",
            "icon" => "👤"
        ]
    ];
} else {
    $features = [
        [
            "title" => "首页",
            "subtitle" => "回到学习首页",
            "keywords" => "home 首页 dashboard",
            "url" => "/huplick/dashboard.php",
            "icon" => "🏠"
        ],
        [
            "title" => "学习资料",
            "subtitle" => "查看学习资料",
            "keywords" => "materials 学习资料 资料 lesson",
            "url" => "/huplick/materials.php",
            "icon" => "📚"
        ],
        [
            "title" => "视频课程",
            "subtitle" => "观看视频课程",
            "keywords" => "video 视频 课程",
            "url" => "/huplick/videos.php",
            "icon" => "🎬"
        ],
        [
            "title" => "题库练习",
            "subtitle" => "进入练习题",
            "keywords" => "exercise questions 题库 练习",
            "url" => "/huplick/questions.php",
            "icon" => "📝"
        ],
        [
            "title" => "个人资料",
            "subtitle" => "查看账号与班级资料",
            "keywords" => "profile account password 个人资料 账号 密码",
            "url" => "/huplick/profile.php",
            "icon" => "👤"
        ]
    ];
}
?>

<header class="site-header">
    <div class="header-inner">

        <a class="brand-area" href="<?php echo $homeLink; ?>">
            <div class="brand-logo">知</div>

            <div>
                <div class="brand-name">eZhishi Malaysia</div>
                <div class="brand-subtitle">Smart Teaching & Learning</div>
            </div>
        </a>

        <div class="feature-search-wrap">
            <div class="feature-search-box">
                <span class="feature-search-icon">🔍</span>

                <input 
                    type="text" 
                    id="featureSearchInput" 
                    placeholder="搜索功能..."
                    autocomplete="off"
                >
            </div>

            <div class="feature-search-dropdown" id="featureSearchDropdown">
                <?php foreach ($features as $feature) { ?>
                    <a 
                        href="<?php echo $feature["url"]; ?>" 
                        class="feature-search-item"
                        data-keywords="<?php echo htmlspecialchars($feature["title"] . " " . $feature["subtitle"] . " " . $feature["keywords"]); ?>"
                    >
                        <span class="feature-search-item-icon">
                            <?php echo $feature["icon"]; ?>
                        </span>

                        <span>
                            <strong><?php echo htmlspecialchars($feature["title"]); ?></strong>
                            <small><?php echo htmlspecialchars($feature["subtitle"]); ?></small>
                        </span>
                    </a>
                <?php } ?>

                <div class="feature-search-empty" id="featureSearchEmpty">
                    找不到相关功能。
                </div>
            </div>
        </div>

        <div class="header-actions">
            <a class="user-pill" href="<?php echo $profileLink; ?>">
                <?php if (!empty($_SESSION["profile_image"])) { ?>
                    <img 
                        class="header-profile-img" 
                        src="/huplick/<?php echo htmlspecialchars($_SESSION["profile_image"]); ?>?v=<?php echo time(); ?>" 
                        alt="个人头像"
                    >
                <?php } else { ?>
                    <span class="header-profile-initial">
                        <?php echo isset($_SESSION["name"]) ? mb_substr($_SESSION["name"], 0, 1, "UTF-8") : "同"; ?>
                    </span>
                <?php } ?>

                <span>
                    <?php echo isset($_SESSION["name"]) ? htmlspecialchars($_SESSION["name"]) : "同学"; ?>
                </span>
            </a>

            <a class="home-icon" href="<?php echo $homeLink; ?>">🏠</a>

            <a class="menu-icon" href="<?php echo $logoutLink; ?>">退出</a>
        </div>

    </div>
</header>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("featureSearchInput");
    const dropdown = document.getElementById("featureSearchDropdown");
    const items = document.querySelectorAll(".feature-search-item");
    const emptyMessage = document.getElementById("featureSearchEmpty");

    if (!searchInput || !dropdown) {
        return;
    }

    function openDropdown() {
        dropdown.classList.add("show");
    }

    function closeDropdown() {
        dropdown.classList.remove("show");
    }

    function filterItems() {
        const keyword = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        items.forEach(function (item) {
            const searchableText = item.dataset.keywords.toLowerCase();

            if (keyword === "" || searchableText.includes(keyword)) {
                item.style.display = "flex";
                visibleCount++;
            } else {
                item.style.display = "none";
            }
        });

        emptyMessage.style.display = visibleCount === 0 ? "block" : "none";
    }

    searchInput.addEventListener("focus", function () {
        openDropdown();
        filterItems();
    });

    searchInput.addEventListener("input", function () {
        openDropdown();
        filterItems();
    });

    document.addEventListener("click", function (event) {
        if (!event.target.closest(".feature-search-wrap")) {
            closeDropdown();
        }
    });

    searchInput.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeDropdown();
            searchInput.blur();
        }

        if (event.key === "Enter") {
            const firstVisibleItem = Array.from(items).find(function (item) {
                return item.style.display !== "none";
            });

            if (firstVisibleItem) {
                window.location.href = firstVisibleItem.href;
            }
        }
    });
});
</script>