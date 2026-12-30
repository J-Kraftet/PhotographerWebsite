<?php
echo json_encode([
    'count' => $model['count'],
    'html' => $model['html'],
    'success' => $model['success'],
    'errors' => $model['errors'],
], JSON_UNESCAPED_UNICODE);