<?php
require "db.php";

$msg = "";
$tipo = "";
$pedido_id = (int) ($_GET["id"] ?? 0);
$pedido = null;
$itens = [];
$total = 0.0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "create_order") {
        $nome_cliente = trim($_POST["nome_cliente"] ?? "");

        if ($nome_cliente === "") {
            $msg = "O nome do cliente é obrigatório.";
            $tipo = "danger";
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO pedidos (nome_cliente) VALUES (?)",
            );
            $stmt->bind_param("s", $nome_cliente);
            if ($stmt->execute()) {
                $novo_id = $conn->insert_id;
                $stmt->close();
                header("Location: pedidos.php?id={$novo_id}&novo=1");
                exit();
            } else {
                $msg = "Erro ao criar o pedido.";
                $tipo = "danger";
            }
            $stmt->close();
        }
    } elseif ($action === "add_item") {
        $pedido_id_form = (int) ($_POST["pedido_id_form"] ?? 0);
        $produto_ids = $_POST["produto_id"] ?? [];
        $quantidades = $_POST["quantidade"] ?? [];
        $pedido_id = $pedido_id_form;

        if (
            $pedido_id_form > 0 &&
            is_array($produto_ids) &&
            count($produto_ids) > 0
        ) {
            $inseridos = 0;
            $erros = 0;

            $stmt_preco = $conn->prepare(
                "SELECT preco FROM produtos WHERE id = ?",
            );
            $stmt_insert = $conn->prepare(
                "INSERT INTO pedido_itens (pedido_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)",
            );

            foreach ($produto_ids as $idx => $pid) {
                $pid = (int) $pid;
                $qtd = (int) ($quantidades[$idx] ?? 0);
                if ($pid <= 0 || $qtd <= 0) {
                    continue;
                }

                $stmt_preco->bind_param("i", $pid);
                $stmt_preco->execute();
                $prod_row = $stmt_preco->get_result()->fetch_assoc();

                if (!$prod_row) {
                    $erros++;
                    continue;
                }

                $preco_unit = (float) $prod_row["preco"];
                $stmt_insert->bind_param(
                    "iiid",
                    $pedido_id_form,
                    $pid,
                    $qtd,
                    $preco_unit,
                );
                if ($stmt_insert->execute()) {
                    $inseridos++;
                } else {
                    $erros++;
                }
            }

            $stmt_preco->close();
            $stmt_insert->close();

            if ($inseridos > 0) {
                $msg =
                    $inseridos === 1
                        ? "Item adicionado ao pedido!"
                        : "{$inseridos} itens adicionados ao pedido!";
                $tipo = "success";
                if ($erros > 0) {
                    $msg .= " ({$erros} linha(s) ignorada(s) por dados inválidos)";
                }
            } else {
                $msg =
                    "Nenhum item válido para adicionar. Verifique os campos.";
                $tipo = "danger";
            }
        } else {
            $msg = "Dados inválidos para adicionar itens.";
            $tipo = "danger";
        }
    } elseif ($action === "remove_item") {
        $item_id = (int) ($_POST["item_id"] ?? 0);
        $pedido_id_form = (int) ($_POST["pedido_id_form"] ?? 0);

        if ($item_id > 0) {
            $stmt = $conn->prepare("DELETE FROM pedido_itens WHERE id = ?");
            $stmt->bind_param("i", $item_id);
            $stmt->execute();
            $stmt->close();
            $msg = "Item removido.";
            $tipo = "success";
        }
        $pedido_id = $pedido_id_form;
    }
}

