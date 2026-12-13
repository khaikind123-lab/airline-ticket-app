<?php
// Shared helpers for index.php, search.php, filter.php, update.php, add.php and delete.php (works on PHP 7.4 and newer)

function connectDb(): mysqli
{
    // settings: config.local.php (written by hand) or server/config.json (written by MO-AIRLINE-APP.cmd)
    $localConfig = __DIR__ . "/config.local.php";
    $setupConfig = __DIR__ . "/cai-dat/config.local.php";
    $serverConfig = __DIR__ . "/server/config.json";

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // MySQL errors become exceptions
    try {
        if (is_file($localConfig)) {
            $config = require $localConfig;
        } elseif (is_file($setupConfig)) {
            $config = require $setupConfig;
        } elseif (is_file($serverConfig)) {
            $config = json_decode(file_get_contents($serverConfig), true, 512, JSON_THROW_ON_ERROR);
        } else {
            http_response_code(503);
            exit("Start the app with MO-AIRLINE-APP.cmd, or see cai-dat/HUONG-DAN.txt.");
        }

        $con = mysqli_connect($config["host"], $config["user"], $config["password"], $config["database"], (int) $config["port"]);
        mysqli_set_charset($con, "utf8mb4");
        return $con;
    } catch (mysqli_sql_exception | JsonException $error) {
        error_log($error->getMessage());
        http_response_code(503);
        exit("Could not connect to MySQL. Check the connection settings.");
    }
}

