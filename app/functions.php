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
            echo "<th><a href='" . h($url) . "' title='Sort by " . h($field->name) . "'>" . h($field->name) . "</a>" . $arrow . "</th>";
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

// the lists behind the drop-down boxes, so nobody has to remember a code (VN, not "Vietnam" or "Việt Nam")
// countries: ISO 3166-1 alpha-2, the code that nationality, country and nation keep
const COUNTRIES = [
    "AD" => "Andorra", "AE" => "United Arab Emirates", "AF" => "Afghanistan", "AG" => "Antigua and Barbuda", "AI" => "Anguilla",
    "AL" => "Albania", "AM" => "Armenia", "AO" => "Angola", "AQ" => "Antarctica", "AR" => "Argentina", "AS" => "American Samoa",
    "AT" => "Austria", "AU" => "Australia", "AW" => "Aruba", "AX" => "Aland Islands", "AZ" => "Azerbaijan",
    "BA" => "Bosnia and Herzegovina", "BB" => "Barbados", "BD" => "Bangladesh", "BE" => "Belgium", "BF" => "Burkina Faso",
    "BG" => "Bulgaria", "BH" => "Bahrain", "BI" => "Burundi", "BJ" => "Benin", "BL" => "Saint Barthelemy", "BM" => "Bermuda",
    "BN" => "Brunei", "BO" => "Bolivia", "BQ" => "Caribbean Netherlands", "BR" => "Brazil", "BS" => "Bahamas", "BT" => "Bhutan",
    "BV" => "Bouvet Island", "BW" => "Botswana", "BY" => "Belarus", "BZ" => "Belize", "CA" => "Canada",
    "CC" => "Cocos (Keeling) Islands", "CD" => "Congo (Democratic Republic)", "CF" => "Central African Republic", "CG" => "Congo",
    "CH" => "Switzerland", "CI" => "Cote d'Ivoire", "CK" => "Cook Islands", "CL" => "Chile", "CM" => "Cameroon", "CN" => "China",
    "CO" => "Colombia", "CR" => "Costa Rica", "CU" => "Cuba", "CV" => "Cape Verde", "CW" => "Curacao", "CX" => "Christmas Island",
    "CY" => "Cyprus", "CZ" => "Czechia", "DE" => "Germany", "DJ" => "Djibouti", "DK" => "Denmark", "DM" => "Dominica",
    "DO" => "Dominican Republic", "DZ" => "Algeria", "EC" => "Ecuador", "EE" => "Estonia", "EG" => "Egypt", "EH" => "Western Sahara",
    "ER" => "Eritrea", "ES" => "Spain", "ET" => "Ethiopia", "FI" => "Finland", "FJ" => "Fiji", "FK" => "Falkland Islands",
    "FM" => "Micronesia", "FO" => "Faroe Islands", "FR" => "France", "GA" => "Gabon", "GB" => "United Kingdom", "GD" => "Grenada",
    "GE" => "Georgia", "GF" => "French Guiana", "GG" => "Guernsey", "GH" => "Ghana", "GI" => "Gibraltar", "GL" => "Greenland",
    "GM" => "Gambia", "GN" => "Guinea", "GP" => "Guadeloupe", "GQ" => "Equatorial Guinea", "GR" => "Greece",
    "GS" => "South Georgia and the South Sandwich Islands", "GT" => "Guatemala", "GU" => "Guam", "GW" => "Guinea-Bissau",
    "GY" => "Guyana", "HK" => "Hong Kong", "HM" => "Heard Island and McDonald Islands", "HN" => "Honduras", "HR" => "Croatia",
    "HT" => "Haiti", "HU" => "Hungary", "ID" => "Indonesia", "IE" => "Ireland", "IL" => "Israel", "IM" => "Isle of Man",
    "IN" => "India", "IO" => "British Indian Ocean Territory", "IQ" => "Iraq", "IR" => "Iran", "IS" => "Iceland", "IT" => "Italy",
    "JE" => "Jersey", "JM" => "Jamaica", "JO" => "Jordan", "JP" => "Japan", "KE" => "Kenya", "KG" => "Kyrgyzstan", "KH" => "Cambodia",
    "KI" => "Kiribati", "KM" => "Comoros", "KN" => "Saint Kitts and Nevis", "KP" => "North Korea", "KR" => "South Korea",
    "KW" => "Kuwait", "KY" => "Cayman Islands", "KZ" => "Kazakhstan", "LA" => "Laos", "LB" => "Lebanon", "LC" => "Saint Lucia",
    "LI" => "Liechtenstein", "LK" => "Sri Lanka", "LR" => "Liberia", "LS" => "Lesotho", "LT" => "Lithuania", "LU" => "Luxembourg",
    "LV" => "Latvia", "LY" => "Libya", "MA" => "Morocco", "MC" => "Monaco", "MD" => "Moldova", "ME" => "Montenegro",
    "MF" => "Saint Martin", "MG" => "Madagascar", "MH" => "Marshall Islands", "MK" => "North Macedonia", "ML" => "Mali",
    "MM" => "Myanmar", "MN" => "Mongolia", "MO" => "Macao", "MP" => "Northern Mariana Islands", "MQ" => "Martinique",
    "MR" => "Mauritania", "MS" => "Montserrat", "MT" => "Malta", "MU" => "Mauritius", "MV" => "Maldives", "MW" => "Malawi",
    "MX" => "Mexico", "MY" => "Malaysia", "MZ" => "Mozambique", "NA" => "Namibia", "NC" => "New Caledonia", "NE" => "Niger",
    "NF" => "Norfolk Island", "NG" => "Nigeria", "NI" => "Nicaragua", "NL" => "Netherlands", "NO" => "Norway", "NP" => "Nepal",
    "NR" => "Nauru", "NU" => "Niue", "NZ" => "New Zealand", "OM" => "Oman", "PA" => "Panama", "PE" => "Peru",
    "PF" => "French Polynesia", "PG" => "Papua New Guinea", "PH" => "Philippines", "PK" => "Pakistan", "PL" => "Poland",
    "PM" => "Saint Pierre and Miquelon", "PN" => "Pitcairn Islands", "PR" => "Puerto Rico", "PS" => "Palestine", "PT" => "Portugal",
    "PW" => "Palau", "PY" => "Paraguay", "QA" => "Qatar", "RE" => "Reunion", "RO" => "Romania", "RS" => "Serbia", "RU" => "Russia",
    "RW" => "Rwanda", "SA" => "Saudi Arabia", "SB" => "Solomon Islands", "SC" => "Seychelles", "SD" => "Sudan", "SE" => "Sweden",
    "SG" => "Singapore", "SH" => "Saint Helena", "SI" => "Slovenia", "SJ" => "Svalbard and Jan Mayen", "SK" => "Slovakia",
    "SL" => "Sierra Leone", "SM" => "San Marino", "SN" => "Senegal", "SO" => "Somalia", "SR" => "Suriname", "SS" => "South Sudan",
    "ST" => "Sao Tome and Principe", "SV" => "El Salvador", "SX" => "Sint Maarten", "SY" => "Syria", "SZ" => "Eswatini",
    "TC" => "Turks and Caicos Islands", "TD" => "Chad", "TF" => "French Southern Territories", "TG" => "Togo", "TH" => "Thailand",
    "TJ" => "Tajikistan", "TK" => "Tokelau", "TL" => "Timor-Leste", "TM" => "Turkmenistan", "TN" => "Tunisia", "TO" => "Tonga",
    "TR" => "Turkiye", "TT" => "Trinidad and Tobago", "TV" => "Tuvalu", "TW" => "Taiwan", "TZ" => "Tanzania", "UA" => "Ukraine",
    "UG" => "Uganda", "UM" => "U.S. Minor Outlying Islands", "US" => "United States", "UY" => "Uruguay", "UZ" => "Uzbekistan",
    "VA" => "Vatican City", "VC" => "Saint Vincent and the Grenadines", "VE" => "Venezuela", "VG" => "British Virgin Islands",
    "VI" => "U.S. Virgin Islands", "VN" => "Vietnam", "VU" => "Vanuatu", "WF" => "Wallis and Futuna", "WS" => "Samoa",
    "YE" => "Yemen", "YT" => "Mayotte", "ZA" => "South Africa", "ZM" => "Zambia", "ZW" => "Zimbabwe",
];

