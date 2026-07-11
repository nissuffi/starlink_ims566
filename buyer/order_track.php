<?php
$pageTitle = "Track Order";
$activePage = "orders";
include __DIR__ . '/includes/buyer_header.php';

if (!isset($_GET['order_id'])) {
    set_flash_message('error', "No order specified.");
    header("Location: orders.php");
    exit;
}
$order_id = (int)$_GET['order_id'];
$buyer_id = $_SESSION['buyer_id'];

$stmt = $conn->prepare("
    SELECT o.*, v.business_name, v.business_state 
    FROM orders o 
    JOIN vendors v ON o.vendor_id = v.vendor_id 
    WHERE o.order_id = ? AND o.buyer_id = ?
");
$stmt->bind_param("ii", $order_id, $buyer_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    set_flash_message('error', "Order not found.");
    header("Location: orders.php");
    exit;
}
?>

<style>
.tracking-container {
    max-width: 800px;
    margin: 40px auto;
    background: #fff;
    border-radius: 20px;
    padding: 30px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.05);
}
.tracking-header {
    text-align: center;
    margin-bottom: 40px;
}
.tracking-header h2 {
    font-size: 24px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 8px;
}
.tracking-header p {
    color: #64748b;
    font-size: 14px;
}

.timeline {
    position: relative;
    padding-left: 40px;
    margin-bottom: 40px;
}
.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}
.timeline-step {
    position: relative;
    margin-bottom: 30px;
    opacity: 0.4;
    transition: all 0.3s ease;
}
.timeline-step:last-child {
    margin-bottom: 0;
}
.timeline-step.active {
    opacity: 1;
}
.timeline-step.completed {
    opacity: 1;
}
.timeline-icon {
    position: absolute;
    left: -40px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #fff;
    border: 2px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    font-size: 14px;
    z-index: 1;
    transition: all 0.3s ease;
}
.timeline-step.active .timeline-icon {
    border-color: #3b82f6;
    color: #3b82f6;
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
}
.timeline-step.completed .timeline-icon {
    border-color: #10b981;
    background: #10b981;
    color: #fff;
}
.timeline-content {
    padding-top: 4px;
}
.timeline-title {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 4px;
}
.timeline-desc {
    font-size: 13px;
    color: #64748b;
}
</style>

<div class="tracking-container">
    <div class="tracking-header">
        <h2>Order #ORD-<?php echo $order_id; ?></h2>
        <p>From <strong><?php echo htmlspecialchars($order['business_name']); ?></strong> (<?php echo htmlspecialchars($order['delivery_method']); ?>)</p>
    </div>

    <div class="timeline" id="tracking-timeline">
        <!-- Will be populated by JS -->
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <a href="orders.php" class="btn secondary-btn" style="padding: 10px 20px; font-weight: 600; text-decoration: none;">Back to Orders</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderId = <?php echo $order_id; ?>;
    const deliveryMethod = "<?php echo addslashes($order['delivery_method']); ?>";
    let currentStatus = "<?php echo addslashes($order['order_status']); ?>";
    
    // Define the sequence of statuses
    let statusesSequence = [];
    if (deliveryMethod === 'Lalamove') {
        statusesSequence = [
            { id: 'Pending', icon: 'fa-clock', title: 'Order Received', desc: 'Waiting for vendor to accept your order.' },
            { id: 'Preparing', icon: 'fa-fire-burner', title: 'Preparing', desc: 'Vendor is preparing your order.' },
            { id: 'Ready', icon: 'fa-box', title: 'Ready', desc: 'Done in kitchen, waiting for rider.' },
            { id: 'On the Way', icon: 'fa-motorcycle', title: 'On the Way', desc: 'Rider is on the way to you!' },
            { id: 'Completed', icon: 'fa-check', title: 'Arrived', desc: 'Order has been delivered.' }
        ];
    } else {
        // Pickup
        statusesSequence = [
            { id: 'Pending', icon: 'fa-clock', title: 'Order Received', desc: 'Waiting for vendor to accept your order.' },
            { id: 'Preparing', icon: 'fa-fire-burner', title: 'Preparing', desc: 'Vendor is preparing your order.' },
            { id: 'Ready', icon: 'fa-box', title: 'Ready for Pickup', desc: 'Your order is ready to be collected!' },
            { id: 'Completed', icon: 'fa-check', title: 'Completed', desc: 'Order has been picked up.' }
        ];
    }

    function renderTimeline(status) {
        if (status === 'Cancelled') {
            document.getElementById('tracking-timeline').innerHTML = `
                <div class="text-center" style="color: #ef4444; font-weight: 700; font-size: 18px; padding: 20px;">
                    <i class="fa-solid fa-circle-xmark" style="font-size: 40px; margin-bottom: 10px;"></i><br>
                    Order Cancelled
                </div>
            `;
            return;
        }

        let html = '';
        let passedCurrent = false;

        statusesSequence.forEach(function(s) {
            let stateClass = '';
            if (s.id === status) {
                stateClass = 'active';
                passedCurrent = true;
            } else if (!passedCurrent) {
                stateClass = 'completed';
            }

            html += `
                <div class="timeline-step ${stateClass}">
                    <div class="timeline-icon">
                        <i class="fa-solid ${s.icon}"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title">${s.title}</div>
                        <div class="timeline-desc">${s.desc}</div>
                    </div>
                </div>
            `;
        });

        document.getElementById('tracking-timeline').innerHTML = html;
    }

    function pollStatus() {
        fetch('order_status_api.php?order_id=' + orderId)
            .then(res => res.json())
            .then(data => {
                if (data.order_status) {
                    if (data.order_status !== currentStatus) {
                        currentStatus = data.order_status;
                        renderTimeline(currentStatus);
                    }
                }
            })
            .catch(err => console.error(err));
    }

    // Initial render
    renderTimeline(currentStatus);

    // Poll every 3 seconds if not completed or cancelled
    setInterval(() => {
        if (currentStatus !== 'Completed' && currentStatus !== 'Cancelled') {
            pollStatus();
        }
    }, 3000);
});
</script>

<?php include __DIR__ . '/includes/buyer_footer.php'; ?>
