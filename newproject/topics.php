<?php
require_once 'config.php';

// Ստանալ բոլոր թեմաները
$topics_query = "SELECT * FROM topics ORDER BY title";
$topics_result = $conn->query($topics_query);
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Թեմաներ - Ֆուտբոլի Նորություններ</title>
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
                    <li><a href="topics.php" class="active"><i class="fas fa-list"></i> Թեմաներ</a></li>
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
            <h2>Բոլոր թեմաները</h2>
            <p>Ընտրեք թեմա՝ տեսնելու համար դրա բոլոր նորությունները</p>
        </section>

        <div class="content-wrapper">
            <section class="news-section">
                <h2><i class="fas fa-list"></i> Թեմաների ցանկ</h2>
                
                <?php if ($topics_result->num_rows > 0): ?>
                    <div class="news-list">
                        <?php while($topic = $topics_result->fetch_assoc()): 
                            // Ստանալ թեմայի նորությունների քանակը
                            $count_query = "SELECT COUNT(*) as count FROM news WHERE topic_id = ?";
                            $stmt = $conn->prepare($count_query);
                            $stmt->bind_param("i", $topic['id']);
                            $stmt->execute();
                            $count_result = $stmt->get_result();
                            $count = $count_result->fetch_assoc()['count'];
                        ?>
                            <article class="news-item">
                                <div class="news-header">
                                    <h3><a href="topic.php?id=<?php echo $topic['id']; ?>"><?php echo htmlspecialchars($topic['title']); ?></a></h3>
                                </div>
                                <div class="news-content">
                                    <?php 
                                    $description = $topic['description'];
                                    if (strlen($description) > 200) {
                                        echo htmlspecialchars(substr($description, 0, 200)) . '...';
                                    } else {
                                        echo htmlspecialchars($description);
                                    }
                                    ?>
                                </div>
                                <div class="news-meta">
                                    <span><i class="far fa-newspaper"></i> Նորություններ: <?php echo $count; ?></span>
                                </div>
                                <a href="topic.php?id=<?php echo $topic['id']; ?>" class="read-more">Դիտել թեման</a>
                            </article>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="no-data">Դեռ թեմաներ չկան։</p>
                <?php endif; ?>
            </section>

            <aside class="sidebar">
                <div class="topics-widget">
                    <h3><i class="fas fa-info-circle"></i> Տեղեկատվություն</h3>
                    <p>Այս կայքում կարող եք կարդալ ֆուտբոլի վերաբերյալ տարբեր թեմաների նորություններ։</p>
                    <p>Թեմաներն ավելացնել կարող են միայն գրանցված օգտատերերը։</p>
                </div>
            </aside>
        </div>
    </main>
</body>
</html>