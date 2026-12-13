<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");
pageStart("Add");

// get input value: which table
// - airline: a new airline, and the flights it operates (rows in flight_airline)
// - flight: a new flight, and the airlines that operate it (at least one)
// - flight_airline: one more airline for a flight that exists (a shared flight)
// - passenger: a new passenger together with their ticket (a ticket belongs to exactly one passenger)
$table = $_POST["table"] ?? "";
$forms = ["airline", "flight", "flight_airline", "passenger"];
if (!is_string($table) || !in_array($table, $forms, true)) {
    finish(400, "Choose a table.");
}

// connect to server and use database
$con = connectDb();

// step 1: an empty form for the chosen table
if (!isset($_POST["save"])) {
    // the form on the left, the tables it refers to on the right (so nobody has to go back to look up an id)
    echo "<div class='layout'><div class='form-side'>";
    echo "Add a row to " . h($table === "passenger" ? "passenger and ticket" : $table) . "<br>";
    echo "<form action='./add.php' method='post'>";
    echo "<input type='hidden' name='table' value='" . h($table) . "'><input type='hidden' name='save' value='1'><table>";
    if ($table === "airline" || $table === "flight") {
        foreach (editableTables()[$table]["columns"] as $name => $column) {
            echo "<tr><td>" . h($name) . ":</td><td>" . editInput($con, $name, $column, $name === "nation" ? "VN" : null) . "</td>"
                . (isset(NOTES[$name]) ? note(NOTES[$name]) : "") . "</tr>";
        }
        if ($table === "airline") {
            echo "<tr><td>flights it operates<br>(optional):</td><td>" . checkboxList($con, "flight") . "</td></tr>";
        } else {
            echo "<tr><td>airlines that operate it<br>(at least one):</td><td>" . checkboxList($con, "airline") . "</td></tr>";
        }
    } elseif ($table === "flight_airline") {
        echo "<tr><td>Flight:</td><td><select name='fid'>";
        flightOptions($con);
        echo "</select></td></tr><tr><td>Airline:</td><td><select name='aid'>";
        airlineOptions($con);
        echo "</select></td></tr>";
    } else {
        passengerForm($con);
    }
    echo "</table><input type='submit' value='Add'></form><br><a href='" . backLink() . "'>Back</a></div>";
    $related = ["airline" => ["airline", "flight"], "flight" => ["flight", "airline"],
                "flight_airline" => ["flight_airline", "flight", "airline"], "passenger" => ["flight", "passenger", "ticket"]];
    sideTables($con, $related[$table]);
    echo "</div></body></html>";
    mysqli_close($con);
    exit;
}

