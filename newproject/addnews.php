<?php
require_once 'config.php';

// Ստուգել, արդյոք օգտատերը մուտք է գործել
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Ստանալ բոլոր թեմաները
$topics_query = "SELECT * FROM topics ORDER BY title";
$topics_result = $conn->query($topics_query);

// Սխալ, եթե թեմաներ չկան
if ($topics_result->num_rows == 0) {
    $error = 'Թեմաներ չեն գտնվել։ Նախ ավելացրեք թեմաներ։';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $topic_id = isset($_POST['topic_id']) ? intval($_POST['topic_id']) : 0;
    
    // Վալիդացիա
    if (empty($title)) {
        $error = 'Վերնագիրը պարտադիր է';
    } elseif (empty($content)) {
        $error = 'Բովանդակությունը պարտադիր է';
    } elseif ($topic_id <= 0) {
        $error = 'Ընտրեք թեմա';
    } elseif (strlen($title) < 5) {
        $error = 'Վերնագիրը պետք է լինի առնվազն 5 նիշ';
    } elseif (strlen($content) < 10) {
        $error = 'Բովանդակությունը պետք է լինի առնվազն 10 նիշ';
    } else {
        // Ստուգել, որ թեման գոյություն ունի
        $check_topic = $conn->prepare("SELECT id FROM topics WHERE id = ?");
        $check_topic->bind_param("i", $topic_id);
        $check_topic->execute();
        $check_topic_result = $check_topic->get_result();
        
        if ($check_topic_result->num_rows == 0) {
            $error = 'Ընտրված թեման գոյություն չունի';
        } else {
            // Ավելացնել նորություն
            try {
                $stmt = $conn->prepare("INSERT INTO news (title, content, topic_id, author_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssii", $title, $content, $topic_id, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $new_news_id = $conn->insert_id;
                    $success = 'Նորությունը հաջողությամբ ավելացվել է';
                    
                    // 3 վայրկյան հետո ուղղորդել նորության էջ
                    header("refresh:2;url=news.php?id=" . $new_news_id);
                } else {
                    $error = 'Չհաջողվեց ավելացնել նորությունը։ Փորձեք կրկին։';
                }
            } catch (Exception $e) {
                $error = 'Սխալ: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ավելացնել նորություն - Ֆուտբոլի Նորություններ</title>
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
                    <li><a href="add_news.php" class="active"><i class="fas fa-plus"></i> Ավելացնել նորություն</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Դուրս գալ</a></li>
                    <li class="user-info">
                        <i class="fas fa-user"></i> <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : ''; ?>
                        <?php if (isAdmin()): ?>
                            <span class="admin-badge">Ադմին</span>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="form-container">
            <h2><i class="fas fa-plus"></i> Ավելացնել նորություն</h2>
            
            <?php if ($error): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    <p>Վերահղվում եք նորության էջ...</p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Վերնագիր *</label>
                    <input type="text" id="title" name="title" value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>" required minlength="5" maxlength="255">
                    <small>Առնվազն 5 նիշ</small>
                </div>
                
                <div class="form-group">
                    <label for="topic_id"><i class="fas fa-tag"></i> Թեմա *</label>
                    <select id="topic_id" name="topic_id" required>
                        <option value="">Ընտրել թեմա</option>
                        <?php if ($topics_result->num_rows > 0): ?>
                            <?php while($topic = $topics_result->fetch_assoc()): ?>
                                <option value="<?php echo $topic['id']; ?>" <?php echo (isset($topic_id) && $topic_id == $topic['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($topic['title']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="" disabled>Թեմաներ չկան</option>
                        <?php endif; ?>
                    </select>
                    <?php if ($topics_result->num_rows == 0): ?>
                        <small style="color: red;">Նախ պետք է ավելացնել թեմաներ</small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="content"><i class="fas fa-edit"></i> Բովանդակություն *</label>
                    <textarea id="content" name="content" rows="10" required minlength="10"><?php echo isset($content) ? htmlspecialchars($content) : ''; ?></textarea>
                    <small>Առնվազն 10 նիշ</small>
                </div>
                
                <button type="submit" class="btn-submit" <?php echo ($topics_result->num_rows == 0) ? 'disabled' : ''; ?>>
                    <i class="fas fa-paper-plane"></i> Հրապարակել
                </button>
                
                <div class="form-footer">
                    <p>* Պարտադիր դաշտեր</p>
                </div>
            </form>
        </div>
    </main>
    
    <script>
        // JavaScript վալիդացիա
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const titleInput = document.getElementById('title');
            const contentInput = document.getElementById('content');
            const topicSelect = document.getElementById('topic_id');
            
            form.addEventListener('submit', function(e) {
                let isValid = true;
                let errorMessages = [];
                
                // Վերնագիր
                if (titleInput.value.trim().length < 5) {
                    isValid = false;
                    errorMessages.push('Վերնագիրը պետք է լինի առնվազն 5 նիշ');
                }
                
                // Բովանդակություն
                if (contentInput.value.trim().length < 10) {
                    isValid = false;
                    errorMessages.push('Բովանդակությունը պետք է լինի առնվազն 10 նիշ');
                }
                
                // Թեմա
                if (topicSelect.value === '') {
                    isValid = false;
                    errorMessages.push('Ընտրեք թեմա');
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Խնդրում ենք ուղղել հետևյալ սխալները:\n\n' + errorMessages.join('\n'));
                }
            });
        });
    </script>
</body>
</html>