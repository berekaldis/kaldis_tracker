<?php
use App\Services\AuthService;
$user = AuthService::user();
$userName = $user['username'] ?? 'User';
$eatHour = (int)(new DateTime('now', new DateTimeZone(config('app.timezone', 'Africa/Addis_Ababa'))))->format('G');
$greeting = $eatHour < 12 ? 'Good Morning' : ($eatHour < 18 ? 'Good Afternoon' : 'Good Evening');

$overallPct = $kpis['overall_compliance_rate'] ?? 0;
$overallColor = $overallPct >= 80 ? 'success' : ($overallPct >= 40 ? 'warning' : 'danger');
?>

<!-- Clean Header -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark"><?= $greeting ?>, <?= e($userName) ?></h3>
        <p class="text-muted small mb-0">
            Simple overview of tracked messages &amp; replies
            <?php if (!empty($userDept)): ?>
                &bull; <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= e($userDept) ?></span>
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?php if (!empty($canTrack)): ?>
            <button type="button" class="btn btn-kaldis btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalManualTrack">
                <i class="bi bi-plus-lg me-1"></i> Track Message
            </button>
        <?php endif; ?>
        <a href="<?= url('messages') ?>" class="btn btn-outline-dark btn-sm shadow-sm">
            <i class="bi bi-list-check me-1"></i> All Messages
        </a>
    </div>
</div>

<!-- 4 Simple KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-summary p-3 h-100 shadow-sm border-0 border-start border-4 border-<?= $overallColor ?>">
            <div class="stat-label mb-1">Response Rate</div>
            <div class="stat-value text-<?= $overallColor ?>"><?= $overallPct ?>%</div>
            <div class="progress mt-2" style="height: 5px;">
                <div class="progress-bar bg-<?= $overallColor ?>" role="progressbar" style="width: <?= $overallPct ?>%"></div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-summary p-3 h-100 shadow-sm border-0">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label mb-1">Tracked</div>
                    <div class="stat-value text-dark"><?= number_format($kpis['total_messages']) ?></div>
                </div>
                <div class="stat-icon total"><i class="bi bi-chat-dots"></i></div>
            </div>
            <div class="text-muted small mt-1"><?= number_format($kpis['total_groups']) ?> active group(s)</div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-summary p-3 h-100 shadow-sm border-0">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label mb-1">Pending Replies</div>
                    <div class="stat-value text-warning"><?= number_format($kpis['pending_staff']) ?></div>
                </div>
                <div class="stat-icon pending"><i class="bi bi-hourglass-split"></i></div>
            </div>
            <div class="text-muted small mt-1">Waiting for confirmation</div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card card-summary p-3 h-100 shadow-sm border-0">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label mb-1">Overdue</div>
                    <div class="stat-value text-danger"><?= number_format($kpis['overdue_count']) ?></div>
                </div>
                <div class="stat-icon unreplied"><i class="bi bi-exclamation-circle"></i></div>
            </div>
            <div class="text-muted small mt-1">Past deadline</div>
        </div>
    </div>
</div>