// run a query with ? placeholders; returns the result of a SELECT, or true
function runQuery(mysqli $con, string $sql, array $params = [])
{
    $stmt = mysqli_prepare($con, $sql);
    if ($params) {
        mysqli_stmt_bind_param($stmt, str_repeat("s", count($params)), ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    return $result === false ? true : $result;
}

// output a query result as a table. With $sortLink, each column name is a link that sorts by that column:
// $sortLink(column) returns [url, arrow shown after the name ("" when the table is not sorted by it)]
function showTable(mysqli_result $result, string $emptyMessage = "", ?callable $sortLink = null): void
{
    echo "<table border='1'><tr>";
    foreach (mysqli_fetch_fields($result) as $field) {
        if ($sortLink) {
            [$url, $arrow] = $sortLink($field->name);
            echo "<th><a href='" . h($url) . "'>" . h($field->name) . "</a>" . $arrow . "</th>";
        } else {
            echo "<th>" . htmlspecialchars($field->name) . "</th>";
        }
    }
    echo "</tr>";

    if (mysqli_num_rows($result) === 0 && $emptyMessage !== "") {
        echo "<tr><td colspan='" . mysqli_num_fields($result) . "'>" . htmlspecialchars($emptyMessage) . "</td></tr>";
    }

    while ($row = mysqli_fetch_row($result)) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars((string) ($value ?? "NULL")) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}

// the five tables, in the order the main page shows them
const TABLES = ["airline", "flight", "passenger", "flight_airline", "ticket"];

// the 22 civil airports of Vietnam (IATA codes): a flight between two of them is a domestic flight
const VN_AIRPORTS = ["HAN", "SGN", "DAD", "CXR", "PQC", "HPH", "VCA", "VII", "HUI", "DLI", "BMV",
                     "PXU", "UIH", "TBB", "VCL", "VDH", "THD", "VDO", "DIN", "VCS", "CAH", "VKG"];

// a flight that starts or ends outside Vietnam: every passenger on it needs a passport.
// Only a Vietnamese citizen on a domestic flight may use an ID card (CCCD) instead.
function isInternational(array $flight): bool
{
    return !in_array($flight["departure"], VN_AIRPORTS, true) || !in_array($flight["destination"], VN_AIRPORTS, true);
}

// the column names of a table, read from MySQL (so a column name from a form can be checked against them)
function tableColumns(mysqli $con, string $table): array
{
    if (!in_array($table, TABLES, true)) {
        return [];
    }
    $result = mysqli_query($con, "SELECT * FROM `" . $table . "` LIMIT 0");
    $names = array_map(function ($field) {
        return $field->name;
    }, mysqli_fetch_fields($result));
    mysqli_free_result($result);
    return $names;
}

// read "table.column" from a form; returns [table, column], or null when it is not a real column
function readColumn(mysqli $con, $value): ?array
{
    if (!is_string($value) || !preg_match('/^([a-z_]+)\.([a-z_]+)$/D', $value, $match)) {
        return null;
    }
    return in_array($match[2], tableColumns($con, $match[1]), true) ? [$match[1], $match[2]] : null;
}

// one <option> per column of every table, grouped by table, for the Filter form
function columnOptions(mysqli $con, string $selected = ""): string
{
    $html = "";
    foreach (TABLES as $table) {
        $html .= "<optgroup label='" . $table . "'>";
        foreach (tableColumns($con, $table) as $column) {
            $value = $table . "." . $column;
            $html .= "<option value='" . h($value) . "'" . ($value === $selected ? " selected" : "") . ">" . h($value) . "</option>";
        }
        $html .= "</optgroup>";
    }
    return $html;
}

// show all five tables. A click on a column name sorts that table by the column (?sort=table.column&dir=asc|desc)
function showTables(mysqli $con): void
{
    $sort = readColumn($con, $_GET["sort"] ?? "");
    $dir = ($_GET["dir"] ?? "") === "desc" ? "desc" : "asc";

    // the tables flow left to right and wrap to the next line when the window is too narrow
    echo "<div style='display:flex; flex-wrap:wrap; gap:24px; align-items:flex-start'>";
    foreach (TABLES as $table) {
        $sorted = $sort && $sort[0] === $table;
        // equal values keep the order of the first column (the id), so the order is always the same
        $order = $sorted ? " ORDER BY `" . $sort[1] . "` " . $dir . ", `" . tableColumns($con, $table)[0] . "`" : "";
        $result = mysqli_query($con, "SELECT * FROM `" . $table . "`" . $order);
        echo "<div id='" . $table . "' style='max-width:100%; overflow-x:auto'>" . $table . "<br>";
        showTable($result, "", function ($column) use ($table, $sorted, $sort, $dir) {
            $current = $sorted && $sort[1] === $column;
            $next = $current && $dir === "asc" ? "desc" : "asc";
            return ["./?sort=" . $table . "." . $column . "&dir=" . $next . "#" . $table,
                    $current ? ($dir === "asc" ? " &#9650;" : " &#9660;") : ""];
        });
        mysqli_free_result($result);
        echo "</div>";
    }
    echo "</div><br>";
}

// one <option> per flight for the forms
function flightOptions(mysqli $con, $selected = null): void
{
    $result = mysqli_query($con, "SELECT fid, departure, destination, date, time FROM flight ORDER BY fid");
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        echo "<option value='" . h($row["fid"]) . "'" . ((string) $row["fid"] === (string) $selected ? " selected" : "") . ">"
            . h(flightLabel($row)) . "</option>";
    }
    mysqli_free_result($result);
}

// one <option> per airline for the forms
function airlineOptions(mysqli $con, $selected = null): void
{
    $result = mysqli_query($con, "SELECT aid, name, airline_code FROM airline ORDER BY aid");
    while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        echo "<option value='" . h($row["aid"]) . "'" . ((string) $row["aid"] === (string) $selected ? " selected" : "") . ">"
            . h($row["aid"] . ": " . $row["name"] . " (" . $row["airline_code"] . ")") . "</option>";
    }
    mysqli_free_result($result);
}

function flightLabel(array $row): string
{
    return $row["fid"] . ": " . $row["departure"] . " - " . $row["destination"] . ", " . $row["date"] . " " . substr($row["time"], 0, 5);
}

