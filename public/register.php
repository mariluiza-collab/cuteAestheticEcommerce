<?php
require __DIR__ . '/includes/header.php'; 
$errors = [];
$old = ['email' => '', 'cnpj' => '', 'is_seller' => 0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // apontar para src/config/pdo.php
  $pdo = require __DIR__ . '/../src/config/pdo.php';

  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $password_confirm = $_POST['password_confirm'] ?? '';
  $is_seller = isset($_POST['is_seller']) && ($_POST['is_seller'] === '1' || $_POST['is_seller'] === 'on');
  $cnpj_raw = $_POST['cnpj'] ?? '';
  $cnpj = preg_replace('/\D+/', '', $cnpj_raw);

  $old['email'] = $email;
  $old['cnpj'] = $cnpj_raw;
  $old['is_seller'] = $is_seller ? 1 : 0;

  // validações
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
  if (strlen($password) < 6) $errors[] = 'Senha precisa ter ao menos 6 caracteres.';
  if ($password !== $password_confirm) $errors[] = 'Senhas não conferem.';
  if ($is_seller && $cnpj === '') $errors[] = 'CNPJ obrigatório para vendedor.';

  if (empty($errors)) {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) $errors[] = 'Email já cadastrado.';
  }

  if (empty($errors) && $is_seller && $cnpj !== '') {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE cnpj = ? LIMIT 1');
    $stmt->execute([$cnpj]);
    if ($stmt->fetch()) $errors[] = 'CNPJ já cadastrado.';
  }

  if (empty($errors)) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (email, password_hash, is_seller, cnpj) VALUES (?, ?, ?, ?)');
    $stmt->execute([$email, $hash, $is_seller ? 1 : 0, $cnpj ?: null]);

    session_start();
    $_SESSION['user_id'] = $pdo->lastInsertId();

    header('Location: index.php');
    exit;
  }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Cadastrar — MaryLand Store</title>
  <link rel="stylesheet" href="src/css/global.css">
  <link rel="stylesheet" href="src/css/register.css">
  <style>
    /* esconder campos do vendedor por padrão */
    .seller-fields { display: none; }
    .seller-fields.active { display: block; }
  </style>
</head>
<body>
  <main class="container register-page">
    <div class="register-card">
      <h1 class="register-title">Criar conta</h1>

      <?php if (!empty($errors)): ?>
        <div class="form-errors" style="color:#b00020;margin-bottom:12px;">
          <?php foreach ($errors as $e): ?>
            <div><?php echo htmlspecialchars($e, ENT_QUOTES); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="register-form" class="register-form" action="" method="post" novalidate>
        <label>
          <span class="label-text">Email</span>
          <input id="email" type="email" name="email" autocomplete="username" required value="<?php echo htmlspecialchars($old['email'], ENT_QUOTES); ?>">
        </label>

        <label class="checkbox-row">
          <input id="is-seller" type="checkbox" name="is_seller" value="1" <?php echo $old['is_seller'] ? 'checked' : ''; ?> />
          <span class="label-text">Sou vendedor</span>
        </label>

        <div class="seller-fields" id="seller-fields" style="<?php echo $old['is_seller'] ? 'display:block' : 'display:none'; ?>">
          <label>
            <span class="label-text">CNPJ</span>
            <input id="cnpj" type="text" name="cnpj" inputmode="numeric" pattern="\d{14}" placeholder="Somente números" value="<?php echo htmlspecialchars($old['cnpj'], ENT_QUOTES); ?>">
          </label>
        </div>

        <label>
          <span class="label-text">Senha</span>
          <input type="password" name="password" autocomplete="new-password" required>
        </label>

        <label>
          <span class="label-text">Confirmar senha</span>
          <input type="password" name="password_confirm" autocomplete="new-password" required>
        </label>

        <div class="register-actions">
          <button type="submit" class="btn btn-primary">Criar conta</button>
          <a href="index.php" class="btn-link">Voltar</a>
        </div>
      </form>
    </div>
  </main>

  <script>
    (function () {
      const sellerCheck = document.getElementById('is-seller');
      const sellerFields = document.getElementById('seller-fields');
      const cnpjInput = document.getElementById('cnpj');

      function toggleSeller() {
        const active = sellerCheck.checked;
        if (active) {
          sellerFields.style.display = 'block';
          cnpjInput.setAttribute('required', 'required');
        } else {
          sellerFields.style.display = 'none';
          cnpjInput.removeAttribute('required');
          cnpjInput.value = '';
        }
      }

      if (sellerCheck) {
        sellerCheck.addEventListener('change', toggleSeller);
        toggleSeller();
      }
    })();
  </script>

</body>
</html>