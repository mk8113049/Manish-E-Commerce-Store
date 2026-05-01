<?php
// Reusable Order Card Component
// Expects an $order variable from the parent file (order.php)

// Determine progress
$status = $order['status'];
$is_cancelled = ($status === 'Cancelled');

$placed_class = 'bg-green-500';
$dispatched_class = ($status === 'Dispatched' || $status === 'Delivered') ? 'bg-green-500' : 'bg-gray-300';
$delivered_class = ($status === 'Delivered') ? 'bg-green-500' : 'bg-gray-300';

if ($is_cancelled) {
    $placed_class = $dispatched_class = $delivered_class = 'bg-red-500';
}
?>

<div class="bg-white rounded-lg shadow-sm border p-4">
    <div class="flex items-start space-x-4">
        <?php
            $img_path = 'uploads/' . htmlspecialchars($order['image']);
            $img_src = file_exists($img_path) && !empty($order['image']) ? $img_path : 'https://placehold.co/100x100/e2e8f0/333?text=Img';
        ?>
        <img src="<?php echo $img_src; ?>" class="w-16 h-16 object-cover rounded-md">
        <div class="flex-grow">
            <h3 class="font-semibold text-sm leading-tight"><?php echo htmlspecialchars($order['name']); ?> and more...</h3>
            <p class="text-xs text-gray-500">Order ID: QK<?php echo $order['id']; ?></p>
            <p class="font-bold mt-1"><?php echo format_rupee($order['total_amount']); ?></p>
        </div>
        <div class="text-right">
            <span class="text-xs font-medium py-1 px-2 rounded-full 
                <?php 
                    if ($status === 'Delivered') echo 'bg-green-100 text-green-800';
                    elseif ($status === 'Cancelled') echo 'bg-red-100 text-red-800';
                    else echo 'bg-blue-100 text-blue-800';
                ?>">
                <?php echo htmlspecialchars($status); ?>
            </span>
            <p class="text-xs text-gray-500 mt-2"><?php echo date('d M, Y', strtotime($order['created_at'])); ?></p>
        </div>
    </div>

    <!-- Progress Tracker -->
    <div class="mt-5">
        <div class="flex items-center">
            <!-- Step 1: Placed -->
            <div class="flex flex-col items-center relative">
                <div class="w-8 h-8 rounded-full <?php echo $placed_class; ?> flex items-center justify-center text-white">
                    <i class="fas fa-check"></i>
                </div>
                <span class="text-xs mt-1 font-medium">Placed</span>
            </div>
            <!-- Line 1 -->
            <div class="flex-grow h-1 <?php echo $dispatched_class; ?> mx-2"></div>
            <!-- Step 2: Dispatched -->
            <div class="flex flex-col items-center relative">
                <div class="w-8 h-8 rounded-full <?php echo $dispatched_class; ?> flex items-center justify-center text-white">
                    <i class="fas fa-truck"></i>
                </div>
                <span class="text-xs mt-1 font-medium">Dispatched</span>
            </div>
            <!-- Line 2 -->
            <div class="flex-grow h-1 <?php echo $delivered_class; ?> mx-2"></div>
            <!-- Step 3: Delivered -->
            <div class="flex flex-col items-center relative">
                <div class="w-8 h-8 rounded-full <?php echo $delivered_class; ?> flex items-center justify-center text-white">
                    <i class="fas fa-home"></i>
                </div>
                 <span class="text-xs mt-1 font-medium"><?php echo $is_cancelled ? 'Cancelled' : 'Delivered'; ?></span>
            </div>
        </div>
    </div>
</div>