<!-- Compact Groups Row -->
<?php if (!empty($groupPerformance)): ?>
    <div class="row g-3 mb-4">
        <?php foreach ($groupPerformance as $gp): ?>
            <?php
                $rate = $gp['compliance_rate'];
                $rateColor = $rate >= 80 ? 'success' : ($rate >= 40 ? 'warning' : 'danger');
            ?>
            <div class="col-12 col-md-6 col-xl-4">
                <a href="<?= url('messages?group_id=' . $gp['id']) ?>" class="text-decoration-none">
                    <div class="card border-0 shadow-sm h-100 p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="fw-bold text-dark text-truncate pe-2"><?= e($gp['title']) ?></div>
                            <span class="badge bg-<?= $rateColor ?>-subtle text-<?= $rateColor ?> border border-<?= $rateColor ?>-subtle"><?= $rate ?>%</span>
                        </div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-<?= $rateColor ?>" style="width: <?= $rate ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted">
                            <span><?= number_format($gp['message_count']) ?> tracked &bull; <?= number_format($gp['roster_count']) ?> staff</span>
                            <?php if ($gp['pending_count'] > 0): ?>
                                <span class="text-warning fw-semibold"><?= $gp['pending_count'] ?> pending</span>
                            <?php else: ?>
                                <span class="text-success fw-semibold">All done</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Recent Tracked Messages (Simple View with Quick Tabs) -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="card-title mb-0 fw-bold text-dark">
            <i class="bi bi-clock-history me-2 text-primary"></i> Recent Tracked Messages
        </h6>
        <div class="btn-group btn-group-sm" role="group" id="simpleFilterTabs">
            <button type="button" class="btn btn-dark active" data-filter="all">All</button>
            <button type="button" class="btn btn-outline-secondary" data-filter="pending">Pending</button>
            <button type="button" class="btn btn-outline-secondary" data-filter="overdue">Overdue</button>
            <button type="button" class="btn btn-outline-secondary" data-filter="done">Done</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="simpleRecentTable">
            <thead class="table-light small text-muted">
                <tr>
                    <th style="min-width: 240px;">Message</th>
                    <th>Group</th>
                    <th class="text-center" style="min-width: 150px;">Replies</th>
                    <th class="text-center" style="min-width: 110px;">Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentMessages)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                            No tracked messages yet. Send a message in a monitored Telegram group to start tracking automatically.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentMessages as $msg): ?>
                        <?php
                            $stats = $msg['stats'];
                            $pct = $stats['percentage'];
                            $pctColor = $pct >= 80 ? 'success' : ($pct >= 40 ? 'warning' : 'danger');
                            $isOverdue = !empty($stats['is_overdue']);
                            $isDone = ($stats['eligible'] > 0 && $stats['not_replied'] === 0);
                            $rowStatus = $isOverdue ? 'overdue' : ($isDone ? 'done' : 'pending');
                        ?>
                        <tr data-status="<?= $rowStatus ?>">
                            <td>
                                <div class="text-dark small fw-semibold">
                                    <?php if (!empty($stats['is_targeted'])): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle me-1">
                                            @<?= (int)$stats['target_count'] ?>
                                        </span>
                                    <?php endif; ?>
                                    <?= e(mb_strimwidth($msg['message_text'], 0, 95, '...')) ?>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    <?= format_tz($msg['message_date'], 'M j, h:i A') ?>
                                </div>
                            </td>
                            <td class="small text-muted">
                                <?= e($msg['group_title']) ?>
                            </td>
                            <td class="text-center">
                                <div class="d-flex align-items-center justify-content-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 6px; max-width: 65px;">
                                        <div class="progress-bar bg-<?= $pctColor ?>" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="small fw-semibold text-dark"><?= $stats['replied'] ?>/<?= $stats['eligible'] ?></span>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if ($isDone): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Done</span>
                                <?php elseif ($isOverdue): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Overdue</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= $stats['not_replied'] ?> pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('messages/view?id=' . $msg['id']) ?>" class="btn btn-sm btn-outline-dark">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white py-2 text-end">
        <a href="<?= url('messages') ?>" class="small fw-semibold text-decoration-none">
            See all <?= number_format($kpis['total_messages']) ?> tracked messages &rarr;
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const buttons = document.querySelectorAll('#simpleFilterTabs button');
    const rows = document.querySelectorAll('#simpleRecentTable tbody tr[data-status]');

    buttons.forEach(btn => {
        btn.addEventListener('click', function() {
            const filter = this.getAttribute('data-filter');
            buttons.forEach(b => {
                b.classList.remove('btn-dark', 'active');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('btn-dark', 'active');

            rows.forEach(row => {
                row.style.display = (filter === 'all' || row.getAttribute('data-status') === filter) ? '' : 'none';
            });
        });
    });
});
</script>

<!-- Modal: Manually Track Message -->
<?php if (!empty($canTrack)): ?>
<div class="modal fade" id="modalManualTrack" tabindex="-1" aria-labelledby="modalManualTrackLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="<?= url('messages/create') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalManualTrackLabel">
                    <i class="bi bi-pin-angle text-primary me-2"></i> Track Message
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Telegram Group <span class="text-danger">*</span></label>
                    <select name="group_id" class="form-select form-select-sm" required>
                        <option value="">Select Group...</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= $g['id'] ?>" <?= (!empty($assignedGroupId) && $assignedGroupId == $g['id']) ? 'selected' : '' ?>>
                                <?= e($g['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Message Text <span class="text-danger">*</span></label>
                    <textarea name="message_text" class="form-control form-control-sm" rows="3" placeholder="Enter notice or task..." required></textarea>
                </div>

                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Deadline (Hours)</label>
                        <input type="number" name="deadline_hours" class="form-control form-control-sm" placeholder="Default from settings" min="1" max="720">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Telegram Msg ID</label>
                        <input type="number" name="telegram_message_id" class="form-control form-control-sm" placeholder="Optional">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-kaldis btn-sm">
                    <i class="bi bi-check2-circle me-1"></i> Start Tracking
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
