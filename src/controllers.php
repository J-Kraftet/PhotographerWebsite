<?php 

require_once 'business.php';

const IMAGES_MIN_PATH = '../web/static/images_min';
const IMAGES_PATH = '../images/';


function upload(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return 'upload_view';
    }

    if (!(isset($_FILES['picture'])) || !(isset($_POST['title'])) || !(isset($_POST['author']))) {
        $model['errors'][] = 'Nie przesłano wymaganych danych';

        //CZY TUTAJ NIE POWINIENEM SPRAWDZIĆ ZABEZPIECZEŃ?
        return 'upload_view';
    }
    
    $privacy = is_string($_POST['privacy'] ?? null) ? $_POST['privacy'] : null;

    $result = processImageUpload($_POST['title'], $_POST['author'], $_FILES['picture'], $privacy, IMAGES_PATH, IMAGES_MIN_PATH);

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];

    if ($result['success']) {
        $model['filename'] = $result['filename'];
    }

    return 'upload_view';
}

function removeSelected(array &$model): string {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $toRemove = is_array($_POST['selected'] ?? null) ? $_POST['selected'] : [];
        removeSelectedCheckboxes($toRemove, $_SESSION['selected']);
    }

    header('Location: /saved-gallery');
    exit;
}

function gallery(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;
    $model['imageList'] = [];
    $model['numberOfPages'] = 1;
    $model['currentPage'] = 1;
    $model['selectedIDs'] = [];

    $imagesPerPage = 10;

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $currentPage = (isset($_GET['page']) ? (int)$_GET['page'] : 1);


        $result = getImagesArray(IMAGES_MIN_PATH, $imagesPerPage, $currentPage);

        $model['errors'] = $result['errors'];
        $model['success'] = $result['success'];
        $model['numberOfPages'] = $result['numberOfPages'];
        $model['imageList'] = $result['imageList'];
        $model['selectedIDs'] = is_array($_SESSION['selected'] ?? null) ? $_SESSION['selected'] : [];


        if ($result['success']) {
            $model['currentPage'] = $currentPage;
        }
    }

    return 'gallery_view';
}

function saveSelected(array &$model): string {
    $model['errors'] = [];
    $model['success'] = false;
    $allowedPaths = ['/gallery', '/saved-gallery'];
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $refererPath = ($referer !== '') ? (parse_url($referer, PHP_URL_PATH) ?: '') : '';
    $redirectTo = in_array($refererPath, $allowedPaths, true) ? $refererPath : '/gallery';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $redirectTo);
        exit;
    }
    $checked = is_array($_POST['selected'] ?? null) ? $_POST['selected'] : [];
    $visible = is_array($_POST['visible_ids'] ?? null) ? $_POST['visible_ids'] : [];

    saveSelectedCheckboxes($checked, $visible, $_SESSION['selected']);

    $redirectUrl = $redirectTo;
    if (isset($_POST['target_page']) || isset($_POST['current_page'])) {
        $targetPage = isset($_POST['target_page'])
            ? (int) $_POST['target_page']
            : (int) $_POST['current_page'];

        if ($targetPage < 1) {
            $targetPage = 1;
        }

        $redirectUrl .= '?page=' . $targetPage;
    }

    $model['success'] = true;

    header('Location: ' . $redirectUrl);
    exit;
}

function savedGallery(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;
    $model['savedImagesList'] = [];
    $model['selectedIDs'] = [];
    $model['numberOfPages'] = 1;
    $model['currentPage'] = 1;


    if($_SERVER['REQUEST_METHOD'] !== 'GET') {
        return 'saved_view';
    }

    if (empty($_SESSION['selected']) || !is_array($_SESSION['selected'])) {
        $model['errors'][] = 'Nie posiadasz zapisanych obrazków';
        return 'saved_view';
    }

    $result = getSavedGallery($_SESSION['selected']);

    $model['errors'] = $result['errors'];
    $model['savedImagesList'] = $result['savedImagesList'];
    $model['success'] = $result['success'];
    $model['selectedIDs'] = is_array($_SESSION['selected'] ?? null) ? $_SESSION['selected'] : [];

    return 'saved_view';
}

function register(array &$model): string {
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return 'register_view';
    }

    if (!(isset($_FILES['profile-picture'])) || !(isset($_POST['login'])) || !(isset($_POST['email'])) || !(isset($_POST['password'])) || !(isset($_POST['repeat-password']))) {
        $model['errors'][] = 'Nie przesłano wymaganych danych';

        return 'register_view';
    }

    $result = processRegistration($_POST['login'], $_POST['email'], $_POST['password'], $_POST['repeat-password'], $_FILES['profile-picture']);

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];


    return 'register_view';
}

