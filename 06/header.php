<?php
session_start();
require_once "db.php";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Controle de Empréstimos</title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        nav { padding-bottom: 10px; border-bottom: 1px solid #ccc; margin-bottom: 20px; }
        nav a { margin-right: 15px; text-decoration: none; color: #333; font-weight: bold; }
        nav a:hover { text-decoration: underline; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f4f4f4; }
        form { margin-bottom: 20px; padding: 15px; border: 1px solid #eee; background: #fafafa; }
        form div { margin-bottom: 10px; }
        label { display: inline-block; width: 150px; font-weight: bold; }
        input[type="text"], input[type="email"], input[type="date"], select { width: 300px; padding: 5px; }
        button { padding: 8px 15px; cursor: pointer; background: #007BFF; color: white; border: none; }
        button:hover { background: #0056b3; }
        .msg { padding: 10px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; margin-bottom: 15px; }
        .erro { padding: 10px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin-bottom: 15px; }
        .atrasado { color: red; font-weight: bold; }
        .disponivel { color: green; font-weight: bold; }
        .emprestado { color: orange; font-weight: bold; }
        .devolvido { color: gray; font-weight: bold; }
        .resumo-box { display: inline-block; width: 30%; border: 1px solid #ccc; padding: 15px; margin-right: 2%; text-align: center; background: #f9f9f9; vertical-align: top; box-sizing: border-box; }
    </style>
</head>
<body>
    <h1>Sistema de Controle de Empréstimos</h1>
    <nav>
        <a href="index.php">Resumo</a>
        <a href="equipamentos.php">Equipamentos</a>
        <a href="usuarios.php">Usuários</a>
        <a href="emprestimos.php">Empréstimos</a>
    </nav>
    <?php
    if (isset($_SESSION["msg"])) {
        echo "<div class='msg'>" .
            htmlspecialchars($_SESSION["msg"]) .
            "</div>";
        unset($_SESSION["msg"]);
    }
    if (isset($_SESSION["erro"])) {
        echo "<div class='erro'>" .
            htmlspecialchars($_SESSION["erro"]) .
            "</div>";
        unset($_SESSION["erro"]);
    }

?>
