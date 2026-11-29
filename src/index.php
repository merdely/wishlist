<?php
// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.

// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

require_once(dirname(__FILE__) . "/includes/funcLib.php");
require_once(dirname(__FILE__) . "/includes/MySmarty.class.php");
$smarty = new MySmarty();
$opt = $smarty->opt();

session_start();
if (!isset($_SESSION["userid"])) {
	header("Location: " . getFullPath("login.php"));
	exit;
}
else {
	$userid = $_SESSION["userid"];
}

if (!empty($_GET["message"])) {
	$message = filter_var(trim($_GET["message"], FILTER_SANITIZE_STRING));;
	$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
}

if (isset($_GET["msgoffset"])) {
	$msgoffset = filter_var(trim($_GET["msgoffset"]), FILTER_SANITIZE_NUMBER_INT);
	if ($msgoffset === "" || !is_numeric($msgoffset) || $msgoffset < 0) {
		die("Invalid message offset ({$_GET["msgoffset"]})");
	}
	$_SESSION["msgoffset"] = (int) $msgoffset;
}
$msgoffset = $_SESSION["msgoffset"] ?? 0;

/* if we've got `page' on the query string, set the session page indicator. */
if (isset($_GET["offset"])) {
	$offset = filter_var(trim($_GET["offset"]), FILTER_SANITIZE_NUMBER_INT);
	if (filter_var($offset, FILTER_SANITIZE_NUMBER_INT) === false || $offset == "" || !is_numeric($offset) || $offset < 0) {
		die("Invalid page offset ({$_GET["offset"]})");
	}
	$_SESSION["offset"] = $offset;
}
else if (isset($_SESSION["offset"])) {
	$offset = $_SESSION["offset"];
}
else {
	$offset = 0;
}

if (isset($_GET["messageid"])) {
	$messageid = filter_var(trim($_GET["messageid"]), FILTER_SANITIZE_NUMBER_INT);

	if (filter_var($messageid, FILTER_SANITIZE_NUMBER_INT) === false || $messageid == "" || !is_numeric($messageid) || $messageid < 0) {
		die("Invalid messageid ({$_GET["messageid"]})");
	}
}

if (isset($_GET["shopper"])) {
	$shopper = filter_var(trim($_GET["shopper"]), FILTER_SANITIZE_NUMBER_INT);

	if (filter_var($shopper, FILTER_SANITIZE_NUMBER_INT) === false || $shopper == "" || !is_numeric($shopper) || $shopper < 0) {
		die("Invalid shopper ({$_GET["shopper"]})");
	}
}

if (isset($_GET["shopfor"])) {
	$shopfor = filter_var(trim($_GET["shopfor"]), FILTER_SANITIZE_NUMBER_INT);

	if (filter_var($shopfor, FILTER_SANITIZE_NUMBER_INT) === false || $shopfor == "" || !is_numeric($shopfor) || $shopfor < 0) {
		die("Invalid shopfor ({$_GET["shopfor"]})");
	}
}

if (isset($_GET["shoppee"])) {
	$shoppee = filter_var(trim($_GET["shoppee"]), FILTER_SANITIZE_NUMBER_INT);

	if (filter_var($shoppee, FILTER_SANITIZE_NUMBER_INT) === false || $shoppee == "" || !is_numeric($shoppee) || $shoppee < 0) {
		die("Invalid shoppee ({$_GET["shoppee"]})");
	}
}

