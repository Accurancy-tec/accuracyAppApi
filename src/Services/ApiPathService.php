<?php

// Where the API lives in the URL. On shared hosting it sits in a folder (for example
// /accuracyApi/), while Docker and "php -S" serve public/ at the root. Pure functions.

function apiBasePath(string $scriptName): string
{
    $directory = apiUrlDirname($scriptName);

    if (basename($directory) === "public") {
        $directory = apiUrlDirname($directory);
    }

    $directory = rtrim($directory, "/");

    return $directory === "." ? "" : $directory;
}

function apiUrlDirname(string $path): string
{
    return str_replace("\\", "/", dirname(str_replace("\\", "/", $path)));
}

function apiRoutePath(string $requestUri, string $basePath): string
{
    $path = rawurldecode(explode("?", $requestUri, 2)[0]);

    if ($basePath !== "" && ($path === $basePath || str_starts_with($path, $basePath . "/"))) {
        $path = substr($path, strlen($basePath));
    }

    return trim($path, "/");
}
