<?php
ob_start();
require_once "header.php";

$hoje = date("Y-m-d");
$pdo->exec(
    "UPDATE emprestimos SET status = 'atrasado' WHERE status = 'emprestado' AND data_prevista < '$hoje'",
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao_post = $_POST["acao"] ?? "";

    if ($acao_post === "salvar") {
        $usuario_id = $_POST["usuario_id"] ?? "";
        $equipamento_id = $_POST["equipamento_id"] ?? "";
        $data_emprestimo = $_POST["data_emprestimo"] ?? "";
        $data_prevista = $_POST["data_prevista"] ?? "";

        if (
            empty($usuario_id) ||
            empty($equipamento_id) ||
            empty($data_emprestimo) ||
            empty($data_prevista)
        ) {
            $_SESSION["erro"] = "Preencha todos os campos obrigatórios.";
        } else {
            $stmt = $pdo->prepare(
                "SELECT count(*) FROM emprestimos WHERE equipamento_id = ? AND status IN ('emprestado', 'atrasado')",
            );
            $stmt->execute([$equipamento_id]);
            if ($stmt->fetchColumn() > 0) {
                $_SESSION["erro"] =
                    "O equipamento selecionado já encontra-se emprestado.";
            } else {
                $status_inicial =
                    $data_prevista < $hoje ? "atrasado" : "emprestado";
                $stmt = $pdo->prepare(
                    "INSERT INTO emprestimos (usuario_id, equipamento_id, data_emprestimo, data_prevista, status) VALUES (?, ?, ?, ?, ?)",
                );
                if (
                    $stmt->execute([
                        $usuario_id,
                        $equipamento_id,
                        $data_emprestimo,
                        $data_prevista,
                        $status_inicial,
                    ])
                ) {
                    $_SESSION["msg"] = "Empréstimo registrado com sucesso!";
                } else {
                    $_SESSION["erro"] = "Erro ao registrar empréstimo.";
                }
            }
        }
        ob_end_clean();
        header("Location: emprestimos.php");
        exit();
    } elseif ($acao_post === "devolver") {
        $id_emprestimo = $_POST["id"] ?? "";
        if ($id_emprestimo) {
            $stmt = $pdo->prepare(
                "UPDATE emprestimos SET status = 'devolvido', data_devolucao = ? WHERE id = ?",
            );
            if ($stmt->execute([$hoje, $id_emprestimo])) {
                $_SESSION["msg"] = "Devolução registrada com sucesso!";
            } else {
                $_SESSION["erro"] = "Erro ao registrar devolução.";
            }
        }
        ob_end_clean();
        header("Location: emprestimos.php");
        exit();
    }
}
ob_end_flush();

$acao = $_GET["acao"] ?? "listar";
?>

<h2>Controle de Empréstimos</h2>
<div style="margin-bottom: 20px;">
    <a href="emprestimos.php?acao=novo"><button>Novo Empréstimo</button></a>
    <a href="emprestimos.php"><button>Listar Empréstimos</button></a>
</div>

<?php if ($acao === "novo"):

    $stmtUsuarios = $pdo->query("SELECT id, nome FROM usuarios ORDER BY nome");
    $usuarios = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC);

    $stmtEquipamentos = $pdo->query(
        "SELECT id, nome, patrimonio FROM equipamentos WHERE id NOT IN (SELECT equipamento_id FROM emprestimos WHERE status IN ('emprestado', 'atrasado')) ORDER BY nome",
    );
    $equipamentos = $stmtEquipamentos->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <form method="POST" action="emprestimos.php">
        <input type="hidden" name="acao" value="salvar">
        <div>
            <label>Usuário:</label>
            <select name="usuario_id" required>
                <option value="">Selecione um usuário</option>
                <?php foreach ($usuarios as $u): ?>
                    <option value="<?= htmlspecialchars(
                        $u["id"],
                    ) ?>"><?= htmlspecialchars($u["nome"]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Equipamento (Disponíveis):</label>
            <select name="equipamento_id" required>
                <option value="">Selecione um equipamento</option>
                <?php foreach ($equipamentos as $e): ?>
                    <option value="<?= htmlspecialchars(
                        $e["id"],
                    ) ?>"><?= htmlspecialchars(
    $e["nome"],
) ?> (Patrimônio: <?= htmlspecialchars($e["patrimonio"]) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Data de Empréstimo:</label>
            <input type="date" name="data_emprestimo" value="<?= date(
                "Y-m-d",
            ) ?>" required>
        </div>
        <div>
            <label>Data Prevista de Devolução:</label>
            <input type="date" name="data_prevista" required>
        </div>
        <button type="submit">Registrar Empréstimo</button>
    </form>
