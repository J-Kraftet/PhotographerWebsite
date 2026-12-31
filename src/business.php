<?php

use MongoDB\Client;
use MongoDB\BSON\ObjectId;

// define("MAX_FILE_SIZE", 1048576);
const MAX_FILE_SIZE = 1048576;

const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

const PROFILE_PICTURES_PATH = 'static/user_min/';

function  uploadImage(array $file, string $targetDir): array {
    $errors = [];

    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        if (isset($file['error']) && ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE)) {
            $errors[] = 'Przesłany plik przekracza 1 MB';

        } else {
            $errors[] = 'Nie wybrano pliku lub wystąpił błąd podczas przesyłania';

        }

        return ['success' => false, 'filename' => null, 'errors'=> $errors];
    }

    _checkSize($file, $errors);

    $mimeType = _checkType($file, $errors);

    if (!empty($errors)) {

        return ['success'=> false,'filename'=> null,'errors'=> $errors];
    }

    $extension = ALLOWED_TYPES[$mimeType];

    $uniqueName = uniqid('img_', true) . '.' . $extension;
    $direction = rtrim($targetDir, '/') . '/' . $uniqueName;

    if(!move_uploaded_file($file['tmp_name'], $direction)) {
        $errors[] = 'Nie udało się zapisać pliku';

        return ['success'=> false,'filename'=> null,'errors'=> $errors];
    }

    return ['success'=> true,'filename'=> $uniqueName, 'errors' => [] ];
}

function _checkSize(array $file, array &$errors): bool {

    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'Rozmiar pliku nie możę być większy niż 1 MB';

        return false;
    }

    return true;
}

function _checkType(array $file, array &$errors): ?string {
    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($fileInfo, $file['tmp_name']);

    if (!array_key_exists($mimeType, ALLOWED_TYPES)) {
        $errors[] = 'Plik może mieć tylko format JPG/PNG';
        
        return null;
    }
    
    return $mimeType;
}

function createThumbnail(string $imagePath, string $targetDir, int $width = 200, int $height = 125): bool {

    $image = getimagesize($imagePath);
    if ($image === false) {
        return false;
    }

    if ($image['mime'] === 'image/jpeg') {
        $image = imagecreatefromjpeg($imagePath);
    } else if ($image['mime'] === 'image/png') {
        $image = imagecreatefrompng($imagePath);
        if ($image !== false) {
            imagepalettetotruecolor($image);
        }
    } else {
        return false;
    }

    if ($image === false) {
        return false;
    }

    
    $uniqueName = 'thumb_' . pathinfo($imagePath, PATHINFO_FILENAME) . '.webp';
    $dir = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $uniqueName;

    $image = imagescale($image, $width, $height, IMG_BILINEAR_FIXED);

    if (!imagewebp($image, $dir, -1)) {
        return false;
    }

    // return imagewebp($image, $dir, -1);
    return true;

}

// function saveSelected(array $selectedCheckboxes): array {
//     $errors = [];
//     $id = [];
//     foreach ($selectedCheckboxes as $selectedCheckbox) {
//         if (!is_string($selectedCheckbox) || empty($selectedCheckbox)) {
//             $errors[] = 'Występują niepoprawne dane checkboxach';
//             return ['success' => false, 'errors'=> $errors];
//         }
//         $id[] = $selectedCheckbox;
//     }

//     $modifiedCount = modifySavedImagesInDBByIDs($id);

//     if ($modifiedCount === 0 || $modifiedCount === null) {
//         $errors[] = 'Nie udało się zmodifokować żadnego elementu';
//         return ['success' => false, 'errors' => $errors ];
//     }

//     return ['success' => true, 'errors' => []];
// }

function readDirectioryFiles(string $dirPath): array {
    if (!is_dir($dirPath) || !is_readable($dirPath)) {
        $errors[] = 'Dany katalog nie istenieje lub nie można uzyskać do niego dostępu';

        return ['imageList' => null, 'errors'=> $errors];
    }

    $imageList = scandir($dirPath, SCANDIR_SORT_ASCENDING, null);

    if ($imageList === false) {
        $errors[] = 'Nie udało się wczytać obrazki';

        return ['imageList' => null, 'errors'=> $errors];
    }

    return ['imageList' => array_values(array_diff($imageList, ['.','..'])), 'errors' => []];
}

