<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");
pageStart("Delete");

// get input value: which table and which row (flight_airline: "fid-aid", e.g. 7-1)
$keys = ["airline" => "aid", "flight" => "fid", "passenger" => "pid", "ticket" => "tid", "flight_airline" => "fid-aid"];
$table = $_POST["table"] ?? "";
$id = $_POST["id"] ?? "";
$id = is_string($id) ? trim($id) : "";
if (!is_string($table) || !isset($keys[$table])) {
    finish(400, "Choose a table.");
}
$pattern = $table === "flight_airline" ? '/^(\d{1,9})-(\d{1,9})$/D' : '/^(\d{1,9})$/D';
if (!preg_match($pattern, $id, $match)) {
    finish(400, $table === "flight_airline" ? "ID of a flight_airline row is fid-aid, e.g. 7-1." : "ID is a whole number.");
}

// connect to server and use database
$con = connectDb();

// the rows this delete removes, and the flight whose lock it takes first
if ($table === "flight_airline") {
    $where = "fid = ? AND aid = ?";
    $params = [$match[1], $match[2]];
} else {
    $where = "`" . $keys[$table] . "` = ?";
    $params = [$match[1]];
}
$row = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM `" . $table . "` WHERE " . $where, $params));
if (!$row) {
    finish(404, "There is no " . $table . " with " . $keys[$table] . " = " . h($id) . ".");
}

// step 1: show what will be deleted and ask to confirm
if (!isset($_POST["confirm"])) {
    echo "Delete " . $table . " " . $keys[$table] . " = " . h($id) . "?<br>";
    showTable(runQuery($con, "SELECT * FROM `" . $table . "` WHERE " . $where, $params));
    $notes = [
        "airline" => "Its rows in flight_airline are deleted too. A flight that only this airline operates must get another airline first.",
        "flight" => "Its rows in flight_airline are deleted too. A flight that still has passengers cannot be deleted.",
        "passenger" => "The ticket of this passenger is deleted too (a ticket belongs to exactly one passenger).",
        "ticket" => "The passenger of this ticket is deleted too (each passenger has exactly one ticket).",
        "flight_airline" => "The flight and the airline stay. A flight must keep at least one airline.",
    ];
    echo "<br>" . $notes[$table] . "<br><form action='./delete.php' method='post'>";
    echo "<input type='hidden' name='table' value='" . h($table) . "'><input type='hidden' name='id' value='" . h($id) . "'>";
    echo "<input type='hidden' name='confirm' value='1'><input type='submit' value='Delete'></form><br><a href='" . backLink() . "'>Back</a></body></html>";
    mysqli_close($con);
    exit;
}

// step 2: delete in one transaction
try {
    // which flights this delete touches. Read before the transaction starts, so the checks below see the
    // newest data; then lock those flights first, smallest fid first, as every other change does
    if ($table === "airline") {
        $result = runQuery($con, "SELECT fid FROM flight_airline WHERE aid = ? ORDER BY fid", $params);
        $flightIds = array_map("intval", array_column(mysqli_fetch_all($result), 0));
    } elseif ($table === "ticket") {
        $flightIds = [(int) mysqli_fetch_row(runQuery($con, "SELECT p.fid FROM ticket t JOIN passenger p ON p.pid = t.pid WHERE t.tid = ?", $params))[0]];
    } else {
        $flightIds = [(int) $row["fid"]];
    }

    mysqli_begin_transaction($con);
    foreach ($flightIds as $fid) {
        runQuery($con, "SELECT fid FROM flight WHERE fid = ? FOR UPDATE", [$fid]);
    }
    $old = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM `" . $table . "` WHERE " . $where . " FOR UPDATE", $params));
    if (!$old) stop("There is no " . $table . " with " . $keys[$table] . " = " . $id . " any more.", 404);
    $deleted = [$table . " " . $keys[$table] . " = " . $id];

    if ($table === "airline") {
        // every flight must keep at least one airline
        $links = mysqli_fetch_all(runQuery($con, "SELECT fid FROM flight_airline WHERE aid = ? ORDER BY fid FOR UPDATE", $params));
        foreach ($links as [$fid]) {
            if (!in_array((int) $fid, $flightIds, true)) stop("Someone changed the flights of this airline at the same moment. Please delete again.", 409);
            $count = mysqli_fetch_row(runQuery($con, "SELECT COUNT(*) FROM flight_airline WHERE fid = ? FOR UPDATE", [$fid]))[0];
            if ($count <= 1) stop("Flight " . $fid . " is operated only by this airline. Add another airline to flight " . $fid . " or delete the flight first.", 409);
        }
        runQuery($con, "DELETE FROM flight_airline WHERE aid = ?", $params);
        runQuery($con, "DELETE FROM airline WHERE aid = ?", $params);
        if ($links) $deleted[] = count($links) . " row(s) of flight_airline";
    } elseif ($table === "flight") {
        $count = mysqli_fetch_row(runQuery($con, "SELECT COUNT(*) FROM passenger WHERE fid = ? FOR UPDATE", $params))[0];
        if ($count > 0) stop("Flight " . $id . " still has " . $count . " passenger(s). Move them to another flight or delete them first.", 409);
        $links = mysqli_fetch_row(runQuery($con, "SELECT COUNT(*) FROM flight_airline WHERE fid = ?", $params))[0];
        runQuery($con, "DELETE FROM flight WHERE fid = ?", $params); // its flight_airline rows go with it (ON DELETE CASCADE)
        if ($links) $deleted[] = $links . " row(s) of flight_airline";
    } elseif ($table === "flight_airline") {
        $count = mysqli_fetch_row(runQuery($con, "SELECT COUNT(*) FROM flight_airline WHERE fid = ? FOR UPDATE", [$match[1]]))[0];
        if ($count <= 1) stop("This is the only airline of flight " . $match[1] . ". A flight must keep at least one airline.", 409);
        runQuery($con, "DELETE FROM flight_airline WHERE fid = ? AND aid = ?", $params);
    } else {
        // a passenger and their ticket are deleted together: lock the passenger, then the ticket
        $pid = $old["pid"];
        $passenger = mysqli_fetch_assoc(runQuery($con, "SELECT * FROM passenger WHERE pid = ? FOR UPDATE", [$pid]));
        if ((int) $passenger["fid"] !== $flightIds[0]) stop("Someone moved this passenger at the same moment. Please delete again.", 409);
        $ticket = mysqli_fetch_assoc(runQuery($con, "SELECT tid FROM ticket WHERE pid = ? FOR UPDATE", [$pid]));
        runQuery($con, "DELETE FROM ticket WHERE pid = ?", [$pid]);
        runQuery($con, "DELETE FROM passenger WHERE pid = ?", [$pid]);
        if ($table === "passenger" && $ticket) $deleted[] = "ticket tid = " . $ticket["tid"];
        if ($table === "ticket") $deleted[] = "passenger pid = " . $pid;
    }
    mysqli_commit($con);
} catch (BookingError $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    finish($error->getCode(), h($error->getMessage()));
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($con);
    mysqli_close($con);
    if ($error->getCode() === 1213 || $error->getCode() === 1205) {
        finish(409, "Someone else was saving the same data at the same moment. Please delete again.");
    }
    if ($error->getCode() === 1451) {
        finish(409, "Other rows still use this row, so it cannot be deleted.");
    }
    error_log($error->getMessage());
    finish(500, "Could not delete the row.");
}

// output: what was deleted
echo "Deleted: " . h(implode(", ", $deleted)) . ".<br><a href='" . backLink() . "'>Back</a></body></html>";
mysqli_close($con);
