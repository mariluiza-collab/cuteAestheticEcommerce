<?php
// garantir sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// bloquear se não estiver logado
if (empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$pdo = require __DIR__ . '/../../src/config/pdo.php';

// verificar se usuário é vendedor
$stmt = $pdo->prepare("SELECT is_seller FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_seller']) {
    echo "<h2 style='padding:20px;color:#b00'>Acesso negado: você não é vendedor.</h2>";
    exit;
}

// buscar produtos (depois você pode filtrar por seller_id, se tiver essa coluna)
$productsStmt = $pdo->query("
    SELECT id, name, description, price, image_path, created_at, is_active
    FROM products
    ORDER BY created_at DESC
");
$products = $productsStmt->fetchAll();

// carregar header
require __DIR__ . '/../includes/header.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meus produtos – MaryLand Store</title>
    <link rel="stylesheet" href="../src/css/global.css">
    <link rel="stylesheet" href="../src/css/products.css">
    <link rel="stylesheet" href="../src/css/product-page.css">
</head>
<body>

<main class="container products-page">
  <div class="products-header">
    <h1 class="products-title">Meus produtos</h1>
    <a class="btn btn-primary" href="add-product.php">+ Adicionar produto</a>
  </div>

  <?php if (empty($products)): ?>
    <p class="products-empty">
      Você ainda não cadastrou nenhum produto.
      <a href="add-product.php">Adicionar o primeiro</a>
    </p>
  <?php else: ?>
    <div class="products-grid">
      <?php foreach ($products as $p): ?>
        <article class="product-card">

          <?php if (!empty($p['image_path'])): ?>
            <div class="product-image-wrapper">
              <img
                src="../<?= htmlspecialchars($p['image_path'], ENT_QUOTES); ?>"
                alt="<?= htmlspecialchars($p['name'], ENT_QUOTES); ?>"
                class="product-image"
              >
            </div>
          <?php endif; ?>

          <h2 class="product-name">
            <a href="../product.php?id=<?= (int)$p['id']; ?>" class="product-link">
              <?= htmlspecialchars($p['name'], ENT_QUOTES); ?>
            </a>
          </h2>

          <?php if (!empty($p['description'])): ?>
            <p class="product-description">
              <?= nl2br(htmlspecialchars($p['description'], ENT_QUOTES)); ?>
            </p>
          <?php endif; ?>

          <div class="product-footer">
            <span class="product-price">
              R$ <?= number_format($p['price'], 2, ',', '.'); ?>
            </span>

            <div class="product-actions">
              <?php if (!empty($p['is_active'])): ?>
                <span class="product-status status-active">
                  Ativo na loja
                </span>
                <a
                  href="toggle-product.php?id=<?= (int)$p['id']; ?>"
                  class="toggle-btn"
                >
                  Retirar da exposição
                </a>
              <?php else: ?>
                <span class="product-status status-inactive">
                  Oculto da loja
                </span>
                <a
                  href="toggle-product.php?id=<?= (int)$p['id']; ?>"
                  class="toggle-btn"
                >
                  Reativar produto
                </a>
              <?php endif; ?>
            </div>
          </div>

        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

</body>
</html>
