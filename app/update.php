<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");
pageStart("Update");

// get input value: which table and which row
$tables = editableTables();
$table = $_POST["table"] ?? "";
$id = $_POST["id"] ?? "";
$id = is_string($id) ? trim($id) : "";
if (!is_string($table) || !isset($tables[$table])) {
    http_response_code(400);
    exit("Choose a table.<br><a href='" . backLink() . "'>Back</a></body></html>");
}
if (!preg_match('/^\d{1,9}$/D', $id)) {
    http_response_code(400);
    exit("ID is a whole number.<br><a href='" . backLink() . "'>Back</a></body></html>");
}
$pk = $tables[$table]["pk"];
$columns = $tables[$table]["columns"];

// connect to server and use database
$con = connectDb();

// step 1: show the row in a form
if (!isset($_POST["save"])) {
    $row = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM `" . $table . "` WHERE `" . $pk . "` = ?", [$id]));
    if (!$row) {
        http_response_code(404);
        exit("There is no " . $table . " with " . $pk . " = " . h($id) . ".<br><a href='" . backLink() . "'>Back</a></body></html>");
    }
    // columns that cannot be changed here, and why
    $notes = ["flight" => ["duration" => "computed from the times"],
              "ticket" => ["time" => "from the flight", "date" => "from the flight", "departure" => "from the flight",
                           "destination" => "from the flight", "pid" => "the passenger of this ticket"]];

    // the form on the left, the tables it refers to on the right
    echo "<div class='layout'><div class='form-side'>";
    echo "Edit " . $table . " " . $pk . " = " . h($id) . "<br>";
    echo "<form action='./update.php' method='post'>";
    echo "<input type='hidden' name='table' value='" . h($table) . "'><input type='hidden' name='id' value='" . h($id) . "'>";
    echo "<input type='hidden' name='save' value='1'><table>";
    foreach ($row as $name => $value) {
        echo "<tr><td>" . h($name) . ":</td><td>";
        if (isset($columns[$name])) {
            echo editInput($con, $name, $columns[$name], $value) . "</td>" . (isset(NOTES[$name]) && !isset($notes[$table][$name]) ? note(NOTES[$name]) : "");
        } else {
            $note = $notes[$table][$name] ?? null;
            echo h($value ?? "NULL") . "</td>" . ($note !== null ? note($note) : "");
        }
        echo "</tr>";
    }
    echo "</table><input type='submit' value='Save'></form><br><a href='" . backLink() . "'>Back</a></div>";
    $related = ["airline" => ["airline"], "flight" => ["flight"], "passenger" => ["passenger", "flight"], "ticket" => ["ticket", "passenger"]];
    sideTables($con, $related[$table]);
    echo "</div></body></html>";
    mysqli_close($con);
    exit;
}

// step 2: save the form
$values = readInput(array_keys($columns));
$errors = editErrors($columns, $values);
if ($errors) {
    http_response_code(400);
    exit(implode("<br>", array_map("h", $errors)) . "<br><a href='javascript:history.back()'>Back</a></body></html>");
}

$inactive = ["Cancelled", "Refunded"]; // these tickets do not hold a seat

