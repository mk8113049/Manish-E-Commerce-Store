<?php
require_once 'common/header.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch active orders (Placed, Dispatched)
$active_orders_sql = "
    SELECT o.id, o.total_amount, o.status, o.created_at, oi.product_id, p.name, p.image
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE o.user_id = ? AND o.status IN ('Placed', 'Dispatched')
    GROUP BY o.id
    ORDER BY o.created_at DESC";
$stmt_active = $conn->prepare($active_orders_sql);
$stmt_active->bind_param("i", $user_id);
$stmt_active->execute();
$active_orders_result = $stmt_active->get_result();

// Fetch past orders (Delivered, Cancelled)
$history_orders_sql = "
    SELECT o.id, o.total_amount, o.status, o.created_at, oi.product_id, p.name, p.image
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE o.user_id = ? AND o.status IN ('Delivered', 'Cancelled')
    GROUP BY o.id
    ORDER BY o.created_at DESC";
$stmt_history = $conn->prepare($history_orders_sql);
$stmt_history->bind_param("i", $user_id);
$stmt_history->execute();
$history_orders_result = $stmt_history->get_result();
?>

<!-- Header -->
<header class="sticky top-0 bg-white p-4 flex items-center z-20 shadow-sm">
    <a href="index.php" class="text-xl"><i class="fas fa-arrow-left"></i></a>
    <div class="text-lg font-semibold mx-auto">My Orders</div>
    <div class="w-6"></div> <!-- Spacer -->
</header>

<main class="p-4">
    <?php if (isset($_GET['success'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
      <strong class="font-bold">Success!</strong>
      <span class="block sm:inline">Your order has been placed.</span>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="flex border-b mb-4">
        <button id="active-tab" onclick="showTab('active')" class="flex-1 py-2 text-center font-semibold text-blue-600 border-b-2 border-blue-600">Active Orders</button>
        <button id="history-tab" onclick="showTab('history')" class="flex-1 py-2 text-center font-semibold text-gray-500">Order History</button>
    </div>

    <!-- Active Orders Content -->
    <div id="active-content" class="space-y-4">
        <?php if ($active_orders_result->num_rows > 0): ?>
            <?php while($order = $active_orders_result->fetch_assoc()): ?>
                <?php include '_order_card.php'; ?>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center text-gray-500 py-10">No active orders found.</p>
        <?php endif; ?>
    </div>

    <!-- Order History Content -->
    <div id="history-content" class="hidden space-y-4">
       <?php if ($history_orders_result->num_rows > 0): ?>
            <?php while($order = $history_orders_result->fetch_assoc()): ?>
                <?php include '_order_card.php'; ?>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="text-center text-gray-500 py-10">No past orders found.</p>
        <?php endif; ?>
    </div>
</main>

<script>
    function showTab(tabName) {
        const activeTab = document.getElementById('active-tab');
        const historyTab = document.getElementById('history-tab');
        const activeContent = document.getElementById('active-content');
        const historyContent = document.getElementById('history-content');

        if (tabName === 'active') {
            activeContent.classList.remove('hidden');
            historyContent.classList.add('hidden');
            activeTab.classList.add('text-blue-600', 'border-blue-600');
            activeTab.classList.remove('text-gray-500');
            historyTab.classList.remove('text-blue-600', 'border-blue-600');
            historyTab.classList.add('text-gray-500');
        } else {
            historyContent.classList.remove('hidden');
            activeContent.classList.add('hidden');
            historyTab.classList.add('text-blue-600', 'border-blue-600');
            historyTab.classList.remove('text-gray-500');
            activeTab.classList.remove('text-blue-600', 'border-blue-600');
            activeTab.classList.add('text-gray-500');
        }
    }
</script>

<?php 
$stmt_active->close();
$stmt_history->close();
require_once 'common/bottom.php'; 
?>