// airports (IATA codes): the 22 of Vietnam first, then the big airports that flights from Vietnam go to
const AIRPORTS = [
    "HAN" => "Hanoi (Noi Bai)", "SGN" => "Ho Chi Minh City (Tan Son Nhat)", "DAD" => "Da Nang", "CXR" => "Nha Trang (Cam Ranh)",
    "PQC" => "Phu Quoc", "HPH" => "Hai Phong (Cat Bi)", "VCA" => "Can Tho", "VII" => "Vinh", "HUI" => "Hue (Phu Bai)",
    "DLI" => "Da Lat (Lien Khuong)", "BMV" => "Buon Ma Thuot", "PXU" => "Pleiku", "UIH" => "Quy Nhon (Phu Cat)",
    "TBB" => "Tuy Hoa", "VCL" => "Chu Lai", "VDH" => "Dong Hoi", "THD" => "Thanh Hoa (Tho Xuan)", "VDO" => "Van Don",
    "DIN" => "Dien Bien", "VCS" => "Con Dao", "CAH" => "Ca Mau", "VKG" => "Rach Gia",
    "BKK" => "Bangkok (Suvarnabhumi)", "DMK" => "Bangkok (Don Mueang)", "SIN" => "Singapore (Changi)",
    "KUL" => "Kuala Lumpur", "CGK" => "Jakarta", "DPS" => "Bali (Denpasar)", "MNL" => "Manila", "PNH" => "Phnom Penh",
    "KTI" => "Siem Reap (Techo)", "VTE" => "Vientiane", "LPQ" => "Luang Prabang", "RGN" => "Yangon",
    "HKG" => "Hong Kong", "MFM" => "Macau", "TPE" => "Taipei (Taoyuan)", "KHH" => "Kaohsiung", "PEK" => "Beijing (Capital)",
    "PKX" => "Beijing (Daxing)", "PVG" => "Shanghai (Pudong)", "CAN" => "Guangzhou", "SZX" => "Shenzhen", "CTU" => "Chengdu",
    "KMG" => "Kunming", "ICN" => "Seoul (Incheon)", "PUS" => "Busan", "NRT" => "Tokyo (Narita)", "HND" => "Tokyo (Haneda)",
    "KIX" => "Osaka (Kansai)", "NGO" => "Nagoya", "FUK" => "Fukuoka", "DEL" => "New Delhi", "BOM" => "Mumbai",
    "DXB" => "Dubai", "AUH" => "Abu Dhabi", "DOH" => "Doha", "IST" => "Istanbul", "CDG" => "Paris (Charles de Gaulle)",
    "FRA" => "Frankfurt", "MUC" => "Munich", "LHR" => "London (Heathrow)", "AMS" => "Amsterdam", "ZRH" => "Zurich",
    "MAD" => "Madrid", "FCO" => "Rome", "VIE" => "Vienna", "SYD" => "Sydney", "MEL" => "Melbourne", "BNE" => "Brisbane",
    "PER" => "Perth", "AKL" => "Auckland", "LAX" => "Los Angeles", "SFO" => "San Francisco", "SEA" => "Seattle",
    "JFK" => "New York (JFK)", "YVR" => "Vancouver", "YYZ" => "Toronto",
];

