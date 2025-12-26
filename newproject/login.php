<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Խնդրում ենք լրացնել բոլոր դաշտերը';
    } else {
        // Գտնել օգտատիրոջը
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Ստուգել գաղտնաբառը
            if (password_verify($password, $user['password'])) {
                // Մուտք գործել
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = 'Սխալ օգտանուն կամ գաղտնաբառ';
            }
        } else {
            $error = 'Օգտատերը չի գտնվել';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hy">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Մուտք - Ֆուտբոլի Նորություններ</title>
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
                    <li><a href="register.php"><i class="fas fa-user-plus"></i> Գրանցում</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="form-container">
            <h2><i class="fas fa-sign-in-alt"></i> Մուտք</h2>
            
            <?php if ($error): ?>
                <div class="message error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username"><i class="fas fa-user"></i> Օգտանուն կամ Էլ․ հասցե</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Գաղտնաբառ</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn-submit">Մուտք գործել</button>
                
                <div class="form-footer">
                    <p>Դեռ գրանցված չեք? <a href="register.php">Գրանցվեք</a></p>
                </div>
            </form>
        </div>
    </main>
</body>
</html>