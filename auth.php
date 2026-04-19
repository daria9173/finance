<?php
// Включаем отображение ошибок для отладки
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

// Подключение к БД
$host = 'localhost';
$dbname = 'finance_tracker';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Ошибка БД: ' . $e->getMessage()]);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// РЕГИСТРАЦИЯ
if ($action == 'register') {
    // Получаем данные из запроса
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    // Проверяем, что данные получены
    if (!$data) {
        echo json_encode(['success' => false, 'error' => 'Данные не получены']);
        exit;
    }
    
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    // Проверяем, что поля заполнены
    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Заполните все поля']);
        exit;
    }
    
    // Проверяем длину пароля
    if (strlen($password) < 4) {
        echo json_encode(['success' => false, 'error' => 'Пароль должен быть не менее 4 символов']);
        exit;
    }
    
    // Хэшируем пароль
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        // Проверяем, существует ли пользователь
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        
        if ($check->rowCount() > 0) {
            echo json_encode(['success' => false, 'error' => 'Пользователь с таким именем или email уже существует']);
            exit;
        }
        
        // Добавляем пользователя
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hashedPassword]);
        
        echo json_encode(['success' => true, 'message' => 'Регистрация успешна']);
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'Ошибка: ' . $e->getMessage()]);
    }
    exit;
}

// ВХОД
if ($action == 'login') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        echo json_encode(['success' => false, 'error' => 'Данные не получены']);
        exit;
    }
    
    $login = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($login) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Введите логин и пароль']);
        exit;
    }
    
    // Ищем пользователя
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        echo json_encode([
            'success' => true,
            'user_id' => $user['id'],
            'username' => $user['username']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Неверный логин или пароль']);
    }
    exit;
}

// Если action не указан или неизвестен
echo json_encode(['success' => false, 'error' => 'Неизвестное действие']);
?>