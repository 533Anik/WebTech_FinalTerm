<?php
require __DIR__ . '/Dashboard_login.php';

function filterText($key) {
    $value = $_GET[$key] ?? '';
    if (!is_string($value) || str_contains($value, "\0")) {
        global $ajax;
        if ($ajax) {
            jsonResponse(['success' => false, 'message' => 'Invalid search filter.'], 422);
        }
        redirect('Dashboard.php');
    }
    return trim($value);
}

function dashboardLink($changes) {
    global $filters;
    $params = array_merge($filters, $changes);
    $params = array_filter($params, fn($value) => $value !== '');
    return escape('Dashboard.php?' . http_build_query($params));
}

$mine = filterText('mine') === '1';
$q = filterText('q');
$type = filterText('type');
$category = filterText('category');
$location = filterText('location');
$date = filterText('date');
$page = max(1, (int) filterText('page'));
$filters = compact('q', 'type', 'category', 'location', 'date');
if ($mine) {
    $filters['mine'] = '1';
}

try {
    // Always check ownership in the database, even if a form is changed.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_var(post('id'), FILTER_VALIDATE_INT);
        $action = post('action');
        if (!$id || !in_array($action, ['resolve', 'delete'], true)) {
            http_response_code(400);
            exit('Invalid action.');
        }
        if ($action === 'resolve') {
            $changed = query("UPDATE items SET status = 'resolved' WHERE id = ? AND user_id = ? AND status = 'open'",
                  [$id, $user['id']]);
            $_SESSION['notice'] = 'Report marked as resolved.';
        } else {
            $changed = query('DELETE FROM items WHERE id = ? AND user_id = ?', [$id, $user['id']]);
            $_SESSION['notice'] = 'Report deleted.';
        }
        if ($changed !== 1) {
            $_SESSION['notice'] = 'Report unavailable or already changed.';
        }
        redirect('Dashboard.php?mine=1');
    }

    $error = '';
    if ($q !== '' && !preg_match('/^.{2,100}$/uD', $q)) {
        $error = 'Search for 2 to 100 characters.';
    } elseif (!in_array($type, ['', 'lost', 'found'], true)) {
        $error = 'Choose lost or found items.';
    } elseif ($category !== '' && !preg_match('/^[1-9][0-9]*$/D', $category)) {
        $error = 'Choose a valid category.';
    } elseif ($date !== '') {
        $day = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$day || $day->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
            $error = 'Choose a valid date up to today.';
        }
    }
    if ($error && $ajax) {
        jsonResponse(['success' => false, 'message' => $error], 422);
    }

    $stats = query("SELECT COUNT(*) AS total, COUNT(CASE WHEN status = 'open' THEN 1 END) AS open,
                           COUNT(CASE WHEN status = 'resolved' THEN 1 END) AS resolved
                    FROM items WHERE user_id = ?", [$user['id']])->fetch_assoc();
    $categories = query('SELECT id, name FROM categories ORDER BY name')->fetch_all(MYSQLI_ASSOC);
    $scope = $mine ? 'i.user_id = ?' : "i.status = 'open'";
    $values = $mine ? [$user['id']] : [];
    $locations = query("SELECT DISTINCT location FROM items i WHERE $scope ORDER BY location",
                       $values)->fetch_all(MYSQLI_ASSOC);

    $where = [$scope];
    if ($q !== '') {
        $where[] = '(LOCATE(?, i.title) > 0 OR LOCATE(?, i.description) > 0)';
        $values[] = $q;
        $values[] = $q;
    }
    $columns = ['type' => 'i.type', 'category' => 'i.category_id', 'location' => 'i.location', 'date' => 'i.item_date'];
    foreach ($columns as $key => $column) {
        if ($filters[$key] !== '') {
            $where[] = "$column = ?";
            $values[] = $filters[$key];
        }
    }

    $condition = implode(' AND ', $where);
    $count = $error ? 0 : query("SELECT COUNT(*) FROM items i WHERE $condition", $values)->fetch_row()[0];
    $pages = max(1, (int) ceil($count / 12));
    $page = min($page, $pages);
    $offset = ($page - 1) * 12;
    $items = [];
    if ($count) {
        $items = query("SELECT i.id, i.type, i.title, i.description, i.location, i.item_date, i.status,
                               i.contact_phone, i.image, c.name AS category, u.fullname AS reporter, u.email
                        FROM items i
                        JOIN categories c ON c.id = i.category_id
                        JOIN users u ON u.id = i.user_id
                        WHERE $condition
                        ORDER BY i.created_at DESC, i.id DESC LIMIT 12 OFFSET $offset",
                        $values)->fetch_all(MYSQLI_ASSOC);
    }

    if ($ajax) {
        jsonResponse(['success' => true, 'user' => $user['fullname'], 'stats' => $stats,
                      'items' => $items, 'categories' => $categories, 'locations' => $locations,
                      'count' => $count, 'page' => $page, 'pages' => $pages]);
    }
} catch (mysqli_sql_exception $exception) {
    databaseError($exception);
}

