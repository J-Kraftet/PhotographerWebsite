<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Moje hobby</title>


    <link rel="Stylesheet" type="text/css" href="static/css/style.css">
    <meta name="description" content="Strona internetowa o moim hobby">


    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="https://code.jquery.com/ui/1.14.2/themes/base/jquery-ui.css" media="print" onload="this.media='all'">
    <link rel="icon" href="favicon.ico" type="image/x-icon" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="static/js/jquery-ui/jquery-ui.min.css" media="print" onload="this.media='all'">


    <script src="https://code.jquery.com/jquery-4.0.0.min.js"
            integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous" defer></script>
    <script src="static/js/jquery-ui/jquery-ui.min.js" defer></script>
    <script src="static/js/main.js" defer></script>
</head>
<body>
    <noscript>
        <div>
            Dla prawidłowego dzaiłania strony wymagane są JavaScripty
        </div>
    </noscript>
    <header class="design">
        <div id="font-accesibility">
            <button class="design" id="normal-font" type="button" title="Normalny rozmiar">A</button>
            <button class="design" id="medium-font" type="button" title="Większy rozmiar">A+</button>
            <button class="design" id="big-font" type="button" title="Największy rozmiar">A++</button>

        </div>
        <div id="title">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 140" width="160" height="70">
                <rect x="70" y="55" width="160" height="20" rx="3" fill="#FFFFFF" />
                <rect x="25" y="30" width="20" height="80" rx="4" fill="#3FAFFF" />
                <rect x="40" y="5" width="30" height="130" rx="7" fill="#3FAFFF" />
                <rect x="230" y="5" width="30" height="130" rx="7" fill="#3FAFFF" />
                <rect x="255" y="30" width="20" height="80" rx="4" fill="#3FAFFF" />

            </svg>
            <h1>Siła jest w tobie - profesjonalne zdjęcia treningowe</h1>
        </div>
        <?php require '../views/partial/login_partial_view.php'; ?>

    </header>
    <nav class="design">
        <?php require '../views/partial/menu_partial_view.php'; ?>
    
    </nav>
    <main>
        <section class="design">
            <div id="cookies-consent-container">

            </div>
            <div id="gallery-container">
                <h3>Galeria zdjęć:</h3>
                <div class="gallery-buttons">
                    <div class="pages-buttons">
                        <?php if (!empty($model['imageList'])): ?>
                            <?php for ($i = 1; $i <= $model['numberOfPages']; $i++): ?>
                                <button type="submit" form="save-form" name="target_page"
                                    value="<?= $i ?>" class="pageButton <?= $i === $model['currentPage'] ? 'active' : '' ?>">
                                    <?= $i ?>
                                </button>
                            <?php endfor; ?>
                        <?php endif; ?>
                    </div>
                    <div class="saved-button">
                        <button type="submit" form="save-form">Zapamiętaj wybrane</button>
                    </div>
                    <div class="cart">
                        <?php require '../views/partial/cart_partial_view.php'; ?>
                    </div>          
                </div>
                <div class="gallery">
                    <?php if (empty($model['imageList']) && empty($model['errors'])): ?>
                            <p>Nie ma żadnych zdjęć w gallerii</p>
                    <?php endif; ?>
                    <form id="save-form" method="post" action="/save-selected">
                        <?php $imageIndex = 0; ?>                    
                        <?php foreach ($model['imageList'] as $image): ?>
                            <?php
                            $isPrivate = ($image['private'] ?? false) === true;
                            $isOwner = isset($model['user']['login']) &&
                            (($image['author'] ?? null) === $model['user']['login']);
                            ?>
                            <?php if (!$isPrivate || $isOwner): ?>
                                <?php
                                $imageIndex++;
                                $isLazy = ($imageIndex >= 6);
                                ?>
                                <div class="gallery-item">
                                    <p>Tytuł: <?= htmlspecialchars((string) $image['title'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p>Autor: <?= htmlspecialchars((string) $image['author'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <!-- <a href="/static/images/<?= htmlspecialchars((string) $image['enlargedFilename'], ENT_QUOTES, 'UTF-8') ?>" target="_blank"> -->
                                        <img src="/static/images_min/<?= htmlspecialchars((string) $image['filename'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars((string) $image['title'], ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $isLazy ? ' loading="lazy"' : '' ?>
                                            width="200"
                                            height="125">
                                    <!-- </a> -->
                                    <?php $id = (string) $image['id']; ?>
                                    <div class="save-checkbox-container">
                                        <input
                                            id="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                            name="selected[]"
                                            type="checkbox"
                                            value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= in_array($id, $selectedIDs ?? [], true) ? 'checked' : '' ?>
                                        >
                                        <label for="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">Zapisz zdjęcie</label>
                                    </div>
                                    <?php if ($isPrivate): ?>
                                        <p>Zdjęcie jest prywatne</p>
                                    <?php else: ?>
                                        <p>Zdjęcie jest publiczne</p>
                                    <?php endif; ?>
                                    <input type="hidden" name="visible_ids[]" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">                                    

                                </div>
                            <?php endif; ?>                   
                        <?php endforeach; ?>
                        <input type="hidden" name="current_page" value="<?= (int) $model['currentPage'] ?>">

                    </form>
                </div>
                <div id="error-message">
                    <?php if (!empty($model['errors'])): ?>
                        <ul class="errors">
                            <?php foreach ($model['errors'] as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                
                        </ul>
                    <?php endif; ?>
                </div>

            </div>
                
        </section>
    </main>
    <div id="cookies-dialog" title="Zgoda na pliki cookies" style="display: none;">
        <p>Strona wykorzystuje pliki cookies, aby lepiej działać. Czy akceptujesz je?</p>
    </div>
    <footer class="design">
        <div>
            <a class="inner-hyperlink" href="#">Wróć do początku</a>
        </div>
        <div>
            Szymon Rogoziński 1A
        </div>
    </footer>
</body>
</html>