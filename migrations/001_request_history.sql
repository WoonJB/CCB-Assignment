-- Run once on an existing installation after backing up the database.
-- Select self_service_db in phpMyAdmin before importing this file.
CREATE TABLE IF NOT EXISTS request_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  status ENUM('Pending', 'Processing', 'Ready', 'Collected', 'Rejected') NOT NULL,
  event_type ENUM('created', 'changed', 'snapshot') NOT NULL,
  recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (request_id, id),
  FOREIGN KEY (request_id) REFERENCES document_requests(id) ON DELETE CASCADE
);

-- The old database has no status history. This is a snapshot taken now,
-- not a claim about when the current status was first reached.
INSERT INTO request_history (request_id, status, event_type)
SELECT dr.id, dr.status, 'snapshot'
FROM document_requests dr
WHERE NOT EXISTS (SELECT 1 FROM request_history h WHERE h.request_id = dr.id);