$title = 'Dashboard';
require __DIR__ . '/config/header.php';
?>
<main class="wrap">
    <section class="welcome">
        <h1>Welcome, <?= escape(explode(' ', $user['fullname'])[0]) ?></h1>
        <p>Find a missing item or help someone get theirs back.</p>
        <div class="actions">
            <a class="button lost-link" href="Found.html">Report lost item</a>
            <a class="button found-link" href="Report.html">Report found item</a>
        </div>
    </section>
    <?php flashMessage(); ?>
    <a class="stats" href="Dashboard.php?mine=1">
        <span>My reports <strong><?= $stats['total'] ?></strong></span>
        <span>Open <strong><?= $stats['open'] ?></strong></span>
        <span>Resolved <strong><?= $stats['resolved'] ?></strong></span>
    </a>

    <section id="results" aria-labelledby="list-title">
        <div class="heading">
            <h2 id="list-title"><?= $mine ? 'My reports' : 'Recent items' ?> <small>(<?= $count ?>)</small></h2>
            <div class="tabs">
                <?php foreach (['' => 'All', 'lost' => 'Lost', 'found' => 'Found'] as $key => $label): ?>
                    <a href="<?= dashboardLink(['type' => $key]) ?>"
                       <?= $type === $key ? 'aria-current="true"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <form class="search" action="Dashboard.php" method="get">
            <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
            <input type="hidden" name="type" value="<?= escape($type) ?>">
            <input type="search" name="q" value="<?= escape($q) ?>" aria-label="Search items"
                   placeholder="Search items" minlength="2" maxlength="100">
            <select name="category" aria-label="Category">
                <option value="">All categories</option>
                <?php foreach ($categories as $row): ?>
                    <option value="<?= $row['id'] ?>" <?= $category === (string) $row['id'] ? 'selected' : '' ?>>
                        <?= escape($row['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="location" aria-label="Location">
                <option value="">All locations</option>
                <?php foreach ($locations as $row): ?>
                    <option <?= $location === $row['location'] ? 'selected' : '' ?>
                            value="<?= escape($row['location']) ?>"><?= escape($row['location']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date" value="<?= escape($date) ?>" max="<?= date('Y-m-d') ?>" aria-label="Item date">
            <button>Search</button>
            <a href="<?= $mine ? 'Dashboard.php?mine=1' : 'Dashboard.php' ?>">Clear</a>
        </form>

        <?php if ($error): ?>
            <p class="error" role="alert"><?= escape($error) ?></p>
        <?php elseif (!$items): ?>
            <div class="empty">
                <img src="assets/dashboard.svg" width="154" alt="">
                <?php if ($q || $category || $location || $date || $type): ?>
                    <h3>No matching items</h3>
                    <p>Clear the filters or try another search.</p>
                <?php else: ?>
                    <h3><?= $mine ? 'No reports yet' : 'No open items yet' ?></h3>
                    <p><?= $mine ? 'Your reports will appear here.' : 'Check back later for new campus reports.' ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($items as $item): ?>
                    <?php require __DIR__ . '/config/item-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <nav aria-label="Pages">
                    <?php if ($page > 1): ?><a href="<?= dashboardLink(['page' => $page - 1]) ?>">Previous</a><?php endif; ?>
                    Page <?= $page ?> of <?= $pages ?>
                    <?php if ($page < $pages): ?><a href="<?= dashboardLink(['page' => $page + 1]) ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
