<?php
/**
 * Fișier cu operații asupra bazei de date
 * Include CRUD operații (Create, Read, Update, Delete)
 */

// Includere fișier conexiune
require_once 'conexiune.php';

class OperatiiDatabase {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Inserare date în baza de date
     */
    public function inserare($tabela, $date) {
        $coloane = implode(', ', array_keys($date));
        $placeholder = implode(', ', array_fill(0, count($date), '?'));
        
        $sql = "INSERT INTO $tabela ($coloane) VALUES ($placeholder)";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($date));
            return $this->pdo->lastInsertId();
        } catch (\PDOException $e) {
            die('Eroare inserare: ' . $e->getMessage());
        }
    }
    
    /**
     * Citire date din baza de date
     */
    public function citire($tabela, $where = '') {
        $sql = "SELECT * FROM $tabela";
        
        if ($where) {
            $sql .= " WHERE $where";
        }
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            die('Eroare citire: ' . $e->getMessage());
        }
    }
    
    /**
     * Actualizare date în baza de date
     */
    public function actualizare($tabela, $date, $where) {
        $set = implode(', ', array_map(function($col) { return "$col = ?"; }, array_keys($date)));
        $sql = "UPDATE $tabela SET $set WHERE $where";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($date));
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            die('Eroare actualizare: ' . $e->getMessage());
        }
    }
    
    /**
     * Ștergere date din baza de date
     */
    public function stergere($tabela, $where) {
        $sql = "DELETE FROM $tabela WHERE $where";
        
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->rowCount();
        } catch (\PDOException $e) {
            die('Eroare ștergere: ' . $e->getMessage());
        }
    }
    
    /**
     * Execută o interogare custom
     */
    public function executaQuery($sql, $parametri = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($parametri);
            return $stmt->fetchAll();
        } catch (\PDOException $e) {
            die('Eroare interogare: ' . $e->getMessage());
        }
    }
}

// Exemplu de utilizare
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $operatii = new OperatiiDatabase($pdo);
    
    // Exemplu: Citire date din tabel
    // $rezultate = $operatii->citire('utilizatori');
    // echo json_encode($rezultate);
}

?>
