<?php
// ============================================================
//  api/tickets.php
//  POST → save a ticket booking to the database
//  GET  → fetch all bookings (admin use)
// ============================================================

require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Read POST data (sent as JSON from AJAX)
    $data = json_decode(file_get_contents('php://input'), true);

    // Fallback to $_POST if not JSON
    if (!$data) $data = $_POST;

    // Validate required fields
    $required = ['ticket_id', 'visitor_name', 'email', 'visit_date', 'total_amount'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            echo json_encode([
                'success' => false,
                'message' => "Missing required field: $field"
            ]);
            exit();
        }
    }

    // Sanitize inputs
    $ticket_id    = mysqli_real_escape_string($conn, $data['ticket_id']);
    $visitor_name = mysqli_real_escape_string($conn, $data['visitor_name']);
    $email        = mysqli_real_escape_string($conn, $data['email']);
    $visit_date   = mysqli_real_escape_string($conn, $data['visit_date']);
    $adult_qty    = (int)($data['adult_qty']   ?? 0);
    $student_qty  = (int)($data['student_qty'] ?? 0);
    $child_qty    = (int)($data['child_qty']   ?? 0);
    $senior_qty   = (int)($data['senior_qty']  ?? 0);
    $total_amount = (int)$data['total_amount'];

    // Insert into DB using prepared statement
    $stmt = mysqli_prepare($conn,
        "INSERT INTO ticket_bookings
            (ticket_id, visitor_name, email, visit_date,
             adult_qty, student_qty, child_qty, senior_qty, total_amount)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    mysqli_stmt_bind_param($stmt, 'ssssiiiis',
        // Note: last param is total_amount as string-compatible
        $ticket_id, $visitor_name, $email, $visit_date,
        $adult_qty, $student_qty, $child_qty, $senior_qty, $total_amount);

    // Fix: rebind with correct types
    mysqli_stmt_bind_param($stmt, 'ssssiiiii',
        $ticket_id, $visitor_name, $email, $visit_date,
        $adult_qty, $student_qty, $child_qty, $senior_qty, $total_amount);

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'success'   => true,
            'message'   => 'Booking saved successfully!',
            'ticket_id' => $ticket_id,
            'booking_db_id' => mysqli_insert_id($conn)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save booking: ' . mysqli_error($conn)
        ]);
    }

    mysqli_stmt_close($stmt);

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // ── Fetch all bookings (for admin) ─────────────────────
    $result   = mysqli_query($conn,
        "SELECT * FROM ticket_bookings ORDER BY booked_at DESC");
    $bookings = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $bookings[] = $row;
    }
    echo json_encode([
        'success'  => true,
        'count'    => count($bookings),
        'bookings' => $bookings
    ]);
}

mysqli_close($conn);
?>
