<?php
// public/seller/toggle-product.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// bloquear se não estiver logado
if (empty($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$pdo = require __DIR__ . '/../../src/config/pdo.php';

$productId = intval($_GET['id'] ?? 0);
if ($productId <= 0) {
    die("Produto inválido.");
}

// (opcional) garantir que o usuário é vendedor
$stmt = $pdo->prepare("SELECT is_seller FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_seller']) {
    die("Acesso negado.");
}

// 🔄 AQUI É SÓ ALTERNAR is_active, SEM order_items
$toggle = $pdo->prepare("
    UPDATE products
    SET is_active = NOT is_active
    WHERE id = ?
");
$toggle->execute([$productId]);

// volta pra lista de produtos do seller
header("Location: products.php");
exit;