// aircraft types (ICAO codes, the code type_of_plane keeps) and the most seats each one may carry
const PLANES = [
    "A319" => ["Airbus A319", 156], "A320" => ["Airbus A320", 195], "A20N" => ["Airbus A320neo", 195],
    "A321" => ["Airbus A321", 240], "A21N" => ["Airbus A321neo", 244], "BCS3" => ["Airbus A220-300", 160],
    "A332" => ["Airbus A330-200", 406], "A333" => ["Airbus A330-300", 440], "A339" => ["Airbus A330-900", 460],
    "A359" => ["Airbus A350-900", 440], "A35K" => ["Airbus A350-1000", 480], "A388" => ["Airbus A380", 853],
    "AT72" => ["ATR 72", 78], "AT76" => ["ATR 72-600", 78], "B738" => ["Boeing 737-800", 189],
    "B38M" => ["Boeing 737 MAX 8", 210], "B39M" => ["Boeing 737 MAX 9", 220], "B744" => ["Boeing 747-400", 660],
    "B748" => ["Boeing 747-8", 605], "B763" => ["Boeing 767-300", 351], "B772" => ["Boeing 777-200", 440],
    "B77W" => ["Boeing 777-300ER", 550], "B788" => ["Boeing 787-8", 359], "B789" => ["Boeing 787-9", 420],
    "B78X" => ["Boeing 787-10", 440], "E190" => ["Embraer 190", 114], "E195" => ["Embraer 195", 132],
];

