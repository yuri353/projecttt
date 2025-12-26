<?php
require_once 'config.php';

// Ստանալ նորության ID-ն URL-ից
$news_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($news_id <= 0) {
    header("Location: index.php");
    exit();
}

// Ստանալ նորության տվյալները
$news_query = "
    SELECT n.*, u.username as author_name, t.title as topic_title 
    FROM news n 
    LEFT JOIN users u ON n.author_id = u.id 
    LEFT JOIN topics t ON n.topic_id = t.id 
    WHERE n.id = ?
";
$stmt = $conn->prepare($news_query);
$stmt->bind_param("i", $news_id);
$stmt->execute();
$news_result = $stmt->get_result();

if ($news_result->num_rows == 0) {
    header("Location: index.php");
    exit();
}

$news = $news_result->fetch_assoc();

// Ստանալ մեկնաբանությունները այս նորության համար
$comments_query = "
    SELECT c.*, u.username 
    FROM comments c 
    LEFT JOIN users u ON c.user_id = u.id 
    WHERE c.news_id = ? 
    ORDER BY c.created_at DESC
";
$stmt = $conn->prepare($comments_query);
$stmt->bind_param("i", $news_id);
$stmt->execute();
$comments_result = $stmt->get_result();

// Մեկնաբանություն ավելացնել
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment_content'])) {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
    
    $comment_content = trim($_POST['comment_content']);
    
    if (!empty($comment_content)) {
        $stmt = $conn->prepare("INSERT INTO comments (news_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $news_id, $_SESSION['user_id'], $comment_content);
        $stmt->execute();
        
        // Վերանվաճել էջը մեկնաբանությունը ցուցադրելու համար
        header("Location: news.php?id=" . $news_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($news['title']); ?> - Ֆուտբոլի Նորություններ</title>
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
        <div class="news-full">
            <div class="news-meta">
                <span><i class="far fa-calendar"></i> <?php echo date('d.m.Y H:i', strtotime($news['created_at'])); ?></span>
                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($news['author_name']); ?></span>
                <span><i class="fas fa-tag"></i> <?php echo htmlspecialchars($news['topic_title']); ?></span>
            </div>
            
            <h1><?php echo htmlspecialchars($news['title']); ?></h1>
            
            <div class="news-full-content">
                <?php echo nl2br(htmlspecialchars($news['content'])); ?>
            </div>
        </div>
        
        <div class="comments-section">
            <h3><i class="fas fa-comments"></i> Մեկնաբանություններ</h3>
            
            <?php if (isLoggedIn()): ?>
                <form method="POST" action="" class="comment-form">
                    <div class="form-group">
                        <label for="comment_content">Ձեր մեկնաբանությունը</label>
                        <textarea id="comment_content" name="comment_content" rows="4" required></textarea>
                    </div>
                    <button type="submit" class="btn-submit">Տեղադրել մեկնաբանություն</button>
                </form>
            <?php else: ?>
                <p>Մեկնաբանություն թողնելու համար անհրաժեշտ է <a href="login.php">մուտք գործել</a></p>
            <?php endif; ?>
            
            <div class="comment-list">
                <?php if ($comments_result->num_rows > 0): ?>
                    <?php while($comment = $comments_result->fetch_assoc()): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <span class="comment-author"><?php echo htmlspecialchars($comment['username']); ?></span>
                                <span class="comment-date"><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></span>
                            </div>
                            <div class="comment-content">
                                <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="no-comments">Դեռ մեկնաբանություններ չկան։ Եղեք առաջինը։</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>