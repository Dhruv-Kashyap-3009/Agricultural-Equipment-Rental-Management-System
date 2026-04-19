<?php

require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Browse Equipment';

$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$where   = ['e.is_available = 1', 'e.is_approved = 1'];
$params  = [];

$filterCat     = isset($_GET['category'])   ? (int)$_GET['category']   : 0;
$filterSearch  = isset($_GET['q'])          ? trim($_GET['q'])          : '';
$filterMin     = isset($_GET['min_price'])  ? (float)$_GET['min_price'] : 0;
$filterMax     = isset($_GET['max_price'])  ? (float)$_GET['max_price'] : 0;
$filterCond    = isset($_GET['condition'])  ? $_GET['condition']        : '';
$filterSort    = isset($_GET['sort'])       ? $_GET['sort']             : 'popular';

if ($filterCat)    { $where[] = 'e.category_id = ?'; $params[] = $filterCat; }
if ($filterSearch) { $where[] = '(e.title LIKE ? OR e.description LIKE ? OR e.brand LIKE ?)';
                     $params = array_merge($params, ["%$filterSearch%","%$filterSearch%","%$filterSearch%"]); }
if ($filterMin)    { $where[] = 'e.daily_rate >= ?'; $params[] = $filterMin; }
if ($filterMax)    { $where[] = 'e.daily_rate <= ?'; $params[] = $filterMax; }
if ($filterCond && in_array($filterCond, ['excellent','good','fair','needs_repair'])) {
    $where[] = 'e.condition_rating = ?'; $params[] = $filterCond;
}

$sortMap = [
    'popular'   => 'e.total_rentals DESC',
    'price_asc' => 'e.daily_rate ASC',
    'price_desc'=> 'e.daily_rate DESC',
    'newest'    => 'e.created_at DESC',
    'rating'    => 'e.avg_rating DESC',
];
$orderBy = $sortMap[$filterSort] ?? 'e.total_rentals DESC';

$perPage    = 12;
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $perPage;

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) FROM equipment e $whereSQL");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalItems / $perPage));

