<?php
require 'db.php';

$msg = '';
$tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $pedido_id = (int) ($_POST['pedido_id'] ?? 0);
        $status_validos = ['em_preparo', 'pronto', 'entregue'];
        $status = $_POST['status'] ?? '';

        if ($pedido_id > 0 && in_array($status, $status_validos)) {
            $stmt = $conn->prepare("UPDATE pedidos SET status = ? WHERE id = ?");
            $stmt->bind_param('si', $status, $pedido_id);
            if ($stmt->execute()) {
                $msg = 'Status atualizado com sucesso.';
                $tipo = 'success';
            } else {
                $msg = 'Erro ao atualizar o status do pedido.';
                $tipo = 'danger';
            }
            $stmt->close();
        } else {
            $msg = 'Dados inválidos para atualização de status.';
            $tipo = 'danger';
        }
    } elseif ($action === 'delete_order') {
        $pedido_id = (int) ($_POST['pedido_id'] ?? 0);

        if ($pedido_id > 0) {
            $stmt = $conn->prepare("DELETE FROM pedidos WHERE id = ?");
            $stmt->bind_param('i', $pedido_id);
            if ($stmt->execute()) {
                $msg = 'Pedido excluído com sucesso.';
                $tipo = 'success';
            } else {
                $msg = 'Erro ao excluir o pedido.';
                $tipo = 'danger';
            }
            $stmt->close();
        } else {
            $msg = 'Pedido inválido para exclusão.';
            $tipo = 'danger';
        }
    }
}

$status_validos = ['em_preparo', 'pronto', 'entregue'];

$filtro_status = $_GET['filtro_status'] ?? '';
if (!in_array($filtro_status, $status_validos)) {
    $filtro_status = '';
}

$hoje = (isset($_GET['hoje']) && $_GET['hoje'] === '1') ? 1 : 0;

$ordem_raw = strtolower($_GET['ordem'] ?? 'desc');
$ordem = $ordem_raw === 'asc' ? 'ASC' : 'DESC';

$where = [];
$params = [];
$types = '';

if ($filtro_status !== '') {
    $where[] = 'p.status = ?';
    $params[] = $filtro_status;
    $types .= 's';
}

if ($hoje) {
    $where[] = 'DATE(p.data_pedido) = CURDATE()';
}

$sql = "SELECT p.id, p.nome_cliente, p.data_pedido, p.status,
               COALESCE(SUM(pi.quantidade * pi.preco_unitario), 0) AS total
        FROM pedidos p
        LEFT JOIN pedido_itens pi ON p.id = pi.pedido_id";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " GROUP BY p.id, p.nome_cliente, p.data_pedido, p.status";
