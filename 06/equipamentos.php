<?php
ob_start();
require_once "header.php";

$acao = $_GET["acao"] ?? "listar";
$id = $_GET["id"] ?? null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $categoria = trim($_POST["categoria"] ?? "");
    $patrimonio = trim($_POST["patrimonio"] ?? "");
    $estado = trim($_POST["estado"] ?? "");

    if (
        empty($nome) ||
        empty($categoria) ||
        empty($patrimonio) ||
        empty($estado)
    ) {
        $_SESSION["erro"] = "Todos os campos são obrigatórios.";
        ob_end_clean();
        header(
            "Location: equipamentos.php?acao=$acao" . ($id ? "&id=$id" : ""),
        );
        exit();
    }

    if ($acao === "salvar") {
        $stmt = $pdo->prepare(
            "INSERT INTO equipamentos (nome, categoria, patrimonio, estado) VALUES (?, ?, ?, ?)",
        );
        if ($stmt->execute([$nome, $categoria, $patrimonio, $estado])) {
            $_SESSION["msg"] = "Equipamento cadastrado com sucesso!";
        } else {
            $_SESSION["erro"] = "Erro ao cadastrar equipamento.";
        }
        ob_end_clean();
        header("Location: equipamentos.php");
        exit();
    } elseif ($acao === "atualizar" && $id) {
        $stmt = $pdo->prepare(
            "UPDATE equipamentos SET nome = ?, categoria = ?, patrimonio = ?, estado = ? WHERE id = ?",
        );
        if ($stmt->execute([$nome, $categoria, $patrimonio, $estado, $id])) {
            $_SESSION["msg"] = "Equipamento atualizado com sucesso!";
        } else {
            $_SESSION["erro"] = "Erro ao atualizar equipamento.";
        }
        ob_end_clean();
        header("Location: equipamentos.php");
        exit();
    }
} elseif ($acao === "excluir" && $id) {
    $stmt = $pdo->prepare(
        "SELECT count(*) FROM emprestimos WHERE equipamento_id = ? AND status IN ('emprestado', 'atrasado')",
    );
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $_SESSION["erro"] =
            "Equipamento está emprestado no momento e não pode ser removido.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM equipamentos WHERE id = ?");
        if ($stmt->execute([$id])) {
            $_SESSION["msg"] = "Equipamento removido com sucesso!";
        } else {
            $_SESSION["erro"] = "Erro ao remover equipamento.";
        }
    }
    ob_end_clean();
    header("Location: equipamentos.php");
    exit();
}

$equipamento = null;
if ($acao === "editar" && $id) {
    $stmt = $pdo->prepare("SELECT * FROM equipamentos WHERE id = ?");
    $stmt->execute([$id]);
    $equipamento = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$equipamento) {
        $_SESSION["erro"] = "Equipamento não encontrado.";
        ob_end_clean();
        header("Location: equipamentos.php");
        exit();
    }
}
?>

<h2>Gerenciar Equipamentos</h2>
<div style="margin-bottom: 20px;">
    <a href="equipamentos.php?acao=novo"><button>Novo Equipamento</button></a>
    <a href="equipamentos.php"><button>Listar Equipamentos</button></a>
</div>

<?php if ($acao === "novo" || $acao === "editar"): ?>
    <form method="post" action="equipamentos.php?acao=<?= $acao === "novo"
        ? "salvar"
        : "atualizar&id=" . htmlspecialchars($id) ?>">
        <div>
            <label>Nome:</label>
            <input type="text" name="nome" value="<?= htmlspecialchars(
                $equipamento["nome"] ?? "",
            ) ?>" required>
        </div>
        <div>
            <label>Categoria:</label>
            <input type="text" name="categoria" value="<?= htmlspecialchars(
                $equipamento["categoria"] ?? "",
            ) ?>" required>
        </div>
        <div>
            <label>Patrimônio:</label>
            <input type="text" name="patrimonio" value="<?= htmlspecialchars(
                $equipamento["patrimonio"] ?? "",
            ) ?>" required>
        </div>
        <div>
            <label>Estado de Conservação:</label>
            <input type="text" name="estado" value="<?= htmlspecialchars(
                $equipamento["estado"] ?? "",
            ) ?>" required>
        </div>
        <button type="submit">Salvar</button>
    </form>
<?php else: ?>
    <form method="get" action="equipamentos.php" style="background: none; border: none; padding: 0;">
        <input type="text" name="busca" placeholder="Buscar por nome do equipamento" value="<?= htmlspecialchars(
            $_GET["busca"] ?? "",
        ) ?>">
        <button type="submit">Buscar</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Nome</th>
                <th>Categoria</th>
                <th>Patrimônio</th>
                <th>Estado</th>
                <th>Situação</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $busca = $_GET["busca"] ?? "";
            $query = "
                SELECT e.*,
                (SELECT status FROM emprestimos emp WHERE emp.equipamento_id = e.id AND emp.status IN ('emprestado', 'atrasado') LIMIT 1) as status_emprestimo
                FROM equipamentos e
                WHERE e.nome LIKE ?
                ORDER BY e.id DESC
            ";
            $stmt = $pdo->prepare($query);
            $stmt->execute(["%" . $busca . "%"]);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):

                $situacao = $row["status_emprestimo"]
                    ? "Emprestado"
                    : "Disponível";
                $classeSituacao = $row["status_emprestimo"]
                    ? "emprestado"
                    : "disponivel";
                ?>
                <tr>
                    <td><?= htmlspecialchars($row["id"]) ?></td>
                    <td><?= htmlspecialchars($row["nome"]) ?></td>
                    <td><?= htmlspecialchars($row["categoria"]) ?></td>
                    <td><?= htmlspecialchars($row["patrimonio"]) ?></td>
                    <td><?= htmlspecialchars($row["estado"]) ?></td>
                    <td class="<?= $classeSituacao ?>"><?= $situacao ?></td>
                    <td>
                        <a href="equipamentos.php?acao=editar&id=<?= $row[
                            "id"
                        ] ?>">Editar</a> |
                        <a href="equipamentos.php?acao=excluir&id=<?= $row[
                            "id"
                        ] ?>" onclick="return confirm('Deseja realmente remover?');">Remover</a> |
                        <a href="emprestimos.php?busca=<?= urlencode(
                            $row["nome"],
                        ) ?>">Histórico</a>
                    </td>
                </tr>
            <?php
            endwhile;
            ?>
        </tbody>
    </table>
<?php endif; ?>

<?php
require_once "footer.php";
ob_end_flush();

?>
