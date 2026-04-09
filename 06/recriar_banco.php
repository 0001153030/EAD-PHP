<?php
session_start();
require_once "db.php";

try {
    // Desabilita checagem de chaves estrangeiras temporariamente para limpar as tabelas
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    // Limpa os dados e reseta os contadores de ID (AUTO_INCREMENT)
    $pdo->exec("TRUNCATE TABLE emprestimos;");
    $pdo->exec("TRUNCATE TABLE equipamentos;");
    $pdo->exec("TRUNCATE TABLE usuarios;");

    // Reabilita a checagem de chaves estrangeiras
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Insere os equipamentos
    $pdo->exec("INSERT INTO equipamentos (nome, categoria, patrimonio, estado) VALUES
        ('Notebook Dell Inspiron', 'Informática', 'PAT-1001', 'Ótimo'),
        ('Projetor Epson', 'Audiovisual', 'PAT-1002', 'Bom'),
        ('Caixa de Som JBL', 'Áudio', 'PAT-1003', 'Com marcas de uso'),
        ('Câmera Canon DSLR', 'Fotografia', 'PAT-1004', 'Excelente'),
        ('Microfone Lapela', 'Áudio', 'PAT-1005', 'Bom')
    ");

    // Insere os usuários
    $pdo->exec("INSERT INTO usuarios (nome, email, telefone, tipo) VALUES
        ('Ana Clara', 'ana@email.com', '11988887777', 'aluno'),
        ('Carlos Eduardo', 'carlos@email.com', '11977776666', 'professor'),
        ('Beatriz Souza', 'beatriz@email.com', '11966665555', 'aluno')
    ");

    // Insere os empréstimos (utilizando funções nativas de data do MySQL)
    $pdo->exec("INSERT INTO emprestimos (usuario_id, equipamento_id, data_emprestimo, data_prevista, data_devolucao, status) VALUES
        (1, 1, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'devolvido'),
        (2, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), NULL, 'emprestado'),
        (3, 4, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), NULL, 'atrasado')
    ");

    $_SESSION["msg"] = "Banco de dados recriado e populado com sucesso!";
} catch (PDOException $e) {
    $_SESSION["erro"] = "Erro ao recriar banco de dados: " . $e->getMessage();
}

header("Location: index.php");
exit();