$sql .= " ORDER BY p.data_pedido $ordem";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$pedidos = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$badge_map = [
    'em_preparo' => ['class' => 'bg-warning text-dark', 'label' => 'Em Preparo'],
    'pronto'     => ['class' => 'bg-primary',           'label' => 'Pronto'],
    'entregue'   => ['class' => 'bg-success',           'label' => 'Entregue'],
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
        .row-em_preparo {
            background-color: #fff8e1;
            border-left: 4px solid #fb8c00;
        }
        .row-pronto {
            background-color: #e3f2fd;
            border-left: 4px solid #1976d2;
        }
        .row-entregue {
            border-left: 4px solid transparent;
        }
        .table > tbody > tr > td:first-child {
            padding-left: 12px;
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
                    <a class="nav-link active fw-semibold" href="index.php">
                        <i class="bi bi-receipt me-1"></i>Pedidos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="produtos.php">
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

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h4 class="mb-0 fw-bold"><i class="bi bi-receipt me-2"></i>Pedidos</h4>
        <a href="pedidos.php" class="btn btn-warning fw-semibold">
            <i class="bi bi-plus-lg me-1"></i>Novo Pedido
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="filtro_status" class="form-label fw-semibold">Status</label>
                    <select name="filtro_status" id="filtro_status" class="form-select">
                        <option value="">Todos</option>
                        <option value="em_preparo" <?= $filtro_status === 'em_preparo' ? 'selected' : '' ?>>Em Preparo</option>
                        <option value="pronto"     <?= $filtro_status === 'pronto'     ? 'selected' : '' ?>>Pronto</option>
                        <option value="entregue"   <?= $filtro_status === 'entregue'   ? 'selected' : '' ?>>Entregue</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label for="ordem" class="form-label fw-semibold">Ordenação</label>
                    <select name="ordem" id="ordem" class="form-select">
                        <option value="desc" <?= $ordem_raw === 'desc' ? 'selected' : '' ?>>Mais recentes primeiro</option>
                        <option value="asc"  <?= $ordem_raw === 'asc'  ? 'selected' : '' ?>>Mais antigos primeiro</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <div class="d-flex align-items-center gap-3 pt-md-2">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="hoje" id="hoje" value="1" <?= $hoje ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="hoje">Somente hoje</label>
                        </div>
                        <button type="submit" class="btn btn-dark ms-auto">
                            <i class="bi bi-funnel me-1"></i>Filtrar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($pedidos)): ?>
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-info-circle-fill fs-5"></i>
            Nenhum pedido encontrado.
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Status</th>
                            <th>Total</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos as $pedido): ?>
                            <?php
                                $badge  = $badge_map[$pedido['status']] ?? ['class' => 'bg-secondary', 'label' => $pedido['status']];
                                $rowCss = 'row-' . $pedido['status'];
                                $data   = date('d/m/Y H:i', strtotime($pedido['data_pedido']));
                                $total  = number_format((float) $pedido['total'], 2, ',', '.');
                            ?>
                            <tr class="<?= $rowCss ?>">
                                <td class="fw-semibold text-muted">#<?= $pedido['id'] ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($pedido['nome_cliente']) ?></td>
                                <td class="text-nowrap"><?= $data ?></td>
                                <td>
                                    <span class="badge <?= $badge['class'] ?> rounded-pill px-3 py-2">
                                        <?= $badge['label'] ?>
                                    </span>
                                </td>
                                <td class="fw-semibold">R$ <?= $total ?></td>
                                <td class="text-center text-nowrap">
                                    <a href="pedidos.php?id=<?= $pedido['id'] ?>"
                                       class="btn btn-outline-info btn-sm me-1"
                                       title="Ver pedido">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    <button type="button"
                                            class="btn btn-outline-warning btn-sm me-1"
                                            title="Alterar status"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalStatus"
                                            data-id="<?= $pedido['id'] ?>"
                                            data-status="<?= $pedido['status'] ?>">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>

                                    <form method="POST" action="index.php" class="d-inline"
                                          onsubmit="return confirm('Confirmar exclusão do pedido?')">
                                        <input type="hidden" name="action" value="delete_order">
                                        <input type="hidden" name="pedido_id" value="<?= $pedido['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Excluir pedido">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<div class="modal fade" id="modalStatus" tabindex="-1" aria-labelledby="modalStatusLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="pedido_id" id="inputPedidoId">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title fw-bold" id="modalStatusLabel">
                        <i class="bi bi-arrow-clockwise me-2"></i>Atualizar Status
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="selectStatus" class="form-label fw-semibold">Novo status do pedido</label>
                    <select name="status" id="selectStatus" class="form-select">
                        <option value="em_preparo">Em Preparo</option>
                        <option value="pronto">Pronto</option>
                        <option value="entregue">Entregue</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning fw-semibold">
                        <i class="bi bi-check-lg me-1"></i>Atualizar Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('modalStatus').addEventListener('show.bs.modal', function (event) {
        var btn = event.relatedTarget;
        document.getElementById('inputPedidoId').value = btn.getAttribute('data-id');
        document.getElementById('selectStatus').value  = btn.getAttribute('data-status');
    });
</script>

</body>
</html>
