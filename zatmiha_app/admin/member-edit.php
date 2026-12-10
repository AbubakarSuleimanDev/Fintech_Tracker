<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$member = db_fetch_one("SELECT * FROM members WHERE id = ?", 'i', [$id]);
if (!$member) {
    flash('error', 'Member not found.');
    redirect('members.php');
}

$errors = [];

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $name = trim($_POST['full_name'] ?? '');
        $joined = trim($_POST['joined_at'] ?? '');
        $weeklyInput = trim($_POST['weekly_amount'] ?? '');

        if ($name === '' || mb_strlen($name) < 2) $errors[] = 'Full name is required.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $joined)) $errors[] = 'Invalid joining date.';
        
        $weeklyCents = money_to_cents($weeklyInput);
        if ($weeklyCents <= 0) $errors[] = 'Weekly amount must be greater than zero.';

        // Photo upload
        $newPhoto = $member['profile_photo'];
        if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['photo'];
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $f['tmp_name']);
            finfo_close($finfo);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Photo must be JPEG, PNG, or WebP.';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Photo must be 2 MB or smaller.';
            } else {
                if (!is_dir(PROFILES_PATH)) @mkdir(PROFILES_PATH, 0755, true);
                $fname = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (move_uploaded_file($f['tmp_name'], PROFILES_PATH . '/' . $fname)) {
                    // Delete old photo
                    if ($member['profile_photo'] && is_file(PROFILES_PATH . '/' . $member['profile_photo'])) {
                        @unlink(PROFILES_PATH . '/' . $member['profile_photo']);
                    }
                    $newPhoto = $fname;
                } else {
                    $errors[] = 'Could not save uploaded photo.';
                }
            }
        }

        // Remove photo checkbox
        if (!empty($_POST['remove_photo']) && $newPhoto) {
            if (is_file(PROFILES_PATH . '/' . $newPhoto)) @unlink(PROFILES_PATH . '/' . $newPhoto);
            $newPhoto = null;
        }

        if (empty($errors)) {
            db_exec("UPDATE members SET full_name = ?, joined_at = ?, weekly_amount = ?, profile_photo = ? WHERE id = ?",
                    'ssssi', [$name, $joined, cents_to_money($weeklyCents), $newPhoto, $id]);
            flash('success', 'Member updated.');
            redirect('member-edit.php?id=' . $id);
        }
    }

    if ($action === 'archive') {
        db_exec("UPDATE members SET status = 'archived', archived_at = NOW() WHERE id = ?", 'i', [$id]);
        flash('success', 'Member archived. Historical records preserved.');
        redirect('member-edit.php?id=' . $id);
    }
    if ($action === 'restore') {
        db_exec("UPDATE members SET status = 'active', archived_at = NULL WHERE id = ?", 'i', [$id]);
        flash('success', 'Member restored.');
        redirect('member-edit.php?id=' . $id);
    }
}

// Reload after POST
$member = db_fetch_one("SELECT * FROM members WHERE id = ?", 'i', [$id]);
$activeCycle = get_active_cycle();
$totals  = $activeCycle ? member_totals($id, (int) $activeCycle['id']) : null;
$photo   = photo_url($member['profile_photo']);

admin_header('Edit Member');
?>
<?php foreach ($errors as $err): ?>
    <div class="flash flash-error mb-3"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card mb-4">
    <div class="flex-center gap-4" style="flex-wrap: wrap;">
        <div class="avatar avatar-lg">
            <?php if ($photo): ?>
                <img src="<?= e($photo) ?>" alt="">
            <?php else: ?>
                <?= e(avatar_initials($member['full_name'])) ?>
            <?php endif; ?>
        </div>
        <div style="flex:1;">
            <h2 style="margin:0;"><?= e($member['full_name']) ?></h2>
            <p class="text-muted text-sm" style="margin:0;">
                Joined <?= e(format_date($member['joined_at'])) ?>
                · <span class="badge badge-<?= $member['status']==='active'?'paid':'upcoming' ?>">
                    <?= e(ucfirst($member['status'])) ?>
                </span>
                · Weekly <strong><?= e(format_money_short(money_to_cents($member['weekly_amount']))) ?></strong>
            </p>
        </div>
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;">Edit details</h3>
    <form method="post" action="member-edit.php?id=<?= $id ?>" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="form-row" style="margin:0;">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" required
                       value="<?= e($_POST['full_name'] ?? $member['full_name']) ?>">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="joined_at">Joining date</label>
                <input type="date" id="joined_at" name="joined_at" required
                       value="<?= e($_POST['joined_at'] ?? $member['joined_at']) ?>">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="weekly_amount">Weekly Amount (₦)</label>
                <input type="number" step="1" min="0" id="weekly_amount" name="weekly_amount" required 
                    value="<?= e($member['weekly_amount']) ?>">
            </div>
        </div>
        <div class="form-row mt-4">
            <label for="photo">Profile photo (optional, max 2 MB)</label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
            <?php if ($member['profile_photo']): ?>
                <label style="font-weight: normal; margin-top: var(--sp-2); display: flex; align-items: center; gap: var(--sp-2);">
                    <input type="checkbox" name="remove_photo" value="1"> Remove current photo
                </label>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <a href="members.php" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn">Save changes</button>
        </div>
    </form>
</div>

<div class="card mt-4">
    <h3 style="margin-top:0;">Membership</h3>
    <?php if ($member['status'] === 'active'): ?>
        <p class="text-muted">Archiving hides the member from the public directory. Their payment history is preserved and they will still be reactivated into the new cycle on reset.</p>
        <form method="post" action="member-edit.php?id=<?= $id ?>"
              onsubmit="return confirm('Archive this member? Their payment records will be preserved.');">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="archive">
            <button type="submit" class="btn btn-danger">Archive member</button>
        </form>
    <?php else: ?>
        <p class="text-muted">Archived on <?= e(format_date($member['archived_at'], 'M j, Y')) ?>. Restoring puts them back in the active directory.</p>
        <form method="post" action="member-edit.php?id=<?= $id ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="restore">
            <button type="submit" class="btn btn-success">Restore member</button>
        </form>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>