// one checkbox per flight or per airline, so a new airline or flight can be linked in flight_airline
function checkboxList(mysqli $con, string $table): string
{
    $html = "";
    if ($table === "flight") {
        $result = mysqli_query($con, "SELECT fid, departure, destination, date, time FROM flight ORDER BY fid");
        while ($row = mysqli_fetch_assoc($result)) {
            $html .= "<label><input type='checkbox' name='flights[]' value='" . h($row["fid"]) . "'> " . h(flightLabel($row)) . "</label><br>";
        }
    } else {
        $result = mysqli_query($con, "SELECT aid, name, airline_code FROM airline ORDER BY aid");
        while ($row = mysqli_fetch_assoc($result)) {
            $html .= "<label><input type='checkbox' name='airlines[]' value='" . h($row["aid"]) . "'> "
                . h($row["aid"] . ": " . $row["name"] . " (" . $row["airline_code"] . ")") . "</label><br>";
        }
    }
    mysqli_free_result($result);
    return $html;
}

// the ids ticked in a checkbox list; null when one of them is not a whole number
function readIds(string $key): ?array
{
    $ids = $_POST[$key] ?? [];
    if (!is_array($ids)) {
        return null;
    }
    foreach ($ids as $id) {
        if (!is_string($id) || !preg_match('/^\d{1,9}$/D', $id)) {
            return null;
        }
    }
    $ids = array_values(array_unique(array_map("intval", $ids)));
    sort($ids);
    return $ids;
}

// end the page with a message, an HTTP status and a Back link
// the Back link of a page goes to the part of the main page that page belongs to, not to the top
function backLink(): string
{
    $parts = ["search.php" => "search", "filter.php" => "filter", "add.php" => "add", "update.php" => "edit", "delete.php" => "delete"];
    $page = basename((string) ($_SERVER["SCRIPT_NAME"] ?? ""));
    return isset($parts[$page]) ? "./#" . $parts[$page] : "./";
}

function finish(int $code, string $message, ?string $back = null): void
{
    $back = $back ?? backLink();
    http_response_code($code);
    exit($message . "<br><a href='" . $back . "'>Back</a></body></html>");
}

// escape a value for HTML text and attributes
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// read form fields; empty text becomes NULL
function readInput(array $keys): array
{
    $input = [];
    foreach ($keys as $key) {
        $value = $_POST[$key] ?? "";
        $value = is_string($value) ? trim($value) : "";
        $input[$key] = $value === "" ? null : $value;
    }
    return $input;
}

function validDate($value): bool
{
    $date = DateTime::createFromFormat("!Y-m-d", (string) $value);
    return $date !== false && $date->format("Y-m-d") === $value && $value >= "1900-01-01" && $value <= date("Y-m-d");
}

