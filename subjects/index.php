<?php
include '../config/db.php';
include '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-book-open me-2" style="color: #087F8C;"></i>Curriculum & Subjects</h3>
            <p class="page-header-subtitle mb-0">Manage Computer Engineering courses, credit systems, and subject allocations</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add New Subject
            </a>
        </div>
    </div>

    <!-- Filter by Semester -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="semester" class="form-label">Filter by Semester</label>
                    <select name="semester" id="semester" class="form-select">
                        <option value="">All Semesters (1 to 8)</option>
                        <?php for ($i = 1; $i <= 8; $i++) { ?>
                            <option value="<?php echo $i; ?>" <?php echo (isset($_GET['semester']) && $_GET['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <?php if (isset($_GET['semester']) && $_GET['semester'] != '') { ?>
                        <a href="index.php" class="btn btn-secondary">Reset</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Subjects Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-list-alt me-2" style="color: #087F8C;"></i>Course Subjects Catalogue</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 18%;">Subject Code</th>
                            <th style="width: 32%;">Subject Name</th>
                            <th style="width: 14%;">Semester</th>
                            <th style="width: 10%;">Credits</th>
                            <th style="width: 10%;">Type</th>
                            <th style="width: 11%;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT * FROM subjects";
                        if (isset($_GET['semester']) && $_GET['semester'] != '') {
                            $sem = intval($_GET['semester']);
                            $sql .= " WHERE semester = $sem";
                        }
                        $sql .= " ORDER BY semester ASC, subject_code ASC";
                        $result = mysqli_query($db, $sql);
                        $count = 0;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $count++;
                                $sub_type = $row['type'] ?? 'Theory';
                                $sub_credits = $row['credits'] ?? 3;
                        ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><strong style="color: #0B2239;"><?php echo htmlspecialchars($row['subject_code']); ?></strong></td>
                                <td><span class="fw-semibold"><?php echo htmlspecialchars($row['subject_name']); ?></span></td>
                                <td><span class="badge bg-secondary">Semester <?php echo $row['semester'] ?? 1; ?></span></td>
                                <td>
                                    <span class="badge bg-warning" style="background-color: #D6A84B !important;">
                                        <?php echo $sub_credits; ?> Credit<?php echo $sub_credits > 1 ? 's' : ''; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($sub_type == 'Theory') { ?>
                                        <span class="badge bg-primary" style="background-color: #12365A !important;">Theory</span>
                                    <?php } else { ?>
                                        <span class="badge bg-success">Practical</span>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-edit me-1" title="Edit Subject">
                                        <i class="fas fa-pencil-alt"></i> Edit
                                    </a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-delete" title="Delete Subject" onclick="return confirm('Are you sure you want to delete this subject?');">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr><td colspan="7" class="text-center text-muted p-4">No subjects found in curriculum catalogue</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
