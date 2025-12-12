<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$pdo = require __DIR__ . '/../../src/config/pdo.php';

// Verificar vendedor
$stmt = $pdo->prepare("SELECT is_seller FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_seller']) exit("Acesso negado.");

// Buscar produtos
$products = $pdo->query("
    SELECT id, name, stock
    FROM products
    ORDER BY name
")->fetchAll();

// Processar movimentação
$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $productId = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $type = $_POST['movement_type']; // in | out

    if ($qty <= 0) {
        $errors[] = "Quantidade inválida.";
    }

    if ($type === 'out') {
        // Verifica estoque atual
        $st = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $st->execute([$productId]);
        $current = (int)$st->fetchColumn();

        if ($qty > $current) {
            $errors[] = "Retirada maior que estoque disponível.";
        }
    }

    if (empty($errors)) {
        // 1) Registrar movimento
        $mov = $pdo->prepare("
            INSERT INTO stock_movements (product_id, seller_id, quantity, movement_type)
            VALUES (?, ?, ?, ?)
        ");
        $mov->execute([$productId, $_SESSION['user_id'], $qty, $type]);

        // 2) Atualizar estoque
        if ($type === 'in') {
            $upd = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        } else {
            $upd = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        }
        $upd->execute([$qty, $productId]);

        $success = "Movimentação registrada com sucesso!";
    }
}

require __DIR__ . '/../includes/header.php';
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Controle de estoque</title>
    <link rel="stylesheet" href="../src/css/global.css">
    <link rel="stylesheet" href="../src/css/register.css">
</head>
<body>

<div class="container register-page">
    <div class="register-card">
        <h2 class="register-title">Controle de Estoque</h2>

        <?php if ($success): ?>
            <div class="success" style="color:green; margin-bottom:10px;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="errors" style="color:#b00020; margin-bottom:12px;">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Produto</label>
            <select name="product_id" required>
                <?php foreach ($products as $p): ?>
                    <option value="<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['name']) ?> (Estoque: <?= $p['stock'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Quantidade</label>
            <input type="number" name="quantity" min="1" required>

            <label>Operação</label>
            <select name="movement_type">
                <option value="in">Abastecimento (+)</option>
                <option value="out">Retirada (-)</option>
            </select>

            <button class="btn btn-primary" type="submit">Registrar</button>
        </form>

    </div>
</div>

</body>
</html>