function getImageByCoreName(string $dirPath, string $baseFilename, string $prefix = ''): string {
    if ($baseFilename === '') {
        return '';
    } 

    foreach (ALLOWED_TYPES as $type) {
        $enlargedFilenamePath = rtrim($dirPath, '/') . '/' . $baseFilename . '.' . $type;
        if (file_exists($enlargedFilenamePath)) {
            return $baseFilename . '.' . $type;
        }
    }

    return '';
}

function buildImageItem(string $thumbFilename, string $baseFilename, $doc = null): array {
    return [
        'filename' => $thumbFilename,
        'title' => (string) ($doc['title'] ?? 'Brak'),
        'author' => (string) ($doc['author'] ?? 'Brak'),
        'id' => isset($doc['_id']) ? (string) $doc['_id'] : '',
        'enlargedFilename' => getImageByCoreName(IMAGES_PATH, $baseFilename),
        'private' => ($doc['private'] ?? false) === true,
    ];
}

function extractBaseFilename(string $filename): string {
    $withoutPrefix = preg_replace('/^thumb_/', '', $filename) ?? $filename;
    return pathinfo($withoutPrefix, PATHINFO_FILENAME);
}

function findImageDocByFilename(array $imagesFromDB, string $baseFilename) {
    foreach ($imagesFromDB as $doc) {
        if (($doc['filename'] ?? null) === $baseFilename) {
            return $doc;
        }
    }
    return null;
}

function removeSelectedCheckboxes(array $toRemove, &$sessionSelected): void {
    $saved = is_array($sessionSelected ?? null) ? array_filter($sessionSelected, 'is_string') : [];
    $toRemove = array_filter($toRemove, 'is_string');

    $sessionSelected = array_values(array_diff($saved, $toRemove));
}

function attachImageMetaData(array $imageList): array {
    if (empty($imageList)) {
        return [];
    }

    $baseFilenames = array_map('extractBaseFilename', $imageList);
    $imagesFromDB = getImagesInDBByFilenames($baseFilenames) ?? [];

    $finalImageList = [];
    foreach ($imageList as $index => $image) {
        $baseFilename = $baseFilenames[$index];
        $doc = findImageDocByFilename($imagesFromDB, $baseFilename);
        $finalImageList[] = buildImageItem($image, $baseFilename, $doc);
    }

    return $finalImageList;
}

function filterVisibleImages(array $images): array {
    $user = getLoggedUser();
    $userLogin = (is_string($user['login'] ?? null) && $user['login'] !== '') ? $user['login'] : null;
    $visibleImages = [];

    foreach ($images as $image) {
        $isPrivate = ($image['private'] ?? false) === true;
        $isOwner = $userLogin !== null && ($image['author'] ?? null) === $userLogin;

        if (!$isPrivate || $isOwner) {
            $visibleImages[] = $image;
        }
    }

    return $visibleImages;
}

function getImagesArray(string $dirPath, int $imagesPerPage, int $currentPage): array {
    $errors = [];

    $dirResult = readDirectioryFiles($dirPath);
    if ($dirResult['imageList'] === null) {
        return ['success' => false, 'imageList' => [], 'errors' => $dirResult['errors'], 'numberOfPages' => 1];
    }

    try {
        $allImages = attachImageMetaData($dirResult['imageList']);
    } catch (Exception $e) {
        $errors[] = 'Nie odczytano danych z bazy danych';
        return ['success' => false, 'imageList' => [], 'errors' => $errors, 'numberOfPages' => 1];
    }

    $visibleImages = filterVisibleImages($allImages);
    $numberOfPages = getNumberOfPages($imagesPerPage, $visibleImages);

    if (!checkIfPageExists($currentPage, $numberOfPages, $errors)) {
        return ['success' => false, 'imageList' => [], 'errors' => $errors, 'numberOfPages' => $numberOfPages];
    }

    $pagedImages = array_slice($visibleImages, ($currentPage - 1) * $imagesPerPage, $imagesPerPage);

    return ['success' => true, 'imageList' => $pagedImages, 'errors' => [], 'numberOfPages' => $numberOfPages];
}

