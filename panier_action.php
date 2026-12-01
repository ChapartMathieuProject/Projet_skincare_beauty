<?php

declare(strict_types=1);

require_once __DIR__ . '/public/includes/db.php';

if (!defined('BASE_PATH')) {
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    define('BASE_PATH', $base === '/' ? '' : $base);
}
require_once __DIR__ . '/app/core/helpers.php';
require_once __DIR__ . '/public/includes/cart_redirect.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function cart_payload(PDO $pdo): array
{
    $cart  = $_SESSION['cart'] ?? [];
    $items = [];
    $total = 0.0;

    if (!empty($cart)) {
        $productDAO = new ProductDAO($pdo);
        $products   = $productDAO->findByIds(array_keys($cart));

        $promotions = [];
        foreach ($pdo->query("SELECT product_id, promotion_percent FROM promotions WHERE promotion_is_active = 1") as $row) {
            $promotions[(int) $row['product_id']] = (int) $row['promotion_percent'];
        }

        $pictures = [];
        foreach ($pdo->query("SELECT product_id, picture_path FROM pictures") as $row) {
            if (!isset($pictures[(int) $row['product_id']])) {
                $pictures[(int) $row['product_id']] = $row['picture_path'];
            }
        }

        foreach ($products as $p) {
            $pid = $p->getId();
            $qty = (int) ($cart[$pid] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $base    = $p->getSellPrice();
            $percent = $promotions[$pid] ?? null;
            $unit    = $percent !== null ? $base - ($base * ($percent / 100)) : $base;
            $sub     = $unit * $qty;
            $total  += $sub;

            $items[] = [
                'id'       => $pid,
                'name'     => $p->getName(),
                'quantity' => $qty,
                'unit'     => round($unit, 2),
                'subtotal' => round($sub, 2),
                'in_stock' => $p->isInStock(),
                'image'    => url('/' . ($pictures[$pid] ?? 'images/_C-E-Ferulic-30ml_SkinCeuticals.jpg')),
                'url'      => url('/produit/' . $p->getSlug()),
            ];
        }
    }

    return [
        'items' => $items,

        'count' => array_sum(array_column($items, 'quantity')),
        'total' => round($total, 2),
    ];
}

function redirect_to(string $path): never
{
    // Le panier est une modale présente sur chaque page : pas de page dédiée, repli sur l'accueil.
    if (!is_safe_local_path($path)) {
        $path = '/';
    }
    header('Location: ' . url($path));
    exit;
}

function respond(string $redirect, PDO $pdo): never
{
    if (is_ajax()) {
        $message = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $payload = cart_payload($pdo);
        $payload['ok']      = true;
        $payload['message'] = $message;

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
    redirect_to($redirect);
}


/* ===== Contrôle d'accès ===== */

if (!isset($_SESSION['user_id'])) {
    if (is_ajax()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'      => false,
            'error'   => 'auth',
            'message' => "Connectez-vous pour utiliser le panier.",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION['flash'] = "Connectez-vous pour utiliser le panier.";
    redirect_to('/login.php');
}


if ($_SERVER['REQUEST_METHOD'] === 'GET' && is_ajax() && ($_GET['action'] ?? '') === 'get') {
    $payload = cart_payload($pdo);
    $payload['ok'] = true;
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// Sans JavaScript, retour à la page d'origine : champ « redirect » sûr, sinon Referer du même hôte, sinon « / ».
$redirect = cart_redirect_target(
    is_string($_POST['redirect'] ?? null) ? $_POST['redirect'] : null,
    is_string($_SERVER['HTTP_REFERER'] ?? null) ? $_SERVER['HTTP_REFERER'] : null,
    (string) ($_SERVER['HTTP_HOST'] ?? ''),
    BASE_PATH
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to($redirect);
}



$action   = $_POST['action']   ?? '';
$id       = (int) ($_POST['id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 1);


if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$productDAO = new ProductDAO($pdo);

switch ($action) {

    case 'add':
        if ($id <= 0 || $quantity <= 0) {
            break;
        }

        $product = $productDAO->find($id);
        if ($product === null || !$product->isStatus()) {
            $_SESSION['flash'] = "Produit indisponible.";
            break;
        }

        $stock   = (int) $product->getQuantity();
        $current = $_SESSION['cart'][$id] ?? 0;
        $wanted  = $current + $quantity;

        if ($stock <= 0) {
            $_SESSION['flash'] = "Produit en rupture de stock.";
            break;
        }
        if ($wanted > $stock) {
            $wanted = $stock;
            $_SESSION['flash'] = "Quantité limitée au stock disponible ({$stock}).";
        } else {
            $_SESSION['flash'] = "Produit ajouté au panier.";
        }

        $_SESSION['cart'][$id] = $wanted;
        break;

    case 'update':
        if ($id <= 0) {
            break;
        }
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$id]);
            $_SESSION['flash'] = "Produit retiré du panier.";
            break;
        }
        $product = $productDAO->find($id);
        if ($product === null || !$product->isStatus()) {
            $_SESSION['flash'] = "Produit indisponible.";
            break;
        }
        $stock = (int) $product->getQuantity();
        if ($stock <= 0) {
            // Refus explicite : on ne laisse plus la ligne passer à 0 et rester dans le panier.
            $_SESSION['flash'] = "Produit en rupture de stock.";
            break;
        }
        $_SESSION['cart'][$id] = min($quantity, $stock);
        $_SESSION['flash'] = "Quantité mise à jour.";
        break;

    case 'remove':
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash'] = "Produit retiré du panier.";
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        $_SESSION['flash'] = "Panier vidé.";
        break;
}

respond($redirect, $pdo);