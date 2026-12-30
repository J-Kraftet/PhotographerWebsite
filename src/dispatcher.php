<?php

const REDIRECT_PREFIX = 'redirect:';

function dispatch($routing, $action_url)
{
    $controller_name = $routing[$action_url];

    $model = [];
    $view_name = $controller_name($model);

    build_response($view_name, $model);
}

function build_response($view, $model)
{
    if (strpos($view, REDIRECT_PREFIX) === 0) {
        $url = substr($view, strlen(REDIRECT_PREFIX));
        header("Location: " . $url);
        exit;

    }
    
    if (isset($model['status'])) {
        http_response_code($model['status']);
    }

    if ($view === 'search_json_view') {
        header('Content-Type: application/json; charset=utf-8');
        $model['html'] = isset($model['partial'])
            ? render($model['partial'], $model)
            : '';
    }

    echo render($view, $model);
}

function render($view_name, $model)
{
    global $routing;
    extract($model, EXTR_SKIP);
    ob_start();
    include 'views/' . $view_name . '.php';
    return (string) ob_get_clean();
}

function is_ajax() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
     $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
}