function checkIfPageExists($currentPage, $numberOfPages, &$errors): bool {
    if ($currentPage < 1 || $currentPage > $numberOfPages) {
        $errors[] = 'Podany number strony nie istnieje';

        return false;
    }

    return true;
}

function saveSelectedCheckboxes(array $checked, array $visible, &$sessionSelected): void {
    $saved = is_array($sessionSelected ?? null) ? array_filter($sessionSelected, 'is_string') : [];
    $checked = array_filter($checked, 'is_string');
    $visible = array_filter($visible, 'is_string');

    $checkedOnPage = array_intersect($checked, $visible);
    $remaining = array_diff($saved, $visible);

    $sessionSelected = array_values(array_unique(array_merge($remaining, $checkedOnPage)));
}

function convertIDsStringsToObejct(array $IDs): array {
    $objectIdClass = 'MongoDB\\BSON\\ObjectId';
    $objectIDs = [];
    $seen = [];

    foreach ($IDs as $id) {
        if ($id instanceof $objectIdClass) {
            $hex = strtolower((string) $id);
            $objectId = $id;
        } elseif (is_string($id) && strlen($id) === 24 && ctype_xdigit($id)) {
            $hex = strtolower($id);
            $objectId = new $objectIdClass($hex);
        } else {
            continue;
        }

        if (!isset($seen[$hex])) {
            $seen[$hex] = true;
            $objectIDs[] = $objectId;
        }
    }

    if (empty($objectIDs)) {
        return [];
    }

    return $objectIDs;
}

function getImagesInDBByIDs(array $IDs): ?array {
    $objectIDs = convertIDsStringsToObejct($IDs);
    if (empty($objectIDs)) {
        return [];
    }

    try {
        $db = getDB();
        $query = ['_id' => ['$in' => $objectIDs]];

        return $db->images->find($query)->toArray();
    } catch (Exception $e) {
        return null;
    }
}

function createThumbnailFilename(string $coreFilename): string {
    return 'thumb_' . $coreFilename . '.webp';
}

function getSavedGallery(array $sessionSelected/*, int $imagesPerPage, int $currentPage*/): array {
    $errors = [];

    $savedDocs = getImagesInDBByIDs($sessionSelected);    

    $savedImagesList = convertRawDataToImageArray($savedDocs);

    // $numberOfPages = getNumberOfPages($imagesPerPage, $savedImagesList);

    // if (!checkIfPageExists($currentPage, $numberOfPages, $errors)) {
    //     return ['success'=> false,'imageList'=> [],'errors'=> $errors, 'numberOfPages'=> 1];
    // }
    

    return ['success' => true, 'errors' => [],'savedImagesList'=> $savedImagesList /*, 'numberOfPages' => $numberOfPages*/];
}

function convertRawDataToImageArray(array $savedDocs): array {
    if (empty($savedDocs) || !is_array($savedDocs)) {
        $errors[] = 'Wystąpił błąd podczas wczytywania danych';
        return ['success' => false, 'errors'=> $errors, 'savedImagesList' => []];
    }    

    foreach ($savedDocs as $savedDoc) {
        $baseFilename = $savedDoc['filename'] ?? '';
        $candidate = createThumbnailFilename($savedDoc['filename']);

        if ($baseFilename !== '' && file_exists(IMAGES_MIN_PATH . '/' . $candidate)) {
            $thumbFilename = $candidate;
        } else $thumbFilename = '';

        $savedImagesList[] = buildImageItem($thumbFilename, $baseFilename, $savedDoc);        
    }

    return $savedImagesList;
}

