<?php
$page_title = 'Academic Calendar';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/security.php';
require_role(['student']);

$events = mysqli_query($db, "SELECT * FROM academic_calendar ORDER BY start_date ASC");

require_once __DIR__ . '/student_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="fas fa-calendar-check text-primary me-2"></i> Academic Calendar & Important Dates</h4>
        <p class="text-muted small mb-0">Official schedule of examinations, academic terms, submission deadlines, and holidays.</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Category</th>
                        <th>Event Title</th>
                        <th>Details</th>
                        <th>Dates</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$events || mysqli_num_rows($events) === 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">No academic events posted.</td></tr>
                    <?php else: while ($ev = mysqli_fetch_assoc($events)): 
                        $badge_class = 'bg-primary';
                        if ($ev['event_type'] === 'Holiday') $badge_class = 'bg-success';
                        elseif ($ev['event_type'] === 'Examination') $badge_class = 'bg-danger';
                        elseif ($ev['event_type'] === 'Deadline') $badge_class = 'bg-warning text-dark';
                        
                        $is_past = strtotime($ev['end_date'] ?: $ev['start_date']) < time();
                    ?>
                        <tr class="<?php echo $is_past ? 'opacity-75' : ''; ?>">
                            <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($ev['event_type']); ?></span></td>
                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($ev['title']); ?></td>
                            <td class="text-muted small"><?php echo htmlspecialchars($ev['description'] ?? '—'); ?></td>
                            <td class="text-nowrap fw-medium">
                                <i class="fas fa-calendar-alt text-primary me-1"></i>
                                <?php echo date('d M Y', strtotime($ev['start_date'])); ?>
                                <?php if (!empty($ev['end_date'])): ?>
                                    &ndash; <?php echo date('d M Y', strtotime($ev['end_date'])); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_past): ?>
                                    <span class="badge bg-secondary">Concluded</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark">Upcoming</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/student_footer.php'; ?>
