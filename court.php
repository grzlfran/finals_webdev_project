<?php
include "connect.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: finals.html");
    exit();
}

$user_id = $_SESSION['user_id'];
$court_id = $_GET['court_id'];
$msg = "";
$msg_type = "success";

if (isset($_POST['join_btn'])) {
    $op_id = $_POST['openplay_id'];
    $slots = $_POST['slots_reserved'];
    $price = $_POST['price_per_slot'];
    $total = $slots * $price;

    sqlsrv_query($connect, "INSERT INTO OpenPlayBookings (openplay_id, user_id, slots_reserved, total_paid, status)
                            VALUES ($op_id, $user_id, $slots, $total, 'Upcoming')");
    $msg = "Thanks for joining!";
    $msg_type = "success";
}

if (isset($_POST['leave_btn'])) {
    $op_id = $_POST['openplay_id'];
    sqlsrv_query($connect, "DELETE FROM OpenPlayBookings WHERE openplay_id = $op_id AND user_id = $user_id");
    $msg = "You left the game.";
    $msg_type = "warning";
}

$r_date = date("Y-m-d");
if (isset($_GET['rental_date']) && $_GET['rental_date'] != "") {
    $r_date = $_GET['rental_date'];
}

if (isset($_POST['rent_btn'])) {
    $r_date = $_POST['rental_date'];
    $r_slot = $_POST['time_slot'];

    $c_q = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) hourly_rate FROM Courts WHERE court_id = $court_id"));
    $rate = $c_q['hourly_rate'];

    $chk = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) * FROM CourtRentals
                            WHERE court_id = $court_id
                            AND CONVERT(VARCHAR(10), rental_date, 23) = '$r_date'
                            AND time_slot = '$r_slot'"));
    if ($chk != null) {
        $msg = "That slot is already booked or blocked.";
        $msg_type = "danger";
    } else {
        sqlsrv_query($connect, "INSERT INTO CourtRentals (court_id, user_id, rental_date, time_slot, total_amount, booking_type, status)
                                VALUES ($court_id, $user_id, '$r_date', '$r_slot', $rate, 'Rental', 'Upcoming')");
        $msg = "Court rented for $r_date ($r_slot)!";
        $msg_type = "success";
    }
}

