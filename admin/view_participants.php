<?php
session_start();
require __DIR__ . '/../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/login.php");
    exit;
}

$event_id = $_GET['event_id'] ?? '';
if (empty($event_id)) { header("Location: admin.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) { header("Location: admin.php"); exit; }

$stmt = $pdo->prepare("
    SELECT u.id as user_id, u.name, u.email, r.created_at as registration_date 
    FROM registrations r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.event_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->execute([$event_id]);
$participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<main class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Participants for: <span style="color:var(--primary);"><?php echo htmlspecialchars($event['event_type'] . ': ' . $event['title']); ?></span></h2>
                <p style="color:var(--text-muted); font-size:0.9rem; margin-top:0.5rem; font-weight:500;">
                    Date: <?php echo date('M d, Y', strtotime($event['date'])); ?> &nbsp;|&nbsp; Location: <?php echo htmlspecialchars($event['location']); ?>
                </p>
            </div>
            <a href="admin.php" class="btn btn-sm btn-secondary">&larr; Back to Events</a>
        </div>
        
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Name</th><th>Email Address</th><th>Registration Date</th><th style="text-align:right;">Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($participants as $p): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($p['email']); ?></td>
                            <td><?php echo date('M d, Y h:i A', strtotime($p['registration_date'])); ?></td>
                            <td style="text-align:right;">
                                <form action="../actions/admin_actions.php" method="POST" style="margin:0;" onsubmit="return confirm('Note: This will remove the participant and send them a cancellation email. Continue?');">
                                    <input type="hidden" name="action" value="remove_registration">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                    <input type="hidden" name="user_id" value="<?php echo $p['user_id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" style="background:#f43f5e;">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="4" style="text-align:center; padding: 2rem;">No participants have registered yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
