<?php
require __DIR__ . "/functions.php";
header("Content-Type: text/html; charset=UTF-8");
$con = connectDb();
?>
<!doctype html>
<html>
<head>
<meta charset="UTF-8">
<title>Airline Ticket Management</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="main">
<!-- a bar that stays at the top: jump to any table or form -->
<div class="topbar">
<b>Airline Ticket Management</b>
<span>Tables: <a href="#airline">airline</a> <a href="#flight">flight</a> <a href="#passenger">passenger</a> <a href="#flight_airline">flight_airline</a> <a href="#ticket">ticket</a></span>
<span>Forms: <a href="#search">Search</a> <a href="#filter">Filter</a> <a href="#add">Add</a> <a href="#edit">Edit</a> <a href="#delete">Delete</a></span>
</div>

<!-- left: the five tables, each in a box that scrolls by itself. Right: the forms, which stay on screen -->
<div class="layout">
<div class="data">
<div id="tables-top"></div>
<?php showTables($con); ?>
<div id="bottom"></div>
</div>

<div class="tools">
<h3 id="search">Search</h3>
<form action="./search.php" method="post">
<table>
<tr>
<td>Search for:</td>
<td><select name="fsearch"><?php echo options(["passenger" => "Passenger", "ticket" => "Ticket", "flight" => "Flight", "airline" => "Airline",
    "flight_airline" => "Flight_airline"], remembered("fsearch", "passenger")); ?></select></td>
</tr>
<tr>
<td>Name / ID:</td>
<td><input type="text" name="fname" value="<?php echo h(remembered("fname")); ?>"></td>
<td class="note">words in any order, or initials like N.T.Khai; a number finds that exact ID, CCCD or phone</td>
</tr>
</table>
<input type="submit" value="Search">
</form>

<h3 id="filter">Filter and sort</h3>
<form action="./filter.php" method="get">
<table>
<tr>
<td>Column:</td>
<td><select name="column"><?php echo columnOptions($con, remembered("fcolumn", "flight.date")); ?></select></td>
</tr>
<tr>
<td>Condition:</td>
<td><select name="op"><?php echo options(["=" => "is", "!=" => "is not", "contains" => "contains", ">=" => "is at least", "<=" => "is at most",
    "empty" => "is empty", "notempty" => "is not empty"], remembered("fop", "=")); ?></select></td>
</tr>
<tr>
<td>Value:</td>
<td><input type="text" name="value" maxlength="100" value="<?php echo h(remembered("fvalue")); ?>"></td>
<td class="note">e.g. Paid, SGN, 2026-12-20; not needed for "is empty"</td>
</tr>
<tr>
<td>Sort by:</td>
<td><select name="sort"><option value="">(the first column)</option><?php echo columnOptions($con, remembered("fsort")); ?></select>
<select name="dir"><?php echo options(["asc" => "ascending", "desc" => "descending"], remembered("fdir", "asc")); ?></select></td>
</tr>
</table>
<input type="submit" value="Filter">
</form>

<h3 id="update">Update</h3>
<span id="add">Add a row:</span>
<form action="./add.php" method="post">
<table>
<tr>
<td>Table:</td>
<td><select name="table"><?php echo options(["passenger" => "Passenger and ticket", "flight" => "Flight", "airline" => "Airline",
    "flight_airline" => "Flight_airline (one more airline for a flight)"], remembered("add", "passenger")); ?></select></td>
</tr>
</table>
<input type="submit" value="Add">
</form>
<br>
<span id="edit">Edit a row:</span>
<form action="./update.php" method="post">
<table>
<tr>
<td>Table:</td>
<td><select name="table"><?php echo options(["airline" => "Airline", "flight" => "Flight", "passenger" => "Passenger", "ticket" => "Ticket"],
    remembered("edit", "airline")); ?></select></td>
</tr>
<tr>
<td>ID:</td>
<td><input type="text" name="id" value="<?php echo h(remembered("edit_id")); ?>" required></td>
<td class="note">the number in the first column (aid, fid, pid or tid)</td>
</tr>
</table>
<input type="submit" value="Edit">
</form>
<br>
<span id="delete">Delete a row:</span>
<form action="./delete.php" method="post">
<table>
<tr>
<td>Table:</td>
<td><select name="table"><?php echo options(["airline" => "Airline", "flight" => "Flight", "passenger" => "Passenger (and their ticket)",
    "ticket" => "Ticket (and its passenger)", "flight_airline" => "Flight_airline"], remembered("delete", "airline")); ?></select></td>
</tr>
<tr>
<td>ID:</td>
<td><input type="text" name="id" value="<?php echo h(remembered("delete_id")); ?>" required></td>
<td class="note">the number in the first column; for flight_airline: fid-aid, e.g. 7-1</td>
</tr>
</table>
<input type="submit" value="Delete">
</form>
</div>
</div>

<!-- two buttons that stay in the corner: to the first and to the last table -->
<div class="jump"><a href="#tables-top" title="To the top">&#9650;</a><a href="#bottom" title="To the bottom">&#9660;</a></div>
<?php mysqli_close($con); ?>
</body>
</html>
