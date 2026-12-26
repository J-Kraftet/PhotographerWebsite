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
    <link rel="stylesheet" href="js/jquery-ui/jquery-ui.min.css" media="print" onload="this.media='all'">


    <script src="https://code.jquery.com/jquery-4.0.0.min.js"
            integrity="sha256-OaVG6prZf4v69dPg6PhVattBXkcOWQB62pdZ3ORyrao=" crossorigin="anonymous" defer></script>
    <script src="js/jquery-ui/jquery-ui.min.js" defer></script>
    <script src="js/main.js" defer></script>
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
            <h1>To co jesz czyni cuda</h1>
        </div>
    </header>
    <nav class="design">
        <!-- class="left design" -->
        <section class="menu">
            <h2>Menu</h2>
            <ul>
                <li>
                    <a href="/gallery">
                        Galeria
                    </a>
                </li>
                <li>
                    <a href="/upload">
                        Prześlij zdjęcie
                    </a>
                </li>
                <li>
                    <a href="/register">
                        Rejestracja
                    </a>
                </li>
                <li tabindex="0" class="menu-item">
                    <a href="food.html" class="food-link">Pożywienie</a>
                    <ul class="submenu">
                        <li>
                            <!-- <svg xmlns='gym-svgrepo-com.svg'>TEST</svg> -->
                            <a href="food.html#codzienna-dieta">Codzienna dieta</a>
                        </li>
                        <li><a href="food.html#suplementy">Suplementy</a></li>
                    </ul>
                </li>
            </ul>
        </section>
    </nav>
    <main>
        <section class="design">
            <div id="cookies-consent-container"></div>
            <?php if (!empty($model['success']) && $model['user'] !== null): ?>TU KURWA BŁĄD BO MUSISZ POPRAWIĆ
                <div class="successes">
                    <?php if(!empty($model['success'])): ?>
                        <p class="success">Pomyślnie zalogowano</p>

                    <?php endif; ?>
                </div>
                <p>Twój login: <?= htmlspecialchars($model['user']['login'], ENT_QUOTES, 'UTF-8') ?></p>
                <p><img src="/static/user_min/<?= htmlspecialchars($model['user']['profilePicture'], ENT_QUOTES, 'UTF-8') ?>.webp" alt="Zdjęcie profilowe" width="50" height="50"></p>TU KURWA SPRAWDŹ CZY MASZ PROFILE PICTURE
                <form action="/logout" method="POST">
                    <button type="submit">Wyloguj się</button>
                </form>
                TO PRZENIEŚĆ DO HEADERA
            <?php else: ?>

            <div class="login-form">
                <h3>Zaloguj się: </h3>
                <form class="forms-design" id="login-form" action="/login" method="POST">
                    <div>
                        <label for="login">Login</label>
                        <input type="text" id="login" name="login" title="Wpisz swój login" required>
                    </div>
                    <div>
                        <label for="password">Hasło</label>
                        <input type="password" id="password" name="password" title="Wpisz hasło" required>
                    </div>
                    <div class="forms-buttons">
                        <button type="submit">Zaloguj się</button>
                    </div>
                    <div id="error-message">
                        <?php if (!empty($model['errors'])): ?>
                            <ul class="errors">
                                <?php foreach ($model['errors'] as $error): ?>
                                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    
                </form>
            </div>
            <?php endif; ?>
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