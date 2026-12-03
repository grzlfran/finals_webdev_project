<?php
include "connect.php";
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != "manager") {
    header("Location: home.php");
    exit();
}
$msg = "";
$err = "";

if (isset($_POST['add_court'])) {
    $cname = trim($_POST['court_name']);
    $cloc = trim($_POST['location']);
    $csport = trim($_POST['sport_type']);
    $crate = trim($_POST['hourly_rate']);
    $cdesc = trim($_POST['description']);
    $cimg = trim($_POST['image_url']);

    if ($cname != "" && $cloc != "" && $csport != "" && $crate != "" && $cdesc != "" && $cimg != "") {
        $q_court = sqlsrv_query($connect, "INSERT INTO Courts (court_name, location, sport_type, hourly_rate, description, image_url)
                                           VALUES ('$cname', '$cloc', '$csport', $crate, '$cdesc', '$cimg')");
        if ($q_court != false) {
            $msg = "New court added!";
        } else {
            $err = print_r(sqlsrv_errors(), true);
        }
    } else {
        $err = "Please fill out all court fields.";
    }
}

if (isset($_POST['add_op'])) {
    $m_court = $_POST['court_id'];
    $m_title = $_POST['title'];
    $m_date = $_POST['play_date'];
    $m_time = $_POST['time_slot'];
    $m_slots = $_POST['max_slots'];
    $m_price = $_POST['price_per_slot'];
    $m_skill = $_POST['skill_level'];

    $q_op = sqlsrv_query($connect, "INSERT INTO OpenPlays (court_id, title, play_date, time_slot, max_slots, price_per_slot, skill_level)
                                    VALUES ($m_court, '$m_title', '$m_date', '$m_time', $m_slots, $m_price, '$m_skill')");
    if ($q_op != false) {
        $msg = "Open play added!";
    } else {
        $err = print_r(sqlsrv_errors(), true);
    }
}

if (isset($_POST['del_op'])) {
    $id = $_POST['openplay_id'];
    sqlsrv_query($connect, "DELETE FROM OpenPlayBookings WHERE openplay_id = $id");
    sqlsrv_query($connect, "DELETE FROM OpenPlays WHERE openplay_id = $id");
    $msg = "Open play deleted!";
}

if (isset($_POST['block_hr'])) {
    $b_court = $_POST['court_id'];
    $b_date = $_POST['block_date'];
    $b_slot = $_POST['time_slot'];
    $b_reason = $_POST['block_reason'];
    $b_user = $_SESSION['user_id'];

    $q_blk = sqlsrv_query($connect, "INSERT INTO CourtRentals (court_id, user_id, rental_date, time_slot, total_amount, booking_type, block_reason, status)
                                     VALUES ($b_court, $b_user, '$b_date', '$b_slot', 0, 'Blocked', '$b_reason', 'Blocked')");
    if ($q_blk != false) {
        $msg = "Slot blocked!";
    } else {
        $err = print_r(sqlsrv_errors(), true);
    }
}

$c1 = sqlsrv_query($connect, "SELECT * FROM Courts");
$c2 = sqlsrv_query($connect, "SELECT * FROM Courts");
$ops = sqlsrv_query($connect, "SELECT * FROM OpenPlays");
$rents = sqlsrv_query($connect, "SELECT * FROM CourtRentals");

$rev_rows = [];
$total_revenue = 0;

// 1. Court Rentals
$rev_sql = "SELECT
                r.rental_id,
                r.rental_date,
                r.time_slot,
                r.total_amount,
                r.booking_type,
                r.status,
                c.court_name,
                c.hourly_rate,
                u.first_name,
                u.last_name
            FROM CourtRentals r
            INNER JOIN Courts c ON r.court_id = c.court_id
            LEFT JOIN Users u ON r.user_id = u.user_id
            WHERE (r.booking_type IS NULL OR r.booking_type <> 'Blocked')
              AND (r.status IS NULL OR r.status NOT IN ('Cancelled', 'Canceled', 'Blocked'))
            ORDER BY r.rental_date DESC, r.rental_id DESC";

$rev_stmt = sqlsrv_query($connect, $rev_sql);

if ($rev_stmt != false) {
    while ($rev = sqlsrv_fetch_array($rev_stmt, SQLSRV_FETCH_ASSOC)) {
        $amt = (float)($rev['total_amount'] ?? 0);
        if ($amt <= 0 && isset($rev['hourly_rate'])) {
            $amt = (float)$rev['hourly_rate'];
        }

        $fullName = trim(($rev['first_name'] ?? '') . ' ' . ($rev['last_name'] ?? ''));
        $displayName = ($fullName !== '') ? $fullName : 'Unknown User';

        $sortDate = ($rev['rental_date'] instanceof DateTime)
            ? $rev['rental_date']->format('Y-m-d')
            : (string)($rev['rental_date'] ?? '');

        $rev_rows[] = [
            'sort_date'       => $sortDate,
            'sort_id'         => (int)($rev['rental_id'] ?? 0),
            'entry_type'      => 'Court Rental',
            'rental_date'     => $rev['rental_date'],
            'court_name'      => $rev['court_name'] ?? '',
            'openplay_title'  => '',
            'display_name'    => $displayName,
            'time_slot'       => $rev['time_slot'] ?? '',
            'computed_amount' => $amt,
        ];
        $total_revenue += $amt;
    }
} else {
    $err .= ($err != "" ? "\n" : "") . print_r(sqlsrv_errors(), true);
}

// 2. Open Play Bookings
$op_rev_sql = "SELECT
                   b.openplay_id,
                   b.user_id,
                   op.title,
                   op.play_date,
                   op.time_slot,
                   op.price_per_slot,
                   c.court_name,
                   u.first_name,
                   u.last_name
               FROM OpenPlayBookings b
               INNER JOIN OpenPlays op ON b.openplay_id = op.openplay_id
               LEFT JOIN Courts c ON op.court_id = c.court_id
               LEFT JOIN Users u ON b.user_id = u.user_id
               ORDER BY op.play_date DESC, b.openplay_id DESC";

$op_rev_stmt = sqlsrv_query($connect, $op_rev_sql);
$op_idx = 0;

if ($op_rev_stmt != false) {
    while ($opRow = sqlsrv_fetch_array($op_rev_stmt, SQLSRV_FETCH_ASSOC)) {
        $op_idx++;
        $amt = (float)($opRow['price_per_slot'] ?? 0);

        $fullName = trim(($opRow['first_name'] ?? '') . ' ' . ($opRow['last_name'] ?? ''));
        $displayName = ($fullName !== '') ? $fullName : 'Unknown User';

        $sortDate = ($opRow['play_date'] instanceof DateTime)
            ? $opRow['play_date']->format('Y-m-d')
            : (string)($opRow['play_date'] ?? '');

        $rev_rows[] = [
            'sort_date'       => $sortDate,
            'sort_id'         => $op_idx,
            'entry_type'      => 'Open Play',
            'rental_date'     => $opRow['play_date'],
            'court_name'      => $opRow['court_name'] ?? '',
            'openplay_title'  => $opRow['title'] ?? '',
            'display_name'    => $displayName,
            'time_slot'       => $opRow['time_slot'] ?? '',
            'computed_amount' => $amt,
        ];
        $total_revenue += $amt;
    }
} else {
    $err .= ($err != "" ? "\n" : "") . print_r(sqlsrv_errors(), true);
}

// Sort combined list by date descending, then ID descending
usort($rev_rows, function ($a, $b) {
    $dateCmp = strcmp($b['sort_date'], $a['sort_date']);
    if ($dateCmp !== 0) {
        return $dateCmp;
    }
    return $b['sort_id'] <=> $a['sort_id'];
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manager - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>
    <div class="container py-4">
        <h3 class="fw-bold mb-3">Manager Dashboard</h3>
        <?php if ($msg != "") { ?><div class="alert alert-success"><?php echo $msg; ?></div><?php } ?>
        <?php if ($err != "") { ?><div class="alert alert-danger"><pre class="mb-0"><?php echo $err; ?></pre></div><?php } ?>

        <ul class="nav nav-tabs mb-4" id="managerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold" id="manage-tab-btn" data-bs-toggle="tab" data-bs-target="#manage-pane" type="button" role="tab">
                    Manage &amp; Schedules
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold text-success" id="revenue-tab-btn" data-bs-toggle="tab" data-bs-target="#revenue-pane" type="button" role="tab">
                    Revenue
                </button>
            </li>
        </ul>

        <div class="tab-content" id="managerTabsContent">
            <div class="tab-pane fade show active" id="manage-pane" role="tabpanel">
                <div class="card shadow-sm p-3 mb-4">
                    <h5 class="fw-bold">Add New Court</h5>
                    <form action="manager.php" method="POST" class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Court Name</label>
                            <input type="text" name="court_name" class="form-control form-control-sm" placeholder="e.g. Bayani Hardwood Court" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Location</label>
                            <input type="text" name="location" class="form-control form-control-sm" placeholder="e.g. Aguinaldo Hwy, Imus, Cavite" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Sport Type</label>
                            <input type="text" name="sport_type" class="form-control form-control-sm" placeholder="e.g. Basketball, Badminton, Pickleball" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Hourly Rate</label>
                            <input type="number" name="hourly_rate" class="form-control form-control-sm" placeholder="e.g. 500" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Description</label>
                            <input type="text" name="description" class="form-control form-control-sm" placeholder="e.g. Indoor court with lights" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Image URL</label>
                            <input type="text" name="image_url" class="form-control form-control-sm" placeholder="https://imagelinkhere" required>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" name="add_court" class="btn btn-success btn-sm">Save Court</button>
                        </div>
                    </form>
                </div>

                <div class="row g-4 mb-4">
                    <div class="col-md-6 card shadow-sm p-3">
                        <h5 class="fw-bold">Create Open Play</h5>
                        <form action="manager.php" method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Court</label>
                                <select name="court_id" class="form-select form-select-sm">
                                    <?php while ($x = sqlsrv_fetch_array($c1)) { echo "<option value='" . $x['court_id'] . "'>" . $x['court_name'] . "</option>"; } ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Title</label>
                                <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Evening Pickleball Rally" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Date</label>
                                <input type="date" name="play_date" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Time Slot</label>
                                <input type="text" name="time_slot" class="form-control form-control-sm" placeholder="e.g. 6:00 PM - 7:00 PM" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Max Slots</label>
                                <input type="number" name="max_slots" class="form-control form-control-sm" placeholder="e.g. 8" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Price</label>
                                <input type="number" name="price_per_slot" class="form-control form-control-sm" placeholder="e.g. 150" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Skill Level</label>
                                <input type="text" name="skill_level" class="form-control form-control-sm" value="All Levels" placeholder="e.g. All Levels, Beginner, Intermediate">
                            </div>
                            <button type="submit" name="add_op" class="btn btn-success btn-sm">Add Open Play</button>
                        </form>
                    </div>

                    <div class="col-md-6 card shadow-sm p-3">
                        <h5 class="fw-bold">Block Maintenance / Holiday Hours</h5>
                        <form action="manager.php" method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Court</label>
                                <select name="court_id" class="form-select form-select-sm">
                                    <?php while ($y = sqlsrv_fetch_array($c2)) { echo "<option value='" . $y['court_id'] . "'>" . $y['court_name'] . "</option>"; } ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Date</label>
                                <input type="date" name="block_date" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Time Slot</label>
                                <input type="text" name="time_slot" class="form-control form-control-sm" placeholder="e.g. 8:00 AM - 9:00 AM" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Reason</label>
                                <input type="text" name="block_reason" class="form-control form-control-sm" placeholder="e.g. Floor repainting / Holiday" required>
                            </div>
                            <button type="submit" name="block_hr" class="btn btn-danger btn-sm">Block Slot</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm p-3 mb-4">
                    <h5 class="fw-bold">Open Plays</h5>
                    <table class="table table-bordered small">
                        <tr><th>Title</th><th>Date</th><th>Time</th><th>Action</th></tr>
                        <?php while ($o = sqlsrv_fetch_array($ops)) { ?>
                            <tr>
                                <td><?php echo $o['title']; ?></td>
                                <td><?php echo $o['play_date']->format('Y-m-d'); ?></td>
                                <td><?php echo $o['time_slot']; ?></td>
                                <td>
                                    <form action="manager.php" method="POST">
                                        <input type="hidden" name="openplay_id" value="<?php echo $o['openplay_id']; ?>">
                                        <button type="submit" name="del_op" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>

                <div class="card shadow-sm p-3">
                    <h5 class="fw-bold">Rentals & Blocked Slots</h5>
                    <table class="table table-bordered small">
                        <tr><th>ID</th><th>Date</th><th>Slot</th><th>Type</th><th>Notes</th></tr>
                        <?php while ($r = sqlsrv_fetch_array($rents)) { ?>
                            <tr>
                                <td><?php echo $r['rental_id']; ?></td>
                                <td><?php echo $r['rental_date']->format('Y-m-d'); ?></td>
                                <td><?php echo $r['time_slot']; ?></td>
                                <td><?php echo $r['booking_type']; ?></td>
                                <td><?php echo $r['block_reason']; ?></td>
                            </tr>
                        <?php } ?>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="revenue-pane" role="tabpanel">
                <div class="card shadow-sm p-3 mb-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <div>
                            <div class="text-muted small fw-bold text-uppercase">Total Rental Revenue</div>
                            <h3 class="fw-bold text-success mb-0">&#8369;<?php echo number_format($total_revenue, 2); ?></h3>
                        </div>
                        <span class="badge bg-success px-3 py-2">
                            <?php echo count($rev_rows); ?> Booking<?php echo count($rev_rows) === 1 ? '' : 's'; ?>
                        </span>
                    </div>
                </div>

                <div class="card shadow-sm p-3">
                    <h5 class="fw-bold mb-3">Rental Summary List</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Court / Open Play</th>
                                    <th>Name</th>
                                    <th>Time Slot</th>
                                    <th class="text-end">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($rev_rows)) { ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">No paid rental or open play records yet.</td>
                                    </tr>
                                <?php } else { ?>
                                    <?php foreach ($rev_rows as $item) { ?>
                                        <?php
                                            $d = $item['rental_date'];
                                            $dispDate = ($d instanceof DateTime) ? $d->format('Y-m-d') : htmlspecialchars((string)$d);
                                            $isOpenPlay = ($item['entry_type'] === 'Open Play');
                                            $activityLabel = $isOpenPlay
                                                ? htmlspecialchars($item['openplay_title'] ?: 'Open Play') . ($item['court_name'] ? ' (' . htmlspecialchars($item['court_name']) . ')' : '')
                                                : htmlspecialchars($item['court_name'] ?: 'Court');
                                        ?>
                                        <tr>
                                            <td><?php echo $dispDate; ?></td>
                                            <td>
                                                <span class="badge <?php echo $isOpenPlay ? 'bg-primary' : 'bg-success'; ?>">
                                                    <?php echo htmlspecialchars($item['entry_type']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $activityLabel; ?></td>
                                            <td><?php echo htmlspecialchars($item['display_name'] ?? 'Unknown User'); ?></td>
                                            <td><?php echo htmlspecialchars($item['time_slot'] ?? ''); ?></td>
                                            <td class="text-end fw-bold text-success">&#8369;<?php echo number_format((float)($item['computed_amount'] ?? 0), 2); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include "footer.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>