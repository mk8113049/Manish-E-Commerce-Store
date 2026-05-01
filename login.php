<?php
require_once 'common/config.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = [];

    // --- LOGIN ACTION ---
    if ($_POST['action'] === 'login') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $response = ['success' => false, 'message' => 'Email and password are required.'];
        } else {
            $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($user = $result->fetch_assoc()) {
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $response = ['success' => true, 'message' => 'Login successful!'];
                } else {
                    $response = ['success' => false, 'message' => 'Invalid password.'];
                }
            } else {
                $response = ['success' => false, 'message' => 'No user found with this email.'];
            }
            $stmt->close();
        }
    }

    // --- SIGN UP ACTION ---
    if ($_POST['action'] === 'signup') {
        $name = $_POST['name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (empty($name) || empty($phone) || empty($email) || empty($password)) {
            $response = ['success' => false, 'message' => 'All fields are required.'];
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response = ['success' => false, 'message' => 'Invalid email format.'];
        } else {
            // Check if email or phone already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR phone = ?");
            $stmt->bind_param("ss", $email, $phone);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows > 0) {
                $response = ['success' => false, 'message' => 'Email or phone number already registered.'];
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_insert = $conn->prepare("INSERT INTO users (name, phone, email, password) VALUES (?, ?, ?, ?)");
                $stmt_insert->bind_param("ssss", $name, $phone, $email, $hashed_password);
                
                if ($stmt_insert->execute()) {
                    // Log in the new user automatically
                    $_SESSION['user_id'] = $stmt_insert->insert_id;
                    $_SESSION['user_name'] = $name;
                    $response = ['success' => true, 'message' => 'Registration successful!'];
                } else {
                    $response = ['success' => false, 'message' => 'An error occurred. Please try again.'];
                }
                $stmt_insert->close();
            }
            $stmt->close();
        }
    }

    echo json_encode($response);
    $conn->close();
    exit;
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>

<?php require_once 'common/header.php'; ?>
<div class="p-6">
    <div class="flex items-center justify-center mb-8">
        <i class="fas fa-shopping-cart text-3xl text-blue-600 mr-3"></i>
        <h1 class="text-3xl font-bold">Quick Kart</h1>
    </div>

    <!-- TABS -->
    <div class="mb-6 flex border-b">
        <button id="login-tab" class="flex-1 py-2 text-center font-semibold text-blue-600 border-b-2 border-blue-600">Login</button>
        <button id="signup-tab" class="flex-1 py-2 text-center font-semibold text-gray-500">Sign Up</button>
    </div>

    <div id="alert-box" class="hidden p-4 mb-4 text-sm rounded-lg" role="alert"></div>

    <!-- LOGIN FORM -->
    <form id="login-form" class="space-y-4">
        <input type="hidden" name="action" value="login">
        <div>
            <label for="login-email" class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" name="email" id="login-email" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label for="login-password" class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" name="password" id="login-password" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-md font-semibold hover:bg-blue-700 transition">Login</button>
    </form>

    <!-- SIGN UP FORM -->
    <form id="signup-form" class="hidden space-y-4">
         <input type="hidden" name="action" value="signup">
        <div>
            <label for="signup-name" class="block text-sm font-medium text-gray-700">Full Name</label>
            <input type="text" name="name" id="signup-name" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label for="signup-phone" class="block text-sm font-medium text-gray-700">Phone</label>
            <input type="tel" name="phone" id="signup-phone" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label for="signup-email" class="block text-sm font-medium text-gray-700">Email</label>
            <input type="email" name="email" id="signup-email" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
            <label for="signup-password" class="block text-sm font-medium text-gray-700">Password</label>
            <input type="password" name="password" id="signup-password" required class="mt-1 block w-full px-3 py-2 bg-white border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
        </div>
        <button type="submit" class="w-full bg-green-600 text-white py-2.5 rounded-md font-semibold hover:bg-green-700 transition">Create Account</button>
    </form>
</div>
<script>
    const loginTab = document.getElementById('login-tab');
    const signupTab = document.getElementById('signup-tab');
    const loginForm = document.getElementById('login-form');
    const signupForm = document.getElementById('signup-form');
    const alertBox = document.getElementById('alert-box');

    loginTab.addEventListener('click', () => {
        loginTab.classList.add('text-blue-600', 'border-blue-600');
        loginTab.classList.remove('text-gray-500');
        signupTab.classList.remove('text-blue-600', 'border-blue-600');
        signupTab.classList.add('text-gray-500');
        loginForm.classList.remove('hidden');
        signupForm.classList.add('hidden');
        alertBox.classList.add('hidden');
    });

    signupTab.addEventListener('click', () => {
        signupTab.classList.add('text-blue-600', 'border-blue-600');
        signupTab.classList.remove('text-gray-500');
        loginTab.classList.remove('text-blue-600', 'border-blue-600');
        loginTab.classList.add('text-gray-500');
        signupForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
        alertBox.classList.add('hidden');
    });
    
    function showAlert(message, isSuccess) {
        alertBox.textContent = message;
        alertBox.className = 'p-4 mb-4 text-sm rounded-lg'; // reset classes
        if (isSuccess) {
            alertBox.classList.add('bg-green-100', 'text-green-800');
        } else {
            alertBox.classList.add('bg-red-100', 'text-red-800');
        }
        alertBox.classList.remove('hidden');
    }

    async function handleFormSubmit(event) {
        event.preventDefault();
        showLoader();
        const formData = new FormData(event.target);
        
        try {
            const response = await fetch('login.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            showAlert(result.message, result.success);

            if (result.success) {
                setTimeout(() => {
                    window.location.href = 'index.php';
                }, 1000);
            }
        } catch (error) {
            showAlert('An unexpected error occurred.', false);
        } finally {
            hideLoader();
        }
    }

    loginForm.addEventListener('submit', handleFormSubmit);
    signupForm.addEventListener('submit', handleFormSubmit);
</script>
<?php require_once 'common/bottom.php'; ?>