<?php
else:

    $busca = $_GET["busca"] ?? "";
    $filtro_status = $_GET["status"] ?? "";
    $usuario_id = $_GET["usuario_id"] ?? "";
    ?>
    <form method="GET" action="emprestimos.php" style="background: none; border: none; padding: 0;">
        <input type="text" name="busca" placeholder="Buscar usuário ou equipamento" value="<?= htmlspecialchars(
            $busca,
        ) ?>" style="width: 250px;">
        <select name="status" style="width: 150px;">
            <option value="">Todos os Status</option>
            <option value="emprestado" <?= $filtro_status === "emprestado"
                ? "selected"
                : "" ?>>Emprestado</option>
            <option value="atrasado" <?= $filtro_status === "atrasado"
                ? "selected"
                : "" ?>>Atrasado</option>
            <option value="devolvido" <?= $filtro_status === "devolvido"
                ? "selected"
                : "" ?>>Devolvido</option>
        </select>
        <?php if ($usuario_id): ?>
            <input type="hidden" name="usuario_id" value="<?= htmlspecialchars(
                $usuario_id,
            ) ?>">
        <?php endif; ?>
        <button type="submit">Filtrar</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Código</th>
                <th>Usuário</th>
                <th>Equipamento</th>
                <th>Data Empréstimo</th>
                <th>Data Prevista</th>
                <th>Data Devolução</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT emp.id, emp.data_emprestimo, emp.data_prevista, emp.data_devolucao, emp.status,
                           u.nome as usuario_nome, e.nome as equipamento_nome
                    FROM emprestimos emp
                    JOIN usuarios u ON emp.usuario_id = u.id
                    JOIN equipamentos e ON emp.equipamento_id = e.id
                    WHERE (u.nome LIKE :busca OR e.nome LIKE :busca)";

            $params = [":busca" => "%$busca%"];

            if ($filtro_status !== "") {
                $sql .= " AND emp.status = :status";
                $params[":status"] = $filtro_status;
            }

            if ($usuario_id !== "") {
                $sql .= " AND emp.usuario_id = :usuario_id";
                $params[":usuario_id"] = $usuario_id;
            }

            $sql .= " ORDER BY emp.id DESC";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?= htmlspecialchars($row["id"]) ?></td>
                    <td><?= htmlspecialchars($row["usuario_nome"]) ?></td>
                    <td><?= htmlspecialchars($row["equipamento_nome"]) ?></td>
                    <td><?= date(
                        "d/m/Y",
                        strtotime($row["data_emprestimo"]),
                    ) ?></td>
                    <td><?= date(
                        "d/m/Y",
                        strtotime($row["data_prevista"]),
                    ) ?></td>
                    <td><?= $row["data_devolucao"]
                        ? date("d/m/Y", strtotime($row["data_devolucao"]))
                        : "-" ?></td>
                    <td class="<?= htmlspecialchars(
                        $row["status"],
                    ) ?>"><?= ucfirst(htmlspecialchars($row["status"])) ?></td>
                    <td>
                        <?php if ($row["status"] !== "devolvido"): ?>
                            <form method="POST" action="emprestimos.php" style="display:inline; padding:0; border:none; background:none; margin:0;">
                                <input type="hidden" name="acao" value="devolver">
                                <input type="hidden" name="id" value="<?= htmlspecialchars(
                                    $row["id"],
                                ) ?>">
                                <button type="submit" onclick="return confirm('Confirmar devolução do equipamento?');" style="background:none; border:none; color: #007BFF; cursor:pointer; text-decoration:underline; padding:0; font-size: 16px;">Devolver</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile;
            ?>
        </tbody>
    </table>
<?php
endif; ?>

<?php require_once "footer.php"; ?>
