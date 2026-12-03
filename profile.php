<?php
include "connect.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: finals.html");
    exit();
}

$user_id = $_SESSION['user_id'];
$saved = "";

$current_u = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) avatar_url FROM Users WHERE user_id = $user_id"));
$av = $current_u['avatar_url'];

if (isset($_POST['save_btn'])) {
    $fn = $_POST['first_name'];
    $ln = $_POST['last_name'];
    $sp = $_POST['preferred_sport'];
    $sk = $_POST['skill_level'];

    if (isset($_FILES['pfp_file']) && $_FILES['pfp_file']['name'] != "") {
        if (!is_dir("uploads")) {
            mkdir("uploads");
        }
        $file_name = time() . "_" . basename($_FILES['pfp_file']['name']);
        $target_path = "uploads/" . $file_name;
        if (move_uploaded_file($_FILES['pfp_file']['tmp_name'], $target_path)) {
            $av = $file_name;
        }
    }

    sqlsrv_query($connect, "UPDATE Users
                            SET first_name='$fn', last_name='$ln', preferred_sport='$sp', skill_level='$sk', avatar_url='$av'
                            WHERE user_id=$user_id");
    $_SESSION['first_name'] = $fn;
    $saved = "Profile and PFP updated!";
}

$u = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT TOP(1) * FROM Users WHERE user_id = $user_id"));

$pic = "https://placehold.co/150x150/198754/ffffff?text=PFP";
if ($u['avatar_url'] != "") {
    if (strpos($u['avatar_url'], "http") === 0) {
        $pic = $u['avatar_url'];
    } else {
        $pic = "uploads/" . $u['avatar_url'];
    }
}

$op_plays = sqlsrv_query($connect, "SELECT OpenPlayBookings.slots_reserved, OpenPlayBookings.total_paid, OpenPlays.title, OpenPlays.play_date, OpenPlays.time_slot
                                  FROM OpenPlayBookings
                                  INNER JOIN OpenPlays ON OpenPlayBookings.openplay_id = OpenPlays.openplay_id
                                  WHERE OpenPlayBookings.user_id = $user_id");

$court_rents = sqlsrv_query($connect, "SELECT CourtRentals.rental_date, CourtRentals.time_slot, CourtRentals.total_amount, Courts.court_name
                                     FROM CourtRentals
                                     INNER JOIN Courts ON CourtRentals.court_id = Courts.court_id
                                     WHERE CourtRentals.user_id = $user_id AND CourtRentals.booking_type = 'Rental'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Profile - LaroTayo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="app.css">
    <link rel="icon" type="image/png" sizes="32x32" href="images/logo_invert.png">
</head>
<body class="app-bg">
    <?php include "topbar.php"; ?>

    <div class="container py-4">
        <h3 class="fw-bold mb-3">Player Profile</h3>

        <?php if ($saved != "") { ?>
            <div class="alert alert-success fw-bold"><?php echo $saved; ?></div>
        <?php } ?>

        <form action="profile.php" method="POST" enctype="multipart/form-data">
            <div class="row g-4">
                <div class="col-12 col-md-3">
                    <div class="card shadow-sm p-3 text-center">
                        <img src="<?php echo $pic; ?>" id="pfpPreview" alt="Profile Picture" class="profile-pic-circle">
                        <h5 class="fw-bold mb-1"><?php echo $u['first_name'] . " " . $u['last_name']; ?></h5>
                        <span class="badge bg-success mb-2"><?php echo $u['role']; ?></span>
                        <p class="small text-muted mb-2"><?php echo $u['email']; ?></p>

                        <hr class="my-2">
                        <label class="form-label small fw-bold mb-1">Edit PFP</label>
                        <input type="file" name="pfp_file" id="pfpFileInput" accept="image/*" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="col-12 col-md-5">
                    <div class="card shadow-sm p-4">
                        <h5 class="fw-bold mb-3">Sport & Account Details</h5>

                        <div class="mb-2">
                            <label class="form-label fw-bold">Preferred Sport</label>
                            <input type="text" name="preferred_sport" class="form-control" value="<?php echo $u['preferred_sport']; ?>" placeholder="e.g. Pickleball, Basketball, Badminton">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-bold">Skill Level</label>
                            <input type="text" name="skill_level" class="form-control" value="<?php echo $u['skill_level']; ?>" placeholder="e.g. Beginner, Intermediate, Advanced">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-bold">First Name</label>
                            <input type="text" name="first_name" class="form-control" value="<?php echo $u['first_name']; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Last Name</label>
                            <input type="text" name="last_name" class="form-control" value="<?php echo $u['last_name']; ?>" required>
                        </div>

                        <button type="submit" name="save_btn" class="btn btn-success fw-bold">Save Profile</button>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="card shadow-sm p-3">
                        <h5 class="fw-bold mb-3">Upcoming Plays</h5>

                        <?php while ($op = sqlsrv_fetch_array($op_plays)) { ?>
                            <div class="play-item-box">
                                <div class="fw-bold"><?php echo $op['title']; ?></div>
                                <div class="small text-muted">
                                    <?php echo $op['play_date']->format('Y-m-d'); ?> • <?php echo $op['time_slot']; ?>
                                </div>
                                <div class="small text-success fw-bold">
                                    <?php echo $op['slots_reserved']; ?> slot(s) • ₱<?php echo $op['total_paid']; ?>
                                </div>
                            </div>
                        <?php } ?>

                        <?php while ($cr = sqlsrv_fetch_array($court_rents)) { ?>
                            <div class="play-item-box">
                                <div class="fw-bold"><?php echo $cr['court_name']; ?> (Rental)</div>
                                <div class="small text-muted">
                                    <?php echo $cr['rental_date']->format('Y-m-d'); ?> • <?php echo $cr['time_slot']; ?>
                                </div>
                                <div class="small text-success fw-bold">
                                    ₱<?php echo $cr['total_amount']; ?>
                                </div>
                            </div>
                        <?php } ?>

                        <a href="home.php" class="btn btn-outline-success btn-sm w-100 mt-2">Find More Games</a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.getElementById("pfpFileInput").addEventListener("change", function () {
            if (this.files && this.files[0]) {
                document.getElementById("pfpPreview").src = URL.createObjectURL(this.files[0]);
            }
        });
    </script>

    <?php include "footer.php"; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>