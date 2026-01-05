-- Adaugare tabel retete în schema_baza_date.sql

CREATE TABLE IF NOT EXISTS lista_retete (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titlu VARCHAR(150) NOT NULL,
    descriere TEXT NOT NULL,
    ingrediente TEXT NOT NULL,
    mod_preparare TEXT NOT NULL,
    timp_preparare INT,
    portii INT,
    dificultate ENUM('usoara', 'medie', 'grea') DEFAULT 'medie',
    id_utilizator INT NOT NULL,
    data_creare TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_modificare TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('publicata', 'nepublicata') DEFAULT 'publicata',
    FOREIGN KEY (id_utilizator) REFERENCES utilizatori(id) ON DELETE CASCADE
);

-- Indexuri pentru performanță
CREATE INDEX idx_id_utilizator ON lista_retete(id_utilizator);
CREATE INDEX idx_status ON lista_retete(status);
CREATE INDEX idx_titlu ON lista_retete(titlu);
