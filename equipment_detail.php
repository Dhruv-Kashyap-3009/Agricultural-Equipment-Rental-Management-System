<?php
require_once __DIR__ . '/includes/config.php';
$currentUser = getCurrentUser();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { header('Location: equipment.php'); exit; }

$db = getDB();
$eq = $db->prepare("
    SELECT e.*, c.name AS cat_name, c.icon AS cat_icon,
           u.full_name AS owner_name, u.phone AS owner_phone, u.id AS owner_id,
           u.created_at AS owner_since
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    JOIN users u ON e.owner_id = u.id
    WHERE e.id = ? AND e.is_approved = 1
");
$eq->execute([$id]);
$eq = $eq->fetch();
if (!$eq) { header('Location: equipment.php'); exit; }

$images = json_decode($eq['images'] ?? '[]', true) ?: [];
$pageTitle = $eq['title'];


$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rent') {
    if (!$currentUser) {
        setFlash('error', 'Please log in to rent equipment.');
        header('Location: login.php');
        exit;
    }
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } elseif ($currentUser['id'] === (int)$eq['owner_id']) {
        $errors[] = 'You cannot rent your own equipment.';
    } else {
        $startDate = $_POST['start_date'] ?? '';
        $endDate   = $_POST['end_date']   ?? '';
        if (!$startDate || !$endDate) {
            $errors[] = 'Please select start and end dates.';
        } elseif ($startDate >= $endDate) {
            $errors[] = 'End date must be after start date.';
        } elseif ($startDate < date('Y-m-d')) {
            $errors[] = 'Start date cannot be in the past.';
        } else {
            $days        = daysBetween($startDate, $endDate);
            $totalAmount = $days * $eq['daily_rate'];

            $conflict = $db->prepare("
                SELECT id FROM rentals
                WHERE equipment_id = ? AND status NOT IN ('cancelled')
                AND NOT (end_date <= ? OR start_date >= ?)
            ");
            $conflict->execute([$id, $startDate, $endDate]);
            if ($conflict->fetch()) {
                $errors[] = 'Equipment is already booked for those dates.';
            } else {
                $ins = $db->prepare("
                    INSERT INTO rentals (renter_id, equipment_id, start_date, end_date, total_days, total_amount, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending')
                ");
                $ins->execute([$currentUser['id'], $id, $startDate, $endDate, $days, $totalAmount]);
                setFlash('success', "Rental request sent! The owner will confirm your booking for {$days} day(s).");
                header("Location: equipment_detail.php?id=$id");
                exit;
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<main>
<div class="detail-grid">

    <div>
        <div class="detail-images">
            <div class="detail-main-img" id="mainImg">
                <?php if (!empty($images)): ?>
                    <img src="<?= clean(UPLOAD_URL . $images[0]) ?>" alt="<?= clean($eq['title']) ?>" id="mainImgEl">
                <?php else: ?>
                    <span><?= $eq['cat_icon'] ?></span>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
            <div class="detail-thumb-row">
                <?php foreach ($images as $i => $img): ?>
                <div class="detail-thumb <?= $i===0?'active':'' ?>" onclick="switchImg(this,'<?= clean(UPLOAD_URL.$img) ?>')">
                    <img src="<?= clean(UPLOAD_URL.$img) ?>" alt="">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        
        <div class="form-card mt-3" style="border-radius:var(--radius-lg);padding:1.75rem;">
            <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.5rem;">
                <span style="font-size:1.5rem;"><?= $eq['cat_icon'] ?></span>
                <span style="color:var(--green-mid);font-size:.82rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;"><?= clean($eq['cat_name']) ?></span>
            </div>
            <h1 style="font-size:1.8rem;margin-bottom:.5rem;"><?= clean($eq['title']) ?></h1>

            <div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-bottom:1.25rem;">
                <?php if ($eq['brand']): ?><div><strong>Brand:</strong> <?= clean($eq['brand']) ?></div><?php endif; ?>
                <?php if ($eq['model']): ?><div><strong>Model:</strong> <?= clean($eq['model']) ?></div><?php endif; ?>
                <?php if ($eq['year_manufactured']): ?><div><strong>Year:</strong> <?= $eq['year_manufactured'] ?></div><?php endif; ?>
                <div><span class="equip-condition condition-<?= $eq['condition_rating'] ?>"><?= ucfirst(str_replace('_',' ',$eq['condition_rating'])) ?></span></div>
            </div>

            <h3 style="font-size:1rem;margin-bottom:.5rem;">Description</h3>
            <p style="color:var(--text-body);line-height:1.7;"><?= nl2br(clean($eq['description'])) ?></p>

            <?php if ($eq['location']): ?>
            <div style="margin-top:1rem;">📍 <strong>Location:</strong> <?= clean($eq['location']) ?></div>
            <?php endif; ?>

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.25rem;">
                <div style="background:var(--green-mist);padding:.6rem 1rem;border-radius:var(--radius-md);font-size:.88rem;">
                    🗓️ <strong><?= $eq['total_rentals'] ?></strong> rentals completed
                </div>
                <?php if ($eq['avg_rating'] > 0): ?>
                <div style="background:var(--green-mist);padding:.6rem 1rem;border-radius:var(--radius-md);font-size:.88rem;">
                    ⭐ <strong><?= number_format($eq['avg_rating'],1) ?></strong> avg rating
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    
    <div class="detail-sidebar">
        <div class="price-card">
            <div class="price-big">
                <?= formatMoney($eq['daily_rate']) ?>
                <sub>/ day</sub>
            </div>
            <?php if ($eq['weekly_rate']): ?>
            <div style="font-size:.85rem;color:var(--text-muted);margin-top:.25rem;"><?= formatMoney($eq['weekly_rate']) ?> / week</div>
            <?php endif; ?>
            <?php if ($eq['deposit_amount'] > 0): ?>
            <div style="font-size:.82rem;color:var(--text-muted);margin-top:.1rem;">Deposit: <?= formatMoney($eq['deposit_amount']) ?></div>
            <?php endif; ?>

            <?php if (!$eq['is_available']): ?>
                <div class="alert alert-warning mt-2">This equipment is currently unavailable.</div>
            <?php elseif (!$currentUser): ?>
                <div class="alert alert-info mt-2">
                    <a href="login.php">Log in</a> to request a rental.
                </div>
                <a href="login.php" class="btn btn-primary btn-lg btn-block mt-2">🔑 Log In to Rent</a>
            <?php elseif ($currentUser['id'] === (int)$eq['owner_id']): ?>
                <div class="alert alert-info mt-2">This is your listing.</div>
                <a href="upload.php?edit=<?= $eq['id'] ?>" class="btn btn-outline btn-block mt-2">✏️ Edit Listing</a>
            <?php else: ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger mt-2">
                        <?= implode('<br>', array_map('clean', $errors)) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="rentalForm">
                    <input type="hidden" name="action" value="rent">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                    <div class="form-group mt-2">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date" class="form-control"
                               min="<?= date('Y-m-d') ?>"
                               value="<?= clean($_POST['start_date'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date" class="form-control"
                               min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                               value="<?= clean($_POST['end_date'] ?? '') ?>" required>
                    </div>

                    
                    <div id="pricePreview" style="background:var(--green-mist);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem;display:none;">
                        <div style="display:flex;justify-content:space-between;font-size:.88rem;color:var(--text-muted);">
                            <span>Daily rate</span>
                            <span><?= formatMoney($eq['daily_rate']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.88rem;color:var(--text-muted);margin-top:.3rem;">
                            <span>Duration</span>
                            <span id="previewDays">—</span>
                        </div>
                        <?php if ($eq['deposit_amount'] > 0): ?>
                        <div style="display:flex;justify-content:space-between;font-size:.88rem;color:var(--text-muted);margin-top:.3rem;">
                            <span>Deposit</span>
                            <span><?= formatMoney($eq['deposit_amount']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div style="display:flex;justify-content:space-between;font-weight:700;color:var(--green-deep);margin-top:.5rem;font-size:1.05rem;border-top:1px solid var(--green-pale);padding-top:.5rem;">
                            <span>Total Estimate</span>
                            <span id="previewTotal">—</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">📋 Request Rental</button>
                    <p style="font-size:.78rem;color:var(--text-muted);text-align:center;margin-top:.5rem;">No payment charged yet — owner must confirm.</p>
                </form>
            <?php endif; ?>
        </div>

        
        <div style="background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-lg);padding:1.25rem;margin-top:1rem;font-size:.875rem;">
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;"><span>✅</span> Secure booking process</div>
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;"><span>🤝</span> No payment until confirmed</div>
            <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.6rem;"><span>📞</span> Direct owner contact</div>
            <div style="display:flex;align-items:center;gap:.5rem;"><span>⭐</span> Community reviews</div>
        </div>
    </div>

</div>
</main>

<script>

function switchImg(thumb, url) {
    document.querySelectorAll('.detail-thumb').forEach(t => t.classList.remove('active'));
    thumb.classList.add('active');
    const el = document.getElementById('mainImgEl');
    if (el) el.src = url;
}


const dailyRate  = <?= (float)$eq['daily_rate'] ?>;
const depositAmt = <?= (float)$eq['deposit_amount'] ?>;
const startInput = document.getElementById('start_date');
const endInput   = document.getElementById('end_date');

function calcPrice() {
    const s = new Date(startInput.value);
    const e = new Date(endInput.value);
    if (!startInput.value || !endInput.value || e <= s) {
        document.getElementById('pricePreview').style.display = 'none';
        return;
    }
    const days = Math.ceil((e - s) / 86400000);
    if (days < 1) return;
    const total = (days * dailyRate) + depositAmt;
    document.getElementById('previewDays').textContent  = days + ' day' + (days !== 1 ? 's' : '');
    document.getElementById('previewTotal').textContent = '$' + total.toFixed(2);
    document.getElementById('pricePreview').style.display = 'block';
    endInput.min = new Date(s.getTime() + 86400000).toISOString().split('T')[0];
}
startInput?.addEventListener('change', calcPrice);
endInput?.addEventListener('change', calcPrice);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
