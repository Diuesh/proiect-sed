<?php
header('Content-Type: application/json');
session_start();

// Includere fișier conexiune
require_once 'conexiune.php';

// Verificare dacă utilizatorul este logat
if (!($_SESSION['logat'] ?? false)) {
    echo json_encode(['success' => false, 'message' => 'Trebuie să fii logat']);
    exit;
}

$id_utilizator = $_SESSION['id_utilizator'];
$id_reteta = $_POST['id_reteta'] ?? null;
$actiune = $_POST['actiune'] ?? null;

if (!$id_reteta || !is_numeric($id_reteta) || !$actiune) {
    echo json_encode(['success' => false, 'message' => 'Date invalide']);
    exit;
}

try {
    if ($actiune === 'adauga') {
        // Adauga în favorite
        $sql = "INSERT INTO favorite (id_utilizator, id_reteta) VALUES (?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_utilizator, $id_reteta]);
        
        echo json_encode(['success' => true, 'message' => 'Adăugat la favorite']);
    } elseif ($actiune === 'sterge') {
        // Sterge din favorite
        $sql = "DELETE FROM favorite WHERE id_utilizator = ? AND id_reteta = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id_utilizator, $id_reteta]);
        
        echo json_encode(['success' => true, 'message' => 'Șters din favorite']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Acțiune necunoscută']);
    }
} catch (\PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Eroare bază de date']);
}
?>
