<?php

// Where the API lives in the URL. On shared hosting it sits in a folder (for example
// /accuracyApi/), while Docker and "php -S" serve public/ at the root. Pure functions.

/**
 * URL folder of the API from SCRIPT_NAME ("" at the root): the folder of the script, or its parent
 * when the script is public/index.php. dirname() on Windows answers "\" for the root.
 */
function apiBasePath(string $scriptName): string
{
    $directory = apiUrlDirname($scriptName);

    if (basename($directory) === "public") {
        $directory = apiUrlDirname($directory);
    }

    $directory = rtrim($directory, "/");

    return $directory === "." ? "" : $directory;
}

/** dirname() of a URL path with forward slashes only, on any operating system. */
function apiUrlDirname(string $path): string
{
    return str_replace("\\", "/", dirname(str_replace("\\", "/", $path)));
}

/** Route of the request without the query string and the API folder: "auth/login". */
function apiRoutePath(string $requestUri, string $basePath): string
{
    $path = rawurldecode(explode("?", $requestUri, 2)[0]);

    if ($basePath !== "" && ($path === $basePath || str_starts_with($path, $basePath . "/"))) {
        $path = substr($path, strlen($basePath));
    }

    return trim($path, "/");
}
