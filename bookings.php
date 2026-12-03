<?php
include "connect.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: finals.html");
    exit();
}
$user_id = $_SESSION['user_id'];
$r_res = sqlsrv_query($connect, "SELECT * FROM CourtRentals WHERE user_id = $user_id");
$o_res = sqlsrv_query($connect, "SELECT * FROM OpenPlayBookings WHERE user_id = $user_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bookings - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>
    <div class="container py-4">
        <h3 class="fw-bold mb-3">Upcoming Bookings & Past Activity Receipts</h3>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card shadow-sm p-3">
                    <h5 class="fw-bold">Reserved Courts</h5>
                    <table class="table table-bordered small">
                        <tr><th>Receipt</th><th>Date & Slot</th><th>Amount</th></tr>
                        <?php while ($r = sqlsrv_fetch_array($r_res)) { ?>
                            <tr>
                                <td>#R-<?php echo $r['rental_id']; ?></td>
                                <td><?php echo $r['rental_date']->format('Y-m-d'); ?><br><?php echo $r['time_slot']; ?></td>
                                <td>₱<?php echo $r['total_amount']; ?></td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm p-3">
                    <h5 class="fw-bold">Joined Open Plays</h5>
                    <table class="table table-bordered small">
                        <tr><th>Receipt</th><th>Slots</th><th>Paid</th></tr>
                        <?php while ($o = sqlsrv_fetch_array($o_res)) { ?>
                            <tr>
                                <td>#O-<?php echo $o['op_booking_id']; ?></td>
                                <td><?php echo $o['slots_reserved']; ?></td>
                                <td>₱<?php echo $o['total_paid']; ?></td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>