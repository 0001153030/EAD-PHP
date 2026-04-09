<?php
require 'db.php';

$msg = '';
$tipo = '';
$edit_id = (int)($_GET['edit'] ?? 0);
$edit_produto = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $preco_raw = str_replace(',', '.', trim($_POST['preco'] ?? ''));

        if ($nome === '') {
            $msg = 'O nome do produto é obrigatório.';
            $tipo = 'danger';
        } elseif (!is_numeric($preco_raw) || (float)$preco_raw <= 0) {
            $msg = 'Informe um preço válido maior que zero.';
            $tipo = 'danger';
        } else {
            $preco = (float)$preco_raw;
            $stmt = $conn->prepare("INSERT INTO produtos (nome, descricao, preco) VALUES (?, ?, ?)");
            $stmt->bind_param('ssd', $nome, $descricao, $preco);
            if ($stmt->execute()) {
                $msg = 'Produto cadastrado com sucesso.';
                $tipo = 'success';
            } else {
                $msg = 'Erro ao cadastrar o produto.';
                $tipo = 'danger';
            }
            $stmt->close();
        }
    } elseif ($action === 'update') {
        $produto_id = (int)($_POST['produto_id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $preco_raw = str_replace(',', '.', trim($_POST['preco'] ?? ''));

        if ($nome === '') {
            $msg = 'O nome do produto é obrigatório.';
            $tipo = 'danger';
        } elseif (!is_numeric($preco_raw) || (float)$preco_raw <= 0) {
            $msg = 'Informe um preço válido maior que zero.';
            $tipo = 'danger';
        } else {
            $preco = (float)$preco_raw;
            $stmt = $conn->prepare("UPDATE produtos SET nome = ?, descricao = ?, preco = ? WHERE id = ?");
            $stmt->bind_param('ssdi', $nome, $descricao, $preco, $produto_id);
            if ($stmt->execute()) {
                $msg = 'Produto atualizado com sucesso.';
                $tipo = 'success';
                $edit_id = 0;
            } else {
                $msg = 'Erro ao atualizar o produto.';
                $tipo = 'danger';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $produto_id = (int)($_POST['produto_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM produtos WHERE id = ?");
        $stmt->bind_param('i', $produto_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $msg = 'Produto removido com sucesso.';
                $tipo = 'success';
            } else {
                $msg = 'Produto não encontrado.';
                $tipo = 'warning';
            }
        } else {
            if ($conn->errno === 1451) {
                $msg = 'Produto não pode ser removido pois está vinculado a pedidos.';
            } else {
                $msg = 'Erro ao remover o produto.';
            }
            $tipo = 'warning';
        }
        $stmt->close();
    }
}

if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->bind_param('i', $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_produto = $result->fetch_assoc();
    $stmt->close();
}

$stmt = $conn->prepare("SELECT * FROM produtos ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
$produtos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos — Lanchonete</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .desc-cell {
            max-width: 200px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-warning bg-warning shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold fs-5" href="index.php">🍔 Lanchonete</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="index.php">
                        <i class="bi bi-receipt me-1"></i>Pedidos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active fw-semibold" href="produtos.php">
                        <i class="bi bi-box-seam me-1"></i>Produtos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pedidos.php">
                        <i class="bi bi-plus-circle me-1"></i>Novo Pedido
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">

    <?php if ($msg !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($tipo) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white d-flex align-items-center justify-content-between py-3">
                    <span class="fw-bold fs-6">
                        <i class="bi bi-box-seam me-2"></i>Produtos Cadastrados
                    </span>
                    <span class="badge bg-warning text-dark fs-6 px-3"><?= count($produtos) ?></span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($produtos)): ?>
                        <div class="alert alert-info m-3 d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            Nenhum produto cadastrado.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Nome</th>
                                        <th>Descrição</th>
                                        <th>Preço</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($produtos as $produto): ?>
                                        <tr class="<?= $edit_id === (int)$produto['id'] ? 'table-warning' : '' ?>">
                                            <td class="fw-semibold text-muted"><?= (int)$produto['id'] ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($produto['nome']) ?></td>
                                            <td class="desc-cell">
                                                <span class="d-block text-truncate" title="<?= htmlspecialchars($produto['descricao'] ?? '') ?>">
                                                    <?= htmlspecialchars($produto['descricao'] ?? '—') ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">R$ <?= number_format((float)$produto['preco'], 2, ',', '.') ?></td>
                                            <td class="text-center text-nowrap">
                                                <a href="?edit=<?= (int)$produto['id'] ?>"
                                                   class="btn btn-outline-warning btn-sm me-1"
                                                   title="Editar produto">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form method="POST" action="produtos.php" class="d-inline"
                                                      onsubmit="return confirm('Confirmar exclusão do produto?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir produto">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-warning text-dark fw-bold py-3">
                    <i class="bi bi-<?= $edit_produto ? 'pencil-square' : 'plus-circle' ?> me-2"></i>
                    <?= $edit_produto ? 'Editar Produto' : 'Novo Produto' ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="produtos.php">
                        <input type="hidden" name="action" value="<?= $edit_produto ? 'update' : 'create' ?>">
                        <?php if ($edit_produto): ?>
                            <input type="hidden" name="produto_id" value="<?= (int)$edit_produto['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="nome" class="form-label fw-semibold">Nome <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="nome"
                                   name="nome"
                                   maxlength="100"
                                   required
                                   value="<?= htmlspecialchars($edit_produto['nome'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label for="descricao" class="form-label fw-semibold">Descrição</label>
                            <textarea class="form-control"
                                      id="descricao"
                                      name="descricao"
                                      rows="3"><?= htmlspecialchars($edit_produto['descricao'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="preco" class="form-label fw-semibold">Preço (R$) <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control"
                                   id="preco"
                                   name="preco"
                                   placeholder="Ex: 12,90"
                                   value="<?= $edit_produto ? number_format((float)$edit_produto['preco'], 2, ',', '.') : '' ?>">
                        </div>

                        <?php if ($edit_produto): ?>
                            <div class="d-flex gap-2">
                                <a href="produtos.php" class="btn btn-secondary w-50">
                                    <i class="bi bi-x-lg me-1"></i>Cancelar
                                </a>
                                <button type="submit" class="btn btn-warning fw-semibold w-50">
                                    <i class="bi bi-check-lg me-1"></i>Salvar Alterações
                                </button>
                            </div>
                        <?php else: ?>
                            <button type="submit" class="btn btn-warning fw-semibold w-100">
                                <i class="bi bi-plus-lg me-1"></i>Cadastrar Produto
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
