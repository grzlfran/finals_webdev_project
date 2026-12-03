<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-4" href="home.php">
            <span class="nav-logo-badge">
                <img src="images/logo_invert.png" alt="LaroTayo Logo" class="nav-logo">
            </span>
            <span>LaroTayo</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="home.php">Courts</a></li>
                <li class="nav-item"><a class="nav-link" href="open_plays.php">Open Plays</a></li>
                <li class="nav-item"><a class="nav-link" href="bookings.php">Bookings & History</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">View Profile</a></li>
                <?php if ($_SESSION['role'] == "manager") { ?>
                    <li class="nav-item"><a class="nav-link text-warning fw-bold" href="manager.php">Manager</a></li>
                <?php } ?>
            </ul>
            <span class="text-white me-3"><?php echo $_SESSION['first_name']; ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Log Out</a>
        </div>
    </div>
</nav>