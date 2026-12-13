<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");

// get input value
$type = $_POST["fsearch"] ?? "";
$name = $_POST["fname"] ?? "";
$name = is_string($name) ? trim($name) : "";

$queries = [
    "airline" => "SELECT * FROM airline
                  WHERE CONCAT_WS(' ', aid, name, airline_code, icao_code, nation, hq_city) LIKE ?
                  ORDER BY aid",
    "flight" => "SELECT * FROM flight
                 WHERE CONCAT_WS(' ', fid, type_of_plane, departure, destination, date) LIKE ?
                 ORDER BY fid",
    "flight_airline" => "SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline, a.airline_code
                         FROM flight_airline fa
                         JOIN flight f ON f.fid = fa.fid
                         JOIN airline a ON a.aid = fa.aid
                         WHERE CONCAT_WS(' ', fa.fid, fa.aid, a.name, a.airline_code, a.icao_code, f.departure, f.destination) LIKE ?
                         ORDER BY fa.fid, fa.aid",
    "passenger" => "SELECT * FROM passenger
                    WHERE CONCAT_WS(' ', pid, last_name, middle_name, first_name, id_card, passport, phone, email) LIKE ?
                    ORDER BY pid",
    "ticket" => "SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
                 FROM ticket t
                 JOIN passenger p ON p.pid = t.pid
                 WHERE CONCAT_WS(' ', t.tid, t.seat, t.departure, t.destination, t.status,
                                 p.last_name, p.middle_name, p.first_name, p.id_card, p.passport) LIKE ?
                 ORDER BY t.tid",
];
// a term made only of digits is an ID (or a whole CCCD / phone number): it must match exactly.
// Otherwise "1" would also find 10, 11, 21, ... and every phone number with a 1 in it.
$exact = [
    "airline" => ["SELECT * FROM airline WHERE aid = ? ORDER BY aid", 1],
    "flight" => ["SELECT * FROM flight WHERE fid = ? ORDER BY fid", 1],
    "flight_airline" => ["SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline, a.airline_code
                          FROM flight_airline fa
                          JOIN flight f ON f.fid = fa.fid
                          JOIN airline a ON a.aid = fa.aid
                          WHERE fa.fid = ? OR fa.aid = ?
                          ORDER BY fa.fid, fa.aid", 2],
    "passenger" => ["SELECT * FROM passenger WHERE pid = ? OR id_card = ? OR phone = ? ORDER BY pid", 3],
    "ticket" => ["SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
                  FROM ticket t
                  JOIN passenger p ON p.pid = t.pid
                  WHERE t.tid = ? OR p.id_card = ?
                  ORDER BY t.tid", 2],
];
$isNumber = preg_match('/^\d+$/D', $name) === 1;
$sql = is_string($type) ? ($isNumber ? ($exact[$type][0] ?? null) : ($queries[$type] ?? null)) : null;

pageStart("Search");
if ($sql === null) {
    http_response_code(400);
    exit("Invalid search option.<br><a href='" . backLink() . "'>Back</a></body></html>");
}

// connect to server and use database
$con = connectDb();

// execute SQL query
// % and _ are wildcards in LIKE: escape them so they are searched as plain characters
$result = $isNumber
    ? runQuery($con, $sql, array_fill(0, $exact[$type][1], $name))
    : runQuery($con, $sql, ["%" . addcslashes($name, "%_\\") . "%"]);

// output to table
echo "Search for: " . htmlspecialchars($type) . "<br>";
echo "Name / ID: " . htmlspecialchars($name) . "<br>";
showTable($result, "No results found.");
echo "<br><a href='" . backLink() . "'>Back</a></body></html>";
mysqli_free_result($result);

// close connection
mysqli_close($con);