if (!empty($_GET["action"])) {
	$action = $_GET["action"];
	if ($action == "ack") {
		$stmt = $smarty->dbh()->prepare("UPDATE {$opt["table_prefix"]}messages SET isread = 1 WHERE messageid = ?");
		$stmt->bindValue(1, (int) $messageid, PDO::PARAM_INT);
		$stmt->execute();
	}
	else if ($action == "approve") {
		$stmt = $smarty->dbh()->prepare("UPDATE {$opt["table_prefix"]}shoppers SET pending = 0 WHERE shopper = ? AND mayshopfor = ?");
		$stmt->bindValue(1, (int) $shopper, PDO::PARAM_INT);
		$stmt->bindParam(2, $userid, PDO::PARAM_INT);
		$stmt->execute();
		sendMessage($userid,(int) $shopper,$_SESSION["fullname"] . " has approved your request to shop for him/her.", $smarty->dbh(), $smarty->opt());
	}
	else if ($action == "decline") {
		$stmt = $smarty->dbh()->prepare("DELETE FROM {$opt["table_prefix"]}shoppers WHERE shopper = ? AND mayshopfor = ?");
		$stmt->bindValue(1, (int) $shopper, PDO::PARAM_INT);
		$stmt->bindParam(2, $userid, PDO::PARAM_INT);
		$stmt->execute();
		sendMessage($userid,(int) $shopper,$_SESSION["fullname"] . " has declined your request to shop for him/her.", $smarty->dbh(), $smarty->opt());
	}
	else if ($action == "request") {
		$stmt = $smarty->dbh()->prepare("INSERT INTO {$opt["table_prefix"]}shoppers(shopper,mayshopfor,pending) VALUES(?, ?, ?)");
		$stmt->bindParam(1, $userid, PDO::PARAM_INT);
		$stmt->bindValue(2, (int) $shopfor, PDO::PARAM_INT);
		$stmt->bindValue(3, $opt["shop_requires_approval"], PDO::PARAM_BOOL);
		$stmt->execute();
		if ($opt["shop_requires_approval"]) {
			sendMessage($userid,(int) $shopfor,$_SESSION["fullname"] . " has requested to shop for you.  Please approve or decline this request.", $smarty->dbh(), $smarty->opt());
		}
	}
	else if ($action == "cancel") {
		// this works for either cancelling a request or "unshopping" for a user.
		$stmt = $smarty->dbh()->prepare("DELETE FROM {$opt["table_prefix"]}shoppers WHERE shopper = ? AND mayshopfor = ?");
		$stmt->bindParam(1, $userid, PDO::PARAM_INT);
		$stmt->bindValue(2, (int) $shopfor, PDO::PARAM_INT);
		$stmt->execute();
	}
	else if ($action == "subscribe") {
		// ensure the current user can shop for that user first.
		$stmt = $smarty->dbh()->prepare("SELECT pending FROM {$opt["table_prefix"]}shoppers WHERE shopper = ? AND mayshopfor = ?");
		$stmt->bindParam(1, $userid, PDO::PARAM_INT);
		$stmt->bindValue(2, (int) $shoppee, PDO::PARAM_INT);
		$stmt->execute();
		if ($row = $stmt->fetch()) {
			if ($row["pending"]) {
				die("You aren't allowed to shop for that user yet.");
			}
		}
		else {
			die("You aren't allowed to shop for that user.");
		}

		$stmt = $smarty->dbh()->prepare("INSERT INTO {$opt["table_prefix"]}subscriptions(publisher, subscriber) VALUES(?, ?)");
		$stmt->bindValue(1, (int) $shoppee, PDO::PARAM_INT);
		$stmt->bindParam(2, $userid, PDO::PARAM_INT);
		$stmt->execute();
	}
	else if ($action == "unsubscribe") {
		$stmt = $smarty->dbh()->prepare("DELETE FROM {$opt["table_prefix"]}subscriptions WHERE publisher = ? AND subscriber = ?");
		$stmt->bindValue(1, (int) $shoppee, PDO::PARAM_INT);
		$stmt->bindParam(2, $userid, PDO::PARAM_INT);
		$stmt->execute();
	}
}

$reset_sortdir = false;
if (!empty($_GET["mysort"])) {
	$mysort = filter_var(trim($_GET["mysort"]), FILTER_SANITIZE_STRING);
	$mysort = htmlspecialchars($mysort, ENT_QUOTES, 'UTF-8');
	if (isset($_SESSION["mysort"]) && $_SESSION["mysort"] != $mysort) {
		$reset_sortdir = true;
	}
	$_SESSION["mysort"] = $mysort;
}