// same rules as the CHECK constraints in airline_ticket_db.sql
function bookingErrors(array $f): array
{
    $errors = [];
    $optional = fn($key, $pattern) => $f[$key] === null || preg_match($pattern, $f[$key]);

    if (!preg_match('/^\d{1,9}$/D', (string) $f["fid"])) $errors[] = "Choose a flight.";
    if (!preg_match('/^.{1,50}$/uD', (string) $f["last_name"])) $errors[] = "Last name is required (max 50 characters).";
    if (!$optional("middle_name", '/^.{1,50}$/uD')) $errors[] = "Middle name has max 50 characters.";
    if (!preg_match('/^.{1,50}$/uD', (string) $f["first_name"])) $errors[] = "First name is required (max 50 characters).";
    if (!validDate($f["dob"])) $errors[] = "Date of birth is not a valid past date.";
    if (!in_array($f["gender"], ["Male", "Female", "Other"], true)) $errors[] = "Choose a gender.";
    if (!preg_match('/^[A-Z]{2}$/D', (string) $f["nationality"])) $errors[] = "Nationality is a 2-letter country code, e.g. VN.";
    if ($f["passport"] === null && preg_match('/^[A-Z]{2}$/D', (string) $f["nationality"]) && $f["nationality"] !== "VN") {
        $errors[] = "A passenger who is not Vietnamese needs a passport number.";
    } elseif ($f["id_card"] === null && $f["passport"] === null) {
        $errors[] = "Enter an ID card or a passport number.";
    }
    if (!$optional("id_card", '/^\d{12}$/D')) $errors[] = "ID card (CCCD) has exactly 12 digits.";
    if (!$optional("passport", '/^[A-Z0-9]{6,9}$/D')) $errors[] = "Passport has 6 to 9 letters or digits.";
    if (!$optional("phone", '/^\+?\d{8,15}$/D')) $errors[] = "Phone has 8 to 15 digits, may start with +.";
    if ($f["email"] !== null && (strlen($f["email"]) > 100 || !filter_var($f["email"], FILTER_VALIDATE_EMAIL))) $errors[] = "Email is not valid.";
    if (!$optional("street", '/^.{1,100}$/uD')) $errors[] = "Street has max 100 characters.";
    if (!$optional("ward", '/^.{1,50}$/uD')) $errors[] = "Ward has max 50 characters.";
    if (!$optional("city", '/^.{1,50}$/uD')) $errors[] = "City has max 50 characters.";
    if (!$optional("country", '/^[A-Z]{2}$/D')) $errors[] = "Country is a 2-letter country code, e.g. VN.";
    if (!$optional("seat", '/^[1-9]\d{0,2}[A-HJK]$/D')) $errors[] = "Seat is a row number and a letter A-K without I, e.g. 12A.";
    if (!in_array($f["type"], ["Economy", "Premium Economy", "Business", "First Class"], true)) $errors[] = "Choose a ticket class.";
    if (!preg_match('/^\d{1,12}$/D', (string) $f["price"])) $errors[] = "Price is a whole number of VND.";
    if (!in_array($f["status"], ["Booked", "Paid"], true)) $errors[] = "A new ticket is Booked or Paid.";
    return $errors;
}

// is the seat held by another ticket that is not Cancelled or Refunded?
function seatTaken(mysqli $con, $fid, $seat, $exceptTid): bool
{
    if ($seat === null) {
        return false;
    }
    $sql = "SELECT COUNT(*) FROM ticket t JOIN passenger p ON p.pid = t.pid
            WHERE p.fid = ? AND t.seat = ? AND t.tid <> ? AND t.status NOT IN ('Cancelled', 'Refunded')";
    return mysqli_fetch_row(runQuery($con, $sql, [$fid, $seat, $exceptTid ?? 0]))[0] > 0;
}

// are all seats of the flight sold?
function flightFull(mysqli $con, array $flight, $exceptTid): bool
{
    $sql = "SELECT COUNT(*) FROM ticket t JOIN passenger p ON p.pid = t.pid
            WHERE p.fid = ? AND t.tid <> ? AND t.status NOT IN ('Cancelled', 'Refunded')";
    return mysqli_fetch_row(runQuery($con, $sql, [$flight["fid"], $exceptTid ?? 0]))[0] >= $flight["number_of_seats"];
}

