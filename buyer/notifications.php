<?php
ob_start();
$pageTitle = "Notifications";
$activePage = "notifications";
include "includes/buyer_header.php";

$userId = $_SESSION['user_id'] ?? 0;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark_read') {
        $nid = (int)($_POST['notification_id'] ?? 0);
        if ($nid > 0) {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $nid, $userId);
            $stmt->execute();
        }
    } elseif ($_POST['action'] === 'clear_all') {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }
    header("Location: notifications.php");
    exit();
}

// Fetch notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$notifications = [];
while ($row = $res->fetch_assoc()) {
    $notifications[] = $row;
}
?>

<style>
    .notif-container {
        max-width: 800px;
        margin: 10px auto 30px;
        padding: 0 10px;
    }
    .notif-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    .notif-header h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
    }
    .notif-header p {
        margin: 4px 0 0;
        font-size: 12px;
        color: #64748b;
    }
    .clear-all-btn {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .clear-all-btn:hover {
        background: #f1f5f9;
        color: #1e293b;
    }
    .notif-list {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .notif-item {
        padding: 16px 20px;
        display: flex;
        gap: 16px;
        border-bottom: 1px solid #f1f5f9;
        align-items: flex-start;
        transition: background 0.2s;
    }
    .notif-item:last-child {
        border-bottom: none;
    }
    .notif-item.unread {
        border-left: 4px solid #4f46e5;
        background: rgba(79, 70, 229, 0.03);
    }
    .notif-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #64748b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
    }
    .notif-item.unread .notif-icon-box {
        background: #ede9fe;
        color: #4f46e5;
    }
    .notif-body {
        flex-grow: 1;
    }
    .notif-text {
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
        line-height: 1.5;
    }
    .notif-date {
        font-size: 10px;
        color: #94a3b8;
        margin-top: 4px;
        display: block;
    }
    .notif-action-btn {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
    }
    .notif-action-btn:hover {
        background: #ede9fe;
        color: #4f46e5;
        border-color: #c4b5fd;
    }
    .notif-empty {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 48px 20px;
        text-align: center;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }
    .notif-empty-icon {
        width: 64px;
        height: 64px;
        background: #f5f3ff;
        border: 1px solid #c4b5fd;
        color: #4f46e5;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin: 0 auto 16px;
    }
    .notif-empty h3 {
        margin: 0 0 4px;
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
    }
    .notif-empty p {
        margin: 0;
        font-size: 13px;
        color: #64748b;
        max-width: 320px;
        line-height: 1.5;
        margin: 0 auto;
    }
</style>

<div class="notif-container">
    <div class="notif-header">
        <div>
            <h2>Your Notifications</h2>
            <p>Stay updated with your B2B order status updates and alert messages.</p>
        </div>
        <?php if (!empty($notifications)): ?>
            <form method="POST" action="notifications.php">
                <input type="hidden" name="action" value="clear_all">
                <button type="submit" class="clear-all-btn">
                    <i class="fa-solid fa-check-double"></i> Mark all as read
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="notif-empty">
            <div class="notif-empty-icon">
                <i class="fa-solid fa-bell"></i>
            </div>
            <h3>All caught up!</h3>
            <p>You have no new notifications. Order updates and system announcements will appear here.</p>
        </div>
    <?php else: ?>
        <div class="notif-list">
            <?php foreach ($notifications as $n): ?>
                <?php $isUnread = !$n['is_read']; ?>
                <div class="notif-item <?php echo $isUnread ? 'unread' : ''; ?>">
                    <div class="notif-icon-box">
                        <i class="fa-solid fa-bell"></i>
                    </div>
                    <div class="notif-body">
                        <p class="notif-text">
                            <?php echo htmlspecialchars($n['message']); ?>
                        </p>
                        <span class="notif-date">
                            <?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?>
                        </span>
                    </div>
                    <?php if ($isUnread): ?>
                        <form method="POST" action="notifications.php">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="notification_id" value="<?php echo $n['notification_id']; ?>">
                            <button type="submit" class="notif-action-btn">
                                Mark read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include "includes/buyer_footer.php"; ?>