// step 2: check the values, then save them in one transaction
try {
    if ($table === "airline" || $table === "flight") {
        $columns = editableTables()[$table]["columns"];
        $values = readInput(array_keys($columns));
        $errors = editErrors($columns, $values);
        $links = readIds($table === "airline" ? "flights" : "airlines");
        if ($links === null) $errors[] = "Tick the " . ($table === "airline" ? "flights" : "airlines") . " in the list.";
        elseif ($table === "flight" && !$links) $errors[] = "Tick at least one airline that operates this flight.";
        if ($errors) finish(400, implode("<br>", array_map("h", $errors)), "javascript:history.back()");

        mysqli_begin_transaction($con);
        // lock the flights first (smallest fid first), as every other change does
        if ($table === "airline") {
            foreach ($links as $fid) {
                if (!mysqli_fetch_row(runQuery($con, "SELECT fid FROM flight WHERE fid = ? FOR UPDATE", [$fid]))) stop("Flight " . $fid . " does not exist.", 404);
            }
        } else {
            foreach ($links as $aid) {
                if (!mysqli_fetch_row(runQuery($con, "SELECT aid FROM airline WHERE aid = ? FOR UPDATE", [$aid]))) stop("Airline " . $aid . " does not exist.", 404);
            }
        }
        $names = array_keys($columns);
        runQuery($con, "INSERT INTO `" . $table . "` (`" . implode("`, `", $names) . "`) VALUES (" . implode(", ", array_fill(0, count($names), "?")) . ")",
                 array_values($values));
        $id = mysqli_insert_id($con);
        foreach ($links as $link) {
            runQuery($con, "INSERT INTO flight_airline (fid, aid) VALUES (?, ?)", $table === "airline" ? [$link, $id] : [$id, $link]);
        }
        mysqli_commit($con);

        $pk = editableTables()[$table]["pk"];
        echo h($table) . " " . $pk . " = " . $id . " was added.<br>";
        $result = runQuery($con, "SELECT * FROM `" . $table . "` WHERE `" . $pk . "` = ?", [$id]);
        showTable($result);
        echo "<br>" . ($table === "airline" ? "Flights operated by this airline:" : "Airlines that operate this flight:") . "<br>";
        $result = runQuery($con, "SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline
            FROM flight_airline fa JOIN flight f ON f.fid = fa.fid JOIN airline a ON a.aid = fa.aid
            WHERE fa." . $pk . " = ? ORDER BY fa.fid, fa.aid", [$id]);
        showTable($result, "None.");
    } elseif ($table === "flight_airline") {
        $f = readInput(["fid", "aid"]);
        if (!preg_match('/^\d{1,9}$/D', (string) $f["fid"]) || !preg_match('/^\d{1,9}$/D', (string) $f["aid"])) {
            finish(400, "Choose a flight and an airline.");
        }
        mysqli_begin_transaction($con);
        if (!mysqli_fetch_row(runQuery($con, "SELECT fid FROM flight WHERE fid = ? FOR UPDATE", [$f["fid"]]))) stop("Flight " . $f["fid"] . " does not exist.", 404);
        if (!mysqli_fetch_row(runQuery($con, "SELECT aid FROM airline WHERE aid = ? FOR UPDATE", [$f["aid"]]))) stop("Airline " . $f["aid"] . " does not exist.", 404);
        if (mysqli_fetch_row(runQuery($con, "SELECT fid FROM flight_airline WHERE fid = ? AND aid = ? FOR UPDATE", [$f["fid"], $f["aid"]]))) {
            stop("Airline " . $f["aid"] . " already operates flight " . $f["fid"] . ".", 409);
        }
        runQuery($con, "INSERT INTO flight_airline (fid, aid) VALUES (?, ?)", [$f["fid"], $f["aid"]]);
        mysqli_commit($con);

        echo "Airline " . h($f["aid"]) . " now operates flight " . h($f["fid"]) . ".<br>Airlines of flight " . h($f["fid"]) . ":<br>";
        $result = runQuery($con, "SELECT fa.fid, f.departure, f.destination, f.date, f.time, fa.aid, a.name AS airline, a.airline_code
            FROM flight_airline fa JOIN flight f ON f.fid = fa.fid JOIN airline a ON a.aid = fa.aid WHERE fa.fid = ? ORDER BY fa.aid", [$f["fid"]]);
        showTable($result);
    } else {
        addPassenger($con);
    }
    echo "<br><a href='" . backLink() . "'>Back</a></body></html>";
} catch (BookingError $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    finish($error->getCode(), h($error->getMessage()), "javascript:history.back()");
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    $code = $error->getCode();
    if ($code === 1062) {
        finish(409, $table === "passenger" ? "This ID card or passport is already on this flight." : "This value is already used by another row: " . h($error->getMessage()), "javascript:history.back()");
    } elseif ($code === 1213 || $code === 1205) {
        // deadlock or lock wait timeout: someone else saved the same rows at the same moment
        finish(409, "Someone else was saving the same data at the same moment. Please add again.", "javascript:history.back()");
    } elseif (in_array($code, [3819, 1048, 1264, 1265, 1292, 1366, 1406, 1452], true)) {
        finish(400, "Some values are not in the right format.", "javascript:history.back()");
    }
    error_log($error->getMessage());
    finish(500, "Could not save the new row.", "javascript:history.back()");
}
mysqli_close($con);


// the form for a passenger and their ticket
function passengerForm(mysqli $con): void
{
    echo "<tr><td>Flight:</td><td><select name='fid'>";
    flightOptions($con);
    echo "</select></td>" . note("the ticket takes its date, time and route from this flight") . "</tr>";
    $fields = [["Last name", "last_name", 50, true], ["Middle name", "middle_name", 50, false], ["First name", "first_name", 50, true]];
    foreach ($fields as [$label, $name, $max, $required]) {
        echo "<tr><td>" . $label . ":</td><td><input type='text' name='" . $name . "' maxlength='" . $max . "'" . ($required ? " required" : "") . "></td>"
            . note(NOTES[$name]) . "</tr>";
    }
    echo "<tr><td>Date of birth:</td><td><input type='date' name='dob' required></td>" . note(NOTES["dob"]) . "</tr>";
    echo "<tr><td>Gender:</td><td><select name='gender'><option value='Male'>Male</option><option value='Female'>Female</option>"
        . "<option value='Other'>Other</option></select></td></tr>";
    echo "<tr><td>Nationality:</td><td>" . listSelect("nationality", listLabels("country"), "VN") . "</td></tr>";
    $fields = [["ID card (CCCD)", "id_card", 12], ["Passport", "passport", 9], ["Phone", "phone", 16], ["Email", "email", 100],
               ["Street", "street", 100], ["Ward", "ward", 50], ["City", "city", 50]];
    foreach ($fields as [$label, $name, $max]) {
        echo "<tr><td>" . $label . ":</td><td><input type='text' name='" . $name . "' maxlength='" . $max . "'></td>" . note(NOTES[$name]) . "</tr>";
    }
    echo "<tr><td>Country:</td><td>" . listSelect("country", listLabels("country"), null, true) . "</td>" . note("optional; the country of the address") . "</tr>";
    echo "<tr><td>Seat:</td><td><input type='text' name='seat' maxlength='4'></td>" . note(NOTES["seat"]) . "</tr>";
    echo "<tr><td>Class:</td><td><select name='type'><option value='Economy'>Economy</option><option value='Premium Economy'>Premium Economy</option>"
        . "<option value='Business'>Business</option><option value='First Class'>First Class</option></select></td></tr>";
    echo "<tr><td>Price (VND):</td><td><input type='text' name='price' required></td>" . note(NOTES["price"]) . "</tr>";
    echo "<tr><td>Status:</td><td><select name='status'><option value='Booked'>Booked</option><option value='Paid'>Paid</option></select></td>"
        . note("Booked: not paid yet") . "</tr>";
}

// add a passenger and their ticket; the ticket takes its date, time, departure and destination from the flight
function addPassenger(mysqli $con): void
{
    $f = readInput(["fid", "last_name", "middle_name", "first_name", "dob", "gender", "nationality", "id_card", "passport",
                    "phone", "email", "street", "ward", "city", "country", "seat", "type", "price", "status"]);
    foreach (["nationality", "passport", "country", "seat"] as $key) {
        if ($f[$key] !== null) $f[$key] = strtoupper($f[$key]);
    }
    $errors = bookingErrors($f);
    if ($errors) finish(400, implode("<br>", $errors), "javascript:history.back()");

    mysqli_begin_transaction($con);
    $flight = mysqli_fetch_assoc(runQuery($con, "SELECT *, TIMESTAMP(date, time) <= NOW() AS departed FROM flight WHERE fid = ? FOR UPDATE", [$f["fid"]]));
    if (!$flight) stop("This flight does not exist.", 404);
    if ($flight["departed"]) stop("This flight has already departed.", 409);
    if ($f["passport"] === null && isInternational($flight)) {
        stop("Flight " . $flight["fid"] . " (" . $flight["departure"] . " → " . $flight["destination"] . ") is an international flight: enter a passport number.", 400);
    }

    // the same person already on this flight (same CCCD, or same passport and nationality)?
    $old = mysqli_fetch_assoc(runQuery($con,
        "SELECT p.pid, t.tid, t.status FROM passenger p LEFT JOIN ticket t ON t.pid = p.pid
         WHERE p.fid = ? AND (p.id_card = ? OR (p.passport = ? AND p.nationality = ?))",
        [$f["fid"], $f["id_card"], $f["passport"], $f["nationality"]]));
    if ($old && $old["status"] !== null && !in_array($old["status"], ["Cancelled", "Refunded"], true)) {
        stop("This passenger already has ticket " . $old["tid"] . " on this flight.", 409);
    }
    $oldTid = $old["tid"] ?? null;

    // seat check
    if (flightFull($con, $flight, $oldTid)) stop("This flight is full.", 409);
    if (seatTaken($con, $f["fid"], $f["seat"], $oldTid)) stop("Seat " . $f["seat"] . " is already taken on this flight.", 409);

    $passengerValues = [$f["last_name"], $f["middle_name"], $f["first_name"], $f["dob"], $f["gender"], $f["passport"],
                        $f["id_card"], $f["nationality"], $f["phone"], $f["email"], $f["street"], $f["ward"], $f["city"], $f["country"]];
    if ($old) {
        // a passenger whose ticket was cancelled is added to the same flight again: reuse the old rows
        $pid = $old["pid"];
        $sql = "UPDATE passenger SET last_name = ?, middle_name = ?, first_name = ?, dob = ?, gender = ?, passport = ?,
                id_card = ?, nationality = ?, phone = ?, email = ?, street = ?, ward = ?, city = ?, country = ? WHERE pid = ?";
        runQuery($con, $sql, [...$passengerValues, $pid]);
    } else {
        $sql = "INSERT INTO passenger (last_name, middle_name, first_name, dob, gender, passport, id_card, nationality,
                phone, email, street, ward, city, country, fid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        runQuery($con, $sql, [...$passengerValues, $f["fid"]]);
        $pid = mysqli_insert_id($con);
    }

    $ticketValues = [$f["seat"], $flight["time"], $flight["date"], $flight["departure"], $flight["destination"],
                     $f["type"], $f["price"], $f["status"]];
    if ($oldTid !== null) {
        $sql = "UPDATE ticket SET seat = ?, time = ?, date = ?, departure = ?, destination = ?, type = ?, price = ?,
                status = ?, issued_date = NOW() WHERE tid = ?";
        runQuery($con, $sql, [...$ticketValues, $oldTid]);
        $tid = $oldTid;
    } else {
        $sql = "INSERT INTO ticket (seat, time, date, departure, destination, type, price, status, pid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        runQuery($con, $sql, [...$ticketValues, $pid]);
        $tid = mysqli_insert_id($con);
    }
    mysqli_commit($con);

    echo ($old ? "Passenger " . $pid . " was added again with ticket " . $tid . " (the old ticket had been cancelled or refunded)."
               : "Passenger " . $pid . " and ticket " . $tid . " were added.") . "<br>";
    echo "Tickets on flight " . h($f["fid"]) . ":<br>";
    $sql = "SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
            FROM ticket t JOIN passenger p ON p.pid = t.pid WHERE p.fid = ? ORDER BY t.tid";
    showTable(runQuery($con, $sql, [$f["fid"]]));
}
