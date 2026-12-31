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
            <div id="orders-container">
                <h3>Złożone zamówienia:</h3>
                <?php $orders = $model['orders'] ?? null; ?>

                <?php if (empty($orders)): ?>
                    <p>Brak zamówień do wyświetlenia.</p>
                <?php else: ?>
                    <div class="table-scroll">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>ID zamówienia</th>
                                    <th>Zamawiający</th>
                                    <th>Status</th>
                                    <th>Obrazki</th>
                                    <th>Pobieranie</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <?php
                                    $orderId = (string) ($order['_id'] ?? $order['id'] ?? '');
                                    $login = (string) ($order['login'] ?? '');
                                    $status = (string) ($order['status'] ?? '');
                                    $images = $order['images'] ?? null;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($login, ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (($model['user']['login'] ?? null) === 'admin' && $status === 'złożone'): ?>
                                                <form method="post" action="/mark-order-paid">
                                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8') ?>">
                                                    <button type="submit">Zapłacone</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            
                                            <?php if (!empty($images)): ?>
                                                <div class="order-images">
                                                    <?php foreach ($images as $image): ?>
                                                        <?php
                                                        $thumb = (string) ($image['filename'] ?? '');
                                                        $enlarged = (string) ($image['enlargedFilename'] ?? '');
                                                        $title = (string) ($image['title'] ?? 'Zdjęcie');
                                                        ?>
                                                        <?php if ($thumb !== '' && $enlarged !== ''): ?>
                                                            <!-- <a href="/static/images/<?= htmlspecialchars($enlarged, ENT_QUOTES, 'UTF-8') ?>"
                                                                target="_blank"
                                                                rel="noopener"> -->
                                                                <img src="/static/images_min/<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>"
                                                                    alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                                                                    width="80"
                                                                    height="50">
                                                            <!-- </a> -->
                                                        <?php elseif ($thumb !== ''): ?>
                                                            <img src="/static/images_min/<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>"
                                                                alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                                                                width="80"
                                                                height="50">
                                                        <?php else: ?>
                                                            <span><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <span>Brak obrazków</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($status === 'zapłacone' && $orderId !== ''): ?>
                                                <form method="post" action="/download-order">
                                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars($orderId, ENT_QUOTES, 'UTF-8') ?>">
                                                    <button type="submit">Pobierz zdjęcia źródłowe</button>
                                                </form>
                                            <?php else: ?>
                                                <span>-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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