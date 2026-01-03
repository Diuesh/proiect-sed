-- Creare tabel utilizatori
CREATE TABLE IF NOT EXISTS utilizatori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nume VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    parola VARCHAR(255) NOT NULL,
    data_creare TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_modificare TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status ENUM('activ', 'inactiv') DEFAULT 'activ'
);

-- Creare index pentru email (pentru căutări mai rapide)
CREATE INDEX idx_email ON utilizatori(email);

-- Creare index pentru status
CREATE INDEX idx_status ON utilizatori(status);
