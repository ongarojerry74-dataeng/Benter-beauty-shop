<?php
require_once __DIR__ . '/mail.php';

/** Hourly slots (HH:MM) free for a saloonist on a date. */
function available_slots(int $saloonistId, string $date): array {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) return [];

    $pdo = db();
    $st = $pdo->prepare('SELECT a.start_time, a.end_time FROM saloonist_availability a
        JOIN saloonist_profiles p ON p.user_id = a.saloonist_id AND p.is_active = 1
        JOIN users u ON u.id = a.saloonist_id AND u.is_active = 1
        WHERE a.saloonist_id = ? AND a.day_of_week = ? AND a.is_available = 1');
    $st->execute([$saloonistId, (int) $d->format('w')]);
    $row = $st->fetch();
    if (!$row) return [];

    $b = $pdo->prepare("SELECT TIME_FORMAT(appointment_time,'%H:%i') FROM bookings
        WHERE saloonist_id = ? AND appointment_date = ? AND status IN ('pending','confirmed')");
    $b->execute([$saloonistId, $date]);
    $taken = $b->fetchAll(PDO::FETCH_COLUMN);

    $slots = [];
    $t   = strtotime($date . ' ' . $row['start_time']);
    $end = strtotime($date . ' ' . $row['end_time']);
    $minStart = time() + 3600; // at least 1 hour ahead
    for (; $t + 3600 <= $end; $t += 3600) {
        $hm = date('H:i', $t);
        if ($t >= $minStart && !in_array($hm, $taken, true)) $slots[] = $hm;
    }
    return $slots;
}

function booking_details(int $id): ?array {
    $st = db()->prepare("SELECT b.*, c.full_name AS client_name, c.email AS client_email, c.phone AS client_phone,
        s.full_name AS saloonist_name, s.email AS saloonist_email
        FROM bookings b JOIN users c ON c.id = b.client_id JOIN users s ON s.id = b.saloonist_id WHERE b.id = ?");
    $st->execute([$id]);
    $b = $st->fetch();
    if (!$b) return null;
    $sv = db()->prepare('SELECT s.name, bs.price FROM booking_services bs JOIN services s ON s.id = bs.service_id WHERE bs.booking_id = ?');
    $sv->execute([$id]);
    $b['services'] = $sv->fetchAll();
    return $b;
}

function services_html(array $services): string {
    $h = '<ul style="padding-left:18px">';
    foreach ($services as $s) $h .= '<li>' . htmlspecialchars($s['name']) . ' – ' . money($s['price']) . '</li>';
    return $h . '</ul>';
}

function send_booking_emails(int $id): void {
    $b = booking_details($id);
    if (!$b) return;
    $when = date('l, j F Y', strtotime($b['appointment_date'])) . ' at ' . date('g:i A', strtotime($b['appointment_time']));
    $svc  = services_html($b['services']);

    send_mail($b['client_email'], $b['client_name'], 'Booking received – Benter Beauty Shop',
        '<p>Hi ' . htmlspecialchars($b['client_name']) . ', your deposit was received and your appointment request is in.</p>
         <p><b>Saloonist:</b> ' . htmlspecialchars($b['saloonist_name']) . '<br><b>When:</b> ' . $when . '</p>' . $svc .
        '<p><b>Total:</b> ' . money($b['total_amount']) . '<br><b>Deposit paid:</b> ' . money($b['deposit_amount']) .
        '<br><b>Balance at the shop:</b> ' . money($b['total_amount'] - $b['deposit_amount']) . '</p>
         <p>Status: <b>Awaiting confirmation</b>. We will email you as soon as your saloonist responds.</p>');

    send_mail($b['saloonist_email'], $b['saloonist_name'], 'New appointment request',
        '<p>Hi ' . htmlspecialchars($b['saloonist_name']) . ', you have a new appointment request.</p>
         <p><b>Client:</b> ' . htmlspecialchars($b['client_name']) . ' (' . htmlspecialchars($b['client_phone']) . ')<br><b>When:</b> ' . $when . '</p>' . $svc .
        '<p>Please log in to your dashboard to confirm or decline.</p>');
}

/** Idempotent. Called by both payment callbacks after a payment is verified. */
function finalize_payment(string $reference, string $receipt, float $paid): bool {
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT * FROM payments WHERE reference = ? FOR UPDATE');
    $st->execute([$reference]);
    $p = $st->fetch();
    if (!$p) { $pdo->rollBack(); return false; }
    if ($p['status'] === 'success') { $pdo->commit(); return true; }
    if ($paid + 0.001 < (float) $p['amount']) { $pdo->rollBack(); return false; }

    try {
        $pdo->prepare("UPDATE payments SET status='success', receipt=? WHERE id=?")->execute([$receipt, $p['id']]);
        $pdo->prepare("UPDATE bookings SET status='pending' WHERE id=? AND status='awaiting_payment'")->execute([$p['booking_id']]);
        $pdo->commit();
    } catch (PDOException $ex) {
        // Slot was taken by someone else while this payment was in flight
        $pdo->rollBack();
        $pdo->prepare("UPDATE payments SET status='success', receipt=? WHERE id=?")->execute([$receipt, $p['id']]);
        $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=?")->execute([$p['booking_id']]);
        error_log("REFUND NEEDED: payment {$reference} (slot taken)");
        if ($b = booking_details((int) $p['booking_id'])) {
            send_mail($b['client_email'], $b['client_name'], 'Slot no longer available',
                '<p>Sorry, that time slot was taken just before your payment cleared. Your deposit will be refunded. Please book another time.</p>');
        }
        return false;
    }
    send_booking_emails((int) $p['booking_id']);
    return true;
}

function fail_payment(string $reference): void {
    $pdo = db();
    $pdo->prepare("UPDATE payments SET status='failed' WHERE reference=? AND status='initiated'")->execute([$reference]);
    $pdo->prepare("UPDATE bookings b JOIN payments p ON p.booking_id=b.id SET b.status='cancelled'
                   WHERE p.reference=? AND b.status='awaiting_payment'")->execute([$reference]);
}