$court = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) * FROM Courts WHERE court_id = $court_id"));
$ops = sqlsrv_query($connect, "SELECT * FROM OpenPlays WHERE court_id = $court_id");
$slots = ["6:00 AM - 7:00 AM", "7:00 AM - 8:00 AM", "8:00 AM - 9:00 AM", "9:00 AM - 10:00 AM", "1:00 PM - 2:00 PM", "5:00 PM - 6:00 PM", "6:00 PM - 7:00 PM", "7:00 PM - 8:00 PM"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Court Details - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>

    <div class="container py-4">
        <a href="home.php" class="btn btn-secondary btn-sm mb-3">Back</a>

        <?php if ($msg != "") { ?>
            <div class="alert alert-<?php echo $msg_type; ?> fw-bold"><?php echo $msg; ?></div>
        <?php } ?>

        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h3 class="fw-bold"><?php echo $court['court_name']; ?></h3>
                <p class="text-muted mb-1"><?php echo $court['location']; ?> — <?php echo $court['sport_type']; ?></p>
                <p class="mb-0">Rate: <strong>₱<?php echo $court['hourly_rate']; ?> / hr</strong></p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <h4 class="fw-bold mb-3">Open Plays</h4>
                <?php while ($op = sqlsrv_fetch_array($ops)) {
                    $op_id = $op['openplay_id'];
                    $b_res = sqlsrv_query($connect, "SELECT * FROM OpenPlayBookings WHERE openplay_id = $op_id");
                    $taken = 0;
                    $roster = [];
                    $joined = false;

                    while ($b = sqlsrv_fetch_array($b_res)) {
                        $taken = $taken + $b['slots_reserved'];
                        $b_uid = $b['user_id'];
                        $u_info = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) first_name, last_name FROM Users WHERE user_id = $b_uid"));
                        $roster[] = $u_info['first_name'] . " " . $u_info['last_name'] . " (" . $b['slots_reserved'] . ")";
                        if ($b_uid == $user_id) {
                            $joined = true;
                        }
                    }
                    $left = $op['max_slots'] - $taken;
                ?>
                    <div class="card shadow-sm mb-3">
                        <div class="card-body">
                            <h5 class="fw-bold"><?php echo $op['title']; ?></h5>
                            <p class="small text-muted mb-1">
                                Date: <strong><?php echo $op['play_date']->format('Y-m-d'); ?></strong> |
                                Time: <strong><?php echo $op['time_slot']; ?></strong> |
                                Fee: <strong>₱<?php echo $op['price_per_slot']; ?></strong>
                            </p>
                            <p class="small mb-2">Slots left: <strong><?php echo $left; ?> / <?php echo $op['max_slots']; ?></strong></p>

                            <div class="roster-card">
                                <strong>Registered Players:</strong>
                                <?php echo count($roster) > 0 ? implode(", ", $roster) : "None yet"; ?>
                            </div>

                            <?php if ($joined == true) { ?>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="already-joined-box">(You are already joined in this game!)</span>
                                    <form action="court.php?court_id=<?php echo $court_id; ?>" method="POST">
                                        <input type="hidden" name="openplay_id" value="<?php echo $op_id; ?>">
                                        <button type="submit" name="leave_btn" class="btn btn-danger btn-sm">Leave</button>
                                    </form>
                                </div>
                            <?php } else if ($left > 0) { ?>
                                <form action="court.php?court_id=<?php echo $court_id; ?>" method="POST" class="row g-2 align-items-center">
                                    <input type="hidden" name="openplay_id" value="<?php echo $op_id; ?>">
                                    <input type="hidden" name="price_per_slot" value="<?php echo $op['price_per_slot']; ?>">
                                    <div class="col-auto">
                                        <select name="slots_reserved" class="form-select form-select-sm">
                                            <?php for ($i = 1; $i <= $left; $i++) { ?>
                                                <option value="<?php echo $i; ?>"><?php echo $i; ?> slot(s)</option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-auto">
                                        <button type="submit" name="join_btn" class="btn btn-success btn-sm">Join Open Play</button>
                                    </div>
                                </form>
                            <?php } else { ?>
                                <span class="badge bg-secondary">Full</span>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="col-12 col-lg-5">
                <h4 class="fw-bold mb-3">Rent the Court</h4>
                <div class="card shadow-sm p-3">
                    <form action="court.php" method="GET" class="mb-3">
                        <input type="hidden" name="court_id" value="<?php echo $court_id; ?>">
                        <label class="form-label fw-bold">Date</label>
                        <div class="d-flex gap-2">
                            <input type="date" name="rental_date" class="form-control" value="<?php echo $r_date; ?>" required>
                            <button type="submit" class="btn btn-outline-success">Check</button>
                        </div>
                    </form>

                    <form action="court.php?court_id=<?php echo $court_id; ?>&rental_date=<?php echo $r_date; ?>" method="POST">
                        <input type="hidden" name="rental_date" value="<?php echo $r_date; ?>">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Time Slot</label>
                            <select name="time_slot" class="form-select" required>
                                <?php foreach ($slots as $slot) {
                                    $chk_s = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) * FROM CourtRentals
                                             WHERE court_id = $court_id
                                             AND CONVERT(VARCHAR(10), rental_date, 23) = '$r_date'
                                             AND time_slot = '$slot'"));
                                    if ($chk_s == null) {
                                        echo "<option value='$slot'>$slot (Available)</option>";
                                    } else {
                                        echo "<option disabled>$slot (Booked / Blocked)</option>";
                                    }
                                } ?>
                            </select>
                        </div>
                        <button type="submit" name="rent_btn" class="btn btn-success w-100 fw-bold">Rent Court</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include "footer.php"; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>