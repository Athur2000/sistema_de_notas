-- Criar banco de dados se não existir
CREATE DATABASE IF NOT EXISTS notas;

-- Usar o banco
USE notas;

-- Criar tabela notas
CREATE TABLE IF NOT EXISTS notas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    conteudo TEXT,
    cor INT DEFAULT 0,
    pinned BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tags JSON
);