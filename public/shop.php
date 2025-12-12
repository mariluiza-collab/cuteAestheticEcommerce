<?php
// shop.php – lista pública de produtos da loja

$pdo = require __DIR__ . '/../src/config/pdo.php';


/* ============================================================
 * 1) LER TAGS (FILTROS)
 * ============================================================ */
$selectedTags = $_GET['tags'] ?? [];
if (!is_array($selectedTags)) {
    $selectedTags = [$selectedTags];
}
$selectedTags = array_filter(array_map('intval', $selectedTags));


/* ============================================================
 * 2) LER BUSCA POR TEXTO (?search=...)
 * ============================================================ */
$searchQuery = trim($_GET['search'] ?? '');


/* ============================================================
 * 3) LER OPÇÃO DE ORDENAÇÃO
 * ============================================================ */
$order = $_GET['order'] ?? 'newest';

switch ($order) {
    case 'price_asc':
        $orderBy = 'p.price ASC';
        break;

    case 'price_desc':
        $orderBy = 'p.price DESC';
        break;

    case 'relevance':
        $orderBy = null; 
        break;

    default:
        $order = 'newest';
        $orderBy = 'p.created_at DESC';
        break;
}


/* ============================================================
 * 4) BUSCAR TODAS AS TAGS EXISTENTES
 * ============================================================ */
$catStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$allTags = $catStmt->fetchAll(PDO::FETCH_ASSOC);


/* ============================================================
 * 5) CONSULTA DE PRODUTOS COM is_active = 1
 * ============================================================ */
$params = [];
$where = ["p.is_active = 1"];  // <-- 🔥 SOMENTE PRODUTOS ATIVOS

if (!empty($selectedTags)) {
    $placeholders = implode(',', array_fill(0, count($selectedTags), '?'));
    $where[] = "p.id IN (SELECT product_id FROM product_category WHERE category_id IN ($placeholders))";
    $params = array_merge($params, $selectedTags);
}

if ($searchQuery !== '') {
    $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%" . $searchQuery . "%";
    $params[] = "%" . $searchQuery . "%";
}

$whereSql = "WHERE " . implode(" AND ", $where);
$orderSql = $orderBy ? "ORDER BY $orderBy" : "";

$sql = "
    SELECT p.id, p.name, p.description, p.price, p.image_path, p.created_at
    FROM products p
    $whereSql
    $orderSql
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* ============================================================
 * 6) ORDENAR POR RELEVÂNCIA
 * ============================================================ */
function cosine_similarity($text1, $text2) {
    $words1 = array_count_values(str_word_count(mb_strtolower($text1), 1));
    $words2 = array_count_values(str_word_count(mb_strtolower($text2), 1));

    $intersection = array_intersect_key($words1, $words2);
    $dotProduct = 0;

    foreach ($intersection as $w => $_) {
        $dotProduct += $words1[$w] * $words2[$w];
    }

    $mag1 = sqrt(array_sum(array_map(fn($x) => $x*$x, $words1)));
    $mag2 = sqrt(array_sum(array_map(fn($x) => $x*$x, $words2)));

    if ($mag1 == 0 || $mag2 == 0) return 0;
    return $dotProduct / ($mag1 * $mag2);
}

if ($order === 'relevance' && $searchQuery !== '') {
    foreach ($products as &$p) {
        $text = ($p['name'] ?? '') . ' ' . ($p['description'] ?? '');
        $p['score'] = cosine_similarity($searchQuery, $text);
    }
    unset($p);

    usort($products, fn($a, $b) => $b['score'] <=> $a['score']);
}

?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <title>Todos os produtos – MaryLand Store</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="src/css/global.css">
  <link rel="stylesheet" href="src/css/products.css">
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<main class="container products-page">

  <!-- breadcrumb -->
  <nav class="breadcrumb">
    <a href="index.php">Home</a>
    <span>/</span>
    <span class="current">Produtos</span>
  </nav>


  <!-- TOPO -->
  <div class="products-topbar">
    <h1 class="products-title">Todos os produtos</h1>

    <div class="products-controls">

      <!-- BUSCA -->
      <form method="GET" class="search-box">
        <input 
          type="text"
          name="search"
          placeholder="Buscar produtos..."
          value="<?= htmlspecialchars($searchQuery, ENT_QUOTES); ?>"
        >

        <?php foreach ($selectedTags as $t): ?>
          <input type="hidden" name="tags[]" value="<?= (int)$t ?>">
        <?php endforeach; ?>

        <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">
        <button class="btn btn-primary">Buscar</button>
      </form>

      <!-- ORDENAR -->
      <form method="GET" class="sort-box">

        <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">

        <?php foreach ($selectedTags as $t): ?>
          <input type="hidden" name="tags[]" value="<?= (int)$t ?>">
        <?php endforeach; ?>

        <select name="order" onchange="this.form.submit()">
          <option value="newest"    <?= $order==='newest' ? 'selected' : '' ?>>Mais recentes</option>
          <option value="price_asc" <?= $order==='price_asc' ? 'selected' : '' ?>>Menor preço</option>
          <option value="price_desc"<?= $order==='price_desc' ? 'selected' : '' ?>>Maior preço</option>
          <option value="relevance" <?= $order==='relevance' ? 'selected' : '' ?>>Relevância</option>
        </select>
      </form>

    </div>
  </div>


  <div class="shop-layout">

    <!-- SIDEBAR -->
    <aside class="filter-sidebar">
      <h3 class="filter-title">Filtrar por tags</h3>

      <form method="GET">
        <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
        <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">

        <?php foreach ($allTags as $tag): ?>
          <label class="filter-option">
            <input
              type="checkbox"
              name="tags[]"
              value="<?= (int)$tag['id'] ?>"
              <?= in_array($tag['id'], $selectedTags) ? 'checked' : '' ?>
            >
            <?= htmlspecialchars($tag['name'], ENT_QUOTES) ?>
          </label>
        <?php endforeach; ?>

        <button class="btn btn-primary filter-btn">Aplicar filtros</button>
      </form>
    </aside>


    <!-- PRODUTOS -->
    <section>
      <?php if (empty($products)): ?>
        <p class="products-empty">Nenhum produto encontrado.</p>
      <?php else: ?>
        <div class="products-grid">
          <?php foreach ($products as $p): ?>
            <article class="product-card">

              <?php if (!empty($p['image_path'])): ?>
                <div class="product-image-wrapper">
                  <a href="product.php?id=<?= (int)$p['id']; ?>">
                    <img
                      src="<?= htmlspecialchars($p['image_path'], ENT_QUOTES); ?>"
                      alt="<?= htmlspecialchars($p['name'], ENT_QUOTES); ?>"
                      class="product-image"
                    >
                  </a>
                </div>
              <?php endif; ?>

              <h2 class="product-name">
                <a href="product.php?id=<?= (int)$p['id']; ?>" class="product-link">
                  <?= htmlspecialchars($p['name'], ENT_QUOTES); ?>
                </a>
              </h2>

              <?php if (!empty($p['description'])): ?>
                <p class="product-description">
                  <?php
                    $desc = strip_tags($p['description']);
                    echo htmlspecialchars(mb_strimwidth($desc, 0, 80, "…"), ENT_QUOTES);
                  ?>
                </p>
              <?php endif; ?>

              <div class="product-footer">
                <span class="product-price">
                  R$ <?= number_format($p['price'], 2, ',', '.'); ?>
                </span>
                <a href="product.php?id=<?= (int)$p['id']; ?>" class="btn btn-primary">
                  Ver detalhes
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </div>
</main>

</body>
</html>
