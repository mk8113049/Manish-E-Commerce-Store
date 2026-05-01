</div> <!-- End #app-container -->

    <!-- Bottom Navigation -->
    <nav class="fixed bottom-0 left-0 right-0 max-w-md mx-auto bg-white shadow-[0_-2px_10px_rgba(0,0,0,0.1)] h-16 flex justify-around items-center z-30">
        <a href="index.php" class="flex flex-col items-center text-gray-500 hover:text-blue-600 w-full pt-2 pb-1">
            <i class="fas fa-home text-xl"></i>
            <span class="text-xs">Home</span>
        </a>
        <a href="cart.php" class="flex flex-col items-center text-gray-500 hover:text-blue-600 w-full pt-2 pb-1 relative">
            <i class="fas fa-shopping-cart text-xl"></i>
            <span class="text-xs">Cart</span>
            <?php
                if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
                    $cart_count = count($_SESSION['cart']);
                    echo "<span class='absolute top-0 right-6 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center'>$cart_count</span>";
                }
            ?>
        </a>
        <a href="order.php" class="flex flex-col items-center text-gray-500 hover:text-blue-600 w-full pt-2 pb-1">
            <i class="fas fa-box text-xl"></i>
            <span class="text-xs">Orders</span>
        </a>
        <a href="profile.php" class="flex flex-col items-center text-gray-500 hover:text-blue-600 w-full pt-2 pb-1">
            <i class="fas fa-user-circle text-xl"></i>
            <span class="text-xs">Profile</span>
        </a>
    </nav>
    
    <script>
        // Disable text selection, right-click, and zoom
        document.addEventListener('selectstart', function(e) { e.preventDefault(); });
        document.addEventListener('contextmenu', function(e) { e.preventDefault(); });
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === '+' || e.key === '-' || e.key === '=')) {
                e.preventDefault();
            }
        });
        document.addEventListener('wheel', function(e) {
            if (e.ctrlKey) {
                e.preventDefault();
            }
        }, { passive: false });

        // Show/hide loader utility
        const loader = document.getElementById('loading-modal');
        function showLoader() { loader.classList.remove('hidden'); }
        function hideLoader() { loader.classList.add('hidden'); }
    </script>
</body>
</html>