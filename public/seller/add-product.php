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

// 1) Verificar se usuário é vendedor
$stmt = $pdo->prepare("SELECT is_seller FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_seller']) {
    echo "<h2 style='padding:20px;color:#b00'>Acesso negado: você não é vendedor.</h2>";
    exit;
}

// 2) Buscar categorias desse vendedor (para sugestões)
$catStmt = $pdo->prepare("SELECT id, name FROM categories WHERE seller_id = ? ORDER BY name");
$catStmt->execute([$_SESSION['user_id']]);
$categories = $catStmt->fetchAll();
$existingCategoryNames = array_column($categories, 'name');

// PROCESSAR FORMULÁRIO
$errors = [];

function generateSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim($text, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name      = trim($_POST['name'] ?? '');
    $desc      = trim($_POST['description'] ?? '');
    $price     = trim($_POST['price'] ?? '');
    $stock     = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
    $imagePath = null;

    if ($name === '') {
        $errors[] = "Nome é obrigatório.";
    }

    if ($price === '' || !is_numeric($price)) {
        $errors[] = "Preço inválido.";
    }

    // upload da imagem
    if (!empty($_FILES['image']['name'])) {

        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $tmpName = $_FILES['image']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            $errors[] = "Formato de imagem inválido.";
        } else {
            $fileName = uniqid("prod_") . "." . $ext;
            $dest = $uploadDir . $fileName;

            if (move_uploaded_file($tmpName, $dest)) {
                // sem barra no início!
                $imagePath = 'uploads/' . $fileName;
            } else {
                $errors[] = "Falha ao enviar imagem.";
            }
        }
    }

    // tratar tags digitadas
    $tagsJson = $_POST['categories_json'] ?? '[]';
    $tags = json_decode($tagsJson, true);
    if (!is_array($tags)) $tags = [];

    if (empty($errors)) {

        // 3) Salvar produto COM estoque
        $stmt = $pdo->prepare("
            INSERT INTO products (name, description, price, image_path, stock)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([$name, $desc, $price, $imagePath, $stock]);

        $productId = $pdo->lastInsertId();

        // 4) Resolver categorias
        $categoryIds = [];

        foreach ($tags as $tagName) {

            $tagName = trim($tagName);
            if ($tagName === '') continue;

            $catCheck = $pdo->prepare("
                SELECT id FROM categories
                WHERE seller_id = ? AND name = ?
                LIMIT 1
            ");
            $catCheck->execute([$_SESSION['user_id'], $tagName]);
            $cat = $catCheck->fetch();

            if ($cat) {
                $categoryIds[] = (int)$cat['id'];
            } else {
                // criar categoria nova
                $slug = generateSlug($tagName);

                // garantir slug único
                $slugCheck = $pdo->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
                $uniqueSlug = $slug;
                $counter = 1;

                while (true) {
                    $slugCheck->execute([$uniqueSlug]);
                    if (!$slugCheck->fetch()) break;
                    $uniqueSlug = $slug . '-' . $counter;
                    $counter++;
                }

                $insertCat = $pdo->prepare("
                    INSERT INTO categories (seller_id, name, slug)
                    VALUES (?, ?, ?)
                ");
                $insertCat->execute([$_SESSION['user_id'], $tagName, $uniqueSlug]);

                $categoryIds[] = (int)$pdo->lastInsertId();
            }
        }

        // 5) Gravar tabela produto × categoria
        if (!empty($categoryIds)) {
            $pcStmt = $pdo->prepare("
                INSERT INTO product_category (product_id, category_id)
                VALUES (?, ?)
            ");

            foreach ($categoryIds as $cid) {
                $pcStmt->execute([$productId, $cid]);
            }
        }

        header("Location: products.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Adicionar Produto – MaryLand Store</title>
    <link rel="stylesheet" href="../src/css/global.css">
    <link rel="stylesheet" href="../src/css/products.css">
    <link rel="stylesheet" href="../src/css/register.css">

    <style>
      .tag-input-box {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 8px;
        border: 1px solid #ffbad2;
        border-radius: 12px;
        background: #fff5fa;
        min-height: 42px;
        align-items: center;
      }
      .tag-input-box input {
        border: none; outline: none;
        flex: 1; background: transparent;
      }
      .tag {
        background: #ff8fbd;
        color: white;
        padding: 6px 10px;
        border-radius: 50px;
        display: flex; align-items: center; gap: 6px;
      }
      .tag-remove {
        cursor: pointer;
        background: #ff6fa7;
        border-radius: 50%;
        width: 18px; height: 18px;
        border: none; color: white;
      }
    </style>
</head>
<body>

<?php require __DIR__ . '/../includes/header.php'; ?>

<div class="container register-page">
  <div class="register-card">
    <h2 class="register-title">Adicionar produto</h2>

    <?php if (!empty($errors)): ?>
      <div class="errors" style="color:#b00020; margin-bottom:12px;">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form class="register-form" action="" method="POST" enctype="multipart/form-data">

        <label>Nome do produto</label>
        <input type="text" name="name" required>

        <label>Descrição</label>
        <textarea name="description"></textarea>

        <label>Preço (R$)</label>
        <input type="number" name="price" min="0" step="0.01" required>

        <label>Estoque</label>
        <input type="number" name="stock" min="0" step="1" value="0">

        <label>Foto do produto</label>
        <input type="file" name="image" accept="image/*">

        <label>Categorias (tags)</label>
        <div class="tag-input-box" id="tagBox">
          <input type="text" id="tagInput" placeholder="Digite e Enter..." autocomplete="off">
        </div>
        <input type="hidden" name="categories_json" id="categoriesJson" value="[]">

        <div class="register-actions">
          <button class="btn btn-primary" type="submit">Salvar produto</button>
        </div>
    </form>

  </div>
</div>

<script>
(function () {
  const existingCats = <?=
      json_encode($existingCategoryNames, JSON_UNESCAPED_UNICODE)
  ?>;

  const tagInput = document.getElementById('tagInput');
  const tagBox = document.getElementById('tagBox');
  const categoriesJson = document.getElementById('categoriesJson');

  let selectedTags = [];

  function syncHiddenField() {
    categoriesJson.value = JSON.stringify(selectedTags);
  }

  function renderTags() {
    tagBox.querySelectorAll('.tag').forEach(el => el.remove());

    selectedTags.forEach(tag => {
      const tagEl = document.createElement('span');
      tagEl.className = 'tag';
      tagEl.innerHTML = `
        <span>${tag}</span>
        <button type="button" class="tag-remove">×</button>
      `;

      tagEl.querySelector('.tag-remove')
           .addEventListener('click', () => removeTag(tag));

      tagBox.insertBefore(tagEl, tagInput);
    });

    syncHiddenField();
  }

  function addTag(name) {
    name = name.trim();
    if (!name) return;
    if (selectedTags.includes(name)) return;

    selectedTags.push(name);
    renderTags();
  }

  function removeTag(name) {
    selectedTags = selectedTags.filter(t => t !== name);
    renderTags();
  }

  tagInput.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      addTag(tagInput.value);
      tagInput.value = '';
    }
  });

  tagInput.addEventListener('input', () => {
    const value = tagInput.value.toLowerCase();
    if (!value) return;

    const match = existingCats.find(c => c.toLowerCase().startsWith(value));
    if (match) {
      tagInput.value = match;
      tagInput.setSelectionRange(value.length, match.length);
    }
  });

  syncHiddenField();
})();
</script>

</body>
</html>
