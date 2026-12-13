<?php
require __DIR__ . "/functions.php";
ob_start(); // keep output until the end, so error pages can still set their HTTP status
header("Content-Type: text/html; charset=UTF-8");
pageStart("Filter");

// get input value (GET, so a click on a column name can sort the result again)
// column: "table.column" to filter on; op: the condition; value: the value to compare with
// sort: "table.column" of the same table (optional); dir: asc or desc
$ops = ["=" => "is", "!=" => "is not", "contains" => "contains", ">=" => "is at least", "<=" => "is at most",
        "empty" => "is empty", "notempty" => "is not empty"];
$op = $_GET["op"] ?? "";
$value = $_GET["value"] ?? "";
$value = is_string($value) ? trim($value) : "";
$dir = ($_GET["dir"] ?? "") === "desc" ? "desc" : "asc";

if (!is_string($op) || !isset($ops[$op])) {
    finish(400, "Choose a condition.");
}
$needsValue = $op !== "empty" && $op !== "notempty";
if ($needsValue && !preg_match('/^.{1,100}$/uD', $value)) {
    finish(400, "Type a value to compare with (at most 100 characters).");
}

// connect to server and use database
$con = connectDb();

$filter = readColumn($con, $_GET["column"] ?? "");
if (!$filter) {
    finish(400, "Choose a column to filter on.");
}
[$table, $column] = $filter;
$sort = null;
if (($_GET["sort"] ?? "") !== "") {
    $sort = readColumn($con, $_GET["sort"]);
    if (!$sort || $sort[0] !== $table) finish(400, "Sort by a column of the same table (" . h($table) . ").");
}

// build the query: names come from the database (checked above), the value is a parameter
$conditions = ["=" => "= ?", "!=" => "<> ?", "contains" => "LIKE ?", ">=" => ">= ?", "<=" => "<= ?",
               "empty" => "IS NULL", "notempty" => "IS NOT NULL"];
$sql = "SELECT * FROM `" . $table . "` WHERE `" . $column . "` " . $conditions[$op];
$params = [];
if ($needsValue) {
    // % and _ are wildcards in LIKE: escape them so they are searched as plain characters
    $params[] = $op === "contains" ? "%" . addcslashes($value, "%_\\") . "%" : $value;
}
// equal values keep the order of the first column (the id)
$first = tableColumns($con, $table)[0];
$order = $sort ? $sort[1] : $first;
$sql .= " ORDER BY `" . $order . "` " . ($sort ? $dir : "asc") . ", `" . $first . "`";
try {
    $result = runQuery($con, $sql, $params);
} catch (mysqli_sql_exception $error) {
    // e.g. a date column compared with a value that is not a date
    error_log($error->getMessage());
    mysqli_close($con);
    finish(400, "MySQL could not compare " . h($table . "." . $column) . " with this value.");
}

// output to table; a click on a column name sorts by it
echo "Filter: " . h($table . "." . $column . " " . $ops[$op] . ($needsValue ? " " . $value : "")) . "<br>";
echo ($sort ? "Sorted by " . h($sort[1]) . " (" . ($dir === "asc" ? "ascending" : "descending") . ")" : "Sorted by " . h($order)) . ", "
    . mysqli_num_rows($result) . " row(s)<br>";
$query = ["column" => $table . "." . $column, "op" => $op, "value" => $value];
showTable($result, "No rows match this filter.", function ($name) use ($query, $sort, $dir, $table) {
    $current = $sort && $sort[1] === $name;
    $next = $current && $dir === "asc" ? "desc" : "asc";
    return ["./filter.php?" . http_build_query($query + ["sort" => $table . "." . $name, "dir" => $next]),
            $current ? ($dir === "asc" ? " &#9650;" : " &#9660;") : ""];
});
echo "<br><a href='" . backLink() . "'>Back</a></body></html>";
mysqli_free_result($result);

// close connection
mysqli_close($con);
