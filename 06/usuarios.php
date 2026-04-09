<?php
ob_start();
require_once "header.php";

$id = $_GET["id"] ?? null;
$acao = $_GET["acao"] ?? "listar";
$busca = $_GET["busca"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $post_acao = $_POST["acao"] ?? "";

    if ($post_acao === "salvar" || $post_acao === "atualizar") {
        $nome = trim($_POST["nome"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $telefone = trim($_POST["telefone"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $post_id = $_POST["id"] ?? null;

        if (empty($nome) || empty($email) || empty($telefone) || empty($tipo)) {
            $_SESSION["erro"] = "Todos os campos são obrigatórios.";
        } else {
            if ($post_acao === "salvar") {
                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios (nome, email, telefone, tipo) VALUES (?, ?, ?, ?)",
                );
                if ($stmt->execute([$nome, $email, $telefone, $tipo])) {
                    $_SESSION["msg"] = "Usuário cadastrado com sucesso!";
                } else {
                    $_SESSION["erro"] = "Erro ao cadastrar usuário.";
                }
            } elseif ($post_acao === "atualizar" && $post_id) {
                $stmt = $pdo->prepare(
                    "UPDATE usuarios SET nome = ?, email = ?, telefone = ?, tipo = ? WHERE id = ?",
                );
                if (
                    $stmt->execute([$nome, $email, $telefone, $tipo, $post_id])
                ) {
                    $_SESSION["msg"] = "Usuário atualizado com sucesso!";
                } else {
                    $_SESSION["erro"] = "Erro ao atualizar usuário.";
                }
            }
        }
        ob_end_clean();
        header("Location: usuarios.php");
        exit();
    } elseif ($post_acao === "excluir") {
        $post_id = $_POST["id"] ?? null;
        if ($post_id) {
            $stmt = $pdo->prepare(
                "SELECT count(*) FROM emprestimos WHERE usuario_id = ? AND status IN ('emprestado', 'atrasado')",
            );
            $stmt->execute([$post_id]);
            if ($stmt->fetchColumn() > 0) {
                $_SESSION["erro"] =
                    "Este usuário possui empréstimos ativos ou atrasados e não pode ser removido.";
            } else {
                $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
                if ($stmt->execute([$post_id])) {
                    $_SESSION["msg"] = "Usuário removido com sucesso!";
                } else {
                    $_SESSION["erro"] = "Erro ao remover usuário.";
                }
            }
        }
        ob_end_clean();
        header("Location: usuarios.php");
        exit();
    }
}

$usuario = null;
if ($acao === "editar" && $id) {
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<h2><?= $usuario ? "Editar" : "Cadastrar" ?> Usuário</h2>
<form method="POST" action="usuarios.php">
    <input type="hidden" name="acao" value="<?= $usuario
        ? "atualizar"
        : "salvar" ?>">
    <?php if ($usuario): ?>
        <input type="hidden" name="id" value="<?= htmlspecialchars(
            $usuario["id"],
        ) ?>">
    <?php endif; ?>

    <div>
        <label>Nome Completo:</label>
        <input type="text" name="nome" value="<?= htmlspecialchars(
            $usuario["nome"] ?? "",
        ) ?>" required>
    </div>
    <div>
        <label>E-mail:</label>
        <input type="email" name="email" value="<?= htmlspecialchars(
            $usuario["email"] ?? "",
        ) ?>" required>
    </div>
    <div>
        <label>Telefone:</label>
        <input type="text" name="telefone" value="<?= htmlspecialchars(
            $usuario["telefone"] ?? "",
        ) ?>" required>
    </div>
    <div>
        <label>Tipo de Usuário:</label>
        <select name="tipo" required>
            <option value="">Selecione</option>
            <option value="aluno" <?= ($usuario["tipo"] ?? "") === "aluno"
                ? "selected"
                : "" ?>>Aluno</option>
            <option value="professor" <?= ($usuario["tipo"] ?? "") ===
            "professor"
                ? "selected"
                : "" ?>>Professor</option>
        </select>
    </div>
    <button type="submit">Salvar</button>
    <?php if ($usuario): ?>
        <a href="usuarios.php" style="margin-left: 10px; display: inline-block; padding: 8px 15px; background: #6c757d; color: white; text-decoration: none;">Cancelar</a>
    <?php endif; ?>
</form>

<h2>Lista de Usuários</h2>
<form method="GET" action="usuarios.php" style="background: none; border: none; padding: 0; margin-bottom: 20px;">
    <input type="text" name="busca" placeholder="Buscar por nome" value="<?= htmlspecialchars(
        $busca,
    ) ?>">
    <button type="submit">Buscar</button>
</form>

<table>
    <thead>
        <tr>
            <th>Código</th>
            <th>Nome</th>
            <th>E-mail</th>
            <th>Telefone</th>
            <th>Tipo</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $stmt = $pdo->prepare(
            "SELECT * FROM usuarios WHERE nome LIKE ? ORDER BY id DESC",
        );
        $stmt->execute(["%" . $busca . "%"]);
        while ($u = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
        <tr>
            <td><?= $u["id"] ?></td>
            <td><?= htmlspecialchars($u["nome"]) ?></td>
            <td><?= htmlspecialchars($u["email"]) ?></td>
            <td><?= htmlspecialchars($u["telefone"]) ?></td>
            <td><?= ucfirst(htmlspecialchars($u["tipo"])) ?></td>
            <td>
                <a href="usuarios.php?acao=editar&id=<?= $u[
                    "id"
                ] ?>">Editar</a> |
                <form method="POST" action="usuarios.php" style="display:inline; padding:0; border:none; background:none; margin:0;">
                    <input type="hidden" name="acao" value="excluir">
                    <input type="hidden" name="id" value="<?= $u["id"] ?>">
                    <button type="submit" onclick="return confirm('Tem certeza que deseja remover este usuário?');" style="background:none; border:none; color: #007BFF; cursor:pointer; text-decoration:underline; padding:0; font-size: 16px;">Remover</button>
                </form> |
                <a href="emprestimos.php?usuario_id=<?= $u[
                    "id"
                ] ?>">Histórico</a>
            </td>
        </tr>
        <?php endwhile;
        ?>
    </tbody>
</table>

<?php require_once "footer.php"; ?>
