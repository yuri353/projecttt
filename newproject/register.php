<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Վալիդացիա
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'Բոլոր դաշտերը պարտադիր են';
    } elseif ($password !== $confirm_password) {
        $error = 'Գաղտնաբառերը չեն համընկնում';
    } elseif (strlen($password) < 6) {
        $error = 'Գաղտնաբառը պետք է պարունակի առնվազն 6 նիշ';
    } else {
        // Ստուգել, արդյոք օգտատերն արդեն գոյություն ունի
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = 'Օգտանունը կամ էլ․ հասցեն արդեն գոյություն ունի';
        } else {
            // Գրանցել նոր օգտատեր
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashed_password);
            
            if ($stmt->execute()) {
                $success = 'Գրանցումը հաջողված է։ Դուք կարող եք մուտք գործել։';
                header("refresh:2;url=login.php");
            } else {
                $error = 'Կատարվել է սխալ։ Խնդրում ենք կրկին փորձել։';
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
    <title>Գրանցում - Ֆուտբոլի Նորություններ</title>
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
                    <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Մուտք</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="form-container">
            <h2><i class="fas fa-user-plus"></i> Գրանցում</h2>
            
            <?php if ($error): ?>
                <div class="message error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="message success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Օգտանուն</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Էլ․ հասցե</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Գաղտնաբառ</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Կրկնել գաղտնաբառը</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn-submit">Գրանցվել</button>
                
                <div class="form-footer">
                    <p>Արդեն գրանցված եք? <a href="login.php">Մուտք գործեք</a></p>
                </div>
            </form>
        </div>
    </main>
</body>
</html>