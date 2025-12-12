<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$partialPath = __DIR__ . '/../../views/partials/header.handlebars';

// se não achar o partial, mostra um header simples e sai
if (!file_exists($partialPath)) {
    echo '<header class="site-header">
            <div class="header-main container">
              <div class="header-left"></div>
              <div class="header-logo">
                <a href="index.php" class="logo-link">MaryLand</a>
              </div>
              <div class="header-right"></div>
            </div>
          </header>';
    return;
}

// lê o template handlebars do header
$headerHtml = file_get_contents($partialPath);

// remove o <link rel="stylesheet"...> do partial (CSS vai no <head> das páginas)
$headerHtml = preg_replace(
    '/<link[^>]*href=[\'"].*?[\'"][^>]*>/i',
    '',
    $headerHtml,
    1
);

/**
 * Calcula basePath e assetPrefix a partir da URL atual
 *
 * Ex:
 *  - /cuteAestheticEcommerce/public/index.php
 *  - /cuteAestheticEcommerce/public/seller/add-product.php
 *
 * Em ambos os casos:
 *    $basePath    = /cuteAestheticEcommerce/public
 *    $assetPrefix = /cuteAestheticEcommerce/public/src
 */
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']); // caminho do script atual

$publicPos = strpos($script, '/public');
if ($publicPos === false) {
    // não encontrou "/public" → assume raiz do host
    $publicBase = '';
} else {
    // pega tudo até "/public"
    $publicBase = substr($script, 0, $publicPos + 7); // 7 = strlen('/public')
    // ex: /cuteAestheticEcommerce/public
}

// base para links (logo, etc.)
$basePath = $publicBase;          // pode ser "" ou "/cuteAestheticEcommerce/public"
// base para assets (CSS, img, JS)
$assetPrefix = $publicBase . '/src';

// prepara variáveis dinâmicas padrão
$sellerMenu   = '';
$userGreeting = '';

// se estiver logado, busca dados do usuário
if (!empty($_SESSION['user_id'])) {
    try {
        $pdo = require __DIR__ . '/../../src/config/pdo.php';

        $stmt = $pdo->prepare(
            'SELECT email, is_seller FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();

        if ($row) {
            // monta saudação amigável
            $email = $row['email'] ?? '';
            $name  = $email ? explode('@', $email)[0] : '';
            $name  = preg_replace('/[\._\-]+/', ' ', $name);
            $name  = $name ? ucwords($name) : 'Usuário';

            $userGreeting = 'Bem vindo, ' . htmlspecialchars($name, ENT_QUOTES);

            // se for vendedor, mostra menu completo do seller
            if (!empty($row['is_seller'])) {
                $prefix = ($basePath === '' ? '' : $basePath);

                $sellerMenu  = '<li><a href="' . $prefix . '/seller/add-product.php" class="nav-link">Adicionar produto</a></li>';
                $sellerMenu .= '<li><a href="' . $prefix . '/seller/products.php" class="nav-link">Meus produtos</a></li>';
                $sellerMenu .= '<li><a href="' . $prefix . '/seller/stock.php" class="nav-link">Controle de estoque</a></li>';
            }
        }
    } catch (Throwable $e) {
        // se der erro de DB, segue sem greeting/menu
    }
}

// substitui TODOS os tokens do template
$headerHtml = str_replace(
    [
        '{{assetPrefix}}',
        '{{basePath}}',
        '{{userGreeting}}',
        '{{{sellerMenu}}}', // caso use {{{sellerMenu}}} no template
        '{{sellerMenu}}',   // ou {{sellerMenu}}
    ],
    [
        $assetPrefix,
        $basePath === '' ? '/' : $basePath,
        $userGreeting,
        $sellerMenu,
        $sellerMenu,
    ],
    $headerHtml
);

// imprime o header pronto
echo $headerHtml;
