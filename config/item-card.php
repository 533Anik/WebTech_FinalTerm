<?php
if (!isset($item)) exit;
$image = basename($item['image'] ?? '');
$hasImage = preg_match('/\.(jpg|jpeg|png|webp|gif)$/iD', $image) && is_file(__DIR__ . '/../uploads/' . $image);
?>
<article>
    <?php if ($hasImage): ?>
        <img class="photo" src="uploads/<?= rawurlencode($image) ?>" alt="<?= escape($item['title']) ?>">
    <?php endif; ?>
    <div class="meta">
        <span class="badge <?= escape($item['type']) ?>"><?= ucfirst(escape($item['type'])) ?></span>
        <?= escape($item['category']) ?>
        <?php if ($mine): ?><strong><?= ucfirst(escape($item['status'])) ?></strong><?php endif; ?>
    </div>
    <h3><?= escape($item['title']) ?></h3>
    <p><?= escape($item['location']) ?> · <?= date('j M Y', strtotime($item['item_date'])) ?></p>
    <details>
        <summary>View details</summary>
        <p><?= nl2br(escape($item['description'])) ?></p>
        <p>Reported by <?= escape($item['reporter']) ?></p>
        <a href="mailto:<?= escape($item['email']) ?>"><?= escape($item['email']) ?></a>
        <?php if ($item['contact_phone']): ?><p><?= escape($item['contact_phone']) ?></p><?php endif; ?>
        <?php if ($mine): ?>
            <form method="post" class="actions">
                <?php csrfField(); ?>
                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                <?php if ($item['status'] === 'open'): ?>
                    <button name="action" value="resolve">Mark resolved</button>
                <?php endif; ?>
                <button class="outline delete" name="action" value="delete">Delete</button>
            </form>
        <?php endif; ?>
    </details>
</article>
