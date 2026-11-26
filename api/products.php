<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
ensure_customer_shop_tables($conn);

header('Content-Type: application/json; charset=utf-8');

function bind_params($stmt, $types, array $params)
{
    if ($types === '') {
        return;
    }

    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }

    mysqli_stmt_bind_param($stmt, $types, ...$refs);
}

$keyword = trim($_GET['q'] ?? '');
$category_id = (int) ($_GET['category_id'] ?? 0);
$brand = trim($_GET['brand'] ?? '');
$stock = $_GET['stock'] ?? '';
$wishlist_only = ($_GET['wishlist_only'] ?? '') === '1';
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 6;

$where = [];
$types = '';
$params = [];

if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $where[] = '(products.product_name LIKE ? OR products.brand LIKE ? OR products.description LIKE ? OR products.resolution LIKE ? OR categories.category_name LIKE ?)';
    $types .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($category_id > 0) {
    $where[] = 'products.category_id = ?';
    $types .= 'i';
    $params[] = $category_id;
}

if ($brand !== '') {
    $where[] = 'products.brand = ?';
    $types .= 's';
    $params[] = $brand;
}

if ($min_price !== '' && is_numeric($min_price)) {
    $where[] = 'products.price >= ?';
    $types .= 'd';
    $params[] = (float) $min_price;
}

if ($max_price !== '' && is_numeric($max_price)) {
    $where[] = 'products.price <= ?';
    $types .= 'd';
    $params[] = (float) $max_price;
}

if ($stock === 'available') {
    $where[] = 'products.quantity > 0';
} elseif ($stock === 'low') {
    $where[] = 'products.quantity > 0 AND products.quantity <= 5';
} elseif ($stock === 'out') {
    $where[] = 'products.quantity <= 0';
}

if ($wishlist_only) {
    if (is_logged_in()) {
        $where[] = 'EXISTS (SELECT 1 FROM wishlists w WHERE w.user_id = ? AND w.product_id = products.id)';
        $types .= 'i';
        $params[] = (int) $_SESSION['user_id'];
    } else {
        $where[] = '1 = 0';
    }
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$order_by = [
    'newest' => 'products.id DESC',
    'price_asc' => 'products.price ASC, products.id DESC',
    'price_desc' => 'products.price DESC, products.id DESC',
    'name_asc' => 'products.product_name ASC',
    'stock_desc' => 'products.quantity DESC, products.id DESC',
][$sort] ?? 'products.id DESC';

$count_stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM products
     LEFT JOIN categories ON categories.id = products.category_id
     $where_sql"
);
bind_params($count_stmt, $types, $params);
mysqli_stmt_execute($count_stmt);
$total = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total'];
$pages = max(1, (int) ceil($total / $limit));
$page = min($page, $pages);
$offset = ($page - 1) * $limit;

$query = "SELECT products.*,
            categories.category_name,
            EXISTS(
                SELECT 1 FROM wishlists
                WHERE wishlists.user_id = ? AND wishlists.product_id = products.id
            ) AS wished,
            COALESCE(
                (SELECT image FROM product_images WHERE product_images.product_id = products.id ORDER BY is_primary DESC, id ASC LIMIT 1),
                products.image
            ) AS display_image,
            COALESCE(
                (SELECT ROUND(AVG(product_reviews.rating), 1)
                 FROM product_reviews
                 WHERE product_reviews.product_id = products.id
                 AND product_reviews.status = 'visible'),
                0
            ) AS avg_rating
     FROM products
     LEFT JOIN categories ON categories.id = products.category_id
     $where_sql
     ORDER BY $order_by
     LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $query);
$product_types = 'i' . $types . 'ii';
$product_params = array_merge([(int) ($_SESSION['user_id'] ?? 0)], $params, [$limit, $offset]);
bind_params($stmt, $product_types, $product_params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$products = [];
while ($row = mysqli_fetch_assoc($result)) {
    $image = trim($row['display_image'] ?? '');
    $products[] = [
        'id' => (int) $row['id'],
        'name' => $row['product_name'],
        'brand' => $row['brand'],
        'category' => $row['category_name'] ?? '',
        'price' => money($row['price']),
        'price_value' => (float) $row['price'],
        'quantity' => (int) $row['quantity'],
        'description' => $row['description'],
        'resolution' => $row['resolution'] ?? '',
        'warranty' => $row['warranty'] ?? '',
        'image' => $image !== '' ? 'assets/uploads/' . $image : 'assets/images/no-image.svg',
        'wished' => (bool) $row['wished'],
        'avg_rating' => (float) $row['avg_rating'],
    ];
}

$categories = [];
$category_result = mysqli_query($conn, "SELECT id, category_name FROM categories ORDER BY category_name ASC");
while ($row = mysqli_fetch_assoc($category_result)) {
    $categories[] = [
        'id' => (int) $row['id'],
        'name' => $row['category_name'],
    ];
}

$brands = [];
$brand_result = mysqli_query($conn, "SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> '' ORDER BY brand ASC");
while ($row = mysqli_fetch_assoc($brand_result)) {
    $brands[] = $row['brand'];
}

echo json_encode([
    'products' => $products,
    'page' => $page,
    'pages' => $pages,
    'total' => $total,
    'filters' => [
        'categories' => $categories,
        'brands' => $brands,
    ],
], JSON_UNESCAPED_UNICODE);
?>
