<?php 

require_once 'business.php';

const IMAGES_MIN_PATH = '../web/static/images_min';
const IMAGES_PATH = '../web/static/images/';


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

    $result = processImageUpload($_POST['title'], $_POST['author'], $_FILES['picture'], IMAGES_PATH, IMAGES_MIN_PATH);

    $model['errors'] = $result['errors'];
    $model['success'] = $result['success'];

    if ($result['success']) {
        $model['filename'] = $result['filename'];
    }

    return 'upload_view';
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
        $refererPath = $referer !== '' ? (parse_url($referer, PHP_URL_PATH) ?: '') : '';
        $redirectTo = in_array($refererPath, $allowedPaths, true) ? $refererPath : '/gallery';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $redirectTo);
        exit;
    }
    $selected = is_array($_POST['selected'] ?? null) ? $_POST['selected'] : [];

    saveSelectedCheckboxes($selected, $_SESSION['selected']);
    $model['success'] = true;

    header('Location: ' . $redirectTo);
    exit;
}

function savedGallery(array &$model): string {
    $model['user'] = getLoggedUser();
    $model['errors'] = [];
    $model['success'] = false;
    $model['savedImagesList'] = [];
    $model['selectedIDs'] = [];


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