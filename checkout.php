<?php
require_once 'common/header.php';

// Redirect if not logged in or cart is empty
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header("Location: login.php");
    exit;
}

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $user_id = $_SESSION['user_id'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $shipping_address = "$name, $phone, $address";

    // Start transaction
    $conn->begin_transaction();

    try {
        // Fetch cart items and calculate total
        $cart_items = [];
        $total_price = 0;
        $product_ids = implode(',', array_keys($_SESSION['cart']));
        $result = $conn->query("SELECT id, price, stock FROM products WHERE id IN ($product_ids)");
        while ($row = $result->fetch_assoc()) {
            $cart_items[$row['id']] = $row;
        }

        foreach ($_SESSION['cart'] as $pid => $qty) {
            if ($qty > $cart_items[$pid]['stock']) {
                throw new Exception("Product " . $cart_items[$pid]['name'] . " is out of stock.");
            }
            $total_price += $cart_items[$pid]['price'] * $qty;
        }
        
        // Insert into orders table
        $stmt_order = $conn->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (?, ?, ?, 'Placed')");
        $stmt_order->bind_param("ids", $user_id, $total_price, $shipping_address);
        $stmt_order->execute();
        $order_id = $stmt_order->insert_id;
        $stmt_order->close();

        // Insert into order_items table and update stock
        $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $price = $cart_items[$product_id]['price'];
            $stmt_item->bind_param("iiid", $order_id, $product_id, $quantity, $price);
            $stmt_item->execute();
            
            $stmt_stock->bind_param("ii", $quantity, $product_id);
            $stmt_stock->execute();
        }
        
        $stmt_item->close();
        $stmt_stock->close();
        
        // Update user's address if different
        $stmt_user_addr = $conn->prepare("UPDATE users SET address = ? WHERE id = ? AND (address IS NULL OR address != ?)");
        $stmt_user_addr->bind_param("sis", $address, $user_id, $address);
        $stmt_user_addr->execute();
        $stmt_user_addr->close();
        
        // Commit transaction
        $conn->commit();
        
        // Clear cart and redirect
        unset($_SESSION['cart']);
        header("Location: order.php?success=true");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        // Handle error, e.g., display a message
        echo "Order failed: " . $e->getMessage();
    }
}


// Fetch user data to pre-fill form
$user_id = $_SESSION['user_id'];
$user_res = $conn->query("SELECT name, phone, address FROM users WHERE id = $user_id");
$user = $user_res->fetch_assoc();
?>

<!-- Header -->
<header class="sticky top-0 bg-white p-4 flex items-center z-20 shadow-sm">
    <a href="cart.php" class="text-xl"><i class="fas fa-arrow-left"></i></a>
    <div class="text-lg font-semibold mx-auto">Checkout</div>
    <div class="w-6"></div> <!-- Spacer -->
</header>

<main class="p-4">
    <form method="POST">
        <div class="space-y-4">
            <!-- Shipping Info -->
            <div class="bg-white p-4 rounded-lg shadow-sm">
                <h2 class="font-semibold text-lg mb-3">Shipping Information</h2>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                 <div>
                    <label class="block text-sm font-medium text-gray-700 mt-2">Phone</label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mt-2">Address</label>
                    <textarea name="address" rows="3" required class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md"><?php echo htmlspecialchars($user['address']); ?></textarea>
                </div>
            </div>
            
            <!-- Payment Method -->
             <div class="bg-white p-4 rounded-lg shadow-sm">
                <h2 class="font-semibold text-lg mb-3">Payment Method</h2>
                <div class="flex items-center p-3 border rounded-md bg-gray-50">
                    <input type="radio" id="cod" name="payment_method" value="COD" class="h-4 w-4 text-blue-600 border-gray-300" checked>
                    <label for="cod" class="ml-3 block text-sm font-medium text-gray-800">
                        Cash on Delivery (COD)
                    </label>
                </div>
             </div>

             <!-- Order Summary -->
            <div class="bg-white p-4 rounded-lg shadow-sm">
                 <h2 class="font-semibold text-lg mb-3">Order Summary</h2>
                 <?php
                 $total_price = 0;
                 foreach($_SESSION['cart'] as $pid => $qty) {
                     $res = $conn->query("SELECT name, price FROM products WHERE id = $pid");
                     $p = $res->fetch_assoc();
                     $total_price += $p['price'] * $qty;
                 }
                 ?>
                 <div class="flex justify-between text-gray-600">
                     <span>Subtotal</span>
                     <span><?php echo format_rupee($total_price); ?></span>
                 </div>
                 <div class="flex justify-between text-gray-600">
                     <span>Shipping</span>
                     <span class="text-green-600 font-medium">FREE</span>
                 </div>
                 <hr class="my-2">
                 <div class="flex justify-between font-bold text-lg">
                     <span>Total</span>
                     <span><?php echo format_rupee($total_price); ?></span>
                 </div>
            </div>
        </div>

        <button type="submit" name="place_order" class="w-full mt-6 bg-green-600 text-white font-semibold py-3 rounded-lg shadow-md hover:bg-green-700 transition">
            Place Order
        </button>
    </form>
</main>

<?php require_once 'common/bottom.php'; ?>