<?php

require_once __DIR__ . '/includes/config.php';
$currentUser = requireLogin('login.php?redirect=profile.php');
$pageTitle   = 'My Profile';

$db  = getDB();
$tab = $_GET['tab'] ?? 'rentals';

$profileErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $profileErrors[] = 'Invalid request.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone']     ?? '');
        $address  = trim($_POST['address']   ?? '');
        $newPw    = $_POST['new_password']   ?? '';
        $confirmPw= $_POST['confirm_password']?? '';

        if (!$fullName) $profileErrors[] = 'Full name is required.';
        if ($newPw && strlen($newPw) < 8) $profileErrors[] = 'New password must be at least 8 characters.';
        if ($newPw && $newPw !== $confirmPw) $profileErrors[] = 'Passwords do not match.';

        if (empty($profileErrors)) {
            if ($newPw) {
                $hash = password_hash($newPw, PASSWORD_BCRYPT, ['cost'=>12]);
                $db->prepare("UPDATE users SET full_name=?,phone=?,address=?,password_hash=? WHERE id=?")
                   ->execute([$fullName,$phone,$address,$hash,$currentUser['id']]);
            } else {
                $db->prepare("UPDATE users SET full_name=?,phone=?,address=? WHERE id=?")
                   ->execute([$fullName,$phone,$address,$currentUser['id']]);
            }
            setFlash('success', 'Profile updated successfully!');
            header('Location: profile.php?tab=settings');
            exit;
        }
        $tab = 'settings';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_rental') {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $rentalId = (int)($_POST['rental_id'] ?? 0);
        $stmt = $db->prepare("UPDATE rentals SET status='cancelled' WHERE id=? AND renter_id=? AND status='pending'");
        $stmt->execute([$rentalId, $currentUser['id']]);
        setFlash('success', 'Rental request cancelled.');
    }
    header('Location: profile.php?tab=rentals');
    exit;
}

