<?php
session_start();
include 'config/database.php';

// Cek apakah admin sudah login
if (isset($_SESSION['admin']) && !empty($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit();
}

 $token = $_GET['token'] ?? '';
 $error = '';
 $success = '';

// Validasi token
if (empty($token)) {
    $error = "Token tidak valid!";
} else {
    // Cek token di database
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        $error = "Token tidak valid atau sudah kadaluarsa!";
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($password !== $confirm_password) {
        $error = "Password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Ambil email dari token
        $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        $reset_data = $result->fetch_assoc();
        $email = $reset_data['email'];
        
        // Update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);
        $stmt->execute();
        
        // Hapus token
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        
        $success = "Password berhasil direset! Silakan login dengan password baru.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <!-- Particles Background -->
    <div class="particles" id="particles"></div>
    
    <div class="login-card rounded-2xl w-full max-w-md overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 py-8 px-8 text-center">
            <div class="logo-container mb-4">
                <img src="assets/images/logo_baritoselatan.png" alt="Logo Desa" class="w-24 h-24 object-contain mx-auto">
            </div>
            <h2 class="text-xl font-bold text-white mb-1">SISTEM INFORMASI PELAYANAN ADMINISTRASI DESA MAJUNDRE</h2>
            <p class="text-indigo-200">RESET PASSWORD</p>
        </div>
                    
        <!-- Form -->
        <div class="p-8">
            <?php if (isset($error) && !empty($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded error-message flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success) && !empty($success)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded success-message flex items-center">
                    <i class="fas fa-check-circle mr-3 text-green-500"></i>
                    <div><?php echo $success; ?></div>
                </div>
                <div class="mt-4 text-center">
                    <a href="index.php" class="login-btn w-full text-white font-semibold py-3 px-4 rounded-lg inline-block">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-6">
                    <div class="input-group relative">
                        <input type="password" id="password" name="password" 
                               class="w-full pl-12 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                               placeholder="Password Baru" required>
                        <i class="fas fa-lock input-icon"></i>
                        <button type="button" id="toggle-password" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none toggle-password">
                            <i class="fas fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                    
                    <div class="input-group relative">
                        <input type="password" id="confirm_password" name="confirm_password" 
                               class="w-full pl-12 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                               placeholder="Konfirmasi Password Baru" required>
                        <i class="fas fa-lock input-icon"></i>
                        <button type="button" id="toggle-confirm-password" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none toggle-password">
                            <i class="fas fa-eye" id="eye-icon-confirm"></i>
                        </button>
                    </div>
                    
                    <button type="submit" class="login-btn w-full text-white font-semibold py-3 px-4 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Reset Password
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="bg-gray-50 py-4 px-8 text-center text-sm text-gray-600 border-t">
            <p>&copy; <?php echo date('Y'); ?> SISMANDES - Desa Majundre</p>
        </div>
    </div>

    <script>
    // Create particles
    document.addEventListener('DOMContentLoaded', function() {
        const particlesContainer = document.getElementById('particles');
        const particleCount = 20;
        
        for (let i = 0; i < particleCount; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            
            // Random size
            const size = Math.random() * 10 + 5;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;
            
            // Random position
            particle.style.left = `${Math.random() * 100}%`;
            
            // Random animation delay
            particle.style.animationDelay = `${Math.random() * 15}s`;
            
            // Random animation duration
            particle.style.animationDuration = `${15 + Math.random() * 10}s`;
            
            particlesContainer.appendChild(particle);
        }
        
        // Toggle password visibility
        const togglePassword = document.getElementById('toggle-password');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eye-icon');
        
        if (togglePassword && passwordInput && eyeIcon) {
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle icon
                if (type === 'password') {
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                } else {
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                }
            });
        }
        
        // Toggle confirm password visibility
        const toggleConfirmPassword = document.getElementById('toggle-confirm-password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const eyeIconConfirm = document.getElementById('eye-icon-confirm');
        
        if (toggleConfirmPassword && confirmPasswordInput && eyeIconConfirm) {
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPasswordInput.setAttribute('type', type);
                
                // Toggle icon
                if (type === 'password') {
                    eyeIconConfirm.classList.remove('fa-eye-slash');
                    eyeIconConfirm.classList.add('fa-eye');
                } else {
                    eyeIconConfirm.classList.remove('fa-eye');
                    eyeIconConfirm.classList.add('fa-eye-slash');
                }
            });
        }
    });
    </script>
</body>
</html>