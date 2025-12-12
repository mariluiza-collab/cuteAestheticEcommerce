<?php
// processamento + formulário num só arquivo
$errors = [];
$old = ['email' => ''];

// se já estiver logado, redireciona
if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $pdo = require __DIR__ . '/../src/config/pdo.php';

  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';

  $old['email'] = $email;

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';
  if ($password === '') $errors[] = 'Senha é obrigatória.';

  if (empty($errors)) {
    $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
      $errors[] = 'Email ou senha incorretos.';
    } else {
      // login bem-sucedido
      session_regenerate_id(true);
      $_SESSION['user_id'] = $user['id'];
      header('Location: index.php');
      exit;
    }
  }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Entrar — MaryLand Store</title>
  <link rel="stylesheet" href="src/css/global.css">
  <link rel="stylesheet" href="src/css/register.css">
</head>
<body>
  <?php if ($headerHtml) echo $headerHtml; ?>

  <main class="container register-page">
    <div class="register-card">
      <h1 class="register-title">Entrar</h1>

      <?php if (!empty($errors)): ?>
        <div class="form-errors" style="color:#b00020;margin-bottom:12px;">
          <?php foreach ($errors as $e): ?>
            <div><?php echo htmlspecialchars($e, ENT_QUOTES); ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form id="login-form" class="register-form" action="" method="post" novalidate>
        <label>
          <span class="label-text">Email</span>
          <input id="email" type="email" name="email" autocomplete="username" required value="<?php echo htmlspecialchars($old['email'], ENT_QUOTES); ?>">
        </label>

        <label>
          <span class="label-text">Senha</span>
          <input id="password" type="password" name="password" autocomplete="current-password" required>
        </label>

        <div class="register-actions">
          <button type="submit" class="btn btn-primary">Entrar</button>
          <a href="../register.php" class="btn-link">Criar conta</a>
        </div>
      </form>
    </div>
  </main>
</body>
</html>