function getNumberOfPages(int $imagesPerPage, array $imageList): int {
    $totalImages = count($imageList);
    $numberOfPages = max(1, (int)ceil($totalImages / $imagesPerPage));

    return $numberOfPages;
}

function getImagesInDBByFilenames(array $filenames): ?array {
    try {
        $db = getDB();
    
        $query = [
            'filename' => ['$in' => $filenames]
        ];

        $imagesFromDB = $db->images->find($query)->toArray();

        return $imagesFromDB;
    } catch (Exception $e) {
        return null;
    }
}

// function modifySavedImagesInDBByIDs(array $IDs, bool $saved = true): ?int {
//     if (empty($IDs)) {
//         return 0;
//     }
//     $objectIdClass = 'MongoDB\\BSON\\ObjectId';
//     $objectIDs = [];
//     $id = [];
    
//     try {
//         foreach ($IDs as $id) {
//             if ($id instanceof MongoDB\BSON\ObjectId) {
//                 $objectIDs[] = $id;
//             } else {
//                 $objectIDs[] = new $objectIdClass( (string) $id );
//             }
//         }

//         $db = getDB();
//         $query = ['_id' => ['$in' => $IDs]];
//         $update = ['$set' => [ 'saved' => $saved ]];
//         $result = $db->images->updateMany($query, $update);

//         return $result->getModifiedCount();
//     } catch (Exception $e) {
//         return null;
//     }
// }


function isImagePrivate(string $privacy): bool {
    if ($privacy === 'private') {
        return true;
    }

    return false;
}

function setPrivate($private): bool {
    if (getLoggedUser() === null || !is_string($private)) {
        return false;
    }

    return isImagePrivate($private);
}

function processImageUpload(string $title, string $author, array $file, ?string $privacy, $imagesPath, $imagesMinPath): array {
    $errors = [];

    $title = trim($title);
    $author = trim($author);

    if ($title === '' || $author === '') {
        $errors[] = 'Nie wpisano tytułu i autora';

        return ['success' => false, 'errors' => $errors];
    }

    $uploadResult = uploadImage($file, $imagesPath);

    if (!($uploadResult['success'])) {

        return ['success' => false, 'errors' => $uploadResult['errors']];
    }

    $filename = $uploadResult['filename'];
    $coreFilename = pathinfo($filename, PATHINFO_FILENAME);
    $imagePath = rtrim($imagesPath, '/') . '/' . $filename;
    $imageMinPath = rtrim($imagesMinPath, '/') . '/' . createThumbnailFilename($coreFilename);

    if (!createThumbnail($imagePath, $imagesMinPath)) {
        $errors[] = 'Nie udało się utworzyć miniatury';
        
        unlink($imagePath);

        return ['success' => false,'errors'=> $errors];
    }
    
    $coreFilename = pathinfo($filename, PATHINFO_FILENAME);

    $private = setPrivate($privacy);

    if (!addPictureToDB($coreFilename, $title, $author, $private)) {
        $errors[] = 'Nie udało się zapisać pliku do bazy danychs';

        unlink($imagePath);
        if (file_exists($imageMinPath)) {
            unlink($imageMinPath);
        }

        return ['success' => false,'errors'=> $errors];
    }

    return ['success'=> true,'errors'=> [], 'filename' => $filename];
}

