<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$stmt = $pdo->query("
    SELECT e.id, e.event_type, e.title, e.date, COUNT(r.id) as participant_count 
    FROM events e 
    LEFT JOIN registrations r ON e.id = r.event_id 
    GROUP BY e.id 
    ORDER BY e.date ASC
");
$participation_report = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$stmt_upcoming = $pdo->prepare("SELECT * FROM events WHERE date >= ? ORDER BY date ASC");
$stmt_upcoming->execute([$today]);
$upcoming_events = $stmt_upcoming->fetchAll(PDO::FETCH_ASSOC);

$stmt_past = $pdo->prepare("SELECT * FROM events WHERE date < ? ORDER BY date DESC");
$stmt_past->execute([$today]);
$past_events = $stmt_past->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<style>
    .report-section { display: none; }
    .report-section.active { display: block; }
    .tab-buttons { display: flex; gap: 1rem; margin-bottom: 2rem; border-bottom: 1px solid var(--border); padding-bottom: 1rem; }
    .tab-btn { background: none; border: none; font-size: 1rem; font-weight: 600; color: var(--text-muted); cursor: pointer; padding: 0.5rem 1rem; border-radius: 8px; transition: var(--transition); }
    .tab-btn.active { background: var(--primary); color: white; }
    .tab-btn:hover:not(.active) { background: var(--bg-main); }
</style>

<main class="container">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">System Reports</h2>
            
        </div>
        
        <div class="tab-buttons">
            <button class="tab-btn active" onclick="showTab('participation', event)">Participation Report</button>
            <button class="tab-btn" onclick="showTab('upcoming', event)">Upcoming Events</button>
            <button class="tab-btn" onclick="showTab('past', event)">Past Events</button>
        </div>

        <div id="participation" class="report-section active table-responsive">
            <table>
                <thead>
                    <tr><th>Event Title</th><th>Date</th><th>Total Participants</th><th>Export</th></tr>
                </thead>
                <tbody>
                    <?php foreach($participation_report as $rpt): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars(($rpt['event_type'] ?? 'Seminar') . ': ' . $rpt['title']); ?></strong></td>
                        <td><?php echo date('M d, Y', strtotime($rpt['date'])); ?></td>
                        <td><span class="event-badge registered" style="display:inline-block; font-size:0.9rem; padding: 0.25rem 0.75rem;"><?php echo $rpt['participant_count']; ?> Registered</span></td>
                        <td>
                            <a href="../actions/export_pdf.php?event_id=<?php echo $rpt['id']; ?>" class="btn btn-sm" style="background:var(--text-main); color:white; padding:0.4rem 0.75rem; text-decoration:none; border-radius:6px; font-size:0.8rem;">
                                Download PDF
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($participation_report)): ?><tr><td colspan="4" style="text-align:center;">No data available.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="upcoming" class="report-section table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Event Title</th><th>Location</th></tr>
                </thead>
                <tbody>
                    <?php foreach($upcoming_events as $ev): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($ev['date'])); ?></td>
                        <td><strong><?php echo htmlspecialchars(($ev['event_type'] ?? 'Seminar') . ': ' . $ev['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($ev['location']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($upcoming_events)): ?><tr><td colspan="3" style="text-align:center;">No upcoming events.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="past" class="report-section table-responsive">
            <table>
                <thead>
                    <tr><th>Date</th><th>Event Title</th><th>Location</th></tr>
                </thead>
                <tbody>
                    <?php foreach($past_events as $ev): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($ev['date'])); ?></td>
                        <td><strong><?php echo htmlspecialchars(($ev['event_type'] ?? 'Seminar') . ': ' . $ev['title']); ?></strong></td>
                        <td><?php echo htmlspecialchars($ev['location']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($past_events)): ?><tr><td colspan="3" style="text-align:center;">No past events.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    function showTab(tabId, event) {
        document.querySelectorAll('.report-section').forEach(el => el.classList.remove('active'));
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        document.getElementById(tabId).classList.add('active');
        event.currentTarget.classList.add('active');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
