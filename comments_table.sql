-- Tabel pentru comentarii și review-uri la rețete
CREATE TABLE IF NOT EXISTS comentarii (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_reteta INT NOT NULL,
    id_utilizator INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    text TEXT NOT NULL,
    data_creare TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_modificare TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (id_reteta) REFERENCES lista_retete(id) ON DELETE CASCADE,
    FOREIGN KEY (id_utilizator) REFERENCES utilizatori(id) ON DELETE CASCADE,
    
    INDEX idx_reteta (id_reteta),
    INDEX idx_utilizator (id_utilizator),
    INDEX idx_data_creare (data_creare)
);
