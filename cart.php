<?php
require_once 'common/header.php';

// Handle AJAX cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false];
    $product_id = (int)$_POST['product_id'];

    if ($_POST['action'] === 'update_qty') {
        $quantity = (int)$_POST['quantity'];
        if ($quantity > 0 && isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id] = $quantity;
            $response['success'] = true;
        }
    }

    if ($_POST['action'] === 'remove_item') {
        if (isset($_SESSION['cart'][$product_id])) {
            unset($_SESSION['cart'][$product_id]);
            $response['success'] = true;
        }
    }
    
    // Recalculate totals for the response
    $cart_items = [];
    $total_price = 0;
    if (!empty($_SESSION['cart'])) {
        $product_ids = implode(',', array_keys($_SESSION['cart']));
        $result = $conn->query("SELECT id, name, price, image FROM products WHERE id IN ($product_ids)");
        while($row = $result->fetch_assoc()){
            $cart_items[$row['id']] = $row;
        }
        foreach($_SESSION['cart'] as $pid => $qty){
            $total_price += $cart_items[$pid]['price'] * $qty;
        }
    }
    $response['cart_count'] = count($_SESSION['cart']);
    $response['total_price_formatted'] = format_rupee($total_price);
    
    echo json_encode($response);
    exit;
}
?>

<!-- Header -->
<header class="sticky top-0 bg-white p-4 flex items-center z-20 shadow-sm">
    <a href="javascript:history.back()" class="text-xl">
        <i class="fas fa-arrow-left"></i>
    </a>
    <div class="text-lg font-semibold mx-auto">My Cart</div>
    <div class="w-6"></div> <!-- Spacer -->
</header>

<main id="cart-container" class="p-4">
    <?php
    $cart_items = [];
    $total_price = 0;
    if (empty($_SESSION['cart'])) {
        echo "<div class='text-center py-20'><i class='fas fa-shopping-cart text-6xl text-gray-300'></i><p class='mt-4 text-gray-500'>Your cart is empty.</p><a href='index.php' class='mt-4 inline-block bg-blue-500 text-white px-6 py-2 rounded-lg'>Shop Now</a></div>";
    } else {
        $product_ids = implode(',', array_keys($_SESSION['cart']));
        $stmt = $conn->prepare("SELECT id, name, price, image, stock FROM products WHERE id IN (?)");
        $stmt->bind_param("s", $product_ids);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $cart_items[$row['id']] = $row;
        }
    ?>
    <div id="cart-item-list" class="space-y-4">
        <?php foreach ($_SESSION['cart'] as $product_id => $quantity): 
              if (!isset($cart_items[$product_id])) continue;
              $item = $cart_items[$product_id];
              $total_price += $item['price'] * $quantity;
              $img_path = 'uploads/' . htmlspecialchars($item['image']);
              $img_src = file_exists($img_path) && !empty($item['image']) ? $img_path : 'https://placehold.co/100x100/e2e8f0/333?text=Img';
        ?>
        <div id="item-<?php echo $product_id; ?>" class="flex items-center bg-white p-3 rounded-lg shadow-sm">
            <img src="<?php echo $img_src; ?>" class="w-20 h-20 object-cover rounded-md mr-4">
            <div class="flex-grow">
                <h3 class="font-semibold text-sm"><?php echo htmlspecialchars($item['name']); ?></h3>
                <p class="text-blue-600 font-bold"><?php echo format_rupee($item['price']); ?></p>
                <div class="flex items-center mt-2">
                    <button onclick="updateCart(<?php echo $product_id; ?>, this.nextElementSibling.value - 1)" class="w-7 h-7 bg-gray-200 rounded-full font-bold">-</button>
                    <input type="number" value="<?php echo $quantity; ?>" min="1" max="<?php echo $item['stock']; ?>" class="w-10 text-center mx-2" readonly>
                    <button onclick="updateCart(<?php echo $product_id; ?>, parseInt(this.previousElementSibling.value) + 1)" class="w-7 h-7 bg-gray-200 rounded-full font-bold">+</button>
                </div>
            </div>
            <button onclick="removeItem(<?php echo $product_id; ?>)" class="text-red-500 hover:text-red-700 ml-4"><i class="fas fa-trash-alt"></i></button>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Order Summary -->
    <div class="mt-6 pt-4 border-t">
        <div class="flex justify-between items-center">
            <span class="text-lg font-semibold">Total:</span>
            <span id="total-price" class="text-xl font-bold text-blue-600"><?php echo format_rupee($total_price); ?></span>
        </div>
        <a href="checkout.php" class="block text-center w-full bg-green-600 text-white font-semibold py-3 rounded-lg shadow-md hover:bg-green-700 transition mt-4">Proceed to Checkout</a>
    </div>

    <?php } ?>
</main>

<script>
    async function updateCart(productId, quantity) {
        if (quantity < 1) return;
        showLoader();
        
        const formData = new FormData();
        formData.append('action', 'update_qty');
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        try {
            const response = await fetch('cart.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                // To avoid full page reload, just update total and input value
                document.getElementById('total-price').textContent = result.total_price_formatted;
                const itemRow = document.getElementById(`item-${productId}`);
                itemRow.querySelector('input').value = quantity;
            } else {
                alert('Failed to update cart.');
            }
        } catch(e) {
            alert('An error occurred.');
        } finally {
            hideLoader();
        }
    }

    async function removeItem(productId) {
        if (!confirm('Are you sure you want to remove this item?')) return;
        showLoader();

        const formData = new FormData();
        formData.append('action', 'remove_item');
        formData.append('product_id', productId);

        try {
            const response = await fetch('cart.php', { method: 'POST', body: formData });
            const result = await response.json();
            if (result.success) {
                document.getElementById(`item-${productId}`).remove();
                document.getElementById('total-price').textContent = result.total_price_formatted;
                if (result.cart_count === 0) {
                     document.getElementById('cart-container').innerHTML = "<div class='text-center py-20'><i class='fas fa-shopping-cart text-6xl text-gray-300'></i><p class='mt-4 text-gray-500'>Your cart is empty.</p><a href='index.php' class='mt-4 inline-block bg-blue-500 text-white px-6 py-2 rounded-lg'>Shop Now</a></div>";
                }
            } else {
                alert('Failed to remove item.');
            }
        } catch(e) {
            alert('An error occurred.');
        } finally {
            hideLoader();
        }
    }
</script>

<?php require_once 'common/bottom.php'; ?>