if (!empty($_GET["sortdir"]) && !$reset_sortdir) {
	$sortdir = strtoupper(trim($_GET["sortdir"])) == "DESC" ? "DESC" : "ASC";
	$_SESSION["sortdir"] = $sortdir;
}

if (!isset($_SESSION["sortdir"]) || $reset_sortdir) {
	$sortdir = "ASC";
	$_SESSION["sortdir"] = $sortdir;
}

if (!isset($_SESSION["mysort"])) {
	$sortby = "rankorder {$_SESSION['sortdir']}, i.name";
	$_SESSION["mysort"] = "ranking";
}
else {
	switch ($_SESSION["mysort"]) {
		case "name":
			$sortby = "i.name {$_SESSION['sortdir']}";
			break;
		case "source":
			$sortby = "source {$_SESSION['sortdir']}, rankorder, i.name";
			break;
		case "quantity":
			$sortby = "quantity {$_SESSION['sortdir']}, rankorder, i.name";
			break;
		case "price":
			$sortby = "price {$_SESSION['sortdir']}, rankorder, i.name";
			break;
		case "category":
			$sortby = "c.category {$_SESSION['sortdir']}, rankorder, i.name";
			break;
		default:
			$sortby = "rankorder {$_SESSION['sortdir']}, i.name";
	}
}
$stmt = $smarty->dbh()->prepare("SELECT itemid, name, description, i.category as catid, c.category, price, price as pricenum, source, url, i.ranking as rankid, rendered, comment, quantity, created, image_filename, public FROM {$opt["table_prefix"]}items i LEFT OUTER JOIN {$opt["table_prefix"]}categories c ON c.categoryid = i.category LEFT OUTER JOIN {$opt["table_prefix"]}ranks r ON r.ranking = i.ranking WHERE userid = ? and i.archive = false ORDER BY " . $sortby);
$stmt->bindParam(1, $userid, PDO::PARAM_INT);
$stmt->execute();
$myitems_count = 0;
$myitems = array();
for ($i = 0; $i < $offset; $i++, ++$myitems_count) {
	$row = $stmt->fetch();
}
$i = 0;
while ($i++ < $opt["items_per_page"] && $row = $stmt->fetch()) {
	$row['price'] = formatPrice($row['price'], $opt);
	$row['urlhost'] = preg_replace("/^(https?:\/\/)?(www\.)?([^\/]+)(\/.*)?$/", "$3", $row['url']);
	$myitems[] = $row;
	++$myitems_count;
}
while ($stmt->fetch()) {
	++$myitems_count;
}

$stmt = $smarty->dbh()->prepare("SELECT categoryid, category FROM {$opt["table_prefix"]}categories ORDER BY category");
$stmt->execute();
$categories = array();
while ($row = $stmt->fetch()) {
	$categories[] = $row;
}

$stmt = $smarty->dbh()->prepare("SELECT ranking, title FROM {$opt["table_prefix"]}ranks ORDER BY rankorder");
$stmt->execute();
$ranks = array();
while ($row = $stmt->fetch()) {
	$ranks[] = $row;
}