// the columns the Update form may change, with the same rules as the CHECK constraints
// [kind, required, rule, message]; flight_airline is only a link table, so it is not here
function editableTables(): array
{
    $text = function (int $max, bool $required = true) {
        return ["text", $required, '/^.{1,' . $max . '}$/uD', "has 1 to " . $max . " characters"];
    };
    $country = ["upper", true, '/^[A-Z]{2}$/D', "is a 2-letter country code, e.g. VN"];
    $airport = ["upper", true, '/^[A-Z]{3}$/D', "is a 3-letter airport code, e.g. SGN"];
    $statuses = ["Booked", "Paid", "Cancelled", "Checked-in", "Flown", "Refunded"];

    return [
        "airline" => ["pk" => "aid", "columns" => [
            "name" => $text(100),
            "nation" => $country,
            "service" => ["enum", true, ["Full-service", "Low-cost", "Hybrid", "Charter"]],
            "number_of_planes" => ["text", true, '/^\d{1,4}$/D', "is a whole number from 0 to 9999"],
            "airline_code" => ["upper", true, '/^[A-Z0-9]{2}$/D', "has 2 letters or digits (IATA), e.g. VN"],
            "hq_street" => $text(100, false),
            "hq_city" => $text(50),
            "hotline" => ["text", true, '/^\+?\d{4,15}$/D', "has 4 to 15 digits, may start with +"],
            "airline_type" => ["enum", true, ["Flag carrier", "Major", "Regional", "Subsidiary"]],
            "icao_code" => ["upper", false, '/^[A-Z]{3}$/D', "has 3 letters (ICAO), e.g. HVN"],
        ]],
        "flight" => ["pk" => "fid", "columns" => [
            "type_of_plane" => ["upper", true, '/^[A-Z0-9]{2,4}$/D', "has 2 to 4 letters or digits, e.g. A321"],
            "number_of_seats" => ["text", true, '/^[1-9]\d{0,3}$/D', "is a whole number from 1 to 9999"],
            "terminal" => $text(5),
            "departure" => $airport,
            "destination" => $airport,
            "date" => ["date", true],
            "time" => ["time", true],
            "arrival_time" => ["datetime", true],
        ]],
        "passenger" => ["pk" => "pid", "columns" => [
            "last_name" => $text(50),
            "middle_name" => $text(50, false),
            "first_name" => $text(50),
            "dob" => ["dob", true],
            "gender" => ["enum", true, ["Male", "Female", "Other"]],
            "passport" => ["upper", false, '/^[A-Z0-9]{6,9}$/D', "has 6 to 9 letters or digits"],
            "id_card" => ["text", false, '/^\d{12}$/D', "has exactly 12 digits"],
            "nationality" => $country,
            "phone" => ["text", false, '/^\+?\d{8,15}$/D', "has 8 to 15 digits, may start with +"],
            "email" => ["email", false],
            "street" => $text(100, false),
            "ward" => $text(50, false),
            "city" => $text(50, false),
            "country" => ["upper", false, '/^[A-Z]{2}$/D', "is a 2-letter country code, e.g. VN"],
            "fid" => ["flight", true],
        ]],
        "ticket" => ["pk" => "tid", "columns" => [
            "seat" => ["upper", false, '/^[1-9]\d{0,2}[A-HJK]$/D', "is a row number and a letter A-K without I, e.g. 12A"],
            "type" => ["enum", true, ["Economy", "Premium Economy", "Business", "First Class"]],
            "price" => ["text", true, '/^\d{1,12}$/D', "is a whole number of VND"],
            "status" => ["enum", true, $statuses],
            "issued_date" => ["datetime", true],
        ]],
    ];
}