try {
    // which flights this change touches. Read before the transaction starts: a plain read inside it
    // would fix the transaction's snapshot too early, and the seat checks below would miss a booking
    // that another user commits while this save waits for its locks.
    $flightIds = [];
    if ($table === "flight") {
        $flightIds[] = $id;
    } elseif ($table === "passenger") {
        $flightIds[] = mysqli_fetch_row(runQuery($con, "SELECT fid FROM passenger WHERE pid = ?", [$id]))[0] ?? null;
        $flightIds[] = $values["fid"];
    } elseif ($table === "ticket") {
        $flightIds[] = mysqli_fetch_row(runQuery($con, "SELECT p.fid FROM ticket t JOIN passenger p ON p.pid = t.pid WHERE t.tid = ?", [$id]))[0] ?? null;
    }
    $flightIds = array_unique(array_map("intval", array_filter($flightIds, "is_numeric")));
    sort($flightIds);

    // execute SQL queries in one transaction. Lock those flights first, smallest fid first: booking and
    // every edit lock flight, then passenger, then ticket, so two saves at once wait instead of deadlocking.
    mysqli_begin_transaction($con);
    foreach ($flightIds as $fid) {
        runQuery($con, "SELECT fid FROM flight WHERE fid = ? FOR UPDATE", [$fid]);
    }

    $old = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM `" . $table . "` WHERE `" . $pk . "` = ? FOR UPDATE", [$id]));
    if (!$old) stop("There is no " . $table . " with " . $pk . " = " . $id . ".", 404);
    if ($table === "passenger" && !in_array((int) $old["fid"], $flightIds, true)) {
        stop("Someone moved this passenger at the same moment. Open the row again and save.", 409);
    }

    if ($table === "flight") {
        // the plane must still have a seat for every ticket sold
        $sold = mysqli_fetch_row(runQuery($con, "SELECT COUNT(*) FROM ticket t JOIN passenger p ON p.pid = t.pid
            WHERE p.fid = ? AND t.status NOT IN ('Cancelled', 'Refunded')", [$id]))[0];
        if ($sold > $values["number_of_seats"]) stop("This flight already has " . $sold . " tickets, so it needs at least " . $sold . " seats.", 409);

        // a domestic flight that now goes abroad: every passenger on it needs a passport
        if (isInternational($values)) {
            $missing = mysqli_fetch_all(runQuery($con, "SELECT pid FROM passenger WHERE fid = ? AND passport IS NULL ORDER BY pid", [$id]));
            if ($missing) {
                stop($values["departure"] . " → " . $values["destination"] . " is an international route, but passenger(s) " . implode(", ", array_column($missing, 0))
                    . " on this flight have no passport. Add their passport numbers first.", 409);
            }
        }
    }

    if ($table === "passenger" && (string) $values["fid"] !== (string) $old["fid"]) {
        // moving the passenger to another flight: the ticket must fit on the new flight
        $flight = mysqli_fetch_assoc(runQuery($con, "SELECT *, TIMESTAMP(date, time) <= NOW() AS departed FROM flight WHERE fid = ? FOR UPDATE", [$values["fid"]]));
        if (!$flight) stop("Flight " . $values["fid"] . " does not exist.", 404);
        $ticket = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM ticket WHERE pid = ? FOR UPDATE", [$id]));
        if ($ticket && !in_array($ticket["status"], $inactive, true)) {
            if ($flight["departed"]) stop("Flight " . $flight["fid"] . " has already departed.", 409);
            if (flightFull($con, $flight, $ticket["tid"])) stop("Flight " . $flight["fid"] . " is full.", 409);
            if (seatTaken($con, $flight["fid"], $ticket["seat"], $ticket["tid"])) {
                stop("Seat " . $ticket["seat"] . " is already taken on flight " . $flight["fid"] . ". Change the seat of ticket " . $ticket["tid"] . " first.", 409);
            }
        }
    }

    if ($table === "passenger" && $values["passport"] === null) {
        // only a Vietnamese citizen on a domestic flight may travel without a passport
        $flight = mysqli_fetch_assoc(runQuery($con, "SELECT fid, departure, destination FROM flight WHERE fid = ? FOR UPDATE", [$values["fid"]]));
        if ($flight && isInternational($flight)) {
            stop("Flight " . $flight["fid"] . " (" . $flight["departure"] . " → " . $flight["destination"] . ") is an international flight: enter a passport number.", 400);
        }
    }

    if ($table === "ticket" && $values["status"] === "Flown" && $old["status"] !== "Flown") {
        // Flown means the passenger was on board, so it can only come after the flight has left
        $departed = mysqli_fetch_row(runQuery($con, "SELECT TIMESTAMP(f.date, f.time) <= NOW() FROM flight f JOIN passenger p ON p.fid = f.fid
            WHERE p.pid = ?", [$old["pid"]]))[0];
        if (!$departed) stop("A ticket can be Flown only after its flight has departed.", 409);
    }

    if ($table === "ticket" && !in_array($values["status"], $inactive, true)) {
        // a ticket that holds a seat: the seat must be free and the flight must not be full
        $flight = mysqli_fetch_assoc(runQuery($con, "SELECT f.* FROM flight f JOIN passenger p ON p.fid = f.fid
            WHERE p.pid = ? FOR UPDATE", [$old["pid"]]));
        if (!in_array((int) $flight["fid"], $flightIds, true)) {
            stop("Someone moved this passenger to another flight at the same moment. Open the ticket again and save.", 409);
        }
        if (seatTaken($con, $flight["fid"], $values["seat"], $id)) stop("Seat " . $values["seat"] . " is already taken on this flight.", 409);
        if (in_array($old["status"], $inactive, true) && flightFull($con, $flight, $id)) stop("This flight is full.", 409);
    }

    // update the row
    $set = implode(", ", array_map(function ($name) {
        return "`" . $name . "` = ?";
    }, array_keys($columns)));
    runQuery($con, "UPDATE `" . $table . "` SET " . $set . " WHERE `" . $pk . "` = ?", [...array_values($values), $id]);

    // tickets keep a copy of the date, time, departure and destination of their flight
    $copyFlight = "UPDATE ticket t JOIN passenger p ON p.pid = t.pid JOIN flight f ON f.fid = p.fid
                   SET t.date = f.date, t.time = f.time, t.departure = f.departure, t.destination = f.destination";
    if ($table === "flight") {
        runQuery($con, $copyFlight . " WHERE p.fid = ?", [$id]);
    } elseif ($table === "passenger") {
        runQuery($con, $copyFlight . " WHERE p.pid = ?", [$id]);
    }
    mysqli_commit($con);
} catch (BookingError $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    http_response_code($error->getCode());
    exit(h($error->getMessage()) . "<br><a href='javascript:history.back()'>Back</a></body></html>");
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    $code = $error->getCode();
    if ($code === 1062) {
        http_response_code(409);
        $message = "This value is already used by another row: " . h($error->getMessage());
    } elseif ($code === 1213 || $code === 1205) {
        // deadlock or lock wait timeout: someone else saved the same rows at the same moment
        http_response_code(409);
        $message = "Someone else was saving the same data at the same moment. Please save again.";
    } elseif (in_array($code, [3819, 1048, 1264, 1265, 1292, 1366, 1406, 1452], true)) {
        http_response_code(400);
        $message = "MySQL did not accept the values: " . h($error->getMessage());
    } else {
        http_response_code(500);
        error_log($error->getMessage());
        $message = "Could not save the changes.";
    }
    exit($message . "<br><a href='javascript:history.back()'>Back</a></body></html>");
}

// output to table: the row after the update
echo $table . " " . $pk . " = " . h($id) . " was updated.<br>";
$result = runQuery($con, "SELECT * FROM `" . $table . "` WHERE `" . $pk . "` = ?", [$id]);
showTable($result);
mysqli_free_result($result);

// the tickets that copy the flight's date, time and route
if ($table === "flight" || $table === "passenger") {
    echo "<br>" . ($table === "flight" ? "Tickets on this flight" : "Ticket of this passenger") . " (date, time, departure and destination follow the flight):<br>";
    $sql = "SELECT t.*, CONCAT_WS(' ', p.last_name, p.middle_name, p.first_name) AS passenger
            FROM ticket t JOIN passenger p ON p.pid = t.pid WHERE p." . $pk . " = ? ORDER BY t.tid";
    $result = runQuery($con, $sql, [$id]);
    showTable($result, "No tickets.");
    mysqli_free_result($result);
}
echo "<br><a href='" . backLink() . "'>Back</a></body></html>";

// close connection
mysqli_close($con);
