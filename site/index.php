<?php
include("includes/a_config.php");
include("Dbconnection.php");

$conn = (new Dbconnection())->connect();   // stops with HTTP 503 if the database is unreachable
$error = "";

// Submit a ticket
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	$title = trim($_POST["title"] ?? "");
	$description = trim($_POST["description"] ?? "");

	if ($title === "" || $description === "") {
		$error = "Please enter a title and a description.";
	} elseif (mb_strlen($title) > 100) {
		$error = "The title must be 100 characters or fewer.";
	}

	if ($error === "") {
		$stm = $conn->prepare("INSERT INTO tickets (title, description) VALUES (:t, :d)");
		$stm->execute([":t" => $title, ":d" => $description]);
		header("Location: index.php?submitted=1", true, 303);   // redirect so a refresh doesn't resubmit
		exit;
	}
	http_response_code(400);
}

// See tickets and their status
$tickets = $conn->query("SELECT id, title, description, status, created_at FROM tickets ORDER BY created_at DESC, id DESC")
                ->fetchAll(PDO::FETCH_ASSOC);

function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8"); }   // stops HTML in tickets running
?>
<!DOCTYPE html>
<html>
<head>
	<?php include("includes/head-tag-contents.php");?>
</head>
<body>

<?php include("includes/design-top.php");?>
<?php include("includes/navigation.php");?>

<div class="container" id="main-content">

	<?php if (isset($_GET["submitted"])) { ?>
		<div class="alert alert-success">Ticket submitted. Its status is shown below.</div>
	<?php } ?>

	<h2>Submit a ticket</h2>
	<?php if ($error !== "") { ?><div class="alert alert-danger"><?= e($error) ?></div><?php } ?>
	<form method="post" action="index.php">
		<div class="form-group">
			<label for="title">Title</label>
			<input type="text" class="form-control" id="title" name="title" maxlength="100">
		</div>
		<div class="form-group">
			<label for="description">Description</label>
			<textarea class="form-control" id="description" name="description" rows="4"></textarea>
		</div>
		<button type="submit" class="btn btn-primary">Submit ticket</button>
	</form>

	<h2 style="margin-top:30px">Tickets</h2>
	<?php if (count($tickets) === 0) { ?>
		<p>No tickets yet.</p>
	<?php } else { ?>
	<table class="table">
		<tr><th>ID</th><th>Title</th><th>Status</th><th>Created</th></tr>
		<?php foreach ($tickets as $t) { ?>
		<tr>
			<td><?= (int) $t["id"] ?></td>
			<td><strong><?= e($t["title"]) ?></strong><br><?= nl2br(e($t["description"])) ?></td>
			<td><?= e($t["status"]) ?></td>
			<td><?= e($t["created_at"]) ?></td>
		</tr>
		<?php } ?>
	</table>
	<?php } ?>
</div>

<?php include("includes/footer.php");?>

</body>
</html>
