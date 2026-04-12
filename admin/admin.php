<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$stmt = $pdo->query("SELECT e.*, u.name as creator FROM events e JOIN users u ON e.created_by = u.id ORDER BY e.date ASC");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <div class="dashboard-grid">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Manage Events</h2>
                <button class="btn btn-sm" onclick="openCreateForm()">+ Create Event</button>
            </div>
            
            <div id="createEventForm" style="display:none; margin-bottom: 2rem; padding: 1.5rem; background: var(--bg-main); border-radius: 8px; border: 1px solid var(--border);">
                <h3 id="formHeading" style="margin-bottom: 1rem;">Create New Event</h3>
                <form action="../actions/admin_actions.php" method="POST" id="eventForm">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="event_id" id="evtId" value="">
                    
                    <div class="grid-cols-2">
                        <div class="form-group">
                            <label>Event Type</label>
                            <select name="event_type" id="evtType" class="form-control" required>
                                <option value="Seminar">Seminar</option>
                                <option value="Workshop">Workshop</option>
                                <option value="Hackathon">Hackathon</option>
                                <option value="Training Session">Training Session</option>
                                <option value="Guest Lecture">Guest Lecture</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Specific Title</label>
                            <input type="text" name="title" id="evtTitle" class="form-control" required placeholder="e.g. Cybersecurity Essentials">
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="date" id="evtDate" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="grid-cols-2">
                        <div class="form-group">
                            <label>Time</label>
                            <input type="time" name="time" id="evtTime" class="form-control" required value="09:00">
                        </div>
                        <div class="form-group">
                            <label>Max Participants</label>
                            <input type="number" name="max_participants" id="evtMax" class="form-control" required min="1" value="100">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" id="evtLocation" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" id="evtDesc" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="action-buttons">
                        <button type="submit" id="submitBtnText" class="btn">Save Event</button>
                        <button type="button" class="btn btn-secondary" onclick="document.getElementById('createEventForm').style.display='none'">Cancel</button>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Title</th>
                            <th>Capacity</th>
                            <th>Location</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td>
                                    <?php echo date('M d, Y', strtotime($event['date'])); ?><br>
                                    <small style="color:var(--text-muted);"><?php echo date('h:i A', strtotime($event['time'] ?? '00:00:00')); ?></small>
                                </td>
                                <td>
                                    <span style="font-size:0.75rem; text-transform:uppercase; color:var(--primary); font-weight:700; display:block; margin-bottom:0.15rem;"><?php echo htmlspecialchars($event['event_type'] ?? 'Seminar'); ?></span>
                                    <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                </td>
                                <td>Max: <?php echo $event['max_participants'] ?? 100; ?></td>
                                <td><?php echo htmlspecialchars($event['location']); ?></td>
                                <td>
                                    <div class="action-buttons" style="flex-wrap:wrap; align-items:center; display:flex; gap:0.5rem;">
                                        <button type="button" class="btn btn-sm" style="background:#f59e0b;" onclick='openEditForm(
                                            <?php echo $event['id']; ?>, 
                                            "<?php echo $event['event_type'] ?? 'Seminar'; ?>",
                                            <?php echo json_encode(htmlspecialchars($event['title'])); ?>, 
                                            "<?php echo $event['date']; ?>", 
                                            "<?php echo $event['time'] ?? '09:00'; ?>", 
                                            <?php echo json_encode(htmlspecialchars($event['location'])); ?>, 
                                            <?php echo json_encode(htmlspecialchars($event['description'])); ?>, 
                                            <?php echo $event['max_participants'] ?? 100; ?>
                                        )'>Edit</button>

                                        <a href="view_participants.php?event_id=<?php echo $event['id']; ?>" class="btn btn-sm btn-secondary">Participants</a>
                                        
                                        <form action="../actions/admin_actions.php" method="POST" style="margin:0;" onsubmit="return confirm('Delete this event?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                        
                                        <form action="../actions/admin_actions.php" method="POST" style="margin:0;" onsubmit="return confirm('Send manual email reminders to all participants?');">
                                            <input type="hidden" name="action" value="remind">
                                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success">Send Reminder</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center; padding: 2rem;">No events found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script>
function openCreateForm() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('evtId').value = '';
    document.getElementById('evtType').value = 'Seminar';
    document.getElementById('evtTitle').value = '';
    document.getElementById('evtDate').value = '';
    document.getElementById('evtTime').value = '09:00';
    document.getElementById('evtMax').value = '100';
    document.getElementById('evtLocation').value = '';
    document.getElementById('evtDesc').value = '';
    document.getElementById('formHeading').textContent = 'Create New Event';
    document.getElementById('submitBtnText').textContent = 'Save Event';
    document.getElementById('createEventForm').style.display='block';
}

function openEditForm(id, type, title, date, time, location, desc, max) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('evtId').value = id;
    document.getElementById('evtType').value = type;
    
    // Decode HTML entities
    const parser = new DOMParser();
    function decodeHtml(html) { return parser.parseFromString(html, "text/html").documentElement.textContent; }
    
    document.getElementById('evtTitle').value = decodeHtml(title);
    document.getElementById('evtDate').value = date;
    
    if(time.length > 5) time = time.substring(0, 5);
    document.getElementById('evtTime').value = time;
    
    document.getElementById('evtLocation').value = decodeHtml(location);
    document.getElementById('evtDesc').value = decodeHtml(desc);
    document.getElementById('evtMax').value = max;
    document.getElementById('formHeading').textContent = 'Edit Event';
    document.getElementById('submitBtnText').textContent = 'Update Event';
    document.getElementById('createEventForm').style.display='block';
    
    document.getElementById('createEventForm').scrollIntoView({behavior: "smooth"});
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
