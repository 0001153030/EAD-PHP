<?php
require_once "config.php";

$mensagem = "";
$tipo_mensagem = "";

$editando = false;
$id_produto = "";
$codigo = "";
$nome = "";
$descricao = "";
$preco = "";
$quantidade = "";

$limite_baixo_estoque = 10;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cadastrar"])) {
    $codigo = trim($_POST["codigo"]);
    $nome = trim($_POST["nome"]);
    $descricao = trim($_POST["descricao"]);
    $preco = str_replace(",", ".", trim($_POST["preco"]));
    $quantidade = trim($_POST["quantidade"]);

    if (empty($codigo) || empty($nome) || $preco === "" || $quantidade === "") {
        $mensagem =
            "Todos os campos obrigatórios (Código, Nome, Preço, Quantidade) devem ser preenchidos.";
        $tipo_mensagem = "danger";
    } elseif (!is_numeric($preco) || !is_numeric($quantidade)) {
        $mensagem = "Preço e Quantidade devem ser valores numéricos válidos.";
        $tipo_mensagem = "danger";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO produtos (codigo, nome, descricao, preco, quantidade) VALUES (?, ?, ?, ?, ?)",
            );
            $stmt->execute([$codigo, $nome, $descricao, $preco, $quantidade]);
            $mensagem = "Produto cadastrado com sucesso!";
            $tipo_mensagem = "success";
            $codigo = $nome = $descricao = $preco = $quantidade = "";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $mensagem = "Erro: Já existe um produto com este código.";
            } else {
                $mensagem = "Erro ao cadastrar produto: " . $e->getMessage();
            }
            $tipo_mensagem = "danger";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["atualizar"])) {
    $id_produto = $_POST["id"];
    $codigo = trim($_POST["codigo"]);
    $nome = trim($_POST["nome"]);
    $descricao = trim($_POST["descricao"]);
    $preco = str_replace(",", ".", trim($_POST["preco"]));
    $quantidade = trim($_POST["quantidade"]);

    if (empty($codigo) || empty($nome) || $preco === "" || $quantidade === "") {
        $mensagem = "Preencha todos os campos obrigatórios.";
        $tipo_mensagem = "danger";
        $editando = true;
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE produtos SET codigo = ?, nome = ?, descricao = ?, preco = ?, quantidade = ? WHERE id = ?",
            );
            $stmt->execute([
                $codigo,
                $nome,
                $descricao,
                $preco,
                $quantidade,
                $id_produto,
            ]);
            $mensagem = "Produto atualizado com sucesso!";
            $tipo_mensagem = "success";
            $codigo = $nome = $descricao = $preco = $quantidade = $id_produto =
                "";
            $editando = false;
        } catch (PDOException $e) {
            $mensagem = "Erro ao atualizar produto: " . $e->getMessage();
            $tipo_mensagem = "danger";
            $editando = true;
        }
    }
}

if (isset($_GET["excluir"])) {
    $id_excluir = $_GET["excluir"];
    try {
        $stmt = $pdo->prepare("UPDATE produtos SET ativo = FALSE WHERE id = ?");
        $stmt->execute([$id_excluir]);
        $mensagem = "Produto excluído com sucesso!";
        $tipo_mensagem = "success";
        header(
            "Location: index.php?msg=" .
                urlencode($mensagem) .
                "&tipo=" .
                urlencode($tipo_mensagem),
        );
        exit();
    } catch (PDOException $e) {
        $mensagem = "Erro ao excluir produto.";
        $tipo_mensagem = "danger";
    }
}

if (isset($_GET["editar"])) {
    $id_produto = $_GET["editar"];
    $stmt = $pdo->prepare(
        "SELECT * FROM produtos WHERE id = ? AND ativo = TRUE",
    );
    $stmt->execute([$id_produto]);
    $produto_editar = $stmt->fetch();

    if ($produto_editar) {
        $editando = true;
        $codigo = $produto_editar["codigo"];
        $nome = $produto_editar["nome"];
        $descricao = $produto_editar["descricao"];
        $preco = $produto_editar["preco"];
        $quantidade = $produto_editar["quantidade"];
    }
}

if (isset($_GET["msg"]) && isset($_GET["tipo"])) {
    $mensagem = htmlspecialchars($_GET["msg"]);
    $tipo_mensagem = htmlspecialchars($_GET["tipo"]);
}

$busca = $_GET["busca"] ?? "";

