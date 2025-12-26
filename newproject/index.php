<?php
require_once 'config.php';

// Ստանալ բոլոր նորությունները
$news_query = "
    SELECT n.*, u.username as author_name, t.title as topic_title 
    FROM news n 
    LEFT JOIN users u ON n.author_id = u.id 
    LEFT JOIN topics t ON n.topic_id = t.id 
    ORDER BY n.created_at DESC 
    LIMIT 10
";
$news_result = $conn->query($news_query);

// Ստանալ բոլոր թեմաները
$topics_query = "SELECT * FROM topics ORDER BY title";
$topics_result = $conn->query($topics_query);
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ֆուտբոլի Նորություններ</title>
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
                    <li><a href="index.php" class="active"><i class="fas fa-home"></i> Գլխավոր</a></li>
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
            <h2>Բոլոր նորությունները ֆուտբոլի աշխարհից</h2>
            <p>Կարդացեք ամենածանրակշիռ նորությունները ֆուտբոլի աշխարհից</p>
        </section>

        <div class="content-wrapper">
            <section class="news-section">
                <h2><i class="fas fa-newspaper"></i> Վերջին նորությունները</h2>
                
                <?php if ($news_result->num_rows > 0): ?>
                    <div class="news-list">
                        <?php while($news = $news_result->fetch_assoc()): ?>
                            <article class="news-item">
                                <div class="news-header">
                                    <h3><a href="news.php?id=<?php echo $news['id']; ?>"><?php echo htmlspecialchars($news['title']); ?></a></h3>
                                    <div class="news-meta">
                                        <span><i class="far fa-calendar"></i> <?php echo date('d.m.Y', strtotime($news['created_at'])); ?></span>
                                        <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($news['author_name']); ?></span>
                                        <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($news['topic_title']); ?></span>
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
                    <p class="no-data">Դեռ նորություններ չկան։ Եղեք առաջինը, ով կավելացնի նորությունը։</p>
                <?php endif; ?>
            </section>

            <aside class="sidebar">
                <div class="topics-widget">
                    <h3><i class="fas fa-list"></i> Թեմաներ</h3>
                    <ul>
                        <?php if ($topics_result->num_rows > 0): ?>
                            <?php while($topic = $topics_result->fetch_assoc()): ?>
                                <li><a href="topic.php?id=<?php echo $topic['id']; ?>"><?php echo htmlspecialchars($topic['title']); ?></a></li>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <li>Թեմաներ չկան</li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <?php if (!isLoggedIn()): ?>
                <div class="auth-widget">
                    <h3><i class="fas fa-user"></i> Մուտք կամ գրանցում</h3>
                    <p>Մուտք գործեք կամ գրանցվեք նորություններ ավելացնելու համար</p>
                    <div class="auth-buttons">
                        <a href="login.php" class="btn btn-login">Մուտք</a>
                        <a href="register.php" class="btn btn-register">Գրանցում</a>
                    </div>
                </div>
                <?php endif; ?>
            </aside>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2023 Ֆուտբոլի Նորություններ. Բոլոր իրավունքները պաշտպանված են:</p>
        </div>
    </footer>
</body>
</html>