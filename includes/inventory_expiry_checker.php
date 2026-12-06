<?php

function checkInventoryExpiryNotifications(PDO $pdo): void
{
    $stmt = $pdo->query("
        SELECT
            b.id AS batch_id,
            b.batch_number,
            b.quantity,
            b.expiry_date,
            i.item_name,
            DATEDIFF(b.expiry_date, CURDATE()) AS days_remaining
        FROM inventory_batches b
        INNER JOIN inventory i ON i.id = b.inventory_id
        WHERE b.quantity > 0
          AND b.expiry_date IS NOT NULL
          AND b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
        ORDER BY b.expiry_date ASC
    ");

    $batches = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($batches as $batch) {
        $days = (int) $batch['days_remaining'];

        $alertType = $days < 0
            ? 'expired'
            : 'expiring_soon';

        $title = $days < 0
            ? 'Inventory Batch Expired'
            : 'Inventory Expiration Warning';

        if ($days < 0) {
            $message = $batch['item_name']
                . ' (Batch ' . $batch['batch_number'] . ') has expired. '
                . 'Expiry date: ' . $batch['expiry_date']
                . '. Remaining recorded quantity: ' . $batch['quantity'] . '.';
        } else {
            $message = $batch['item_name']
                . ' (Batch ' . $batch['batch_number'] . ') will expire on '
                . $batch['expiry_date'] . ' (' . $days . ' days remaining). '
                . 'Remaining quantity: ' . $batch['quantity'] . '.';
        }

        try {
            $pdo->beginTransaction();

            // Record the alert only once per batch, expiry date, and alert type.
            $track = $pdo->prepare("
                INSERT IGNORE INTO inventory_expiry_alerts
                    (batch_id, expiry_date, alert_type)
                VALUES (?, ?, ?)
            ");

            $track->execute([
                $batch['batch_id'],
                $batch['expiry_date'],
                $alertType
            ]);

            // Notify all registered users only if this is a new alert.
            if ($track->rowCount() === 1) {
                $notify = $pdo->prepare("
                    INSERT INTO notifications
                        (user_id, type, title, message, link, is_read)
                    SELECT
                        id, ?, ?, ?, 'inventory.php', 0
                    FROM users
                ");

                $notify->execute([
                    'inventory_expiry',
                    $title,
                    $message
                ]);
            }

            $pdo->commit();

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Inventory expiration checker error for batch '
                . $batch['batch_id'] . ': ' . $e->getMessage()
            );
        }
    }
}