<?php
header('Content-Type: application/json');
session_start();

require_once 'conexiune.php';

if (!($_SESSION['logat'] ?? false)) {
    echo json_encode(['success' => false, 'message' => 'Trebuie să fii logat']);
    exit;
}

$id_utilizator = $_SESSION['id_utilizator'];
$id_reteta = $_POST['id_reteta'] ?? null;
$actiune = $_POST['actiune'] ?? null;

if (!$id_reteta || !is_numeric($id_reteta)) {
    echo json_encode(['success' => false, 'message' => 'Date invalide']);
    exit;
}

try {
    if ($actiune === 'adauga') {
        $rating = $_POST['rating'] ?? null;
        $text = $_POST['text'] ?? null;
        
        if (!$rating || !is_numeric($rating) || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Rating invalid']);
            exit;
        }
        
        if (empty($text) || strlen($text) < 5) {
            echo json_encode(['success' => false, 'message' => 'Comentariul trebuie să aibă cel puțin 5 caractere']);
            exit;
        }
        
        // Verificare dacă utilizatorul deja a comentat această rețetă
        $sql_check = "SELECT id FROM comentarii WHERE id_reteta = ? AND id_utilizator = ?";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$id_reteta, $id_utilizator]);
        
        if ($stmt_check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Ai deja un comentariu la această rețetă']);
            exit;
        }
        
        // Adauga comentariu
        $sql = "INSERT INTO comentarii (id_reteta, id_utilizator, rating, text) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_reteta, $id_utilizator, $rating, $text]);
        
        echo json_encode(['success' => true, 'message' => 'Comentariu adăugat']);
        
    } elseif ($actiune === 'sterge') {
        $id_comentariu = $_POST['id_comentariu'] ?? null;
        
        if (!$id_comentariu || !is_numeric($id_comentariu)) {
            echo json_encode(['success' => false, 'message' => 'Date invalide']);
            exit;
        }
        
        // Verificare dacă comentariul aparține utilizatorului curent
        $sql_check = "SELECT id_utilizator FROM comentarii WHERE id = ?";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([$id_comentariu]);
        $comentariu = $stmt_check->fetch();
        
        if (!$comentariu || $comentariu['id_utilizator'] != $id_utilizator) {
            echo json_encode(['success' => false, 'message' => 'Nu poți șterge acest comentariu']);
            exit;
        }
        
        // Șterge comentariu
        $sql = "DELETE FROM comentarii WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_comentariu]);
        
        echo json_encode(['success' => true, 'message' => 'Comentariu șters']);
        
    } elseif ($actiune === 'incarca') {
        // Încarcă comentarii pentru rețeta
        $sql = "SELECT c.id, c.rating, c.text, c.data_creare, u.nume 
                FROM comentarii c 
                JOIN utilizatori u ON c.id_utilizator = u.id 
                WHERE c.id_reteta = ? 
                ORDER BY c.data_creare DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_reteta]);
        $comentarii = $stmt->fetchAll();
        
        // Calculează rating mediu
        $sql_avg = "SELECT AVG(rating) as rating_mediu, COUNT(*) as total FROM comentarii WHERE id_reteta = ?";
        $stmt_avg = $pdo->prepare($sql_avg);
        $stmt_avg->execute([$id_reteta]);
        $stats = $stmt_avg->fetch();
        
        echo json_encode([
            'success' => true,
            'comentarii' => $comentarii,
            'rating_mediu' => round($stats['rating_mediu'], 1),
            'total_rating' => $stats['total']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Acțiune necunoscută']);
    }
    
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Eroare bază de date']);
}
?>
