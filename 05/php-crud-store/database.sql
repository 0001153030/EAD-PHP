CREATE DATABASE IF NOT EXISTS loja_db;
USE loja_db;

CREATE TABLE IF NOT EXISTS produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nome VARCHAR(100) NOT NULL,
    descricao TEXT,
    preco DECIMAL(10, 2) NOT NULL,
    quantidade INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativo BOOLEAN DEFAULT TRUE
);

INSERT INTO produtos (codigo, nome, descricao, preco, quantidade) VALUES
('PROD-001', 'Arroz Branco 5kg', 'Arroz agulhinha tipo 1', 25.50, 50),
('PROD-002', 'Feijão Carioca 1kg', 'Feijão carioca tipo 1', 8.90, 30),
('PROD-003', 'Óleo de Soja 900ml', 'Óleo de soja refinado', 6.50, 5),
('PROD-004', 'Macarrão Espaguete 500g', 'Macarrão de sêmola com ovos', 4.20, 100),
('PROD-005', 'Açúcar Refinado 1kg', 'Açúcar branco refinado', 4.80, 2);
