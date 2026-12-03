<?php
include "connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: finals.html");
    exit();
}

$court_filter = "";
if (isset($_GET['court_id'])) {
    $court_filter = trim($_GET['court_id']);
}

$sport_filter = "";
if (isset($_GET['sport'])) {
    $sport_filter = trim($_GET['sport']);
}

$courts_dropdown = sqlsrv_query($connect, "SELECT court_id, court_name FROM Courts ORDER BY court_name ASC");
$sports_dropdown = sqlsrv_query($connect, "SELECT DISTINCT sport_type FROM Courts WHERE sport_type IS NOT NULL AND sport_type <> '' ORDER BY sport_type ASC");

$sql_ops = "SELECT op.*, c.court_name, c.location, c.sport_type, c.image_url,
            (SELECT COUNT(*) FROM OpenPlayBookings ob WHERE ob.openplay_id = op.openplay_id) AS joined_count
            FROM OpenPlays op
            INNER JOIN Courts c ON op.court_id = c.court_id
            WHERE 1=1";

if ($court_filter != "" && is_numeric($court_filter)) {
    $sql_ops .= " AND op.court_id = " . (int)$court_filter;
}

if ($sport_filter != "") {
    $safe_sport = str_replace("'", "''", $sport_filter);
    $sql_ops .= " AND c.sport_type = '$safe_sport'";
}

$sql_ops .= " ORDER BY op.play_date ASC, op.time_slot ASC";

$ops_res = sqlsrv_query($connect, $sql_ops);
$open_plays = [];
if ($ops_res != false) {
    while ($row = sqlsrv_fetch_array($ops_res)) {
        $open_plays[] = $row;
    }
}
$op_count = count($open_plays);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Plays - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>

    <div class="container py-4">
        <div class="bg-white p-4 rounded shadow-sm mb-4">
            <h2 class="fw-bold mb-1">All Open Plays</h2>
            <p class="text-muted mb-3">Browse open play sessions across all courts.</p>

            <form action="open_plays.php" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">Court</label>
                    <select name="court_id" class="form-select">
                        <option value="">All Courts</option>
                        <?php if ($courts_dropdown != false) {
                            while ($cd = sqlsrv_fetch_array($courts_dropdown)) {
                                $selected = ($court_filter == (string)$cd['court_id']) ? "selected" : "";
                                echo "<option value=\"" . $cd['court_id'] . "\" $selected>" . htmlspecialchars($cd['court_name']) . "</option>";
                            }
                        } ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">Sport</label>
                    <select name="sport" class="form-select">
                        <option value="">All Sports</option>
                        <?php if ($sports_dropdown != false) {
                            while ($sd = sqlsrv_fetch_array($sports_dropdown)) {
                                $s_val = $sd['sport_type'];
                                $selected = ($sport_filter == $s_val) ? "selected" : "";
                                echo "<option value=\"" . htmlspecialchars($s_val, ENT_QUOTES) . "\" $selected>" . htmlspecialchars($s_val) . "</option>";
                            }
                        } ?>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-success">Filter</button>
                    <a href="open_plays.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($ops_res == false) { ?>
            <div class="alert alert-danger">
                <pre class="mb-0"><?php print_r(sqlsrv_errors(), true); ?></pre>
            </div>
        <?php } ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Available Open Plays</h4>
            <span class="badge bg-success fs-6 px-3 py-2">
                Open Plays Available: <?php echo $op_count; ?>
            </span>
        </div>

        <div class="row g-4">
            <?php foreach ($open_plays as $op) {
                $play_date_str = is_object($op['play_date']) ? $op['play_date']->format('M d, Y') : $op['play_date'];
                $slots_left = max(0, (int)$op['max_slots'] - (int)$op['joined_count']);
            ?>
                <div class="col-12 col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge bg-success"><?php echo htmlspecialchars($op['sport_type']); ?></span>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($op['skill_level']); ?></span>
                            </div>
                            <h5 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($op['title']); ?></h5>
                            <p class="text-muted small mb-2">
                                <strong><?php echo htmlspecialchars($op['court_name']); ?></strong> // <?php echo htmlspecialchars($op['location']); ?>
                            </p>
                            <p class="small mb-1"><strong>Date:</strong> <?php echo $play_date_str; ?></p>
                            <p class="small mb-1"><strong>Time Slot:</strong> <?php echo htmlspecialchars($op['time_slot']); ?></p>
                            <p class="small mb-2">
                                <strong>Slots Left:</strong>
                                <span class="badge <?php echo $slots_left > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $slots_left; ?> / <?php echo $op['max_slots']; ?>
                                </span>
                            </p>
                            <p class="fw-bold text-success mb-0">₱<?php echo $op['price_per_slot']; ?> / slot</p>
                        </div>
                        <div class="card-footer bg-white border-0 d-flex justify-content-end">
                            <a href="court.php?court_id=<?php echo $op['court_id']; ?>" class="btn btn-success btn-sm">
                                View Court
                            </a>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if ($ops_res != false && $op_count == 0) { ?>
                <div class="col-12">
                    <div class="bg-white p-4 rounded shadow-sm text-center">
                        <p class="text-muted mb-2">No open plays found for the selected filters.</p>
                        <a href="open_plays.php" class="btn btn-secondary btn-sm">Show All Open Plays</a>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php include "footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>