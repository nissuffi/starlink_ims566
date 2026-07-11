<?php
ob_start();
$pageTitle = "Messages";
$activePage = "chats";
include "includes/buyer_header.php";

$userId = $_SESSION['user_id'] ?? 0;
$chatWith = isset($_GET['with']) ? (int)$_GET['with'] : 0;

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $msgText = trim($_POST['message_text'] ?? '');
    if ($receiverId > 0 && $msgText !== '') {
        $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $userId, $receiverId, $msgText);
        $stmt->execute();
        
        // Also insert a notification for the receiver
        $senderName = $_SESSION['full_name'] ?? 'A customer';
        $notifMsg = "New message from $senderName: \"" . (strlen($msgText) > 40 ? substr($msgText, 0, 40) . '...' : $msgText) . "\"";
        $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
        $notif_stmt->bind_param("is", $receiverId, $notifMsg);
        $notif_stmt->execute();
        
        header("Location: chats.php?with=" . $receiverId);
        exit();
    }
}

// Mark messages as read when viewing conversation
if ($chatWith > 0) {
    $stmt = $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $chatWith, $userId);
    $stmt->execute();
}

// Get list of users we have chatted with
$contacts_query = "
    SELECT DISTINCT u.user_id, u.full_name, u.role, 
        (SELECT message_text FROM chat_messages 
         WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_msg,
        (SELECT created_at FROM chat_messages 
         WHERE (sender_id = ? AND receiver_id = u.user_id) OR (sender_id = u.user_id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_time,
        (SELECT COUNT(*) FROM chat_messages 
         WHERE sender_id = u.user_id AND receiver_id = ? AND is_read = 0) as unread_count
    FROM users u
    JOIN chat_messages m ON (u.user_id = m.sender_id OR u.user_id = m.receiver_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.user_id != ?
    ORDER BY last_time DESC";

$stmt = $conn->prepare($contacts_query);
$stmt->bind_param("iiiiiiii", $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId);
$stmt->execute();
$contacts_res = $stmt->get_result();
$contacts = [];
while ($row = $contacts_res->fetch_assoc()) {
    $contacts[] = $row;
}

// If no contacts, suggest vendors they have orders with or general vendors
if (empty($contacts)) {
    $suggest_query = "
        SELECT DISTINCT u.user_id, u.full_name, u.role, 
            'Start a new conversation' as last_msg, 
            NULL as last_time, 
            0 as unread_count 
        FROM users u 
        JOIN vendors v ON u.user_id = v.user_id 
        LIMIT 10";
    $suggest_res = $conn->query($suggest_query);
    while ($row = $suggest_res->fetch_assoc()) {
        $contacts[] = $row;
    }
}

// Fetch messages for selected thread
$messages = [];
$chatPartner = null;
if ($chatWith > 0) {
    // Get partner info
    $p_stmt = $conn->prepare("SELECT user_id, full_name, role FROM users WHERE user_id = ?");
    $p_stmt->bind_param("i", $chatWith);
    $p_stmt->execute();
    $chatPartner = $p_stmt->get_result()->fetch_assoc();
    
    if ($chatPartner) {
        $msg_stmt = $conn->prepare("
            SELECT * FROM chat_messages 
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) 
            ORDER BY created_at ASC");
        $msg_stmt->bind_param("iiii", $userId, $chatWith, $chatWith, $userId);
        $msg_stmt->execute();
        $msg_res = $msg_stmt->get_result();
        while ($row = $msg_res->fetch_assoc()) {
            $messages[] = $row;
        }
    }
}
?>

<style>
    .chat-container {
        display: flex;
        height: calc(100vh - 200px);
        min-height: 500px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        margin-top: 10px;
    }
    .chat-sidebar {
        width: 320px;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        background: #f8fafc;
        flex-shrink: 0;
    }
    .chat-sidebar-header {
        padding: 20px;
        border-bottom: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .chat-sidebar-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
    }
    .chat-sidebar-header p {
        margin: 4px 0 0;
        font-size: 12px;
        color: #64748b;
    }
    .chat-contacts-list {
        flex-grow: 1;
        overflow-y: auto;
    }
    .contact-item {
        display: block;
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        color: inherit;
        text-decoration: none;
        transition: all 0.2s;
    }
    .contact-item:hover {
        background: #f1f5f9;
    }
    .contact-item.active {
        background: #f5f3ff;
        border-left: 4px solid #4f46e5;
    }
    .contact-meta {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 8px;
    }
    .contact-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .contact-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #ede9fe;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 14px;
        flex-shrink: 0;
    }
    .contact-name {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        color: #1e293b;
    }
    .contact-role {
        font-size: 10px;
        background: #e2e8f0;
        color: #475569;
        padding: 2px 8px;
        border-radius: 9999px;
        text-transform: uppercase;
        font-weight: 700;
        margin-top: 4px;
        display: inline-block;
    }
    .contact-item.active .contact-avatar {
        background: #4f46e5;
        color: #ffffff;
    }
    .unread-badge {
        background: #4f46e5;
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 9999px;
    }
    .last-message {
        margin: 8px 0 0;
        font-size: 12px;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .last-time {
        font-size: 10px;
        color: #94a3b8;
        display: block;
        text-align: right;
        margin-top: 4px;
    }
    .chat-main {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        overflow: hidden;
    }
    .chat-main-header {
        padding: 16px 20px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
        background: #ffffff;
    }
    .chat-main-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: #ede9fe;
        color: #4338ca;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 15px;
    }
    .chat-main-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #1e293b;
    }
    .chat-main-subtitle {
        font-size: 10px;
        background: #e2e8f0;
        color: #475569;
        padding: 2px 8px;
        border-radius: 9999px;
        text-transform: uppercase;
        font-weight: 700;
        display: inline-block;
        margin-top: 2px;
    }
    .chat-messages {
        flex-grow: 1;
        padding: 20px;
        overflow-y: auto;
        background: #f8fafc;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    .message-row {
        display: flex;
        width: 100%;
    }
    .message-row.me {
        justify-content: flex-end;
    }
    .message-row.other {
        justify-content: flex-start;
    }
    .message-card {
        max-width: 70%;
        display: flex;
        flex-direction: column;
    }
    .message-bubble {
        padding: 12px 16px;
        border-radius: 16px;
        font-size: 13px;
        line-height: 1.5;
        white-space: pre-wrap;
    }
    .message-row.me .message-bubble {
        background: #4f46e5;
        color: #ffffff;
        border-top-right-radius: 0;
        box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
    }
    .message-row.other .message-bubble {
        background: #ffffff;
        color: #1e293b;
        border: 1px solid #e2e8f0;
        border-top-left-radius: 0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }
    .message-time {
        font-size: 9px;
        color: #94a3b8;
        margin-top: 4px;
        display: block;
        padding: 0 4px;
    }
    .message-row.me .message-time {
        text-align: right;
    }
    .chat-input-area {
        padding: 16px 20px;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        display: flex;
        gap: 12px;
        align-items: center;
        flex-shrink: 0;
    }
    .chat-input {
        flex-grow: 1;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
        font-size: 13px;
        outline: none;
        background: #f8fafc;
        transition: all 0.2s;
    }
    .chat-input:focus {
        border-color: #4f46e5;
        background: #ffffff;
    }
    .chat-send-btn {
        background: #4f46e5;
        color: #ffffff;
        border: none;
        border-radius: 12px;
        padding: 12px 24px;
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .chat-send-btn:hover {
        background: #4338ca;
    }
    .chat-empty {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 40px;
        text-align: center;
        background: #ffffff;
    }
    .chat-empty-icon {
        width: 72px;
        height: 72px;
        background: #f5f3ff;
        border: 1px solid #c4b5fd;
        color: #4f46e5;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 16px;
    }
    .chat-empty h3 {
        margin: 0 0 6px;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
    }
    .chat-empty p {
        margin: 0;
        font-size: 13px;
        color: #64748b;
        max-width: 320px;
        line-height: 1.5;
    }
    @media (max-width: 768px) {
        .chat-sidebar {
            width: 100%;
        }
        .chat-main {
            display: none;
        }
        .chat-main.active {
            display: flex;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 10;
        }
    }
</style>

<div class="chat-container">
    <!-- Sidebar Contacts Panel -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            <h3>Conversations</h3>
            <p>Chat with B2B suppliers</p>
        </div>
        
        <div class="chat-contacts-list">
            <?php foreach ($contacts as $c): ?>
                <?php $isActive = ($chatWith === (int)$c['user_id']); ?>
                <a href="chats.php?with=<?php echo $c['user_id']; ?>" class="contact-item <?php echo $isActive ? 'active' : ''; ?>">
                    <div class="contact-meta">
                        <div class="contact-info">
                            <div class="contact-avatar">
                                <?php echo strtoupper(substr($c['full_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h4 class="contact-name"><?php echo htmlspecialchars($c['full_name']); ?></h4>
                                <span class="contact-role"><?php echo $c['role']; ?></span>
                            </div>
                        </div>
                        <?php if ($c['unread_count'] > 0): ?>
                            <span class="unread-badge">
                                <?php echo $c['unread_count']; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="last-message"><?php echo htmlspecialchars($c['last_msg']); ?></p>
                    <?php if ($c['last_time']): ?>
                        <span class="last-time">
                            <?php echo date('d M, h:i A', strtotime($c['last_time'])); ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Chat Window Panel -->
    <div class="chat-main">
        <?php if ($chatPartner): ?>
            <!-- Header -->
            <div class="chat-main-header">
                <div class="chat-main-avatar">
                    <?php echo strtoupper(substr($chatPartner['full_name'], 0, 1)); ?>
                </div>
                <div>
                    <h3 class="chat-main-title"><?php echo htmlspecialchars($chatPartner['full_name']); ?></h3>
                    <span class="chat-main-subtitle"><?php echo $chatPartner['role']; ?></span>
                </div>
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="messagesContainer">
                <?php if (empty($messages)): ?>
                    <div class="chat-empty">
                        <div class="chat-empty-icon">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <h3>No messages yet</h3>
                        <p>Send a message to start the conversation!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $m): ?>
                        <?php $isMe = ($m['sender_id'] === $userId); ?>
                        <div class="message-row <?php echo $isMe ? 'me' : 'other'; ?>">
                            <div class="message-card">
                                <div class="message-bubble">
                                    <?php echo htmlspecialchars($m['message_text']); ?>
                                </div>
                                <span class="message-time">
                                    <?php echo date('h:i A', strtotime($m['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Form Input -->
            <form method="POST" action="chats.php?with=<?php echo $chatWith; ?>" class="chat-input-area" onsubmit="return submitChatForm(this);">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="receiver_id" value="<?php echo $chatWith; ?>">
                <input 
                    type="text" 
                    name="message_text" 
                    id="chatMessageInput"
                    placeholder="Type your message here..."
                    class="chat-input"
                    required
                    autocomplete="off"
                >
                <button type="submit" class="chat-send-btn">
                    <i class="fa-solid fa-paper-plane"></i> Send
                </button>
            </form>
        <?php else: ?>
            <div class="chat-empty">
                <div class="chat-empty-icon">
                    <i class="fa-solid fa-comments"></i>
                </div>
                <h3>Starlink Inbox</h3>
                <p>Select a supplier vendor from the left menu to start discussing order details, pricing, and availability.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Scroll chat window to bottom
    const container = document.getElementById('messagesContainer');
    if (container) {
        container.scrollTop = container.scrollHeight;
    }
    
    function submitChatForm(form) {
        const input = document.getElementById('chatMessageInput');
        if (!input || input.value.trim() === '') {
            return false;
        }
        return true;
    }
</script>

<?php include "includes/buyer_footer.php"; ?>
