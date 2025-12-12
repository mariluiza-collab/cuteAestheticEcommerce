<?php
// product.php – página de um produto específico

$pdo = require __DIR__ . '/../src/config/pdo.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("Produto não encontrado.");
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    die("Produto não encontrado.");
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($product['name']); ?> – MaryLand Store</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- CSS global + CSS específico da página de produto -->
  <link rel="stylesheet" href="src/css/global.css">
  <link rel="stylesheet" href="src/css/product-page.css">
  <link rel="stylesheet" href="src/css/products.css">
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>


<!-- BREADCRUMB -->
<nav class="breadcrumb">
  <a href="index.php">Home</a>
  <span>/</span>
  <a href="shop.php">Produtos</a>
  <span>/</span>
  <span class="current"><?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?></span>
</nav>

<main class="product-page container">
  <!-- COLUNA ESQUERDA: IMAGEM GRANDE -->
  <section class="product-gallery">
    <img
      class="product-main-img"
      src="<?php echo htmlspecialchars('/cuteAestheticEcommerce/public/' . $product['image_path'], ENT_QUOTES); ?>"
      alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>"
    >
  </section>

  <!-- COLUNA DIREITA: INFORMAÇÕES -->
  <section class="product-info">
    <h1 class="products-title">
      <?php echo htmlspecialchars($product['name'], ENT_QUOTES); ?>
    </h1>

    <?php if (!empty($product['description'])): ?>
      <p class="product-description">
        <?php echo nl2br(htmlspecialchars($product['description'], ENT_QUOTES)); ?>
      </p>
    <?php endif; ?>

    <p class="product-price">
      R$ <?php echo number_format($product['price'], 2, ',', '.'); ?>
    </p>

    <div class="product-actions">
      <button class="btn add-cart">Adicionar ao carrinho</button>
      <button class="btn buy-now">Comprar agora</button>
    </div>
  </section>

</main>

</body>
</html>