if (!$opt["auto_connect_family_members"]) {
	# When family members are not automatic shoppers
	$stmt = $smarty->dbh()->prepare("SELECT u.userid, u.fullname, u.comment, u.list_stamp, ISNULL(sub.subscriber) AS is_unsubscribed, COUNT(i.itemid) AS itemcount " .
				"FROM {$opt["table_prefix"]}shoppers s " .
				"INNER JOIN {$opt["table_prefix"]}users u ON u.userid = s.mayshopfor " .
				"LEFT OUTER JOIN {$opt["table_prefix"]}items i ON u.userid = i.userid " .
				"LEFT OUTER JOIN {$opt["table_prefix"]}subscriptions sub ON sub.publisher = u.userid AND sub.subscriber = ? " .
				"WHERE s.shopper = ? " .
					"AND pending = 0 " .
				"GROUP BY u.userid, u.fullname, u.list_stamp " .
				"ORDER BY u.fullname");
	$stmt->bindParam(1, $userid, PDO::PARAM_INT);
	$stmt->bindParam(2, $userid, PDO::PARAM_INT);
	$stmt->execute();
	$shoppees = array();
	while ($row = $stmt->fetch()) {
		if ($row['list_stamp'] == 0) {
			$row['list_stamp'] = '-';
		}
		else {
			$listStampDate = new DateTime($row['list_stamp']);
			$row['list_stamp'] = $listStampDate->format($opt["date_format"]);
		}
		$shoppees[] = $row;
	}

	$stmt = $smarty->dbh()->prepare("SELECT DISTINCT u.userid, u.fullname, s.pending " .
				"FROM {$opt["table_prefix"]}memberships mymem " .
				"INNER JOIN {$opt["table_prefix"]}memberships others " .
					"ON others.familyid = mymem.familyid AND others.userid <> ? " .
				"INNER JOIN {$opt["table_prefix"]}users u " .
					"ON u.userid = others.userid " .
				"LEFT OUTER JOIN {$opt["table_prefix"]}shoppers s " .
					"ON s.mayshopfor = others.userid AND s.shopper = ? " .
				"WHERE mymem.userid = ? " .
					"AND (s.pending IS NULL OR s.pending = 1) " .
					"AND u.approved = 1 " .
				"ORDER BY u.fullname");
	$stmt->bindParam(1, $userid, PDO::PARAM_INT);
	$stmt->bindParam(2, $userid, PDO::PARAM_INT);
	$stmt->bindParam(3, $userid, PDO::PARAM_INT);
	$stmt->execute();
	$prospects = array();
	while ($row = $stmt->fetch()) {
		$prospects[] = $row;
	}
} else {
	# When family members are automatically connected as shoppers
	$stmt = $smarty->dbh()->prepare("SELECT u.userid, u.fullname, u.comment, u.list_stamp, ISNULL(sub.subscriber) AS is_unsubscribed, COUNT(i.itemid) AS itemcount " .
				"FROM {$opt["table_prefix"]}users u " .
				"JOIN {$opt["table_prefix"]}memberships m ON u.userid = m.userid " .
				"LEFT JOIN {$opt["table_prefix"]}items i ON u.userid = i.userid " .
				"LEFT JOIN {$opt["table_prefix"]}subscriptions sub ON sub.publisher = u.userid AND sub.subscriber = ? " .
				"WHERE m.familyid IN ( " .
					"SELECT familyid " .
					"FROM {$opt["table_prefix"]}memberships " .
					"WHERE userid = ? " .
				") " .
				"AND u.userid != ? " .
				"GROUP BY u.userid, u.fullname");
	$stmt->bindParam(1, $userid, PDO::PARAM_INT);
	$stmt->bindParam(2, $userid, PDO::PARAM_INT);
	$stmt->bindParam(3, $userid, PDO::PARAM_INT);
	$stmt->execute();
	$shoppees = array();
	while ($row = $stmt->fetch()) {
		if ($row['list_stamp'] == 0) {
			$row['list_stamp'] = '-';
		}
		else {
			$listStampDate = new DateTime($row['list_stamp']);
			$row['list_stamp'] = $listStampDate->format($opt["date_format"]);
		}
		$shoppees[] = $row;
	}
	$prospects = array();
}

$perpage = (int) $opt["messages_per_page"];

$stmt = $smarty->dbh()->prepare("SELECT COUNT(*) FROM {$opt["table_prefix"]}messages WHERE recipient = ? AND isread = 0");
$stmt->bindParam(1, $userid, PDO::PARAM_INT);
$stmt->execute();
$message_count = (int) $stmt->fetchColumn();

// if acknowledging the last message on the last page emptied it, step back a page
if ($msgoffset >= $message_count) {
	$msgoffset = max(0, (int) (floor(($message_count - 1) / $perpage) * $perpage));
	$_SESSION["msgoffset"] = $msgoffset;
}

