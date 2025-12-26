<?php
// config.php - Ուղղված տարբերակ
session_start();

// Սխալների ցուցադրում
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Տվյալների բազայի կապի պարամետրեր
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'football_news_db');

// Ստեղծել կապ MySQL սերվերի հետ
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Ստուգել կապը
    if ($conn->connect_error) {
        // Եթե բազան գոյություն չունի, ստեղծել այն
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        
        // Ստեղծել տվյալների բազան
        $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        if (!$conn->query($sql)) {
            throw new Exception("Database creation failed: " . $conn->error);
        }
        
        $conn->select_db(DB_NAME);
        
        // Ստեղծել աղյուսակները
        $tables_sql = [
            "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                is_admin BOOLEAN DEFAULT FALSE
            ) ENGINE=InnoDB",
            
            "CREATE TABLE IF NOT EXISTS topics (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                description TEXT,
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB",
            
            "CREATE TABLE IF NOT EXISTS news (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                content TEXT NOT NULL,
                topic_id INT,
                author_id INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE,
                FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB",
            
            "CREATE TABLE IF NOT EXISTS comments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                news_id INT,
                user_id INT,
                content TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB"
        ];
        
        foreach ($tables_sql as $sql) {
            if (!$conn->query($sql)) {
                error_log("Table creation error: " . $conn->error);
            }
        }
        
        // Ավելացնել նախնական տվյալներ
        initializeSampleData($conn);
        
    } else {
        // Բազան արդեն գոյություն ունի, ստուգել աղյուսակները
        checkAndCreateTables($conn);
    }
    
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Ֆունկցիա՝ ստուգելու և ստեղծելու աղյուսակները
function checkAndCreateTables($conn) {
    $tables = [
        'users' => "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_admin BOOLEAN DEFAULT FALSE
        ) ENGINE=InnoDB",
        
        'topics' => "CREATE TABLE IF NOT EXISTS topics (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",
        
        'news' => "CREATE TABLE IF NOT EXISTS news (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            topic_id INT,
            author_id INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE,
            FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
        
        'comments' => "CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            news_id INT,
            user_id INT,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB"
    ];
    
    foreach ($tables as $table_name => $sql) {
        $result = $conn->query("SHOW TABLES LIKE '$table_name'");
        if ($result->num_rows == 0) {
            if (!$conn->query($sql)) {
                error_log("Failed to create table $table_name: " . $conn->error);
            }
        }
    }
}

// Ֆունկցիա՝ նախնական տվյալների համար
function initializeSampleData($conn) {
    // Ստուգել թեմաները
    $result = $conn->query("SELECT COUNT(*) as count FROM topics");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        // Ավելացնել թեմաներ
        $conn->query("INSERT IGNORE INTO topics (title, description) VALUES 
            ('ՈՒԵՖԱ Չեմպիոնների Լիգա', 'Չեմպիոնների Լիգայի խաղեր և նորություններ'),
            ('Անգլիայի Պրեմիեր Լիգա', 'Անգլիական ֆուտբոլի նորություններ'),
            ('Իսպանիայի Լա Լիգա', 'Իսպանական ֆուտբոլի նորություններ'),
            ('Հայաստանի Բարձրագույն Խումբ', 'Հայկական ֆուտբոլի նորություններ')
        ");
    }
    
    // Ստուգել օգտատերերին
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        // Ավելացնել օգտատերեր
        $hashed_password = password_hash('123456', PASSWORD_DEFAULT);
        $conn->query("INSERT IGNORE INTO users (username, email, password, is_admin) VALUES 
            ('admin', 'admin@example.com', '$hashed_password', TRUE),
            ('user1', 'user1@example.com', '$hashed_password', FALSE)
        ");
    }
}

// Գործառույթներ
function getUserById($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT id, username, email, is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == true;
}

function canEditNews($news_author_id) {
    if (!isLoggedIn()) return false;
    
    // Ադմինը կարող է խմբագրել բոլոր նորությունները
    if (isAdmin()) return true;
    
    // Սովորական օգտատերը կարող է խմբագրել միայն իր նորությունները
    return $_SESSION['user_id'] == $news_author_id;
}

function canEditComment($comment_author_id) {
    if (!isLoggedIn()) return false;
    
    // Ադմինը կարող է խմբագրել բոլոր մեկնաբանությունները
    if (isAdmin()) return true;
    
    // Սովորական օգտատերը կարող է խմբագրել միայն իր մեկնաբանությունները
    return $_SESSION['user_id'] == $comment_author_id;
}
?>