// the most seats of any plane (A380), the limit of the CHECK on flight.number_of_seats
const MAX_SEATS = 853;
// a ticket costs from 100,000 to 500,000,000 VND (the CHECK on ticket.price)
const MIN_PRICE = 100000;
const MAX_PRICE = 500000000;

// "Name - CODE" for every entry of a list, sorted by name, as [code => label]
function listLabels(string $list): array
{
    if ($list === "plane") {
        $labels = array_map(function ($plane) {
            return $plane[0];
        }, PLANES);
    } else {
        $labels = $list === "airport" ? AIRPORTS : COUNTRIES;
    }
    asort($labels, SORT_STRING | SORT_FLAG_CASE);
    foreach ($labels as $code => $name) {
        $labels[$code] = $name . " - " . $code . ($list === "plane" ? " (max " . PLANES[$code][1] . " seats)" : "");
    }
    return $labels;
}

// a drop-down box; with $empty, the first choice is "(none)" and stands for NULL
function listSelect(string $name, array $labels, $selected, bool $empty = false): string
{
    $html = "<select name='" . h($name) . "'>" . ($empty ? "<option value=''>(none)</option>" : "");
    foreach ($labels as $value => $label) {
        $html .= "<option value='" . h($value) . "'" . ((string) $value === (string) $selected ? " selected" : "") . ">" . h($label) . "</option>";
    }
    return $html . "</select>";
}

// the small grey note next to a box, saying what to type in it
function note(string $text): string
{
    return "<td class='note'>" . h($text) . "</td>";
}

// what to type in each box of the Add and Edit forms (shown next to the box, not inside it)
const NOTES = [
    "name" => "full name, e.g. Vietnam Airlines",
    "number_of_planes" => "whole number, 0 to 9999",
    "airline_code" => "IATA code: 2 letters or digits, e.g. VN",
    "hq_street" => "optional, e.g. 200 Nguyen Son",
    "hq_city" => "e.g. Ha Noi",
    "hotline" => "+ and the country code, e.g. +842438320320",
    "icao_code" => "optional; ICAO code: 3 letters, e.g. HVN",
    "type_of_plane" => "the aircraft model (not the flight number); it sets the most seats",
    "number_of_seats" => "whole number, from 1 to the most seats of the aircraft",
    "terminal" => "up to 5 characters, e.g. T1",
    "date" => "departure date",
    "time" => "departure time, Vietnam time (UTC+7)",
    "arrival_time" => "Vietnam time, at most 24 hours after the departure",
    "last_name" => "family name, e.g. Nguyen",
    "middle_name" => "optional, e.g. Van",
    "first_name" => "given name, e.g. An",
    "dob" => "date of birth, in the past",
    "passport" => "6 to 9 letters or digits; needed for a foreigner and for an international flight",
    "id_card" => "CCCD: 12 digits; a Vietnamese on a domestic flight may give this instead of a passport",
    "phone" => "optional; + and the country code, e.g. +84901234567",
    "email" => "optional, e.g. an@example.com",
    "street" => "optional",
    "ward" => "optional",
    "city" => "optional",
    "seat" => "optional; row number and a letter A-K without I, e.g. 12A",
    "price" => "VND, digits only, from 100000 to 500000000",
    "status" => "Flown only after the flight has departed",
    "issued_date" => "when the ticket was issued",
];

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

    // what the forms on the right remember (see backLink): kept when a table is sorted
    $keep = array_diff_key(array_filter($_GET, "is_string"), ["sort" => 1, "dir" => 1]);

    // each table sits in its own box that scrolls by itself, so the page stays short
    foreach (TABLES as $table) {
        $sorted = $sort && $sort[0] === $table;
        // equal values keep the order of the first column (the id), so the order is always the same
        $order = $sorted ? " ORDER BY `" . $sort[1] . "` " . $dir . ", `" . tableColumns($con, $table)[0] . "`" : "";
        $result = mysqli_query($con, "SELECT * FROM `" . $table . "`" . $order);
        echo "<div class='box' id='" . $table . "'><div class='box-title'>" . $table . " <small>(" . mysqli_num_rows($result) . " rows)</small></div>";
        echo "<div class='scroll'>";
        showTable($result, "", function ($column) use ($table, $sorted, $sort, $dir, $keep) {
            $current = $sorted && $sort[1] === $column;
            $next = $current && $dir === "asc" ? "desc" : "asc";
            return ["./?" . http_build_query(["sort" => $table . "." . $column, "dir" => $next] + $keep) . "#" . $table,
                    $current ? ($dir === "asc" ? " &#9650;" : " &#9660;") : ""];
        });
        mysqli_free_result($result);
        echo "</div></div>";
    }
}

