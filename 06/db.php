<?php
$host = "localhost";
$dbname = "sistema_emprestimos";
$username = "root";
$password = "swag128$$$";

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS equipamentos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(255) NOT NULL,
            categoria VARCHAR(100) NOT NULL,
            patrimonio VARCHAR(100) NOT NULL,
            estado VARCHAR(100) NOT NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL,
            telefone VARCHAR(50) NOT NULL,
            tipo VARCHAR(50) NOT NULL
        ) ENGINE=InnoDB;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS emprestimos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            equipamento_id INT NOT NULL,
            data_emprestimo DATE NOT NULL,
            data_prevista DATE NOT NULL,
            data_devolucao DATE NULL,
            status VARCHAR(50) NOT NULL,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
            FOREIGN KEY (equipamento_id) REFERENCES equipamentos(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB;
    ");
} catch (PDOException $e) {
    die("Erro na conexão com o banco de dados: " . $e->getMessage());
}
