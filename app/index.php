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
<body>
<h3>Show</h3>
Click a column name to sort that table by it.<br><br>
<?php showTables($con); ?>
<h3 id="search">Search</h3>
<form action="./search.php" method="post">
<table>
<tr>
<td>Search for:</td>
<td><select name="fsearch">
<option value="passenger">Passenger</option>
<option value="ticket">Ticket</option>
<option value="flight">Flight</option>
<option value="airline">Airline</option>
<option value="flight_airline">Flight_airline</option>
</select></td>
</tr>
<tr>
<td>Name / ID:</td>
<td><input type="text" name="fname"></td>
</tr>
</table>
<input type="submit" value="Search">
</form>
<br>
<h3 id="filter">Filter and sort</h3>
<form action="./filter.php" method="get">
<table>
<tr>
<td>Column:</td>
<td><select name="column"><?php echo columnOptions($con, "flight.date"); ?></select></td>
</tr>
<tr>
<td>Condition:</td>
<td><select name="op">
<option value="=">is</option>
<option value="!=">is not</option>
<option value="contains">contains</option>
<option value=">=">is at least</option>
<option value="<=">is at most</option>
<option value="empty">is empty</option>
<option value="notempty">is not empty</option>
</select></td>
</tr>
<tr>
<td>Value:</td>
<td><input type="text" name="value" maxlength="100"></td>
</tr>
<tr>
<td>Sort by:</td>
<td><select name="sort"><option value="">(the first column)</option><?php echo columnOptions($con); ?></select>
<select name="dir">
<option value="asc">ascending</option>
<option value="desc">descending</option>
</select></td>
</tr>
</table>
<input type="submit" value="Filter">
</form>
<br>
<h3 id="update">Update</h3>
<span id="add">Add a row:</span>
<form action="./add.php" method="post">
<table>
<tr>
<td>Table:</td>
<td><select name="table">
<option value="passenger">Passenger and ticket</option>
<option value="flight">Flight</option>
<option value="airline">Airline</option>
<option value="flight_airline">Flight_airline (one more airline for a flight)</option>
</select></td>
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
<td><select name="table">
<option value="airline">Airline</option>
<option value="flight">Flight</option>
<option value="passenger">Passenger</option>
<option value="ticket">Ticket</option>
</select></td>
</tr>
<tr>
<td>ID:</td>
<td><input type="text" name="id" required></td>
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
<td><select name="table">
<option value="airline">Airline</option>
<option value="flight">Flight</option>
<option value="passenger">Passenger (and their ticket)</option>
<option value="ticket">Ticket (and its passenger)</option>
<option value="flight_airline">Flight_airline</option>
</select></td>
</tr>
<tr>
<td>ID:</td>
<td><input type="text" name="id" placeholder="flight_airline: fid-aid, e.g. 7-1" required></td>
</tr>
</table>
<input type="submit" value="Delete">
</form>
<?php mysqli_close($con); ?>
</body>
</html>
