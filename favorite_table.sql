-- Tabel pentru rețete favorite
CREATE TABLE IF NOT EXISTS favorite (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_utilizator INT NOT NULL,
    id_reteta INT NOT NULL,
    data_adaugarii TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (id_utilizator, id_reteta),
    FOREIGN KEY (id_utilizator) REFERENCES utilizatori(id) ON DELETE CASCADE,
    FOREIGN KEY (id_reteta) REFERENCES lista_retete(id) ON DELETE CASCADE
);

-- Index pentru performanță
CREATE INDEX idx_id_utilizator ON favorite(id_utilizator);
CREATE INDEX idx_id_reteta ON favorite(id_reteta);
