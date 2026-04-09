<?php
function app_base_path() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $projectRoot = realpath(__DIR__ . '/..');
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;

    if ($projectRoot && $docRoot) {
        $projectRootNorm = str_replace('\\', '/', $projectRoot);
        $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        if (str_starts_with($projectRootNorm, $docRootNorm)) {
            $base = substr($projectRootNorm, strlen($docRootNorm));
            $base = '/' . trim((string)$base, '/');
            if ($base === '/') {
                $base = '';
            }
            return $base;
        }
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $parts = array_values(array_filter(explode('/', trim($script, '/'))));
    $base = isset($parts[0]) ? '/' . $parts[0] : '';
    return $base;
}

function app_url($path = '') {
    $base = app_base_path();
    $path = ltrim((string)$path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

function app_redirect($path) {
    header('Location: ' . app_url($path));
    exit;
}

