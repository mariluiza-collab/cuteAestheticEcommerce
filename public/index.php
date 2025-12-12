<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/includes/header.php'; 

use Handlebars\Handlebars;
use Handlebars\Loader\FilesystemLoader;


$viewsDir = realpath(__DIR__ . '/../views');
$partialsDir = realpath(__DIR__ . '/../views/partials');

$engine = new Handlebars([
    'loader' => new FilesystemLoader($viewsDir),
    'partials_loader' => new FilesystemLoader($partialsDir)
]);

// calcula basePath (ex: "/cuteAestheticEcommerce/public" ou "/")
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
if ($basePath === '') { $basePath = '/'; }

// normaliza para construir paths de assets
$basePathForAssets = $basePath === '/' ? '' : $basePath;
$assetPrefix = $basePathForAssets . '/src'; // apontar para public/src

$data = [
    'pageTitle' => 'MaryLand Store',
    'basePath' => $basePath,
    'assetPrefix' => $assetPrefix,
    'banners' => [
        [
            'image'      => './src/img/banner1.jpg',
            'kicker'     => 'New Collection',
            'title'      => 'Spring Pastel Drop',
            'subtitle'   => 'Cute & aesthetic pieces for your everyday looks',
            'buttonText' => 'Shop Now',
            'link'       => '/shop.php?collection=spring'
        ],
        [
            'image'      => './src/img/banner2.png',
            'kicker'     => 'Best Sellers',
            'title'      => 'Customer Favorites',
            'subtitle'   => 'The most loved items from our dolls',
            'buttonText' => 'View Best Sellers',
            'link'       => '/shop.php?filter=best-sellers'
        ],
        [
            'image'      => './src/img/banner3.jpeg',
            'kicker'     => 'Gift Ideas',
            'title'      => 'Perfect Gifts',
            'subtitle'   => 'Sweet surprises for someone special (or yourself)',
            'buttonText' => 'Shop Gifts',
            'link'       => '/gifts.php'
        ],
    ],
    'categories' => [
    [
        'title' => 'Novidades',
        'image' => './src/img/canewarrivals.png',
        'link'  => '/shop.php?filter=new'
    ],
    [
        'title' => 'Mais Vendidos',
        'image' => './src/img/bestsellers.png',
        'link'  => '/shop.php?filter=best'
    ],
    [
        'title' => 'Presentes',
        'image' => './src/img/gifts.png',
        'link'  => '/gifts.php'
    ],
    [
        'title' => 'Promoções',
        'image' => './src/img/sale.png',
        'link'  => '/sale.php'
    ],
]

];

// renderiza o conteúdo da página (home) primeiro
$body = $engine->render('home', $data);

// renderiza o layout principal passando o body já renderizado
echo $engine->render('layouts/main', array_merge($data, ['body' => $body]));
