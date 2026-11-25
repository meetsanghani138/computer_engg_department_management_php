<?php
include '../config/db.php';
include '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-briefcase me-2" style="color: #087F8C;"></i>Placement Drives</h3>
            <p class="page-header-subtitle mb-0">Manage on-campus placement drives, company registrations, and package offerings</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add Placement Drive
            </a>
        </div>
    </div>

    <!-- Filter by Status -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="status" class="form-label">Filter by Drive Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="Upcoming" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Upcoming') ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="Ongoing" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Ongoing') ? 'selected' : ''; ?>>Ongoing</option>
                        <option value="Completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <?php if (isset($_GET['status']) && $_GET['status'] != '') { ?>
                        <a href="index.php" class="btn btn-secondary">Reset</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Placements Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-building me-2" style="color: #087F8C;"></i>Placement Companies & Schedules</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 22%;">Company Name</th>
                            <th style="width: 14%;">Drive Date</th>
                            <th style="width: 14%;">Package (LPA)</th>
                            <th style="width: 11%;">Min CGPA</th>
                            <th style="width: 12%;">Status</th>
                            <th style="width: 10%;">Applicants</th>
                            <th style="width: 12%;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $has_pl = @mysqli_query($db, "SHOW TABLES LIKE 'placements'");
                        $count = 0;

                        if ($has_pl && mysqli_num_rows($has_pl) > 0) {
                            $sql = "SELECT p.*, 
                                    (SELECT COUNT(*) FROM placement_applications WHERE placement_id = p.id) AS total_apps 
                                    FROM placements p";
                            if (isset($_GET['status']) && $_GET['status'] != '') {
                                $st = mysqli_real_escape_string($db, $_GET['status']);
                                $sql .= " WHERE p.status = '$st'";
                            }
                            $sql .= " ORDER BY p.drive_date DESC";
                            $result = @mysqli_query($db, $sql);

                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $count++;
                            ?>
                                <tr>
                                    <td><?php echo $count; ?></td>
                                    <td>
                                        <div class="fw-bold" style="color: #0B2239;"><?php echo htmlspecialchars($row['company_name']); ?></div>
                                        <?php if (!empty($row['description'])) { ?>
                                            <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;"><?php echo htmlspecialchars($row['description']); ?></small>
                                        <?php } ?>
                                    </td>
                                    <td><i class="far fa-calendar-alt me-1 text-muted"></i><?php echo date('d M, Y', strtotime($row['drive_date'])); ?></td>
                                    <td><span class="text-success fw-bold">₹<?php echo htmlspecialchars($row['package_lpa']); ?> LPA</span></td>
                                    <td>
                                        <?php if ($row['min_cgpa']) { ?>
                                            <span class="badge bg-warning" style="background-color: #D6A84B !important;"><?php echo htmlspecialchars($row['min_cgpa']); ?> CGPA</span>
                                        <?php } else { ?>
                                            <span class="text-muted small">No Cutoff</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php
                                        if ($row['status'] == 'Upcoming') {
                                            echo '<span class="badge bg-primary">Upcoming</span>';
                                        } elseif ($row['status'] == 'Ongoing') {
                                            echo '<span class="badge bg-warning">Ongoing</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">Completed</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <a href="applications.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-users me-1"></i> <?php echo $row['total_apps']; ?>
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <a href="apply.php?placement_id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary me-1" title="Register Student">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-edit me-1" title="Edit Drive">
                                            <i class="fas fa-pencil-alt"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-delete" title="Delete Drive" onclick="return confirm('Are you sure you want to delete this placement drive?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                                echo '<tr><td colspan="8" class="text-center text-muted p-4">No placement drives found</td></tr>';
                            }
                        } else {
                            echo '<tr><td colspan="8" class="text-center text-muted p-4">No placement drives found. Please add a new placement drive.</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
