<?php

$conn = new mysqli("localhost", "root", 'swag128$$$');

if ($conn->connect_error) {
    die("Erro de conexão: " . $conn->connect_error);
}

$conn->query(
    "CREATE DATABASE IF NOT EXISTS lanchonete CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
);

$conn->select_db("lanchonete");
$conn->set_charset("utf8mb4");

$conn->query("
    CREATE TABLE IF NOT EXISTS produtos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(100) NOT NULL,
        descricao TEXT,
        preco DECIMAL(10,2) NOT NULL
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS pedidos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nome_cliente VARCHAR(100) NOT NULL,
        data_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
        status ENUM('em_preparo','pronto','entregue') DEFAULT 'em_preparo'
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS pedido_itens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pedido_id INT NOT NULL,
        produto_id INT NOT NULL,
        quantidade INT NOT NULL DEFAULT 1,
        preco_unitario DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
        FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE RESTRICT
    )
");