if (!empty($busca)) {
    $stmt = $pdo->prepare(
        "SELECT * FROM produtos WHERE nome LIKE ? AND ativo = TRUE ORDER BY id DESC",
    );
    $stmt->execute(["%$busca%"]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM produtos WHERE ativo = TRUE ORDER BY id DESC",
    );
}
$produtos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Controle de Produtos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h1 class="text-center mb-4"><i class="fa-solid fa-store"></i> Controle de Estoque da Loja</h1>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipo_mensagem ?> alert-dismissible fade show" role="alert">
            <?= $mensagem ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <?= $editando
                            ? "Atualizar Produto"
                            : "Cadastrar Novo Produto" ?>
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="index.php">
                        <?php if ($editando): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars(
                                $id_produto,
                            ) ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="codigo" class="form-label">Código (SKU) *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="<?= htmlspecialchars(
                                $codigo,
                            ) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="nome" class="form-label">Nome do Produto *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= htmlspecialchars(
                                $nome,
                            ) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea class="form-control" id="descricao" name="descricao" rows="2"><?= htmlspecialchars(
                                $descricao,
                            ) ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="preco" class="form-label">Preço (R$) *</label>
                                <input type="number" step="0.01" class="form-control" id="preco" name="preco" value="<?= htmlspecialchars(
                                    $preco,
                                ) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="quantidade" class="form-label">Quantidade *</label>
                                <input type="number" class="form-control" id="quantidade" name="quantidade" value="<?= htmlspecialchars(
                                    $quantidade,
                                ) ?>" required>
                            </div>
                        </div>
                        <div class="d-grid gap-2">
                            <?php if ($editando): ?>
                                <button type="submit" name="atualizar" class="btn btn-warning"><i class="fa-solid fa-pen"></i> Atualizar Produto</button>
                                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                            <?php else: ?>
                                <button type="submit" name="cadastrar" class="btn btn-success"><i class="fa-solid fa-plus"></i> Cadastrar Produto</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Produtos Cadastrados</h5>
                    <form class="d-flex" method="GET" action="index.php">
                        <input class="form-control form-control-sm me-2" type="search" name="busca" placeholder="Buscar por nome..." aria-label="Search" value="<?= htmlspecialchars(
                            $busca,
                        ) ?>">
                        <button class="btn btn-outline-light btn-sm" type="submit"><i class="fa-solid fa-search"></i></button>
                        <?php if (!empty($busca)): ?>
                            <a href="index.php" class="btn btn-outline-danger btn-sm ms-2" title="Limpar Busca"><i class="fa-solid fa-times"></i></a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Nome</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($produtos) > 0): ?>
                                <?php foreach ($produtos as $p): ?>
                                    <?php $baixo_estoque =
                                        $p["quantidade"] <
                                        $limite_baixo_estoque; ?>
                                    <tr class="<?= $baixo_estoque
                                        ? "table-warning"
                                        : "" ?>">
                                        <td><?= htmlspecialchars(
                                            $p["codigo"],
                                        ) ?></td>
                                        <td>
                                            <?= htmlspecialchars(
                                                $p["nome"],
                                            ) ?><br>
                                            <small class="text-muted"><?= htmlspecialchars(
                                                $p["descricao"],
                                            ) ?></small>
                                        </td>
                                        <td>R$ <?= number_format(
                                            $p["preco"],
                                            2,
                                            ",",
                                            ".",
                                        ) ?></td>
                                        <td>
                                            <?php if ($baixo_estoque): ?>
                                                <span class="badge bg-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars(
                                                    $p["quantidade"],
                                                ) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success"><?= htmlspecialchars(
                                                    $p["quantidade"],
                                                ) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <a href="index.php?editar=<?= $p[
                                                "id"
                                            ] ?>" class="btn btn-sm btn-primary" title="Editar"><i class="fa-solid fa-edit"></i></a>
                                            <a href="index.php?excluir=<?= $p[
                                                "id"
                                            ] ?>" class="btn btn-sm btn-danger" title="Excluir" onclick="return confirm('Tem certeza que deseja excluir o produto <?= htmlspecialchars(
    $p["nome"],
) ?>?');"><i class="fa-solid fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        Nenhum produto encontrado.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-3 text-muted small">
                Produtos com destaque em <span class="badge bg-danger">vermelho</span> / fundo amarelado estão com estoque baixo (menor que <?= $limite_baixo_estoque ?> unidades).
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
