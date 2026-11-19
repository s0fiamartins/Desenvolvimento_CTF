-- VulnLab (PHP) - base de dados. Importar no phpMyAdmin (separador Importar) ou:
--   mysql -u root < schema.sql
CREATE DATABASE IF NOT EXISTS vulnlab CHARACTER SET utf8mb4;
USE vulnlab;

DROP TABLE IF EXISTS notes;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS shared_state;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('user','admin') NOT NULL DEFAULT 'user'
);

CREATE TABLE notes (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  text    TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- estado partilhado da biblioteca acme/deepset (o "prototype" persistido entre pedidos)
CREATE TABLE shared_state (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT NOT NULL
);

-- passwords em bcrypt; a do admin é aleatória e não é conhecida
INSERT INTO users (id, email, password_hash, role) VALUES
  (1, 'ana@cloudnotes.local',   '$2y$10$Iuqn61/GKBijBQMxxOriSugmXe8W/Y8vJ54B3dmNnlixatSVgMWia', 'user'),
  (2, 'rui@cloudnotes.local',   '$2y$10$XJDVm0tVHkuG.7TwrqQUvusFUEQm8w3n6DE43wluw4G6qqTO3/kIy', 'user'),
  (3, 'admin@cloudnotes.local', '$2y$10$zDI.ZlVaMbfiLnE3Va5INO0Rw43o6uGNUfOl6ZeP8nHE/gnqlpM5e', 'admin');

INSERT INTO notes (id, user_id, text) VALUES
  (1, 1, 'Lista de compras: leite, pão, ovos.'),
  (2, 1, 'Reunião de grupo na sexta às 14h.'),
  (3, 3, 'Nota privada do admin. PARTE 1/3 da flag: 1d0r'),
  (4, 2, 'Estudar para o teste de redes.');
