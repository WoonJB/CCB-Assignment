<?php
require 'config.php';
require 'auth.php';
require 'helpers.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$uid = current_user_id();
$stmt = $conn->prepare('SELECT dr.status, dt.name AS document_name FROM document_requests dr JOIN document_types dt ON dt.id = dr.document_type_id WHERE dr.id = ? AND dr.user_id = ?');
$stmt->bind_param('ii', $id, $uid);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$request) {
    http_response_code(404);
    $pageTitle = 'Request not found';
    require 'partials/header.php';
    echo '<section><h1>Request not found</h1><p>This request does not exist or is not yours.</p><p><a href="index.php">Back to My Requests</a></p></section>';
    require 'partials/footer.php';
    exit;
}

$stmt = $conn->prepare('SELECT status, event_type, recorded_at FROM request_history WHERE request_id = ? ORDER BY id ASC');
$stmt->bind_param('i', $id);
$stmt->execute();
$history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'Request Status History';
require 'partials/header.php';
?>
<section>
<h1>Request Status History</h1>
<p><strong><?= htmlspecialchars($request['document_name']) ?></strong> &middot; Request #<?= $id ?></p>
<p>Current status: <span class="badge <?= status_badge_class($request['status']) ?>"><?= htmlspecialchars($request['status']) ?></span></p>
<?php if (!$history): ?>
<p>No history is available for this request.</p>
<?php else: ?>
<ol class="request-timeline">
<?php foreach ($history as $event): ?>
<li>
<strong><?= htmlspecialchars($event['status']) ?></strong>
<span class="stat-label">&middot; <?= htmlspecialchars(date('d M Y, g:i a', strtotime($event['recorded_at']))) ?></span><br>
<span class="stat-label"><?php
if ($event['event_type'] === 'created') echo 'Request submitted';
elseif ($event['event_type'] === 'snapshot') echo 'Current status recorded when history was enabled; earlier changes are unavailable.';
else echo 'Status updated';
?></span>
</li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<p><a class="btn btn-secondary" href="index.php#my-requests">Back to My Requests</a></p>
</section>
<?php require 'partials/footer.php'; ?>