function processLogin(string $login, string $password): array {
    $errors = [];

    $result = findByLoginInDB($login);
    if (!$result['success']) {
        return ['success'=> false, 'user' => null, 'errors'=> $result['errors']];
    }

    $user = $result['user'];
    if (!$user) {
        $errors[] = 'Nie znaleziono użytkownika';

        return ['success'=> false, 'user' => null, 'errors'=> $errors]; 
    }

    $passwordResult = checkPasswordCorrectivity($user, $password);

    if (!$passwordResult['success']) {
        return ['success'=> false, 'user' => null, 'errors'=> $passwordResult['errors']];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (string)$user['_id'];

    return ['success'=> true, 'user' => [
            'id' => (string) $user['_id'],
            'login' => $user['login'] ?? '',
            'profilePicture' => $user['profilePicture'] ?? null
        ],
        'errors'=> []];
}

function checkPasswordCorrectivity($user, string $password): array {
    $errors = [];

    if (password_verify($password, $user['password'])) {
        return ['success'=> true,'errors'=> []];
    } else {
        $errors[] = 'Hasło nie jest poprawne';

        return ['success'=> false,'errors'=> $errors];
    }
}

function processRegistration(string $login, string $email, string $password, string $repeatPassword, array $picture): array {
    $errors = [];

    $result = checkCorrectivityOfUserData($login, $email, $password, $repeatPassword, $picture);

    $errors = $result['errors'];
    if (!$result['correct']) {
        return ['success'=> false,'errors'=> $errors];
    }

    if (!createThumbnail($picture['tmp_name'], PROFILE_PICTURES_PATH, 50, 50)) {
        $errors[] = 'Nie udało się utworzyć zdjęcia profilowego';

        return ['success'=> false,'errors'=> $errors];
    }

    $savedFilePath = rtrim(PROFILE_PICTURES_PATH, '/') .'/'. 'thumb_' . pathinfo($picture['tmp_name'], PATHINFO_FILENAME) . '.webp';

    $coreFilename = uniqid('user_', true);
    $finalPath = rtrim(PROFILE_PICTURES_PATH,'/') .'/'. $coreFilename . '.webp';

    if(!rename($savedFilePath, $finalPath)) {
        if (file_exists($savedFilePath)) {
            unlink($savedFilePath);

        }
        
        $errors[] = 'Nie udało się utworzyć zdjęcia profilowego';
        return ['success'=> false,'errors'=> $errors];
    }

    
    $hashedPassowrd = password_hash($password, PASSWORD_DEFAULT);

 //NA KONIEC
    
    if(!addUserToDB($login, $email, $hashedPassowrd, $coreFilename)) {
        if (file_exists($finalPath)) {
            unlink($finalPath);
        }

        $errors[] = 'Nie udało się zapisać użytkownika w bazie danych';


        return ['success'=> false,'errors'=> $errors];
    }

    return ['success'=> true,'errors'=> []];
}

function isLoginTaken(string $login): bool {
    $result = findByLoginInDB($login);

    if ($result['user']) {
        return true;
    } else {
        return false;
    }
}

function isEmailTaken(string $email): bool {
    $result = findByEmailInDB($email);

    if ($result['email']) {
        return true;
    } else {
        return false;
    }
}

function findByLoginInDB(string $login): array {
    $errors = [];
    try {
        $db = getDB();

        $query = ['login' => $login];

        $user = $db->users->findOne($query);

        return ['success' => true, 'user' => $user, 'errors' => []];
    } catch (Exception $e) {
        $errors[] = 'Nie znaleziono użytkownika w bazie danych';

        return ['success' => false ,'user' => false, 'errors' => $errors];
    }
}

function getLoggedUser(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $objectIdClass = 'MongoDB\\BSON\\ObjectId';

    try {
        $db = getDB();
        $query = ['_id' => new $objectIdClass($_SESSION['user_id'])];
        $projection = ['login' => 1, 'profilePicture' => 1];
        $user = $db->users->findOne($query, ['projection' => $projection]);

        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }

    } catch (Exception $e) {
        return null;
    }

    return [
            'id' => (string) $user['_id'],
            'login' => $user['login'] ?? '',
            'profilePicture' => $user['profilePicture'] ?? null,
    ];
}

function logoutUser() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookieParams = session_get_cookie_params();
        setcookie(session_name(),
            '',
            time() - 42000,
            $cookieParams['path']
        );
    }

    session_destroy();

    return ['success' => true, 'errors' => []];
}


function findByEmailInDB(string $email): array {
    $errors = [];
    try {
        $db = getDB();

        $query = ['email' => $email];

        $user = $db->users->findOne($query);

        return ['email' => $user, 'errors' => []];
    } catch (Exception $e) {
        $errors[] = 'Nie znaleziono podanego emaila w bazie danych';

        return ['email' => false, 'errors' => $errors];
    }
}

