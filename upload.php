<?php
require_once __DIR__ . '/includes/config.php';
$currentUser = requireLogin('login.php?redirect=upload.php');
$pageTitle = 'List Your Equipment';

$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editItem = null;
if ($editId) {
    $stmt = $db->prepare("SELECT * FROM equipment WHERE id = ? AND owner_id = ?");
    $stmt->execute([$editId, $currentUser['id']]);
    $editItem = $stmt->fetch();
    if (!$editItem) { $editId = 0; } 
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $title      = trim($_POST['title']       ?? '');
        $catId      = (int)($_POST['category_id'] ?? 0);
        $desc       = trim($_POST['description'] ?? '');
        $brand      = trim($_POST['brand']       ?? '');
        $model      = trim($_POST['model']       ?? '');
        $year       = (int)($_POST['year_manufactured'] ?? 0);
        $condition  = in_array($_POST['condition_rating'] ?? '', ['excellent','good','fair','needs_repair'])
                        ? $_POST['condition_rating'] : 'good';
        $dailyRate  = (float)($_POST['daily_rate']   ?? 0);
        $weeklyRate = (float)($_POST['weekly_rate']  ?? 0);
        $monthRate  = (float)($_POST['monthly_rate'] ?? 0);
        $deposit    = (float)($_POST['deposit_amount'] ?? 0);
        $location   = trim($_POST['location']    ?? '');
        $available  = isset($_POST['is_available']) ? 1 : 0;

        if (!$title)    $errors[] = 'Title is required.';
        if (!$catId)    $errors[] = 'Category is required.';
        if (!$desc)     $errors[] = 'Description is required.';
        if ($dailyRate <= 0) $errors[] = 'Daily rental rate must be greater than 0.';

        $uploadedImages = [];
        if (!empty($_FILES['images']['name'][0])) {
            $uploadDir = UPLOAD_DIR . 'equipment/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            foreach ($_FILES['images']['tmp_name'] as $idx => $tmpName) {
                if ($_FILES['images']['error'][$idx] !== UPLOAD_ERR_OK) continue;
                if ($_FILES['images']['size'][$idx] > MAX_FILE_SIZE) {
                    $errors[] = 'File ' . clean($_FILES['images']['name'][$idx]) . ' is too large (max 5MB).';
                    continue;
                }
                $mime = mime_content_type($tmpName);
                if (!in_array($mime, ALLOWED_IMAGE_TYPES)) {
                    $errors[] = 'Invalid file type. Only JPEG, PNG, and WebP allowed.';
                    continue;
                }
                $ext      = pathinfo($_FILES['images']['name'][$idx], PATHINFO_EXTENSION);
                $filename = 'equipment/' . bin2hex(random_bytes(8)) . '.' . strtolower($ext);
                if (move_uploaded_file($tmpName, UPLOAD_DIR . $filename)) {
                    $uploadedImages[] = $filename;
                }
            }
        }

        $existingImages = [];
        if ($editItem) {
            $existingImages = json_decode($editItem['images'] ?? '[]', true) ?: [];
        }
        $finalImages = array_merge($existingImages, $uploadedImages);

        if (empty($errors)) {
            $imagesJson = json_encode(array_values($finalImages));
            if ($editItem) {
                $stmt = $db->prepare("
                    UPDATE equipment SET
                        category_id=?, title=?, description=?, brand=?, model=?,
                        year_manufactured=?, condition_rating=?, daily_rate=?,
                        weekly_rate=?, monthly_rate=?, deposit_amount=?,
                        location=?, images=?, is_available=?
                    WHERE id=? AND owner_id=?
                ");
                $stmt->execute([
                    $catId, $title, $desc, $brand ?: null, $model ?: null,
                    $year ?: null, $condition, $dailyRate,
                    $weeklyRate ?: null, $monthRate ?: null, $deposit,
                    $location ?: null, $imagesJson, $available,
                    $editId, $currentUser['id']
                ]);
                setFlash('success', 'Equipment listing updated successfully!');
            } else {
                $stmt = $db->prepare("
                    INSERT INTO equipment
                        (owner_id,category_id,title,description,brand,model,year_manufactured,
                         condition_rating,daily_rate,weekly_rate,monthly_rate,deposit_amount,
                         location,images,is_available,is_approved)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)
                ");
                $stmt->execute([
                    $currentUser['id'], $catId, $title, $desc,
                    $brand ?: null, $model ?: null, $year ?: null,
                    $condition, $dailyRate,
                    $weeklyRate ?: null, $monthRate ?: null, $deposit,
                    $location ?: null, $imagesJson, $available
                ]);
                setFlash('success', '🎉 Equipment listed successfully! It is now live.');
            }
            header('Location: profile.php?tab=my_listings');
            exit;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-banner">
    <div class="container">
        <h1><?= $editItem ? '✏️ Edit Listing' : '➕ List Your Equipment' ?></h1>
        <p><?= $editItem ? 'Update your equipment details.' : 'Share your equipment with farmers and earn rental income.' ?></p>
    </div>
</div>

<main>
<div class="container" style="max-width:820px;padding-top:2rem;padding-bottom:3rem;">

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-3">
        <strong>Please fix the following errors:</strong><br>
        <?= implode('<br>', array_map('clean', $errors)) ?>
    </div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" action="" enctype="multipart/form-data" novalidate id="uploadForm">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <h2 style="font-size:1.4rem;margin-bottom:1.5rem;padding-bottom:.75rem;border-bottom:1px solid var(--gray-200);">
                Basic Information
            </h2>

            <div class="form-group">
                <label for="title">Equipment Title *</label>
                <input type="text" id="title" name="title" class="form-control"
                       placeholder="e.g. John Deere 5075E Utility Tractor"
                       value="<?= clean($editItem['title'] ?? $_POST['title'] ?? '') ?>" required maxlength="150">
                <span class="hint">Be descriptive — include brand and model if possible.</span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" class="form-control" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"
                            <?= ($editItem['category_id'] ?? $_POST['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= $cat['icon'] ?> <?= clean($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="condition_rating">Condition *</label>
                    <select id="condition_rating" name="condition_rating" class="form-control">
                        <?php foreach (['excellent','good','fair','needs_repair'] as $c): ?>
                        <option value="<?= $c ?>" <?= ($editItem['condition_rating'] ?? 'good') === $c ? 'selected' : '' ?>>
                            <?= ucfirst(str_replace('_',' ',$c)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="brand">Brand / Manufacturer</label>
                    <input type="text" id="brand" name="brand" class="form-control"
                           placeholder="e.g. John Deere"
                           value="<?= clean($editItem['brand'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="model">Model</label>
                    <input type="text" id="model" name="model" class="form-control"
                           placeholder="e.g. 5075E"
                           value="<?= clean($editItem['model'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="year_manufactured">Year of Manufacture</label>
                    <input type="number" id="year_manufactured" name="year_manufactured" class="form-control"
                           placeholder="e.g. 2019" min="1950" max="<?= date('Y') ?>"
                           value="<?= (int)($editItem['year_manufactured'] ?? 0) ?: '' ?>">
                </div>
                <div class="form-group">
                    <label for="location">Location / Area</label>
                    <input type="text" id="location" name="location" class="form-control"
                           placeholder="e.g. Springfield, IL"
                           value="<?= clean($editItem['location'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description *</label>
                <textarea id="description" name="description" class="form-control" rows="5"
                          placeholder="Describe the equipment: capabilities, usage history, any special instructions, fuel type, attachments included..." required><?= clean($editItem['description'] ?? '') ?></textarea>
            </div>

            <h2 style="font-size:1.4rem;margin:1.5rem 0 1rem;padding-bottom:.75rem;border-bottom:1px solid var(--gray-200);">
                Pricing
            </h2>

            <div class="form-row">
                <div class="form-group">
                    <label for="daily_rate">Daily Rate ($) *</label>
                    <input type="number" id="daily_rate" name="daily_rate" class="form-control"
                           placeholder="0.00" min="0" step="0.01"
                           value="<?= $editItem['daily_rate'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label for="weekly_rate">Weekly Rate ($) <small style="font-weight:400;color:var(--text-muted);">optional</small></label>
                    <input type="number" id="weekly_rate" name="weekly_rate" class="form-control"
                           placeholder="0.00" min="0" step="0.01"
                           value="<?= $editItem['weekly_rate'] ?? '' ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="monthly_rate">Monthly Rate ($) <small style="font-weight:400;color:var(--text-muted);">optional</small></label>
                    <input type="number" id="monthly_rate" name="monthly_rate" class="form-control"
                           placeholder="0.00" min="0" step="0.01"
                           value="<?= $editItem['monthly_rate'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label for="deposit_amount">Security Deposit ($)</label>
                    <input type="number" id="deposit_amount" name="deposit_amount" class="form-control"
                           placeholder="0.00" min="0" step="0.01"
                           value="<?= $editItem['deposit_amount'] ?? '' ?>">
                    <span class="hint">Refundable deposit collected from renter.</span>
                </div>
            </div>

            <h2 style="font-size:1.4rem;margin:1.5rem 0 1rem;padding-bottom:.75rem;border-bottom:1px solid var(--gray-200);">
                Photos
            </h2>

            <?php if ($editItem && !empty($existingImages ?? [])): ?>
            <div style="margin-bottom:1rem;">
                <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:.5rem;">Current photos:</p>
                <div class="preview-grid">
                    <?php foreach (json_decode($editItem['images'],true) ?: [] as $img): ?>
                    <div class="preview-item">
                        <img src="<?= clean(UPLOAD_URL.$img) ?>" alt="">
                    </div>
                    <?php endforeach; ?>
                </div>
                <p style="font-size:.78rem;color:var(--text-muted);margin-top:.5rem;">Uploading new photos will be added alongside existing ones.</p>
            </div>
            <?php endif; ?>

            <div class="drop-zone" id="dropZone" onclick="document.getElementById('imagesInput').click()">
                <div class="drop-zone-icon">📷</div>
                <p><strong>Click to upload</strong> or drag and drop photos here</p>
                <p style="font-size:.8rem;margin-top:.25rem;">JPEG, PNG, WebP — up to 5MB each — max 8 photos</p>
            </div>
            <input type="file" id="imagesInput" name="images[]" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
            <div class="preview-grid" id="previewGrid"></div>

            <div class="form-group mt-3">
                <label style="display:flex;align-items:center;gap:.75rem;cursor:pointer;">
                    <input type="checkbox" name="is_available" value="1"
                           <?= ($editItem['is_available'] ?? 1) ? 'checked' : '' ?>
                           style="width:18px;height:18px;accent-color:var(--green-mid);">
                    <span>Equipment is available for rent immediately</span>
                </label>
            </div>

            <div style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary btn-lg">
                    <?= $editItem ? '💾 Save Changes' : '🌾 Publish Listing' ?>
                </button>
                <a href="profile.php" class="btn btn-outline btn-lg">Cancel</a>
            </div>
        </form>
    </div>
</div>
</main>

<script>
const dropZone   = document.getElementById('dropZone');
const imgInput   = document.getElementById('imagesInput');
const prevGrid   = document.getElementById('previewGrid');
let fileList     = [];

dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
dropZone.addEventListener('drop', e => {
    e.preventDefault(); dropZone.classList.remove('dragover');
    handleFiles(e.dataTransfer.files);
});
imgInput.addEventListener('change', () => handleFiles(imgInput.files));

function handleFiles(files) {
    Array.from(files).forEach(file => {
        if (fileList.length >= 8) return;
        if (!['image/jpeg','image/png','image/webp'].includes(file.type)) return;
        fileList.push(file);
        const reader = new FileReader();
        reader.onload = e => {
            const div = document.createElement('div');
            div.className = 'preview-item';
            const idx = fileList.length - 1;
            div.innerHTML = `<img src="${e.target.result}" alt=""><button class="preview-remove" type="button" onclick="removeImg(${idx},this)">✕</button>`;
            prevGrid.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
    syncFileInput();
}

function removeImg(idx, btn) {
    fileList.splice(idx, 1);
    btn.closest('.preview-item').remove();
    prevGrid.querySelectorAll('.preview-remove').forEach((b,i) => b.setAttribute('onclick',`removeImg(${i},this)`));
    syncFileInput();
}

function syncFileInput() {
    const dt = new DataTransfer();
    fileList.forEach(f => dt.items.add(f));
    imgInput.files = dt.files;
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
