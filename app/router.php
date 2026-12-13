<?php
// Router for PHP's built-in web server: only the pages of the app (and its style.css) can be opened.
// Everything else (setup files, server data, functions.php) gets 404. A list of allowed pages is safer
// than a list of blocked folders: on Windows "server." or "functions.php::$DATA" reach the same files.
$path = strtok($_SERVER["REQUEST_URI"], "?");
if (!in_array($path, ["/", "/index.php", "/search.php", "/filter.php", "/update.php", "/add.php", "/delete.php", "/style.css"], true)) {
    http_response_code(404);
    exit("Not found");
}
return false;