$stmt = $smarty->dbh()->prepare("SELECT messageid, u.fullname, message, created " .
			"FROM {$opt["table_prefix"]}messages m " .
			"INNER JOIN {$opt["table_prefix"]}users u ON u.userid = m.sender " .
			"WHERE m.recipient = ? " .
				"AND m.isread = 0 " .
			"ORDER BY created DESC, messageid DESC " .
			"LIMIT ? OFFSET ?");
$stmt->bindParam(1, $userid, PDO::PARAM_INT);
$stmt->bindValue(2, $perpage, PDO::PARAM_INT);
$stmt->bindValue(3, $msgoffset, PDO::PARAM_INT);
$stmt->execute();
$messages = array();
while ($row = $stmt->fetch()) {
	$createdDateTime = new DateTime($row['created']);
	$row['created'] = $createdDateTime->format($opt["date_format"]);
	$messages[] = $row;
}

/* $msgpages = array(); */
/* for ($o = 0, $n = 1; $o < $message_count; $o += $perpage, $n++) { */
/* 	$msgpages[] = array("offset" => $o, "number" => $n, "active" => ($o == $msgoffset)); */
/* } */
$window = 1;                                   // pages shown either side of the current one
$totalpages = (int) ceil($message_count / $perpage);
$current = intdiv($msgoffset, $perpage) + 1;

$msgpages = array();
$lastshown = 0;
for ($n = 1; $n <= $totalpages; $n++) {
	if ($n == 1 || $n == $totalpages || abs($n - $current) <= $window) {
		if ($n - $lastshown == 2) {
			// a gap of exactly one page: show that page rather than "…"
			$msgpages[] = array("offset" => ($n - 2) * $perpage, "number" => $n - 1, "active" => false);
		} elseif ($n - $lastshown > 2) {
			$msgpages[] = array("gap" => true);
		}
		$msgpages[] = array("offset" => ($n - 1) * $perpage, "number" => $n, "active" => ($n == $current));
		$lastshown = $n;
	}
}

$query = "SELECT CONCAT(YEAR(CURDATE()),'-',MONTH(eventdate),'-',DAYOFMONTH(eventdate)) AS DateThisYear, " .
				"TO_DAYS(CONCAT(YEAR(CURDATE()),'-',MONTH(eventdate),'-',DAYOFMONTH(eventdate))) AS ToDaysDateThisYear, " .
				"CONCAT(YEAR(CURDATE()) + 1,'-',MONTH(eventdate),'-',DAYOFMONTH(eventdate)) AS DateNextYear, " .
				"TO_DAYS(CONCAT(YEAR(CURDATE()) + 1,'-',MONTH(eventdate),'-',DAYOFMONTH(eventdate))) AS ToDaysDateNextYear, " .
				"TO_DAYS(CURDATE()) AS ToDaysToday, " .
				"TO_DAYS(eventdate) AS ToDaysEventDate, " .
				"e.userid, u.fullname, description, eventdate, recurring, s.pending " .
			"FROM {$opt["table_prefix"]}events e " .
			"LEFT OUTER JOIN {$opt["table_prefix"]}users u ON u.userid = e.userid " .
			"LEFT OUTER JOIN {$opt["table_prefix"]}shoppers s ON s.mayshopfor = e.userid AND s.shopper = ? ";
if ($opt["show_own_events"])
	$query .= "WHERE (pending = 0 OR pending IS NULL)";
else
	$query .= "WHERE (e.userid <> ? OR e.userid IS NULL) AND (pending = 0 OR pending IS NULL)";
$query .= "ORDER BY u.fullname";
$stmt = $smarty->dbh()->prepare($query);
$stmt->bindParam(1, $userid, PDO::PARAM_INT);
if (!$opt["show_own_events"])
	$stmt->bindParam(2, $userid, PDO::PARAM_INT);
