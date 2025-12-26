<?php
require_once 'config.php';

// Ստանալ թեմայի ID-ն URL-ից
$topic_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($topic_id <= 0) {
    header("Location: topics.php");
    exit();
}

// Ստանալ թեմայի տվյալները
$topic_query = "SELECT * FROM topics WHERE id = ?";
$stmt = $conn->prepare($topic_query);
$stmt->bind_param("i", $topic_id);
$stmt->execute();
$topic_result = $stmt->get_result();

if ($topic_result->num_rows == 0) {
    header("Location: topics.php");
    exit();
}

$topic = $topic_result->fetch_assoc();

// Ստանալ թեմայի նորությունները
$news_query = "
    SELECT n.*, u.username as author_name 
    FROM news n 
    LEFT JOIN users u ON n.author_id = u.id 
    WHERE n.topic_id = ? 
    ORDER BY n.created_at DESC
";
$stmt = $conn->prepare($news_query);
$stmt->bind_param("i", $topic_id);
$stmt->execute();
$news_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($topic['title']); ?> - Ֆուտբոլի Նորություններ</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">
                <h1><i class="fas fa-futbol"></i> Ֆուտբոլի Նորություններ</h1>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Գլխավոր</a></li>
                    <li><a href="topics.php"><i class="fas fa-list"></i> Թեմաներ</a></li>
                    <?php if (isLoggedIn()): ?>
                        <li><a href="add_news.php"><i class="fas fa-plus"></i> Ավելացնել նորություն</a></li>
                        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Դուրս գալ</a></li>
                        <li class="user-info"><i class="fas fa-user"></i> <?php echo $_SESSION['username']; ?></li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Մուտք</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Գրանցում</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <h2><?php echo htmlspecialchars($topic['title']); ?></h2>
            <p><?php echo htmlspecialchars($topic['description']); ?></p>
        </section>

        <div class="content-wrapper">
            <section class="news-section">
                <h2><i class="fas fa-newspaper"></i> Նորություններ այս թեմայով</h2>
                
                <?php if ($news_result->num_rows > 0): ?>
                    <div class="news-list">
                        <?php while($news = $news_result->fetch_assoc()): ?>
                            <article class="news-item">
                                <div class="news-header">
                                    <h3><a href="news.php?id=<?php echo $news['id']; ?>"><?php echo htmlspecialchars($news['title']); ?></a></h3>
                                    <div class="news-meta">
                                        <span><i class="far fa-calendar"></i> <?php echo date('d.m.Y', strtotime($news['created_at'])); ?></span>
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($news['author_name']); ?></span>
                                    </div>
                                </div>
                                <div class="news-content">
                                    <?php 
                                    $content = $news['content'];
                                    if (strlen($content) > 200) {
                                        echo htmlspecialchars(substr($content, 0, 200)) . '...';
                                    } else {
                                        echo htmlspecialchars($content);
                                    }
                                    ?>
                                </div>
                                <a href="news.php?id=<?php echo $news['id']; ?>" class="read-more">Կարդալ ավելին</a>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="no-data">Այս թեմայով դեռ նորություններ չկան։ Եղեք առաջինը, ով կավելացնի նորությունը։</p>
                <?php endif; ?>
            </section>

            <aside class="sidebar">
                <div class="topics-widget">
                    <h3><i class="fas fa-info-circle"></i> Թեմայի մասին</h3>
                    <p>Այս թեմայում կարող եք կարդալ ֆուտբոլի վերաբերյալ նորություններ։</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="add_news.php" class="btn btn-register" style="display: block; text-align: center; margin-top: 15px;">Ավելացնել նորություն</a>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </main>
</body>
</html>