$stmt = $db->prepare("
    SELECT e.*, c.name AS cat_name, c.icon AS cat_icon, u.full_name AS owner_name
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    JOIN users u ON e.owner_id = u.id
    $whereSQL
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$items = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1>🚜 Browse Equipment</h1>
        <p><?= $totalItems ?> item<?= $totalItems !== 1 ? 's' : '' ?> available for rent<?= $filterCat ? ' in ' . clean($categories[array_search($filterCat, array_column($categories,'id'))]['name'] ?? '') : '' ?></p>
    </div>
</div>

<main>
<div class="container" style="padding-top:2rem; padding-bottom:3rem;">

    <form method="GET" action="" class="filter-bar">
        <div class="filter-group" style="flex:2;min-width:200px;">
            <label>Search Equipment</label>
            <input type="text" name="q" class="form-control" placeholder="Tractor, harvester, pump..." value="<?= clean($filterSearch) ?>">
        </div>
        <div class="filter-group">
            <label>Category</label>
            <select name="category" class="form-control">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $filterCat === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= $cat['icon'] ?> <?= clean($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group" style="min-width:110px;">
            <label>Min Price/Day</label>
            <input type="number" name="min_price" class="form-control" placeholder="$0" value="<?= $filterMin ?: '' ?>" min="0">
        </div>
        <div class="filter-group" style="min-width:110px;">
            <label>Max Price/Day</label>
            <input type="number" name="max_price" class="form-control" placeholder="Any" value="<?= $filterMax ?: '' ?>" min="0">
        </div>
        <div class="filter-group">
            <label>Condition</label>
            <select name="condition" class="form-control">
                <option value="">Any Condition</option>
                <option value="excellent" <?= $filterCond==='excellent'?'selected':'' ?>>Excellent</option>
                <option value="good"      <?= $filterCond==='good'     ?'selected':'' ?>>Good</option>
                <option value="fair"      <?= $filterCond==='fair'     ?'selected':'' ?>>Fair</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Sort By</label>
            <select name="sort" class="form-control">
                <option value="popular"    <?= $filterSort==='popular'   ?'selected':'' ?>>Most Popular</option>
                <option value="price_asc"  <?= $filterSort==='price_asc' ?'selected':'' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $filterSort==='price_desc'?'selected':'' ?>>Price: High to Low</option>
                <option value="newest"     <?= $filterSort==='newest'    ?'selected':'' ?>>Newest First</option>
            </select>
        </div>
        <div class="filter-group" style="min-width:auto;flex:0;">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primary">🔍 Search</button>
        </div>
        <?php if ($filterSearch || $filterCat || $filterMin || $filterMax || $filterCond): ?>
        <div class="filter-group" style="min-width:auto;flex:0;">
            <label>&nbsp;</label>
            <a href="equipment.php" class="btn btn-outline">✕ Clear</a>
        </div>
        <?php endif; ?>
    </form>

    <?php if (empty($items)): ?>
        <div class="empty-state">
            <div class="empty-icon">🚜</div>
            <h3>No equipment found</h3>
            <p>Try adjusting your filters or <a href="equipment.php">view all equipment</a>.</p>
        </div>
    <?php else: ?>

    <div class="equipment-grid">
        <?php foreach ($items as $eq): ?>
        <?php
            $images = json_decode($eq['images'] ?? '[]', true);
            $thumb  = !empty($images[0]) ? UPLOAD_URL . $images[0] : null;
        ?>
        <div class="equip-card">
            <div style="position:relative;">
                <?php if ($thumb): ?>
                    <img src="<?= clean($thumb) ?>" alt="<?= clean($eq['title']) ?>" style="width:100%;height:200px;object-fit:cover;">
                <?php else: ?>
                    <div class="equip-img-placeholder">
                        <span style="font-size:4rem;"><?= $eq['cat_icon'] ?></span>
                    </div>
                <?php endif; ?>
                <span class="equip-badge"><?= clean($eq['cat_name']) ?></span>
            </div>
            <div class="equip-body">
                <div class="equip-title"><?= clean($eq['title']) ?></div>
                <div class="equip-meta">
                    <?= $eq['brand'] ? clean($eq['brand']) : '—' ?>
                    <?= $eq['year_manufactured'] ? ' · ' . $eq['year_manufactured'] : '' ?>
                </div>
                <?php if ($eq['location']): ?>
                <div class="equip-location">📍 <?= clean($eq['location']) ?></div>
                <?php endif; ?>
                <div style="display:flex; align-items:center; gap:.75rem; margin-top:.25rem; flex-wrap:wrap;">
                    <span class="equip-condition condition-<?= $eq['condition_rating'] ?>">
                        <?= ucfirst(str_replace('_',' ',$eq['condition_rating'])) ?>
                    </span>
                    <?php if ($eq['avg_rating'] > 0): ?>
                    <span class="stars" title="<?= $eq['avg_rating'] ?> stars">
                        <?= str_repeat('★', round($eq['avg_rating'])) ?><?= str_repeat('☆', 5 - round($eq['avg_rating'])) ?>
                    </span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.8rem;color:var(--text-muted);margin-top:.4rem;">
                    by <?= clean($eq['owner_name']) ?> · <?= $eq['total_rentals'] ?> rental<?= $eq['total_rentals'] !== 1 ? 's' : '' ?>
                </div>
            </div>
            <div class="equip-footer">
                <div class="equip-price">
                    <?= formatMoney($eq['daily_rate']) ?>
                    <span>/ day</span>
                </div>
                <a href="equipment_detail.php?id=<?= $eq['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php
        $queryBase = http_build_query(array_filter([
            'q' => $filterSearch, 'category' => $filterCat ?: null,
            'min_price' => $filterMin ?: null, 'max_price' => $filterMax ?: null,
            'condition' => $filterCond, 'sort' => $filterSort !== 'popular' ? $filterSort : null
        ]));
        for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?<?= $queryBase ?>&page=<?= $p ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>

</div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
