<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");

// get input value
$type = $_POST["fsearch"] ?? "";
$name = $_POST["fname"] ?? "";
$name = is_string($name) ? trim($name) : "";

// what each search looks in: the rows, the text the words are looked for in, and the order
$queries = [
    "airline" => ["SELECT * FROM airline", "CONCAT_WS(' ', aid, name, airline_code, icao_code, nation, hq_city)", "aid"],
    "flight" => ["SELECT * FROM flight", "CONCAT_WS(' ', fid, type_of_plane, departure, destination, date)", "fid"],
    "flight_airline" => ["SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline, a.airline_code
                          FROM flight_airline fa
                          JOIN flight f ON f.fid = fa.fid
                          JOIN airline a ON a.aid = fa.aid",
                         "CONCAT_WS(' ', fa.fid, fa.aid, a.name, a.airline_code, a.icao_code, f.departure, f.destination)", "fa.fid, fa.aid"],
    "passenger" => ["SELECT * FROM passenger", "CONCAT_WS(' ', pid, last_name, middle_name, first_name, id_card, passport, phone, email)", "pid"],
    "ticket" => ["SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
                  FROM ticket t
                  JOIN passenger p ON p.pid = t.pid",
                 "CONCAT_WS(' ', t.tid, t.seat, t.departure, t.destination, t.status, p.last_name, p.middle_name, p.first_name, p.id_card, p.passport)", "t.tid"],
];
// a term made only of digits is an ID (or a whole CCCD / phone number): it must match exactly.
// Otherwise "1" would also find 10, 11, 21, ... and every phone number with a 1 in it.
// A phone is kept with its country code (+84...), so 0901234567 and 84901234567 also find +84901234567.
$exact = [
    "airline" => ["SELECT * FROM airline WHERE aid = ? ORDER BY aid", 1],
    "flight" => ["SELECT * FROM flight WHERE fid = ? ORDER BY fid", 1],
    "flight_airline" => ["SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline, a.airline_code
                          FROM flight_airline fa
                          JOIN flight f ON f.fid = fa.fid
                          JOIN airline a ON a.aid = fa.aid
                          WHERE fa.fid = ? OR fa.aid = ?
                          ORDER BY fa.fid, fa.aid", 2],
    "passenger" => ["SELECT * FROM passenger WHERE pid = ? OR id_card = ? OR phone = CONCAT('+', ?) OR phone = ? ORDER BY pid", 4],
    "ticket" => ["SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
                  FROM ticket t
                  JOIN passenger p ON p.pid = t.pid
                  WHERE t.tid = ? OR p.id_card = ?
                  ORDER BY t.tid", 2],
];
$isNumber = preg_match('/^\d+$/D', $name) === 1;
$valid = is_string($type) && isset($queries[$type]);

pageStart("Search");
if (!$valid) {
    http_response_code(400);
    exit("Invalid search option.<br><a href='" . backLink() . "'>Back</a></body></html>");
}

// connect to server and use database
$con = connectDb();

// execute SQL query
if ($isNumber) {
    $params = array_fill(0, $exact[$type][1], $name);
    if ($type === "passenger") {
        // the last one: a Vietnamese number written the local way, 0 then 9 digits
        $params[3] = $name[0] === "0" ? "+84" . substr($name, 1) : "+" . $name;
    }
    $result = runQuery($con, $exact[$type][0], $params);
} else {
    // the words of the term may come in any order (Ngo Tuan Khai = Tuan Khai Ngo), and each row must have all of them.
    // A word of one letter is an initial (N.T.Khai), and a word of two letters (An, Hà, Lê) is too short to be
    // looked for inside other words: both must start a word. MySQL compares without case or accents here
    // (utf8mb4_unicode_ci), so "khai" also finds "Khải".
    [$select, $text, $order] = $queries[$type];
    $words = array_slice(preg_split('/[\s.,]+/u', $name, -1, PREG_SPLIT_NO_EMPTY), 0, 10);
    $where = [];
    $params = [];
    foreach ($words as $word) {
        // % and _ are wildcards in LIKE: escape them so they are searched as plain characters
        $word = addcslashes($word, "%_\\");
        if (preg_match('/^\pL{1,2}$/u', $word)) {
            $where[] = "CONCAT(' ', " . $text . ") LIKE ?";
            $params[] = "% " . $word . "%";
        } else {
            $where[] = $text . " LIKE ?";
            $params[] = "%" . $word . "%";
        }
    }
    $result = runQuery($con, $select . ($where ? " WHERE " . implode(" AND ", $where) : "") . " ORDER BY " . $order, $params);
}

// output to table
echo "Search for: " . htmlspecialchars($type) . "<br>";
echo "Name / ID: " . htmlspecialchars($name) . "<br>";
showTable($result, "No results found.");
echo "<br><a href='" . backLink(["fsearch" => $type, "fname" => $name]) . "'>Back</a></body></html>";
mysqli_free_result($result);

// close connection
mysqli_close($con);