function login(array &$model): string {
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $model['user'] = getLoggedUser();
        return 'login_view';
    }

    if (!(isset($_POST['login'])) || !(isset($_POST['password']))) {
        $model['errors'][] = 'Nie przesłano wymaganych danych';

        return 'login_view';
    }

    $result = processLogin($_POST['login'], $_POST['password']);

    $model['user'] = $result['user'];

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];


    return 'login_view';

}

function logout(array &$model): string {
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $model['user'] = getLoggedUser();
        return 'login_view';
    }

    $result = logoutUser();

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];
    $model['user'] = $result['success'] ? null : getLoggedUser();

    return 'login_view';
}

function search(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;
    
    if (!array_key_exists('q', $_GET)) {
        return 'search_view';
    }

    $query = is_string($_GET['q']) ? $_GET['q'] : '';

    $model['images'] = [];
    $model['count'] = 0;
    $model['status'] = 200;

    try {
        $model['images'] = searchImagesByTitle($query);
        $model['count'] = count($model['images']);
        $model['success'] = true;
    } catch (Exception $e) {
        $model['status'] = 500;
        $model['errors'][] = 'Wystąpił błąd podczas wyszukiwania obrazków';
    }

    $model['partial'] = 'partial/partial_search_results_view';

    return 'search_json_view';
}

function orderSaved(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return 'saved_gallery_view';
    }

    if (!isset($_SESSION['selected']) || !is_array($_SESSION['selected']) || empty($_SESSION['selected'])) {
        $model['errors'][] = 'Nie posiadasz zapisanych obrazków';
        return 'saved_gallery_view';
    }

    $result = proccessOrderSavedImages($_SESSION['selected']);

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];
    if ($result['success']) {
        $_SESSION['selected'] = [];
    }

    header('Location: /orders');
    exit;
}

function orders(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;

    if($_SERVER['REQUEST_METHOD'] !== 'GET') {
        return 'orders_view';
    }

    if ($model['user'] === null || !isset($model['user']['login'])) {
        $model['errors'][] = 'Musisz być zalogowany, aby zobaczyć swoje zamówienia';
        return 'orders_view';
    }

    $result = getOrders($model['user']['login']);
    $model['orders'] = $result['orders'];
    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];

    return 'orders_view';
}

function markOrderPaid(array &$model): string {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isOrderAdmin(getLoggedUser())) {
        $orderId = $_POST['order_id'] ?? '';
        if (is_string($orderId)) {
            markOrderAsPaid($orderId);
        }
    }

    header('Location: /orders');
    exit;
}

function downloadOrder(array &$model): string {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: /orders');
        exit;
    }

    $login = getLoggedUser()['login'] ?? '';
    $orderId = $_POST['order_id'] ?? '';

    $paths = (is_string($login) && is_string($orderId))
        ? getPaidOrderImagePaths($orderId, $login)
        : null;

    if ($paths === null) {
        http_response_code(403);
        exit('Brak dostępu lub brak plików źródłowych.');
    }

    if (count($paths) === 1) {
        $filePath = $paths[0];
        $name = str_replace(['"', "\r", "\n"], '', basename($filePath));

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    if (!class_exists('ZipArchive')) {
        http_response_code(500);
        exit('Rozszerzenie zip (ZipArchive) nie jest włączone w PHP.');
    }

    $tmpZip = tempnam(sys_get_temp_dir(), 'ord_');
    if ($tmpZip === false) {
        http_response_code(500);
        exit('Nie udało się utworzyć pliku tymczasowego.');
    }

    $zip = new ZipArchive();
    if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        unlink($tmpZip);
        http_response_code(500);
        exit('Nie udało się utworzyć archiwum ZIP.');
    }

    foreach ($paths as $path) {
        $zip->addFile($path, basename($path));
    }

    if (!$zip->close() || !is_file($tmpZip)) {
        if (is_file($tmpZip)) {
            unlink($tmpZip);
        }
        http_response_code(500);
        exit('Nie udało się zapisać archiwum ZIP.');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="zamowienie_' . basename($orderId) . '.zip"');
    header('Content-Length: ' . filesize($tmpZip));
    readfile($tmpZip);
    unlink($tmpZip);
    exit;
}