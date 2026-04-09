<?php
require_once "header.php";

$hoje = date("Y-m-d");
$stmtUpdate = $pdo->prepare(
    "UPDATE emprestimos SET status = 'atrasado' WHERE status = 'emprestado' AND data_prevista < ?",
);
$stmtUpdate->execute([$hoje]);

$stmtEq = $pdo->query("SELECT COUNT(*) FROM equipamentos");
$totalEquipamentos = $stmtEq->fetchColumn();

$stmtEmp = $pdo->query(
    "SELECT COUNT(*) FROM emprestimos WHERE status IN ('emprestado', 'atrasado')",
);
$totalEmprestados = $stmtEmp->fetchColumn();

$stmtAtraso = $pdo->query(
    "SELECT COUNT(*) FROM emprestimos WHERE status = 'atrasado'",
);
$totalAtrasados = $stmtAtraso->fetchColumn();
?>

<h2>Resumo do Sistema</h2>
<div style="margin-top: 20px;">
    <div class="resumo-box">
        <h3>Equipamentos Cadastrados</h3>
        <p style="font-size: 24px; font-weight: bold;"><?= $totalEquipamentos ?></p>
    </div>
    <div class="resumo-box">
        <h3>Equipamentos Emprestados</h3>
        <p style="font-size: 24px; font-weight: bold; color: orange;"><?= $totalEmprestados ?></p>
    </div>
    <div class="resumo-box" style="border-color: red;">
        <h3>Empréstimos em Atraso</h3>
        <p style="font-size: 24px; font-weight: bold; color: red;"><?= $totalAtrasados ?></p>
    </div>
</div>

<?php require_once "footer.php"; ?>
