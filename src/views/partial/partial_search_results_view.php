<?php
$images = $model['images'] ?? [];
$currentUserLogin = $model['user']['login'] ?? null;
?>

<?php if (($model['success'] ?? false) === true && empty($images)): ?>
    <p>Brak wyników wyszukiwania.</p>
<?php else: ?>
    <?php foreach ($images as $image): ?>
        <?php
        $isPrivate = ($image['private'] ?? false) === true;
        $isOwner = ($currentUserLogin !== null) && (($image['author'] ?? null) === $currentUserLogin);
        ?>
        <?php if (!$isPrivate || $isOwner): ?>
            <?php
            $title = htmlspecialchars((string) ($image['title'] ?? 'Brak'), ENT_QUOTES, 'UTF-8');
            $author = htmlspecialchars((string) ($image['author'] ?? 'Brak'), ENT_QUOTES, 'UTF-8');
            $thumb = htmlspecialchars((string) ($image['filename'] ?? ''), ENT_QUOTES, 'UTF-8');
            $enlarged = htmlspecialchars((string) ($image['enlargedFilename'] ?? ''), ENT_QUOTES, 'UTF-8');
            ?>
            <div class="gallery-item">
                <p>Tytuł: <?= $title ?></p>
                <p>Autor: <?= $author ?></p>
                <!-- <a href="/static/images/<?= $enlarged ?>" target="_blank"> -->
                    <img src="/static/images_min/<?= $thumb ?>" alt="<?= $title ?>" width="200" height="125">
                <!-- </a> -->
                <?php if ($isPrivate): ?>
                    <p>Zdjęcie jest prywatne</p>
                <?php else: ?>
                    <p>Zdjęcie jest publiczne</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>