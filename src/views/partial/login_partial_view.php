<?php if (!empty($model['user'])): ?>
    <div class="login-container">
        <p>Twój login: <?= htmlspecialchars((string) ($model['user']['login'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>

        <?php
        $avatar = (string) ($model['user']['profilePicture'] ?? '');
        $avatarDiskPath = rtrim(PROFILE_PICTURES_PATH, '/') . '/' . $avatar . '.webp';
        ?>
        <?php if ($avatar !== '' && file_exists($avatarDiskPath)): ?>
            <p>
                <img
                    src="/static/user_min/<?= htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') ?>.webp"
                    alt="Zdjęcie profilowe"
                    width="50"
                    height="50"
                >
            </p>
        <?php endif; ?>

        <form action="/logout" method="POST">
            <button type="submit">Wyloguj się</button>
        </form>
    </div>
<?php endif; ?>