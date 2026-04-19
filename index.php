<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Home';
$currentUser = getCurrentUser();

$db = getDB();
$featured = $db->query("
    SELECT e.*, c.name AS cat_name, c.icon AS cat_icon,
           u.full_name AS owner_name
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    JOIN users u ON e.owner_id = u.id
    WHERE e.is_available = 1 AND e.is_approved = 1
    ORDER BY e.total_rentals DESC, e.created_at DESC
    LIMIT 6
")->fetchAll();

$categories = $db->query("
    SELECT c.*, COUNT(e.id) AS equipment_count
    FROM categories c
    LEFT JOIN equipment e ON e.category_id = c.id AND e.is_available = 1 AND e.is_approved = 1
    GROUP BY c.id
    ORDER BY c.name
")->fetchAll();

$stats = $db->query("
    SELECT
        (SELECT COUNT(*) FROM equipment WHERE is_available=1 AND is_approved=1) AS available,
        (SELECT COUNT(*) FROM users) AS members,
        (SELECT COUNT(*) FROM rentals WHERE status IN ('completed','active')) AS rentals,
        (SELECT COUNT(DISTINCT location) FROM equipment WHERE location IS NOT NULL) AS locations
")->fetch();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-content">
        <span class="hero-tag">🌱 Farm Smarter, Not Harder</span>
        <h1>Rent the <span>Agricultural</span><br>Equipment You Need</h1>
        <p>Connect with local farmers and dealers. Access tractors, harvesters, irrigation systems and more — without the commitment of ownership.</p>
        <div class="hero-btns">
            <a href="equipment.php" class="btn btn-primary btn-lg">🔍 Browse Equipment</a>
            <?php if (!$currentUser): ?>
                <a href="login.php" class="btn btn-secondary btn-lg">📋 List Your Equipment</a>
            <?php else: ?>
                <a href="upload.php" class="btn btn-secondary btn-lg">➕ List Your Equipment</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="stats-strip">
    <div class="stats-grid">
        <div class="stat-item">
            <div class="stat-num"><?= number_format($stats['available']) ?>+</div>
            <div class="stat-label">Equipment Listed</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= number_format($stats['members']) ?>+</div>
            <div class="stat-label">Registered Members</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= number_format($stats['rentals']) ?>+</div>
            <div class="stat-label">Successful Rentals</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= number_format($stats['locations']) ?>+</div>
            <div class="stat-label">Locations Covered</div>
        </div>
    </div>
</div>

<section class="section" style="background: var(--white);">
    <div class="container">
        <div class="section-header">
            <h2>Browse by Category</h2>
            <p>From heavy tractors to precision seeders — find the right tool for the job.</p>
        </div>
        <div class="categories-grid">
            <?php foreach ($categories as $cat): ?>
            <a href="equipment.php?category=<?= $cat['id'] ?>" class="category-card">
                <div class="cat-icon"><?= $cat['icon'] ?></div>
                <div class="cat-name"><?= clean($cat['name']) ?></div>
                <small style="color:var(--text-muted);font-size:.72rem;"><?= $cat['equipment_count'] ?> available</small>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if (!empty($featured)): ?>
<section class="section" style="background: var(--gray-100);">
    <div class="container">
        <div class="section-header">
            <h2>Most Popular Equipment</h2>
            <p>Highly rated machines trusted by farmers across the region.</p>
        </div>
        <div class="equipment-grid">
            <?php foreach ($featured as $eq): ?>
            <?php
                $images = json_decode($eq['images'] ?? '[]', true);
                $thumb = !empty($images[0]) ? UPLOAD_URL . $images[0] : null;
            ?>
            <div class="equip-card">
                <div class="equip-img-placeholder" style="position:relative;">
                    <?php if ($thumb): ?>
                        <img src="<?= clean($thumb) ?>" alt="<?= clean($eq['title']) ?>" style="width:100%;height:200px;object-fit:cover;">
                    <?php else: ?>
                        <span><?= $eq['cat_icon'] ?></span>
                    <?php endif; ?>
                    <span class="equip-badge"><?= clean($eq['cat_name']) ?></span>
                </div>
                <div class="equip-body">
                    <div class="equip-category"><?= clean($eq['cat_name']) ?></div>
                    <div class="equip-title"><?= clean($eq['title']) ?></div>
                    <div class="equip-meta">
                        <?= $eq['brand'] ? clean($eq['brand']) : '' ?>
                        <?= $eq['year_manufactured'] ? ' · ' . $eq['year_manufactured'] : '' ?>
                    </div>
                    <?php if ($eq['location']): ?>
                    <div class="equip-location">📍 <?= clean($eq['location']) ?></div>
                    <?php endif; ?>
                    <span class="equip-condition condition-<?= $eq['condition_rating'] ?>">
                        <?= ucfirst(str_replace('_', ' ', $eq['condition_rating'])) ?>
                    </span>
                </div>
                <div class="equip-footer">
                    <div class="equip-price">
                        <?= formatMoney($eq['daily_rate']) ?>
                        <span>/ day</span>
                    </div>
                    <a href="equipment_detail.php?id=<?= $eq['id'] ?>" class="btn btn-primary btn-sm">View →</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="equipment.php" class="btn btn-outline">View All Equipment →</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" style="background: var(--white);">
    <div class="container">
        <div class="section-header">
            <h2>How AgroRent Works</h2>
            <p>Simple. Fast. Reliable. Get the equipment you need in three easy steps.</p>
        </div>
        <div class="how-grid">
            <div class="how-step">
                <div class="step-num">1</div>
                <h3>Browse & Search</h3>
                <p>Search thousands of listings by equipment type, location, and availability. Filter by price and condition.</p>
            </div>
            <div class="how-step">
                <div class="step-num">2</div>
                <h3>Book & Confirm</h3>
                <p>Select your rental dates, send a request to the owner, and receive confirmation quickly.</p>
            </div>
            <div class="how-step">
                <div class="step-num">3</div>
                <h3>Pick Up & Work</h3>
                <p>Meet the owner, pick up the equipment, and get your job done. Return when finished.</p>
            </div>
            <div class="how-step">
                <div class="step-num">4</div>
                <h3>Review & Repeat</h3>
                <p>Leave a review for the equipment and owner. Build trust in the community for future rentals.</p>
            </div>
        </div>
    </div>
</section>

<?php if (!$currentUser): ?>
<section style="background: linear-gradient(135deg, var(--earth-mid), var(--earth-dark)); padding: 4rem 1.5rem; text-align: center;">
    <div class="container">
        <h2 style="color: var(--earth-pale); margin-bottom: .75rem;">Have Equipment Sitting Idle?</h2>
        <p style="color: var(--earth-light); font-size: 1.05rem; margin-bottom: 2rem; max-width: 540px; margin-left:auto; margin-right:auto;">
            Turn your unused machinery into income. List your equipment on AgroRent and connect with farmers who need it.
        </p>
        <a href="login.php?tab=register" class="btn btn-gold btn-lg">Start Earning Today 🌾</a>
    </div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