if ($pedido_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM pedidos WHERE id = ?");
    $stmt->bind_param("i", $pedido_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pedido = $result->fetch_assoc();
    $stmt->close();

    if ($pedido) {
        $stmt = $conn->prepare("
            SELECT pi.id, pi.quantidade, pi.preco_unitario,
                   p.nome AS produto_nome
            FROM pedido_itens pi
            JOIN produtos p ON pi.produto_id = p.id
            WHERE pi.pedido_id = ?
            ORDER BY pi.id
        ");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $itens = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($itens as $item) {
            $total +=
                (float) $item["quantidade"] * (float) $item["preco_unitario"];
        }
    }
}

$stmt = $conn->prepare("SELECT id, nome, preco FROM produtos ORDER BY nome");
$stmt->execute();
$result = $stmt->get_result();
$produtos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (($_ = $_GET["novo"] ?? "") === "1" && $msg === "") {
    $msg = "Pedido criado! Adicione os itens abaixo.";
    $tipo = "success";
}

$badge_map = [
    "em_preparo" => [
        "class" => "bg-warning text-dark",
        "label" => "Em Preparo",
    ],
    "pronto" => ["class" => "bg-primary", "label" => "Pronto"],
    "entregue" => ["class" => "bg-success", "label" => "Entregue"],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos — Lanchonete</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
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
                    <a class="nav-link fw-semibold" href="produtos.php">
                        <i class="bi bi-box-seam me-1"></i>Produtos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $pedido_id === 0
                        ? "active"
                        : "" ?>" href="pedidos.php">
                        <i class="bi bi-plus-circle me-1"></i>Novo Pedido
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">

    <?php if ($msg !== ""): ?>
        <div class="alert alert-<?= htmlspecialchars(
            $tipo,
        ) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pedido_id === 0): ?>

        <div class="row">
            <div class="col-md-6 offset-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-warning text-dark fw-bold py-3">
                        <i class="bi bi-plus-circle me-2"></i>Novo Pedido
                    </div>
                    <div class="card-body">
                        <form method="POST" action="pedidos.php">
                            <input type="hidden" name="action" value="create_order">
                            <div class="mb-4">
                                <label for="nome_cliente" class="form-label fw-semibold">
                                    Nome do Cliente <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       class="form-control"
                                       id="nome_cliente"
                                       name="nome_cliente"
                                       required
                                       autofocus
                                       placeholder="Ex: João Silva"
                                       maxlength="100">
                            </div>
                            <button type="submit" class="btn btn-warning fw-semibold w-100">
                                <i class="bi bi-plus-circle me-1"></i>Criar Pedido
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($pedido !== null): ?>

        <div class="row g-4">

            <div class="col-md-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-dark text-white py-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span class="fw-bold">
                                <i class="bi bi-receipt me-2"></i>Pedido #<?= (int) $pedido[
                                    "id"
                                ] ?> — <?= htmlspecialchars(
     $pedido["nome_cliente"],
 ) ?>
                            </span>
                            <?php $badge = $badge_map[$pedido["status"]] ?? [
                                "class" => "bg-secondary",
                                "label" => $pedido["status"],
                            ]; ?>
                            <span class="badge <?= $badge[
                                "class"
                            ] ?> rounded-pill px-3 py-2">
                                <?= $badge["label"] ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">
                            <i class="bi bi-calendar-event me-1"></i>
                            <?= date(
                                "d/m/Y H:i",
                                strtotime($pedido["data_pedido"]),
                            ) ?>
                        </p>
                        <hr>

                        <?php if (empty($itens)): ?>
                            <div class="alert alert-info d-flex align-items-center gap-2 mb-0">
                                <i class="bi bi-info-circle-fill fs-5"></i>
                                Nenhum item adicionado ainda.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Produto</th>
                                            <th class="text-center">Qtd</th>
                                            <th class="text-end">Preço Unit.</th>
                                            <th class="text-end">Subtotal</th>
                                            <th class="text-center">Remover</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($itens as $item): ?>
                                            <?php $subtotal =
                                                (float) $item["quantidade"] *
                                                (float) $item[
                                                    "preco_unitario"
                                                ]; ?>
                                            <tr>
                                                <td class="fw-semibold"><?= htmlspecialchars(
                                                    $item["produto_nome"],
                                                ) ?></td>
                                                <td class="text-center"><?= (int) $item[
                                                    "quantidade"
                                                ] ?></td>
                                                <td class="text-end text-nowrap">R$ <?= number_format(
                                                    (float) $item[
                                                        "preco_unitario"
                                                    ],
                                                    2,
                                                    ",",
                                                    ".",
                                                ) ?></td>
                                                <td class="text-end text-nowrap fw-semibold">R$ <?= number_format(
                                                    $subtotal,
                                                    2,
                                                    ",",
                                                    ".",
                                                ) ?></td>
                                                <td class="text-center">
                                                    <form method="POST" action="pedidos.php"
                                                          onsubmit="return confirm('Remover item?')">
                                                        <input type="hidden" name="action" value="remove_item">
                                                        <input type="hidden" name="item_id" value="<?= (int) $item[
                                                            "id"
                                                        ] ?>">
                                                        <input type="hidden" name="pedido_id_form" value="<?= $pedido_id ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Remover item">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="3" class="text-end fw-bold">Total:</td>
                                            <td class="text-end text-nowrap fw-bold">R$ <?= number_format(
                                                $total,
                                                2,
                                                ",",
                                                ".",
                                            ) ?></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>

                        <div class="mt-3">
                            <a href="index.php" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-arrow-left me-1"></i>Voltar aos Pedidos
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-warning text-dark fw-bold py-3">
                        <i class="bi bi-cart-plus me-2"></i>Adicionar Item
                    </div>
                    <div class="card-body">
                        <?php if (empty($produtos)): ?>
                            <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-info-circle-fill fs-5"></i>
                                Nenhum produto cadastrado.
                            </div>
                            <a href="produtos.php" class="btn btn-outline-warning btn-sm">
                                <i class="bi bi-plus-lg me-1"></i>Cadastrar Produtos
                            </a>
                        <?php else: ?>
                        <form method="POST" action="pedidos.php" id="formItens">
                            <input type="hidden" name="action" value="add_item">
                            <input type="hidden" name="pedido_id_form" value="<?= $pedido_id ?>">

                            <div class="row g-1 mb-1 px-1 d-none d-sm-flex">
                                <div class="col-7 text-muted small fw-semibold">Produto</div>
                                <div class="col-3 text-muted small fw-semibold">Qtd</div>
                                <div class="col-2"></div>
                            </div>

                            <div id="linhasItens">
                                <div class="linha-item row g-2 mb-2 align-items-center">
                                    <div class="col-7">
                                        <select name="produto_id[]" class="form-select form-select-sm">
                                            <?php foreach (
                                                $produtos
                                                as $prod
                                            ): ?>
                                                <option value="<?= (int) $prod[
                                                    "id"
                                                ] ?>">
                                                    <?= htmlspecialchars(
                                                        $prod["nome"],
                                                    ) ?> — R$ <?= number_format(
     (float) $prod["preco"],
     2,
     ",",
     ".",
 ) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <input type="number" name="quantidade[]" class="form-control form-control-sm" min="1" value="1">
                                    </div>
                                    <div class="col-2">
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-remover-linha w-100" title="Remover linha" disabled>
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <button type="button" id="btnAddLinha" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i>Nova linha
                                </button>
                            </div>

                            <button type="submit" class="btn btn-success fw-semibold w-100">
                                <i class="bi bi-cart-plus me-1"></i>Adicionar ao Pedido
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

    <?php else: ?>

        <div class="alert alert-danger d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            Pedido não encontrado.
            <a href="index.php" class="ms-2 alert-link">Voltar aos Pedidos</a>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($produtos) && $pedido_id > 0 && $pedido !== null): ?>
<script>
(function () {
    var container = document.getElementById('linhasItens');
    var btnAdd    = document.getElementById('btnAddLinha');
    if (!container || !btnAdd) return;

    function atualizarBotoes() {
        var linhas = container.querySelectorAll('.linha-item');
        linhas.forEach(function (linha) {
            var btn = linha.querySelector('.btn-remover-linha');
            btn.disabled = linhas.length === 1;
        });
    }

    btnAdd.addEventListener('click', function () {
        var modelo = container.querySelector('.linha-item');
        var clone  = modelo.cloneNode(true);
        clone.querySelector('input[type="number"]').value = 1;
        container.appendChild(clone);
        atualizarBotoes();
    });

    container.addEventListener('click', function (e) {
        var btn = e.target.closest('.btn-remover-linha');
        if (!btn || btn.disabled) return;
        btn.closest('.linha-item').remove();
        atualizarBotoes();
    });
})();
</script>
<?php endif; ?>
</body>
</html>
