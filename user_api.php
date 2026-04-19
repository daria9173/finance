<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

$host = 'localhost';
$dbname = 'finance_tracker';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(json_encode(['error' => 'Ошибка подключения: ' . $e->getMessage()]));
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_GET['user_id'] ?? null;

// Для POST запроса user_id приходит в теле
if ($method == 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = $data['user_id'] ?? null;
}

if (!$user_id) {
    die(json_encode(['error' => 'Не авторизован']));
}

switch($method) {
    case 'GET':
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC");
    $stmt->execute([$user_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type='income'");
    $stmt->execute([$user_id]);
    $total_income = $stmt->fetchColumn() ?: 0;
    
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM transactions WHERE user_id = ? AND type='expense'");
    $stmt->execute([$user_id]);
    $total_expense = $stmt->fetchColumn() ?: 0;
    
    echo json_encode([
        'transactions' => $transactions,
        'total_income' => (float)$total_income,
        'total_expense' => (float)$total_expense,
        'balance' => (float)$total_income - (float)$total_expense
    ]);
    break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        $sql = "INSERT INTO transactions (user_id, type, amount, category, description, transaction_date) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $data['user_id'],
            $data['type'],
            $data['amount'],
            $data['category'],
            $data['description'],
            $data['transaction_date']
        ]);
        
        echo json_encode(['success' => true]);
        break;
        
    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'ID не указан']);
        }
        break;
        
    default:
        echo json_encode(['error' => 'Метод не поддерживается']);
}
?>