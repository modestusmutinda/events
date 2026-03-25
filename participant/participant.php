<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'participant') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM events WHERE date >= ? ORDER BY date ASC");
$stmt->execute([$today]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT event_id FROM registrations WHERE user_id = ?");
$stmt->execute([$user_id]);
$registered_events = $stmt->fetchAll(PDO::FETCH_COLUMN);

$events_by_date = [];
foreach ($events as $e) { $events_by_date[$e['date']][] = $e; }

$month = isset($_GET['m']) ? (int)$_GET['m'] : date('n');
$year = isset($_GET['y']) ? (int)$_GET['y'] : date('Y');
$first_day = mktime(0, 0, 0, $month, 1, $year);
$days_in_month = date('t', $first_day);
$first_day_of_week = date('w', $first_day);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
    .modal.active { display: flex; animation: fadeIn 0.3s ease; }
    .modal-content { background: white; padding: 2rem; border-radius: 16px; width: 100%; max-width: 500px; box-shadow: var(--shadow-lg); animation: slideUp 0.3s ease; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
</style>

<main class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Event Calendar</h2>
            </div>
            
            <?php
            $prev_month = $month - 1; $prev_year = $year;
            if ($prev_month < 1) { $prev_month = 12; $prev_year--; }
            $next_month = $month + 1; $next_year = $year;
            if ($next_month > 12) { $next_month = 1; $next_year++; }
            ?>
            <div class="calendar-nav">
                <a href="?m=<?php echo $prev_month; ?>&y=<?php echo $prev_year; ?>" class="btn btn-sm btn-secondary">&larr; Prev</a>
                <h3 style="margin:0; font-size:1.25rem;"><?php echo date('F Y', $first_day); ?></h3>
                <a href="?m=<?php echo $next_month; ?>&y=<?php echo $next_year; ?>" class="btn btn-sm btn-secondary">Next &rarr;</a>
            </div>

            <div class="calendar-grid">
                <div class="calendar-header">Sun</div><div class="calendar-header">Mon</div><div class="calendar-header">Tue</div><div class="calendar-header">Wed</div><div class="calendar-header">Thu</div><div class="calendar-header">Fri</div><div class="calendar-header">Sat</div>
                <?php for ($i = 0; $i < $first_day_of_week; $i++): ?>
                    <div class="calendar-day empty"></div>
                <?php endfor; ?>
                <?php for ($day = 1; $day <= $days_in_month; $day++): ?>
                    <?php 
                    $current_date = sprintf('%04d-%02d-%02d', $year, $month, $day);
                    $day_events = $events_by_date[$current_date] ?? [];
                    ?>
                    <div class="calendar-day">
                        <span class="date-num"><?php echo $day; ?></span>
                        <?php foreach ($day_events as $ev): ?>
                            <?php $is_reg = in_array($ev['id'], $registered_events); ?>
                            <div class="event-badge <?php echo $is_reg ? 'registered' : ''; ?>" 
                                 onclick='showEvent(<?php echo json_encode(htmlspecialchars($ev['title'])); ?>, 
                                                    <?php echo json_encode(htmlspecialchars($ev['description'])); ?>,
                                                    <?php echo json_encode(htmlspecialchars($ev['location'])); ?>,
                                                    <?php echo json_encode(date('M d, Y', strtotime($ev['date']))); ?>)'>
                                <?php echo htmlspecialchars($ev['title']); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Available Events</h2>
            </div>
            <div class="grid-cols-2">
                <?php foreach ($events as $event): ?>
                    <div class="card" style="box-shadow: var(--shadow-sm);">
                        <h3 style="margin-bottom:0.75rem; color:var(--text-main);"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <?php
                            $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE event_id = ?");
                            $stmt_count->execute([$event['id']]);
                            $curr_count = $stmt_count->fetchColumn();
                            $is_full = ($curr_count >= ($event['max_participants'] ?? 100));
                        ?>
                        <p style="color:var(--text-muted); font-size:0.9rem; margin-bottom:0.75rem;">
                            <span style="display:inline-block; margin-bottom: 0.25rem;"><strong>🗓 Date:</strong> <?php echo date('M d, Y', strtotime($event['date'])); ?> at <?php echo date('h:i A', strtotime($event['time'] ?? '00:00:00')); ?></span><br>
                            <span style="display:inline-block; margin-bottom: 0.25rem;"><strong>📍 Location:</strong> <?php echo htmlspecialchars($event['location']); ?></span><br>
                            <span style="display:inline-block;"><strong>👥 Capacity:</strong> <?php echo $curr_count; ?> / <?php echo ($event['max_participants'] ?? 100); ?></span>
                        </p>
                        <p style="font-size:0.95rem; margin-bottom:1.5rem; line-height:1.5; color:var(--text-muted);"><?php echo htmlspecialchars($event['description']); ?></p>
                        
                        <?php if (in_array($event['id'], $registered_events)): ?>
                            <button class="btn btn-sm btn-success" style="cursor:default; width:100%;" disabled>✓ Registered</button>
                        <?php elseif (isset($is_full) && $is_full): ?>
                            <button class="btn btn-sm btn-secondary" style="cursor:default; width:100%; color:#ef4444; border-color:#ef4444;" disabled>Event is Full</button>
                        <?php else: ?>
                            <form action="../actions/register_event.php" method="POST" style="margin: 0;">
                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                <button type="submit" class="btn btn-sm" style="width:100%;">Register Now</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($events)): ?>
                    <p style="color:var(--text-muted);">No upcoming events available.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<div class="modal" id="eventModal" onclick="this.classList.remove('active')">
    <div class="modal-content" onclick="event.stopPropagation()">
        <h2 id="modalTitle" style="margin-bottom: 0.75rem; color: var(--primary);"></h2>
        <p style="color:var(--text-muted); font-size:0.95rem; margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border);">
            <strong>🗓 Date:</strong> <span id="modalDate"></span><br>
            <strong>📍 Location:</strong> <span id="modalLocation"></span>
        </p>
        <p id="modalDesc" style="margin-bottom: 2rem; line-height: 1.6; color: var(--text-main);"></p>
        <button class="btn btn-secondary" style="width:100%;" onclick="document.getElementById('eventModal').classList.remove('active')">Close Details</button>
    </div>
</div>

<script>
    function showEvent(title, desc, location, date) {
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalDesc').textContent = desc;
        document.getElementById('modalLocation').textContent = location;
        document.getElementById('modalDate').textContent = date;
        document.getElementById('eventModal').classList.add('active');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
