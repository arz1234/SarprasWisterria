<?php
/**
 * Equipment Search API
 * TIER 2 - Advanced Search & Filter
 */

header('Content-Type: application/json');
require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/auth.php';

// Require authentication
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$db = getDB();

// Get search parameters
$query = $_GET['q'] ?? '';
$category = $_GET['category'] ?? '';
$condition = isset($_GET['condition']) ? (array) $_GET['condition'] : [];
$stockMin = $_GET['stock_min'] ?? null;
$stockMax = $_GET['stock_max'] ?? null;
$dateFrom = $_GET['date_from'] ?? null;
$dateTo = $_GET['date_to'] ?? null;
$sortBy = $_GET['sort'] ?? 'name_asc';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 20;

// Build SQL query
$sql = "SELECT e.*, c.name as category_name 
        FROM equipment e 
        LEFT JOIN categories c ON e.category_id = c.id 
        WHERE 1=1";

$params = [];

// Search query
if (!empty($query)) {
    $sql .= " AND (e.name LIKE ? OR e.code LIKE ? OR e.description LIKE ?)";
    $searchTerm = "%{$query}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Category filter
if (!empty($category)) {
    $sql .= " AND e.category_id = ?";
    $params[] = $category;
}

// Condition filter
if (!empty($condition)) {
    $placeholders = str_repeat('?,', count($condition) - 1) . '?';
    $sql .= " AND e.condition IN ($placeholders)";
    $params = array_merge($params, $condition);
}

// Stock range filter
if ($stockMin !== null) {
    $sql .= " AND e.stock >= ?";
    $params[] = $stockMin;
}
if ($stockMax !== null) {
    $sql .= " AND e.stock <= ?";
    $params[] = $stockMax;
}

// Date range filter
if ($dateFrom) {
    $sql .= " AND e.created_at >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $sql .= " AND e.created_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

// Count total results
$countSql = "SELECT COUNT(*) FROM ($sql) as count_query";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();

// Apply sorting
$orderBy = match ($sortBy) {
    'name_desc' => 'e.name DESC',
    'code_asc' => 'e.code ASC',
    'code_desc' => 'e.code DESC',
    'stock_asc' => 'e.stock ASC',
    'stock_desc' => 'e.stock DESC',
    'date_asc' => 'e.created_at ASC',
    'date_desc' => 'e.created_at DESC',
    'condition' => "FIELD(e.condition, 'Baik', 'Rusak Ringan', 'Rusak Berat')",
    default => 'e.name ASC'
};

$sql .= " ORDER BY $orderBy";

// Apply pagination
$offset = ($page - 1) * $perPage;
$sql .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

// Execute query
$stmt = $db->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

// Get auto-complete suggestions if query is short
$suggestions = [];
if (strlen($query) >= 2 && strlen($query) <= 10) {
    $suggestSql = "SELECT DISTINCT name as label, code as meta, name as value 
                   FROM equipment 
                   WHERE name LIKE ? 
                   LIMIT 10";
    $suggestStmt = $db->prepare($suggestSql);
    $suggestStmt->execute(["%{$query}%"]);
    $suggestions = $suggestStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Return JSON response
echo json_encode([
    'success' => true,
    'results' => $results,
    'total' => $total,
    'page' => $page,
    'perPage' => $perPage,
    'totalPages' => ceil($total / $perPage),
    'suggestions' => $suggestions
]);