// check and tidy the values of the Update form; returns the error messages
function editErrors(array $columns, array &$values): array
{
    $errors = [];
    foreach ($columns as $name => $column) {
        $kind = $column[0];
        $value = $values[$name];
        if ($value !== null && $kind === "upper") {
            $value = strtoupper($value);
        }
        if ($value === null) {
            if ($column[1]) $errors[] = $name . " is required.";
        } elseif ($kind === "enum") {
            if (!in_array($value, $column[2], true)) $errors[] = "Choose a value for " . $name . ".";
        } elseif ($kind === "date" || $kind === "dob") {
            $date = DateTime::createFromFormat("!Y-m-d", $value);
            if (!$date || $date->format("Y-m-d") !== $value || $value < "1900-01-01" || ($kind === "dob" && !validDate($value))) {
                $errors[] = $name . " is not a valid date" . ($kind === "dob" ? " in the past." : ".");
            }
        } elseif ($kind === "time") {
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/D', $value)) {
                $value = strlen($value) === 5 ? $value . ":00" : $value;
            } else {
                $errors[] = $name . " is a time like 08:30.";
            }
        } elseif ($kind === "datetime") {
            $value = str_replace("T", " ", $value);
            $value = strlen($value) === 16 ? $value . ":00" : $value;
            $date = DateTime::createFromFormat("!Y-m-d H:i:s", $value);
            if (!$date || $date->format("Y-m-d H:i:s") !== $value || $value < "1900-01-01") {
                $errors[] = $name . " is a date and time like 2026-12-05 08:30.";
            }
        } elseif ($kind === "flight") {
            if (!preg_match('/^\d{1,9}$/D', $value)) $errors[] = "Choose a flight.";
        } elseif ($kind === "email") {
            if (strlen($value) > 100 || !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[] = "email is not valid.";
        } elseif (!preg_match($column[2], $value)) {
            $errors[] = $name . " " . $column[3] . ".";
        }
        $values[$name] = $value;
    }

    // rules that use two columns
    if (isset($columns["departure"]) && $values["departure"] !== null && $values["departure"] === $values["destination"]) {
        $errors[] = "departure and destination must be different.";
    }
    if (isset($columns["arrival_time"]) && !$errors) {
        $departure = $values["date"] . " " . $values["time"];
        if ($values["arrival_time"] <= $departure) {
            $errors[] = "arrival_time must be after the departure date and time.";
        } elseif (strtotime($values["arrival_time"]) - strtotime($departure) > 24 * 3600) {
            // the longest flights in the world take about 19 hours
            $errors[] = "arrival_time must be at most 24 hours after the departure.";
        }
    }
    if (isset($columns["id_card"]) && $values["passport"] === null && preg_match('/^[A-Z]{2}$/D', (string) $values["nationality"]) && $values["nationality"] !== "VN") {
        $errors[] = "A passenger who is not Vietnamese needs a passport number.";
    } elseif (isset($columns["id_card"]) && $values["id_card"] === null && $values["passport"] === null) {
        $errors[] = "Enter an ID card or a passport number.";
    }
    return $errors;
}

// one input of the Update form, filled with the current value
function editInput(mysqli $con, string $name, array $column, $value): string
{
    $kind = $column[0];
    $required = $column[1] ? " required" : "";
    if ($kind === "enum") {
        $html = "<select name='" . $name . "'>";
        foreach ($column[2] as $option) {
            $html .= "<option value='" . h($option) . "'" . ($option === $value ? " selected" : "") . ">" . h($option) . "</option>";
        }
        return $html . "</select>";
    }
    if ($kind === "flight") {
        ob_start();
        flightOptions($con, $value);
        return "<select name='" . $name . "'>" . ob_get_clean() . "</select>";
    }
    if ($kind === "date" || $kind === "dob") {
        return "<input type='date' name='" . $name . "' value='" . h($value) . "'" . $required . ">";
    }
    if ($kind === "time") {
        return "<input type='time' name='" . $name . "' value='" . h(substr((string) $value, 0, 5)) . "'" . $required . ">";
    }
    if ($kind === "datetime") {
        return "<input type='datetime-local' name='" . $name . "' value='" . h(str_replace(" ", "T", substr((string) $value, 0, 16))) . "'" . $required . ">";
    }
    return "<input type='text' name='" . $name . "' value='" . h($value) . "'" . $required . ">";
}

// a booking rule was broken (seat taken, flight full, ...)
class BookingError extends Exception
{
}

function stop(string $message, int $code = 400): void
{
    throw new BookingError($message, $code);
}

function pageStart(string $title): void
{
    echo "<!doctype html><html><head><meta charset='UTF-8'><title>" . htmlspecialchars($title) . "</title><link rel='stylesheet' href='style.css'></head><body>";
}
