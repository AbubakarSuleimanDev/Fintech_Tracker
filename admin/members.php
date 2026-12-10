<?php
require_once __DIR__ . '/../includes/layout.php';
$admin = require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['full_name'] ?? '');
    $joined = trim($_POST['joined_at'] ?? '');
    $weeklyInput = trim($_POST['weekly_amount'] ?? '200.00');
    
    if ($name === '' || mb_strlen($name) < 2) {
        $errors[] = 'Full name is required (at least 2 characters).';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $joined)) {
        $errors[] = 'A valid joining date is required.';
    }
    $weeklyCents = money_to_cents($weeklyInput);
    if ($weeklyCents <= 0) {
        $errors[] = 'Weekly amount must be greater than zero.';
    }
    
    if (empty($errors)) {
        $dup = db_fetch_one("SELECT id FROM members WHERE full_name = ? AND status = 'active'", 's', [$name]);
        if ($dup) {
            $errors[] = "A member named '{$name}' already exists. Confirm before adding a duplicate.";
        }
    }
    if (empty($errors)) {
        db_exec("INSERT INTO members (full_name, joined_at, weekly_amount, status) VALUES (?, ?, ?, 'active')",
                'sss', [$name, $joined, cents_to_money($weeklyCents)]);
        flash('success', "Member '{$name}' added.");
        redirect('members.php');
    }
}

$filter = $_GET['filter'] ?? 'active';
$search = trim($_GET['q'] ?? '');
$where = [];
$params = [];
$types = '';
if ($filter === 'active')   $where[] = "status = 'active'";
if ($filter === 'archived') $where[] = "status = 'archived'";
if ($search !== '') {
    $where[] = "full_name LIKE ?";
    $params[] = '%' . $search . '%';
    $types .= 's';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$members = db_fetch_all(
    "SELECT * FROM members $whereSql ORDER BY full_name ASC",
    $types, $params
);

admin_header('Members');
?>

<style>
    .search-clear-btn {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--gray-200);
        color: var(--gray-600);
        border: none;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        font-size: 12px;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.2s;
    }
    .search-clear-btn:hover {
        background: var(--gray-400);
        color: var(--white);
    }
    .weekly-chip {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        background: var(--green-bg);
        color: var(--green);
        font-weight: 600;
        font-size: 0.8rem;
        white-space: nowrap;
    }
</style>

<?php foreach ($errors as $err): ?>
    <div class="flash flash-error mb-3"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card mb-4">
    <h2 style="margin-top:0;">Add a Member</h2>
    <form method="post" action="members.php">
        <input type="hidden" name="action" value="add">
        <div class="form-grid">
            <div class="form-row" style="margin:0;">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="joined_at">Joining date</label>
                <input type="date" id="joined_at" name="joined_at" required
                       value="<?= e($_POST['joined_at'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="form-row" style="margin:0;">
                <label for="weekly_amount">Weekly Amount (₦)</label>
                <input type="number" step="1" min="0" id="weekly_amount" name="weekly_amount" required 
                    value="<?= e($_POST['weekly_amount'] ?? '0'); ?>">
                
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn">Add member</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="flex-between mb-3" style="flex-wrap: wrap; gap: var(--sp-3);">
        <h2 style="margin:0;">All Members <span data-member-count>(<?= count($members) ?>)</span></h2>
        
        <div class="search-bar" style="margin:0; flex: 1; max-width: 400px; position: relative;">
            <input type="text" id="admin-member-search" placeholder="Search by name…"
                value="<?= e($search) ?>" autocomplete="off" style="padding-right: 35px;">
            <button type="button" id="clear-search-btn" class="search-clear-btn" title="Clear search">✕</button>
        </div>
    </div>

    <div class="filter-pills">
        <a href="?filter=active<?= $search ? '&q=' . urlencode($search) : '' ?>"   class="filter-pill <?= $filter==='active' ? 'active' : '' ?>">Active</a>
        <a href="?filter=archived<?= $search ? '&q=' . urlencode($search) : '' ?>" class="filter-pill <?= $filter==='archived' ? 'active' : '' ?>">Archived</a>
        <a href="?filter=all<?= $search ? '&q=' . urlencode($search) : '' ?>"      class="filter-pill <?= $filter==='all' ? 'active' : '' ?>">All</a>
    </div>

    <div id="admin-member-results">
        <?php if (empty($members)): ?>
            <p class="text-muted text-center" style="padding: var(--sp-5);">No members found.</p>
        <?php else: ?>
            <div class="table-wrap" style="box-shadow:none;">
                <table class="data" id="members-table">
                    <thead>
                        <tr>
                            <th style="width: 50px;"></th>
                            <th>Name</th>
                            <th>Joined</th>
                            <th>Weekly</th>
                            <th class="text-center" style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m): 
                            $photo = photo_url($m['profile_photo']);
                        ?>
                            <tr class="member-row">
                                <td>
                                    <div class="avatar">
                                        <?php if ($photo): ?>
                                            <img src="<?= e($photo) ?>" alt="">
                                        <?php else: ?>
                                            <?= e(avatar_initials($m['full_name'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="member-name"><strong><?= e($m['full_name']) ?></strong></td>
                                <td><?= e(format_date($m['joined_at'])) ?></td>
                                <td>
                                    <span class="weekly-chip"><?= e(format_money_short(money_to_cents($m['weekly_amount']))) ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="member-edit.php?id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-ghost">Edit</a>
                                    <a href="../member.php?id=<?= (int)$m['id'] ?>&from=admin" class="btn btn-sm btn-ghost">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <p id="no-results-msg" class="text-muted text-center" style="padding: var(--sp-5); display: none;">
            No members match your search.
        </p>
    </div>
</div>

<script>
    (function() {
        var input = document.getElementById('admin-member-search');
        var clearBtn = document.getElementById('clear-search-btn');
        var table = document.getElementById('members-table');
        var noResultsMsg = document.getElementById('no-results-msg');

        if (!input || !table) return;
        
        var tbody = table.querySelector('tbody');

        function filterTable() {
            var q = input.value.toLowerCase().trim();
            var visibleCount = 0;

            if (clearBtn) {
                clearBtn.style.display = input.value.length > 0 ? 'flex' : 'none';
            }

            var rows = tbody.querySelectorAll('tr.member-row');
            rows.forEach(function(row) {
                var nameCell = row.querySelector('.member-name');
                var name = nameCell ? nameCell.textContent.toLowerCase() : '';
                if (!q || name.indexOf(q) !== -1) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (noResultsMsg) {
                noResultsMsg.style.display = (visibleCount === 0 && q !== '') ? 'block' : 'none';
            }
        }

        input.addEventListener('input', filterTable);

        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                input.value = '';
                filterTable();
                input.focus();
            });
        }
    })();
</script>

<?php admin_footer(); ?>