function findByIDInDB(string $id): array {
    $errors = [];
    try {
        $db = getDB();

        $query = ['_id' => $id];

        $image = $db->images->findOne($query);

        return ['image' => $image, 'errors' => []];
    } catch (Exception $e) {
        $errors[] = 'Nie znaleziono podanego id w bazie danych';

        return ['image' => false, 'errors' => $errors];
    }
}

function checkIfIDsAreInDB(array $IDs, string $userLogin): array {
    $errors = [];
    try {
        $db = getDB();

        $query = [
            '$and' => [
                ['_id' => ['$in' => $IDs]],
                [
                    '$or' => [
                        ['private' => false],
                        [
                            '$and' => [
                                ['private' => true],
                                ['author' => $userLogin],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $imageCount = $db->images->countDocuments($query);

        if ($imageCount !== count($IDs)) {
            $errors[] = 'Nie znaleziono wszystkich podanych id w bazie danych';
            return ['isCorrect' => false, 'errors' => $errors];
        }

        return ['isCorrect' => true, 'errors' => []];
    } catch (Exception $e) {
        $errors[] = 'Nie znaleziono podanego id w bazie danych';

        return ['isCorrect' => false, 'errors' => $errors];
    }
}

function checkCorrectivityOfUserData(string $login, string $email, string $password, string $repeatPassword, array $profilePicture) {
    $errors = [];

    //SPRAWDZIĆ CZY LOGIN, HASŁO, EMAIL TO NIE SĄ ZAKAZANE ZNAKI, ALBO ' '

    if (trim($password) === ''
         || trim($repeatPassword) === ''
         || trim($login) === '' || preg_match('/[^\p{L}\p{N}]/u', $login) 
         || trim($email) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $errors[] = "Przesłane dane nie mogą zawierać znaków specjalnych, ani samych spacji";

        return ['errors' => $errors, 'correct' => false];
    }

    if ($password !== $repeatPassword) {
        $errors[] = "Hasła są różne";

        return ['errors' => $errors, 'correct' => false];

    }

    if (!isset($profilePicture['error']) || $profilePicture['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Nie wybrano pliku lub wystąpił błąd podczas przesyłania';

        return ['errors' => $errors, 'correct' => false];

    }

    if(!_checkType($profilePicture, $errors)) {

        return ['errors' => $errors, 'correct' => false];
    }

    if (!checkMinimumImageDimensions($profilePicture, 50, 50)) {
        $errors[] = "Plik musi mieć wymiary conajmniej 50 x 50";

        return ['errors' => $errors, 'correct' => false];
    }

    if (isLoginTaken($login)) {
        $errors[] = 'Podany login już istnieje';

        return ['errors' => $errors, 'correct' => false];
    }

    if (isEmailTaken($email)) {
        $errors[] = 'Podany email już istnieje';

        return ['errors' => $errors, 'correct' => false];
    }

    
    
    return ['errors' => [], 'correct' => true];
}

function checkMinimumImageDimensions(array $file, int $minWidth, int $minHeight): bool {
    $dimensions = getimagesize($file['tmp_name']);

    if ($dimensions === false) {
        return false;
    }

    if ($dimensions[1] < $minHeight || $dimensions[0] < $minWidth) {        
        return false;
    }
    
    return true;
}

function getDB() {
    static $db = null;

    if ($db === null) {

        $mongo = new MongoDB\Client(
            "mongodb://localhost:27017/wai",
            [
                'username' => 'wai_web',
                'password' => 'w@i_w3b',
            ]
        );
        
        $db = $mongo->wai;
    }

    return $db;
}

function addPictureToDB(string $filename, string $title, string $author, bool $privacy): bool {
    $image = [
        'author' => $author,
        'title' => $title,
        'filename' => $filename,
        'private' => $privacy,
    ];

    try {
        $db = getDB();
        $db->images->insertOne($image);

        return true;
    } catch (Exception $e) {
        return false;
    }
}

function addUserToDB(string $login, string $email, string $password, string $filename): bool {
    $user = [
        'login' => $login,
        'email' => $email,
        'password' => $password,
        'profilePicture' => $filename,
    ];

    try {
        $db = getDB();
        $db->users->insertOne($user);

        return true;
    } catch (Exception $e) {
        return false;
    }
}

function searchImagesByTitle(string $query): array {
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $user = getLoggedUser();
    $regexClass = 'MongoDB\\BSON\\Regex';

    $regex = new $regexClass(preg_quote($query, '/'), 'i');

    $privacyFilter = [
        ['private' => ['$ne' => true]],
    ];

    if ($user !== null) {
        $privacyFilter[] = [
            'private' => true,
            'author' => $user['login'],
        ];
    }

    $filter = [
        '$and' => [
            ['title' => $regex],
            ['$or' => $privacyFilter],
        ],
    ];
    $db = getDB();
    
    $docs = $db->images->find($filter)->toArray();

    return getImagesByDocs($docs);
}

function getImagesByDocs(array $docs): array {
    $results = [];
    foreach ($docs as $doc) {
        $baseFilename = (string)($doc['filename'] ?? '');

        if ($baseFilename === '') {
            continue;
        }

        $thumbFilename = createThumbnailFilename($baseFilename);

        if ($thumbFilename === '') {
            continue;
        }

        $results[] = buildImageItem($thumbFilename, $baseFilename, $doc);
    }

    return $results;
}

function proccessOrderSavedImages(array $selectedIDs): array {
    $user = getLoggedUser();
    if ($user === null) {
        return ['success' => false, 'errors' => ['Aby złożyć zamówienie musisz być zalogowany']];
    }

    $userLogin = $user['login'] ?? '';

    if (!is_string($userLogin) || (trim($userLogin) === '')) {
        return ['success' => false, 'errors' => ['Pojawiły się błędy z loginem użytkownika']];
    }

    if (empty($selectedIDs)) {
        return ['success' => false, 'errors' => ['Nie wybrano żadnych obrazów do zamówienia']];
    }

    if (!checkCorrectivityOfIDs($selectedIDs, $userLogin)) {
        return ['success' => false, 'errors' => ['Wybrane obrazy są nieprawidłowe']];
    }

    if (!addOrderToDB($userLogin, $selectedIDs)) {
        return ['success' => false, 'errors' => ['Nie udało się złożyć zamówienia']];
    }

    return ['success' => true, 'errors' => []];
}

function addOrderToDB(string $login, array $IDs, string $status = 'złożone'): bool {
    $order = [
        'login' => $login,
        'status' => $status,
        'IDs' => array_values($IDs),
    ];

    try {
        $db = getDB();
        $db->orders->insertOne($order);

        return true;
    } catch (Exception $e) {
        return false;
    }
}

function checkCorrectivityOfIDs(array $IDs, string $userLogin): bool {
    foreach ($IDs as $id) {
        if (!is_string($id) || trim($id) === '') {
            return false;
        }
    }

    $objectIDs = convertIDsStringsToObejct($IDs);

    if (!(checkIfIDsAreInDB($objectIDs, $userLogin)['isCorrect'])) {
        return false;
    }

    return true;
}

function findOrdersByUserInDB(string $userLogin): ?array {
    try {
        $db = getDB();
        $query = isOrderAdmin(['login' => $userLogin])
            ? []
            : ['login' => $userLogin];
        $orders = $db->orders->find($query)->toArray();

        return $orders;
    } catch (Exception $e) {
        // return [];
        return null;
    }
}

function getOrders(string $userLogin): array {
    $errors = [];
    $finalOrders = [];
    $orders = findOrdersByUserInDB($userLogin);

    if ($orders === null) {
        return [
            'success' => false,
            'errors' => ['Nie udało się odczytać zamówień z bazy danych'],
            'orders' => [],
        ];
    }

    foreach ($orders as $order) {
        if (!is_array($order) && !($order instanceof Traversable)) {
            continue;
        }

        $ids = $order['IDs'] ?? null;
        if ($ids instanceof Traversable) {
            $ids = iterator_to_array($ids, false);
        }
        if (!is_array($ids)) {
            $errors[] = 'Pojawiły się błędy z odnalezieniem obrazów w bazie danych';
            return ['success' => false, 'errors' => $errors, 'orders' => []];
        }

        if (!isset($order['status']) || !is_string($order['status'])) {
            $errors[] = 'Pojawił się nieprawidłowy status zamówienia w bazie danych';

            return ['success' => false, 'errors' => $errors, 'orders' => []];
        }

        if (!isset($order['login']) || !is_string($order['login'])) {
            $errors[] = 'Pojawił się nieprawidłowy login użytkownika w bazie danych';

            return ['success' => false, 'errors' => $errors, 'orders' => []];
        }

        if (!checkCorrectivityOfIDs($ids, $order['login'])) {
            $errors[] = 'Pojawiły się nieprawidłowe ID obrazków w bazie danych';

            return ['success' => false, 'errors' => $errors, 'orders' => []];
        }
    
        $imagesFromDB = getImagesInDBByIDs($ids);

        if ($imagesFromDB === null) {
            $errors[] = 'Nie udało się odczytać danych z bazy danych';

            return ['success' => false, 'errors' => $errors, 'orders' => []];
        }

        $finalOrders[] = [
        '_id' => $order['_id'] ?? '',
        'login' => $order['login'],
        'status' => $order['status'],
        'IDs' => $ids,
        'images' => convertRawDataToImageArray($imagesFromDB),
        ];
    }
    
    return ['success' => true, 'errors' => [], 'orders' => $finalOrders];
}

function isOrderAdmin(?array $user): bool {
    return ($user['login'] ?? null) === 'admin';
}

function markOrderAsPaid(string $orderId): bool {
    if ((strlen($orderId) !== 24) || (!ctype_xdigit($orderId))) {
        return false;
    }

    $objectIdClass = 'MongoDB\\BSON\\ObjectId';


    try {
        $db = getDB();
        $result = $db->orders->updateOne(
            [
                '_id' => new $objectIdClass($orderId),
                'status' => 'złożone',
            ],
            ['$set' => ['status' => 'zapłacone']]
        );

        return ($result->getMatchedCount() === 1);
    } catch (Exception $e) {
        return false;
    }
}

function findPaidOrderIds(string $orderId, string $userLogin): ?array {
    if ($userLogin === '' || strlen($orderId) !== 24 || !ctype_xdigit($orderId)) {
        return null;
    }

    $objectIdClass = 'MongoDB\\BSON\\ObjectId';

    try {
        $query = ['_id' => new $objectIdClass($orderId), 'status' => 'zapłacone'];
        if (!isOrderAdmin(['login' => $userLogin])) {
            $query['login'] = $userLogin;
        }

        $order = getDB()->orders->findOne($query);
        $ids = $order ? ($order['IDs'] ?? null) : null;
        if ($ids instanceof Traversable) {
            $ids = iterator_to_array($ids, false);
        }

        return (is_array($ids) && $ids) ? $ids : null;
    } catch (Exception $e) {
        return null;
    }
}

function getPaidOrderImagePaths(string $orderId, string $userLogin): ?array {
    $ids = findPaidOrderIds($orderId, $userLogin);
    $docs = $ids ? getImagesInDBByIDs($ids) : null;
    if (!is_iterable($docs)) {
        return null;
    }

    $dir = rtrim(IMAGES_PATH, '/');
    $paths = [];
    foreach ($docs as $doc) {
        $core = $doc['filename'] ?? '';
        $file = is_string($core) ? getImageByCoreName($dir, basename($core)) : '';
        if ($file !== '' && is_file("$dir/$file")) {
            $paths[] = "$dir/$file";
        }
    }

    return $paths ?: null;
}