$stmt->execute();
$events = array();
while ($row = $stmt->fetch()) {
	$event_fullname = $row["fullname"];
	$days_left = -1;
	if (!$row["recurring"] && (($row["ToDaysEventDate"] - $row["ToDaysToday"]) >= 0) && (($row["ToDaysEventDate"] - $row["ToDaysToday"]) <= $opt["event_threshold"])) {
		$days_left = $row["ToDaysEventDate"] - $row["ToDaysToday"];
		$event_date = new DateTime($row["eventdate"]);
	}
	else if ($row["recurring"] && (($row["ToDaysDateThisYear"] - $row["ToDaysToday"]) >= 0) && (($row["ToDaysDateThisYear"] - $row["ToDaysToday"]) <= $opt["event_threshold"])) {
		$days_left = $row["ToDaysDateThisYear"] - $row["ToDaysToday"];
		$event_date = new DateTime($row["DateThisYear"]);
	}
	else if ($row["recurring"] && (($row["ToDaysDateNextYear"] - $row["ToDaysToday"]) >= 0) && (($row["ToDaysDateNextYear"] - $row["ToDaysToday"]) <= $opt["event_threshold"])) {
		$days_left = $row["ToDaysDateNextYear"] - $row["ToDaysToday"];
		$event_date = new DateTime($row["DateNextYear"]);
	}
	if ($days_left >= 0) {
		$thisevent = array(
			'fullname' => $event_fullname,
			'eventname' => $row['description'],
			'daysleft' => $days_left,
			'date' => $event_date->format($opt["date_format"])
		);
		$events[] = $thisevent;
	}
}

function compareEvents($a, $b) {
	if ($a["daysleft"] == $b["daysleft"])
		return 0;
	else
		return ($a["daysleft"] > $b["daysleft"]) ? 1 : -1;
}

// i couldn't figure out another way to do this, so here goes.
// sort() wanted to sort based on the array keys, which were 0..n - 1, so that was useless.
usort($events, "compareEvents");

if ($opt["shop_requires_approval"]) {
	$query = "SELECT u.userid, u.fullname " .
				"FROM {$opt["table_prefix"]}shoppers s " .
				"INNER JOIN {$opt["table_prefix"]}users u ON u.userid = s.shopper " .
				"WHERE s.mayshopfor = ? " .
					"AND s.pending = 1 " .
				"ORDER BY u.fullname";
	$stmt = $smarty->dbh()->prepare($query);
	$stmt->bindParam(1, $userid, PDO::PARAM_INT);
	$stmt->execute();
	$pending = array();
	while ($row = $stmt->fetch()) {
		$pending[] = $row;
	}
}

if (($_SESSION["admin"] == 1) && $opt["newuser_requires_approval"]) {
	$query = "SELECT userid, fullname, email, approved, initialfamilyid, familyname " .
				"FROM {$opt["table_prefix"]}users u " .
				"LEFT OUTER JOIN {$opt["table_prefix"]}families f ON f.familyid = u.initialfamilyid " .
				"WHERE approved = 0 " .
				"ORDER BY fullname";
	$stmt = $smarty->dbh()->prepare($query);
	$stmt->execute();
	$approval = array();
	while ($row = $stmt->fetch()) {
		$approval[] = $row;
	}
}

$smarty->assign('fullname', $_SESSION['fullname']);
if (isset($message)) {
	$smarty->assign('message', $message);
}
$smarty->assign('mysort', $_SESSION['mysort']);
$smarty->assign('sortdir', $_SESSION['sortdir']);
$smarty->assign('categories', $categories);
$smarty->assign('ranks', $ranks);
$smarty->assign('myitems', $myitems);
$smarty->assign('myitems_count', $myitems_count);
$smarty->assign('offset', $offset);
$smarty->assign('shoppees', $shoppees);
$smarty->assign('prospects', $prospects);
$smarty->assign('messages', $messages);
$smarty->assign('message_count', $message_count);
$smarty->assign('msgoffset', $msgoffset);
$smarty->assign('msgprev', max(0, $msgoffset - $perpage));
$smarty->assign('msgnext', $msgoffset + $perpage);
$smarty->assign('msgpages', $msgpages);
$smarty->assign('events', $events);
if (isset($pending)) {
	$smarty->assign('pending', $pending);
}
if (isset($approval)) {
	$smarty->assign('approval', $approval);
}
$smarty->assign('userid', $userid);
$smarty->display('home.tpl');
?>
