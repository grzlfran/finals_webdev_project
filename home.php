<?php
include "connect.php";

if (isset($_POST['action']) && $_POST['action'] == "register") {
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $role = $_POST['role'];

    $sql = "INSERT INTO Users (first_name, last_name, email, password, role)
            VALUES ('$fname', '$lname', '$email', '$password', '$role')";
    $res = sqlsrv_query($connect, $sql);
    if ($res == true) {
        header("Location: finals.html");
        exit();
    } else {
        header("Location: register.html");
        exit();
    }
}

if (isset($_POST['action']) && $_POST['action'] == "login") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT TOP(1) * FROM Users WHERE email = '$email' AND password = '$password'";
    $res = sqlsrv_query($connect, $sql);
    $row = sqlsrv_fetch_array($res);

    if ($row != null) {
        $_SESSION['user_id'] = $row['user_id'];
        $_SESSION['first_name'] = $row['first_name'];
        $_SESSION['last_name'] = $row['last_name'];
        $_SESSION['role'] = $row['role'];
    } else {
        header("Location: finals.html?error=1");
        exit();
    }
}

if (!isset($_SESSION['user_id'])) {
    header("Location: finals.html");
    exit();
}

$sport_filter = "";
if (isset($_GET['sport'])) {
    $sport_filter = trim($_GET['sport']);
}

$location_filter = "";
if (isset($_GET['location'])) {
    $location_filter = trim($_GET['location']);
}

$sports_res = sqlsrv_query($connect, "SELECT DISTINCT sport_type FROM Courts WHERE sport_type IS NOT NULL AND sport_type <> '' ORDER BY sport_type ASC");
$locations_res = sqlsrv_query($connect, "SELECT DISTINCT location FROM Courts WHERE location IS NOT NULL AND location <> '' ORDER BY location ASC");

$sql_courts = "SELECT * FROM Courts WHERE 1=1";
if ($sport_filter != "") {
    $safe_sport = str_replace("'", "''", $sport_filter);
    $sql_courts .= " AND sport_type = '$safe_sport'";
}
if ($location_filter != "") {
    $safe_location = str_replace("'", "''", $location_filter);
    $sql_courts .= " AND location = '$safe_location'";
}

$c_res = sqlsrv_query($connect, $sql_courts);
$courts = [];
if ($c_res != false) {
    while ($row = sqlsrv_fetch_array($c_res)) {
        $courts[] = $row;
    }
}
$court_count = count($courts);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>

    <div class="container py-4">
        <div class="bg-white p-4 rounded shadow-sm mb-4">
            <h2 class="fw-bold">Welcome in, <?php echo $_SESSION['first_name']; ?>! How may I help you today?</h2>
            <p class="text-muted mb-3">Filter courts by available sport or location.</p>

            <form action="home.php" method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">Sport Available</label>
                    <select name="sport" class="form-select">
                        <option value="">All Sports</option>
                        <?php if ($sports_res != false) {
                            while ($s = sqlsrv_fetch_array($sports_res)) {
                                $s_val = $s['sport_type'];
                                $selected = ($sport_filter == $s_val) ? "selected" : "";
                                echo "<option value=\"" . htmlspecialchars($s_val, ENT_QUOTES) . "\" $selected>" . htmlspecialchars($s_val) . "</option>";
                            }
                        } ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label small fw-bold mb-1">Location</label>
                    <select name="location" class="form-select">
                        <option value="">All Locations</option>
                        <?php if ($locations_res != false) {
                            while ($l = sqlsrv_fetch_array($locations_res)) {
                                $l_val = $l['location'];
                                $selected = ($location_filter == $l_val) ? "selected" : "";
                                echo "<option value=\"" . htmlspecialchars($l_val, ENT_QUOTES) . "\" $selected>" . htmlspecialchars($l_val) . "</option>";
                            }
                        } ?>
                    </select>
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-success">Filter</button>
                    <a href="home.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        <?php if ($c_res == false) { ?>
            <div class="alert alert-danger">
            <?php print_r(sqlsrv_errors()); ?>
            </div>
        <?php } ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Available Courts</h4>
            <span class="badge bg-success fs-6 px-3 py-2">
                Courts Available: <?php echo $court_count; ?>
            </span>
        </div>

        <div class="row g-4">
            <?php foreach ($courts as $c) { ?>
                <div class="col-12 col-md-6">
                    <div class="card h-100 shadow-sm">
                        <img src="<?php echo $c['image_url']; ?>" class="card-img-top court-thumb" alt="Court">
                        <div class="card-body">
                            <span class="badge bg-success mb-2"><?php echo $c['sport_type']; ?></span>
                            <h5 class="card-title fw-bold mb-1"><?php echo $c['court_name']; ?></h5>
                            <p class="text-muted small mb-2"><?php echo $c['location']; ?></p>
                            <p class="small mb-2"><?php echo $c['description']; ?></p>
                            <p class="fw-bold text-success mb-0">₱<?php echo $c['hourly_rate']; ?> / hour</p>
                        </div>
                        <div class="card-footer bg-white border-0 d-flex justify-content-end">
                            <a href="court.php?court_id=<?php echo $c['court_id']; ?>" class="btn btn-success btn-sm">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if ($c_res != false && $court_count == 0) { ?>
                <div class="col-12">
                    <div class="bg-white p-4 rounded shadow-sm text-center">
                        <p class="text-muted mb-2">No courts match the selected filters.</p>
                        <a href="home.php" class="btn btn-secondary btn-sm">Reset Filters</a>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php include "footer.php"; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>