// a few tables, unsorted, in scrolling boxes: shown next to the Add and Edit forms
function sideTables(mysqli $con, array $tables): void
{
    echo "<div class='data'>";
    foreach ($tables as $table) {
        $result = mysqli_query($con, "SELECT * FROM `" . $table . "`");
        echo "<div class='box'><div class='box-title'>" . $table . " <small>(" . mysqli_num_rows($result) . " rows)</small></div><div class='scroll'>";
        showTable($result);
        mysqli_free_result($result);
        echo "</div></div>";
    }
    echo "</div>";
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

// the Back link of a page goes to the part of the main page that page belongs to, not to the top,
// and carries what was chosen in that form ($state), so the main page shows the same choices again
function backLink(array $state = []): string
{
    $parts = ["search.php" => "search", "filter.php" => "filter", "add.php" => "add", "update.php" => "edit", "delete.php" => "delete"];
    $page = basename((string) ($_SERVER["SCRIPT_NAME"] ?? ""));
    if (!$state) {
        // the fields of the form this page came from, under the names the main page reads them by
        $fields = ["search.php" => ["fsearch" => "fsearch", "fname" => "fname"],
                   "filter.php" => ["fcolumn" => "column", "fop" => "op", "fvalue" => "value", "fsort" => "sort", "fdir" => "dir"],
                   "add.php" => ["add" => "table"],
                   "update.php" => ["edit" => "table", "edit_id" => "id"],
                   "delete.php" => ["delete" => "table", "delete_id" => "id"]];
        $sent = $page === "filter.php" ? $_GET : $_POST;
        foreach ($fields[$page] ?? [] as $key => $field) {
            $value = is_string($sent[$field] ?? null) ? trim($sent[$field]) : "";
            $state[$key] = strlen($value) <= 400 ? $value : ""; // a very long value is not worth keeping
        }
    }
    $state = array_filter($state, function ($value) {
        return is_string($value) && $value !== "";
    });
    return "./" . ($state ? "?" . h(http_build_query($state)) : "") . (isset($parts[$page]) ? "#" . $parts[$page] : "");
}

// what the main page remembers for a form: a value from the address (?key=value), or the default
function remembered(string $key, string $default = ""): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

// one <option> per [value => label]; the remembered one is selected
function options(array $choices, string $selected): string
{
    $html = "";
    foreach ($choices as $value => $label) {
        $html .= "<option value='" . h($value) . "'" . ((string) $value === $selected ? " selected" : "") . ">" . h($label) . "</option>";
    }
    return $html;
}

// end the page with a message, an HTTP status and a Back link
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
    if (!isset(COUNTRIES[(string) $f["nationality"]])) $errors[] = "Choose a nationality from the list.";
    if ($f["passport"] === null && isset(COUNTRIES[(string) $f["nationality"]]) && $f["nationality"] !== "VN") {
        $errors[] = "A passenger who is not Vietnamese needs a passport number.";
    } elseif ($f["id_card"] === null && $f["passport"] === null) {
        $errors[] = "Enter an ID card or a passport number.";
    }
    if (!$optional("id_card", '/^\d{12}$/D')) $errors[] = "ID card (CCCD) has exactly 12 digits.";
    if (!$optional("passport", '/^[A-Z0-9]{6,9}$/D')) $errors[] = "Passport has 6 to 9 letters or digits.";
    if (!$optional("phone", '/^\+[1-9]\d{7,14}$/D')) $errors[] = "Phone starts with + and the country code, e.g. +84901234567 (8 to 15 digits).";
    if ($f["email"] !== null && (strlen($f["email"]) > 100 || !filter_var($f["email"], FILTER_VALIDATE_EMAIL))) $errors[] = "Email is not valid.";
    if (!$optional("street", '/^.{1,100}$/uD')) $errors[] = "Street has max 100 characters.";
    if (!$optional("ward", '/^.{1,50}$/uD')) $errors[] = "Ward has max 50 characters.";
    if (!$optional("city", '/^.{1,50}$/uD')) $errors[] = "City has max 50 characters.";
    if ($f["country"] !== null && !isset(COUNTRIES[$f["country"]])) $errors[] = "Choose a country from the list.";
    if (!$optional("seat", '/^[1-9]\d{0,2}[A-HJK]$/D')) $errors[] = "Seat is a row number and a letter A-K without I, e.g. 12A.";
    if (!in_array($f["type"], ["Economy", "Premium Economy", "Business", "First Class"], true)) $errors[] = "Choose a ticket class.";
    if (!preg_match('/^\d{1,12}$/D', (string) $f["price"]) || $f["price"] < MIN_PRICE || $f["price"] > MAX_PRICE) {
        $errors[] = "Price is a whole number of VND from 100000 to 500000000.";
    }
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
    $country = ["list", true, "country"];
    $airport = ["list", true, "airport"];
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
            "hotline" => ["text", true, '/^\+[1-9]\d{6,14}$/D', "starts with + and the country code, e.g. +842438320320 (7 to 15 digits)"],
            "airline_type" => ["enum", true, ["Flag carrier", "Major", "Regional", "Subsidiary"]],
            "icao_code" => ["upper", false, '/^[A-Z]{3}$/D', "has 3 letters (ICAO), e.g. HVN"],
        ]],
        "flight" => ["pk" => "fid", "columns" => [
            "type_of_plane" => ["list", true, "plane"],
            "number_of_seats" => ["text", true, '/^[1-9]\d{0,3}$/D', "is a whole number from 1 to " . MAX_SEATS],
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
            "phone" => ["text", false, '/^\+[1-9]\d{7,14}$/D', "starts with + and the country code, e.g. +84901234567 (8 to 15 digits)"],
            "email" => ["email", false],
            "street" => $text(100, false),
            "ward" => $text(50, false),
            "city" => $text(50, false),
            "country" => ["list", false, "country"],
            "fid" => ["flight", true],
        ]],
        "ticket" => ["pk" => "tid", "columns" => [
            "seat" => ["upper", false, '/^[1-9]\d{0,2}[A-HJK]$/D', "is a row number and a letter A-K without I, e.g. 12A"],
            "type" => ["enum", true, ["Economy", "Premium Economy", "Business", "First Class"]],
            "price" => ["text", true, '/^\d{1,12}$/D', "is a whole number of VND from 100000 to 500000000"],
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
        if ($value !== null && ($kind === "upper" || $kind === "list")) {
            $value = strtoupper($value);
        }
        if ($value === null) {
            if ($column[1]) $errors[] = $name . " is required.";
        } elseif ($kind === "enum") {
            if (!in_array($value, $column[2], true)) $errors[] = "Choose a value for " . $name . ".";
        } elseif ($kind === "list") {
            if (!isset(listLabels($column[2])[$value])) $errors[] = "Choose " . $name . " from the list.";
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

    // rules with limits that a pattern cannot say
    if (isset($columns["price"]) && $values["price"] !== null && preg_match('/^\d{1,12}$/D', $values["price"])
        && ($values["price"] < MIN_PRICE || $values["price"] > MAX_PRICE)) {
        $errors[] = "price " . $columns["price"][3] . ".";
    }
    if (isset($columns["number_of_seats"]) && preg_match('/^\d+$/D', (string) $values["number_of_seats"])) {
        $most = PLANES[$values["type_of_plane"]][1] ?? MAX_SEATS;
        if ($values["number_of_seats"] > $most) {
            $errors[] = "number_of_seats is at most " . $most . (isset(PLANES[$values["type_of_plane"]]) ? " for a " . PLANES[$values["type_of_plane"]][0] : "") . ".";
        }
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
    if (isset($columns["id_card"]) && $values["passport"] === null && isset(COUNTRIES[(string) $values["nationality"]]) && $values["nationality"] !== "VN") {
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
    if ($kind === "list") {
        return listSelect($name, listLabels($column[2]), $value, !$column[1]);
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
