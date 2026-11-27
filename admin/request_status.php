<?php
require '../config.php';
require '../auth.php';
require '../helpers.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $note   = trim($_POST['admin_note'] ?? '');
    $note   = $note === '' ? null : $note;

    if (in_array($status, request_statuses(), true)) {
        $conn->begin_transaction();
        // Lock the row so concurrent changes are recorded in the right order.
        $stmt = $conn->prepare('SELECT status FROM document_requests WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $request = $ok ? $stmt->get_result()->fetch_assoc() : null;
        $stmt->close();

        if ($request) {
            $stmt = $conn->prepare('UPDATE document_requests SET status = ?, admin_note = ? WHERE id = ?');
            $stmt->bind_param('ssi', $status, $note, $id);
            $ok = $stmt->execute();
            $stmt->close();

            // A note-only edit is not a status change.
            if ($ok && $request['status'] !== $status) {
                $stmt = $conn->prepare("INSERT INTO request_history (request_id, status, event_type) VALUES (?, ?, 'changed')");
                if ($stmt) {
                    $stmt->bind_param('is', $id, $status);
                    $ok = $stmt->execute();
                    $stmt->close();
                } else {
                    $ok = false;
                }
            }
        } else {
            $ok = false;
        }
        if (!$ok || !$conn->commit()) {
            $conn->rollback();
            $_SESSION['flash_error'] = 'Could not update the request. Please try again.';
        }
    }
}

header('Location: requests.php');
exit;
