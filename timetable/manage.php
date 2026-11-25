<?php
include '../config/db.php';
include '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-header-title"><i class="fas fa-list me-2" style="color: #087F8C;"></i>Timetable Allocations</h3>
            <p class="page-header-subtitle mb-0">Manage and adjust individual scheduled lecture slots</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex gap-2">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-calendar-alt me-1"></i> Weekly Grid
            </a>
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-1"></i> Add Timetable Entry
            </a>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Filter Semester</label>
                    <select name="semester" class="form-select">
                        <option value="">All Semesters</option>
                        <?php for ($i = 1; $i <= 8; $i++) { ?>
                            <option value="<?php echo $i; ?>" <?php echo (isset($_GET['semester']) && $_GET['semester'] == $i) ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Filter Division</label>
                    <select name="division" class="form-select">
                        <option value="">All Divisions</option>
                        <option value="A" <?php echo (isset($_GET['division']) && $_GET['division'] == 'A') ? 'selected' : ''; ?>>Division A</option>
                        <option value="B" <?php echo (isset($_GET['division']) && $_GET['division'] == 'B') ? 'selected' : ''; ?>>Division B</option>
                        <option value="C" <?php echo (isset($_GET['division']) && $_GET['division'] == 'C') ? 'selected' : ''; ?>>Division C</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Filter Day</label>
                    <select name="day" class="form-select">
                        <option value="">All Days</option>
                        <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $d) { ?>
                            <option value="<?php echo $d; ?>" <?php echo (isset($_GET['day']) && $_GET['day'] == $d) ? 'selected' : ''; ?>><?php echo $d; ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="manage.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span style="color: #0B2239;"><i class="fas fa-list-alt me-2" style="color: #087F8C;"></i>Scheduled Slots Catalogue</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 12%;">Day</th>
                            <th style="width: 14%;">Sem / Div</th>
                            <th style="width: 18%;">Time Slot</th>
                            <th style="width: 20%;">Subject</th>
                            <th style="width: 18%;">Faculty Member</th>
                            <th style="width: 8%;">Room</th>
                            <th style="width: 10%;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT t.*, s.subject_code, s.subject_name, f.first_name, f.last_name, f.name, f.faculty_code,
                                       u.full_name AS u_full_name
                                FROM timetable t
                                JOIN subjects s ON t.subject_id = s.id
                                JOIN faculty f ON t.faculty_id = f.id
                                LEFT JOIN users u ON f.user_id = u.id
                                WHERE 1=1";

                        if (!empty($_GET['semester'])) {
                            $sem = intval($_GET['semester']);
                            $sql .= " AND t.semester = $sem";
                        }
                        if (!empty($_GET['division'])) {
                            $div = mysqli_real_escape_string($db, $_GET['division']);
                            $sql .= " AND t.division = '$div'";
                        }
                        if (!empty($_GET['day'])) {
                            $day = mysqli_real_escape_string($db, $_GET['day']);
                            $sql .= " AND t.day_of_week = '$day'";
                        }

                        $sql .= " ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time ASC";
                        $res = mysqli_query($db, $sql);
                        $count = 0;

                        if ($res && mysqli_num_rows($res) > 0) {
                            while ($row = mysqli_fetch_assoc($res)) {
                                $count++;
                                $fac_name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                                if (empty($fac_name) && !empty($row['u_full_name'])) {
                                    $fac_name = trim(str_ireplace('Prof. ', '', $row['u_full_name']));
                                }
                                if (empty($fac_name) && !empty($row['name'])) {
                                    $fac_name = trim($row['name']);
                                }
                                if (empty($fac_name)) {
                                    $fac_name = 'Faculty (' . ($row['faculty_code'] ?? 'CE') . ')';
                                }
                        ?>
                            <tr>
                                <td><?php echo $count; ?></td>
                                <td><span class="badge bg-primary" style="background-color: #12365A !important;"><?php echo $row['day_of_week']; ?></span></td>
                                <td>Sem <?php echo $row['semester']; ?> - Div <?php echo $row['division']; ?></td>
                                <td>
                                    <small class="text-muted"><i class="far fa-clock me-1"></i></small>
                                    <strong><?php echo date('h:i A', strtotime($row['start_time'])); ?> - <?php echo date('h:i A', strtotime($row['end_time'])); ?></strong>
                                </td>
                                <td>
                                    <strong style="color: #0B2239;"><?php echo htmlspecialchars($row['subject_code']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['subject_name']); ?></small>
                                </td>
                                <td>Prof. <?php echo htmlspecialchars($fac_name); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($row['classroom'] ?? ($row['room_no'] ?? 'N/A')); ?></span></td>
                                <td class="text-center">
                                    <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-edit me-1" title="Edit Entry">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-action-delete" title="Delete Entry" onclick="return confirm('Are you sure you want to delete this timetable entry?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr><td colspan="8" class="text-center text-muted p-4">No timetable entries found.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