$statsRow = $db->prepare("
    SELECT
        (SELECT COUNT(*) FROM rentals WHERE renter_id=? AND status='completed') AS completed,
        (SELECT COUNT(*) FROM rentals WHERE renter_id=?) AS total_rentals,
        (SELECT COUNT(*) FROM equipment WHERE owner_id=? AND is_available=1) AS active_listings,
        (SELECT COALESCE(SUM(total_amount),0) FROM rentals WHERE renter_id=? AND payment_status='paid') AS total_spent
");
$statsRow->execute(array_fill(0, 4, $currentUser['id']));
$stats = $statsRow->fetch();

$myRentals = $db->prepare("
    SELECT r.*, e.title AS equip_title, e.images AS equip_images, e.daily_rate,
           c.icon AS cat_icon, c.name AS cat_name, u.full_name AS owner_name
    FROM rentals r
    JOIN equipment e ON r.equipment_id = e.id
    JOIN categories c ON e.category_id = c.id
    JOIN users u ON e.owner_id = u.id
    WHERE r.renter_id = ?
    ORDER BY r.created_at DESC
");
$myRentals->execute([$currentUser['id']]);
$myRentals = $myRentals->fetchAll();

$myListings = $db->prepare("
    SELECT e.*, c.name AS cat_name, c.icon AS cat_icon,
           (SELECT COUNT(*) FROM rentals WHERE equipment_id=e.id) AS rental_count
    FROM equipment e
    JOIN categories c ON e.category_id = c.id
    WHERE e.owner_id = ?
    ORDER BY e.created_at DESC
");
$myListings->execute([$currentUser['id']]);
$myListings = $myListings->fetchAll();

$incoming = $db->prepare("
    SELECT r.*, e.title AS equip_title, e.images AS equip_images,
           u.full_name AS renter_name, u.phone AS renter_phone, u.email AS renter_email
    FROM rentals r
    JOIN equipment e ON r.equipment_id = e.id
    JOIN users u ON r.renter_id = u.id
    WHERE e.owner_id = ? AND r.status = 'pending'
    ORDER BY r.created_at DESC
");
$incoming->execute([$currentUser['id']]);
$incoming = $incoming->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'],['confirm_rental','reject_rental'])) {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $rid    = (int)($_POST['rental_id'] ?? 0);
        $newSt  = $_POST['action'] === 'confirm_rental' ? 'confirmed' : 'cancelled';
        $stmt   = $db->prepare("UPDATE rentals r JOIN equipment e ON r.equipment_id=e.id SET r.status=? WHERE r.id=? AND e.owner_id=? AND r.status='pending'");
        $stmt->execute([$newSt, $rid, $currentUser['id']]);
        setFlash('success', $newSt === 'confirmed' ? 'Rental confirmed!' : 'Rental request rejected.');
    }
    header('Location: profile.php?tab=requests');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_listing') {
    if (verifyCsrf($_POST['csrf_token'] ?? '')) {
        $lid = (int)($_POST['listing_id'] ?? 0);
        $db->prepare("DELETE FROM equipment WHERE id=? AND owner_id=?")->execute([$lid,$currentUser['id']]);
        setFlash('success', 'Listing deleted.');
    }
    header('Location: profile.php?tab=my_listings');
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-banner" style="padding:1.75rem 1.5rem;">
    <div class="container"><h1>My Dashboard</h1></div>
</div>

<main>
<div class="profile-layout">

    <aside class="profile-sidebar">
        <div class="profile-card">
            <div class="profile-avatar">
                <?php if ($currentUser['profile_photo']): ?>
                    <img src="<?= clean(UPLOAD_URL.$currentUser['profile_photo']) ?>" alt="">
                <?php else: ?>
                    👤
                <?php endif; ?>
            </div>
            <div class="profile-name"><?= clean($currentUser['full_name']) ?></div>
            <div class="profile-role">@<?= clean($currentUser['username']) ?> · <?= ucfirst($currentUser['role']) ?></div>
            <div class="profile-stat-row">
                <div class="profile-stat">
                    <div class="val"><?= $stats['completed'] ?></div>
                    <div class="lbl">Completed</div>
                </div>
                <div class="profile-stat">
                    <div class="val"><?= count($myListings) ?></div>
                    <div class="lbl">Listings</div>
                </div>
                <div class="profile-stat">
                    <div class="val"><?= count($incoming) ?></div>
                    <div class="lbl">Requests</div>
                </div>
            </div>
        </div>

        <nav class="side-nav">
            <a href="?tab=rentals"     class="<?= $tab==='rentals'     ?'active':'' ?>">🗓️ My Rentals</a>
            <a href="?tab=my_listings" class="<?= $tab==='my_listings' ?'active':'' ?>">🚜 My Listings</a>
            <a href="?tab=requests"    class="<?= $tab==='requests'    ?'active':'' ?>">
                📥 Rental Requests
                <?php if (count($incoming)): ?><span style="background:var(--danger);color:#fff;border-radius:999px;font-size:.7rem;padding:1px 7px;margin-left:auto;"><?= count($incoming) ?></span><?php endif; ?>
            </a>
            <a href="?tab=settings"    class="<?= $tab==='settings'    ?'active':'' ?>">⚙️ Settings</a>
            <a href="upload.php">➕ New Listing</a>
            <a href="logout.php" style="color:var(--danger);">🚪 Sign Out</a>
        </nav>
    </aside>

    <div class="profile-main">

        <?php if ($tab === 'rentals'): ?>
        <div class="form-card" style="border-radius:var(--radius-lg);">
            <h2 style="font-size:1.3rem;margin-bottom:1.25rem;">My Rental History</h2>
            <?php if (empty($myRentals)): ?>
                <div class="empty-state" style="padding:2.5rem;">
                    <div class="empty-icon">🚜</div>
                    <h3>No rentals yet</h3>
                    <p>Browse our equipment and make your first rental.</p>
                    <a href="equipment.php" class="btn btn-primary mt-2">Browse Equipment</a>
                </div>
            <?php else: ?>
                <div class="rental-list">
                    <?php foreach ($myRentals as $r): ?>
                    <?php $imgs = json_decode($r['equip_images']??'[]',true); $thumb = !empty($imgs[0])?UPLOAD_URL.$imgs[0]:null; ?>
                    <div class="rental-item">
                        <div class="rental-img">
                            <?php if ($thumb): ?><img src="<?= clean($thumb) ?>" alt=""><?php else: ?><span><?= $r['cat_icon'] ?></span><?php endif; ?>
                        </div>
                        <div>
                            <div class="rental-title"><?= clean($r['equip_title']) ?></div>
                            <div class="rental-dates">📅 <?= date('M j, Y', strtotime($r['start_date'])) ?> → <?= date('M j, Y', strtotime($r['end_date'])) ?> (<?= $r['total_days'] ?> day<?= $r['total_days']!==1?'s':'' ?>)</div>
                            <div class="rental-amount">💰 <?= formatMoney($r['total_amount']) ?></div>
                            <div style="margin-top:.3rem;">by <?= clean($r['owner_name']) ?></div>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:.5rem;align-items:flex-end;">
                            <span class="status-badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
                            <a href="equipment_detail.php?id=<?= $r['equipment_id'] ?>" class="btn btn-outline btn-sm">View</a>
                            <?php if ($r['status'] === 'pending'): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                <input type="hidden" name="action" value="cancel_rental">
                                <input type="hidden" name="rental_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this request?')">Cancel</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif ($tab === 'my_listings'): ?>
        <div class="form-card" style="border-radius:var(--radius-lg);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:1rem;">
                <h2 style="font-size:1.3rem;margin:0;">My Equipment Listings</h2>
                <a href="upload.php" class="btn btn-primary btn-sm">➕ Add New</a>
            </div>
            <?php if (empty($myListings)): ?>
                <div class="empty-state" style="padding:2.5rem;">
                    <div class="empty-icon">🌾</div>
                    <h3>No listings yet</h3>
                    <p>List your equipment and start earning rental income.</p>
                    <a href="upload.php" class="btn btn-primary mt-2">List Equipment</a>
                </div>
            <?php else: ?>
                <div class="equipment-grid" style="grid-template-columns:repeat(auto-fill,minmax(260px,1fr));">
                    <?php foreach ($myListings as $item): ?>
                    <?php $imgs = json_decode($item['images']??'[]',true); $thumb = !empty($imgs[0])?UPLOAD_URL.$imgs[0]:null; ?>
                    <div class="equip-card">
                        <div style="position:relative;">
                            <?php if ($thumb): ?>
                                <img src="<?= clean($thumb) ?>" alt="" style="width:100%;height:160px;object-fit:cover;">
                            <?php else: ?>
                                <div class="equip-img-placeholder" style="height:160px;font-size:3rem;"><?= $item['cat_icon'] ?></div>
                            <?php endif; ?>
                            <span class="equip-badge <?= $item['is_available']?'':'equip-badge--unavailable' ?>"><?= $item['is_available']?'Available':'Unavailable' ?></span>
                        </div>
                        <div class="equip-body">
                            <div class="equip-title"><?= clean($item['title']) ?></div>
                            <div class="equip-meta"><?= $item['rental_count'] ?> rental<?= $item['rental_count']!==1?'s':'' ?></div>
                        </div>
                        <div class="equip-footer" style="flex-wrap:wrap;gap:.5rem;">
                            <div class="equip-price"><?= formatMoney($item['daily_rate']) ?><span>/day</span></div>
                            <div style="display:flex;gap:.4rem;">
                                <a href="equipment_detail.php?id=<?= $item['id'] ?>" class="btn btn-outline btn-sm">View</a>
                                <a href="upload.php?edit=<?= $item['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="action" value="delete_listing">
                                    <input type="hidden" name="listing_id" value="<?= $item['id'] ?>">
                                    <button class="btn btn-danger btn-sm" onclick="return confirm('Delete this listing?')">🗑</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif ($tab === 'requests'): ?>
        <div class="form-card" style="border-radius:var(--radius-lg);">
            <h2 style="font-size:1.3rem;margin-bottom:1.25rem;">📥 Incoming Rental Requests</h2>
            <?php if (empty($incoming)): ?>
                <div class="empty-state" style="padding:2.5rem;">
                    <div class="empty-icon">📭</div>
                    <h3>No pending requests</h3>
                    <p>When someone requests to rent your equipment, it will appear here.</p>
                </div>
            <?php else: ?>
                <div class="rental-list">
                    <?php foreach ($incoming as $req): ?>
                    <?php $imgs = json_decode($req['equip_images']??'[]',true); $thumb = !empty($imgs[0])?UPLOAD_URL.$imgs[0]:null; ?>
                    <div class="rental-item" style="grid-template-columns:90px 1fr;">
                        <div class="rental-img" style="width:90px;height:72px;font-size:1.5rem;">
                            <?php if ($thumb): ?><img src="<?= clean($thumb) ?>" alt=""><?php else: ?>🚜<?php endif; ?>
                        </div>
                        <div>
                            <div class="rental-title"><?= clean($req['equip_title']) ?></div>
                            <div style="font-size:.85rem;margin-bottom:.25rem;">
                                <strong>Renter:</strong> <?= clean($req['renter_name']) ?>
                                <?php if ($req['renter_phone']): ?> · <?= clean($req['renter_phone']) ?><?php endif; ?>
                            </div>
                            <div class="rental-dates">📅 <?= date('M j', strtotime($req['start_date'])) ?> → <?= date('M j, Y', strtotime($req['end_date'])) ?> (<?= $req['total_days'] ?> days)</div>
                            <div class="rental-amount">💰 <?= formatMoney($req['total_amount']) ?></div>
                            <div style="display:flex;gap:.5rem;margin-top:.6rem;">
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="action" value="confirm_rental">
                                    <input type="hidden" name="rental_id" value="<?= $req['id'] ?>">
                                    <button class="btn btn-primary btn-sm">✅ Confirm</button>
                                </form>
                                <form method="POST" action="">
                                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                                    <input type="hidden" name="action" value="reject_rental">
                                    <input type="hidden" name="rental_id" value="<?= $req['id'] ?>">
                                    <button class="btn btn-danger btn-sm" onclick="return confirm('Reject this request?')">✕ Reject</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif ($tab === 'settings'): ?>
        <div class="form-card" style="border-radius:var(--radius-lg);">
            <h2 style="font-size:1.3rem;margin-bottom:1.25rem;">⚙️ Account Settings</h2>

            <?php if (!empty($profileErrors)): ?>
            <div class="alert alert-danger"><?= implode('<br>', array_map('clean',$profileErrors)) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="update_profile">

                <div style="background:var(--green-mist);border-radius:var(--radius-md);padding:1rem 1.25rem;margin-bottom:1.5rem;font-size:.88rem;color:var(--green-deep);">
                    📧 Your username is <strong><?= clean($currentUser['username']) ?></strong> and email is <strong><?= clean($currentUser['email']) ?></strong>. Contact support to change these.
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?= clean($currentUser['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="form-control" value="<?= clean($currentUser['phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Address / Farm Location</label>
                    <textarea name="address" class="form-control" rows="3"><?= clean($currentUser['address'] ?? '') ?></textarea>
                </div>

                <h3 style="font-size:1rem;border-top:1px solid var(--gray-200);padding-top:1.25rem;margin:1.25rem 0 1rem;">Change Password</h3>
                <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1rem;">Leave blank to keep your current password.</p>
                <div class="form-row">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min 8 characters" autocomplete="new-password">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">💾 Save Changes</button>
            </form>
        </div>

        <?php endif; ?>
    </div>
</div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
