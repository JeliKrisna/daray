<?php
session_start();
include 'config/database.php';

// Cek apakah tabel admins ada, jika tidak buat tabel
 $check_table = $conn->query("SHOW TABLES LIKE 'admins'");
if ($check_table->num_rows == 0) {
    // Buat tabel admins dengan tambahan kolom role dan pangkat
    $conn->query("CREATE TABLE admins (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama VARCHAR(100) NOT NULL,
        role ENUM('utama', 'cadangan') NOT NULL DEFAULT 'cadangan',
        pangkat VARCHAR(100) NOT NULL
    )");
    
    // Buat admin default dengan role utama
    $default_password = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO admins (username, password, nama, role, pangkat) VALUES ('admin', '$default_password', 'Administrator Utama', 'utama', 'Kepala Desa')");
} else {
    // Cek apakah kolom role dan pangkat sudah ada, jika tidak tambahkan
    $check_role = $conn->query("SHOW COLUMNS FROM admins LIKE 'role'");
    if ($check_role->num_rows == 0) {
        $conn->query("ALTER TABLE admins ADD COLUMN role ENUM('utama', 'cadangan') NOT NULL DEFAULT 'cadangan'");
    }
    
    $check_pangkat = $conn->query("SHOW COLUMNS FROM admins LIKE 'pangkat'");
    if ($check_pangkat->num_rows == 0) {
        $conn->query("ALTER TABLE admins ADD COLUMN pangkat VARCHAR(100) NOT NULL");
    }
    
    // Update admin default jika belum memiliki role
    $conn->query("UPDATE admins SET role = 'utama', pangkat = 'Kepala Desa' WHERE username = 'admin' AND (role IS NULL OR pangkat IS NULL)");
}

// Set waktu login
 $_SESSION['login_time'] = time();

// Cek apakah admin sudah login
if (isset($_SESSION['admin']) && !empty($_SESSION['admin'])) {
    // Jika admin utama dan ingin membuat admin cadangan
    if (isset($_GET['action']) && $_GET['action'] == 'create_backup' && $_SESSION['admin']['role'] == 'utama') {
        include 'create_backup_admin.php';
        exit();
    }
    header('Location: dashboard.php');
    exit();
}

// Cek apakah admin baru saja logout
 $just_logged_out = false;
if (isset($_SESSION['logged_out']) && $_SESSION['logged_out'] === true) {
    $just_logged_out = true;
    unset($_SESSION['logged_out']);
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            $_SESSION['admin'] = $admin;
            header('Location: dashboard.php');
            exit();
        }
    }
    $error = "Username atau password salah!";
}

// Proses reset password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password'])) {
    $username = $_POST['reset_username'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi password
    if ($new_password !== $confirm_password) {
        $reset_error = "Password tidak cocok!";
    } elseif (strlen($new_password) < 6) {
        $reset_error = "Password minimal 6 karakter!";
    } else {
        // Cek apakah username ada di database
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = ?");
            $stmt->bind_param("ss", $hashed_password, $username);
            $stmt->execute();
            
            $reset_success = "Password berhasil direset! Silakan login dengan password baru.";
        } else {
            $reset_error = "Username tidak ditemukan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Login Administrator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <style>
        /* Override untuk logo tanpa animasi */
        .logo-container {
            animation: none !important;
        }
        
        /* Style untuk tombol toggle password */
        .toggle-password {
            cursor: pointer;
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    <!-- Particles Background -->
    <div class="particles" id="particles"></div>
    
    <div class="login-card rounded-2xl w-full max-w-md overflow-hidden">
        <!-- Header -->
        <div class="bg-gradient-to-r from-indigo-600 to-purple-600 py-8 px-8 text-center">
            <div class="logo-container mb-4">
            <!-- Logo tanpa lingkaran putih -->
            <img src="assets/images/logo_baritoselatan.png" alt="Logo Desa" class="w-24 h-24 object-contain mx-auto">
            </div>
            <h2 class="text-xl font-bold text-white mb-1">SISTEM INFORMASI PELAYANAN ADMINISTRASI DESA MAJUNDRE</h2>
            <p class="text-indigo-200">SILAHKAN LOGIN</p>
            </div>
                    
        <!-- Form -->
        <div class="p-8">
            <?php if (isset($error)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded error-message flex items-center">
                    <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                    <div><?php echo $error; ?></div>
                </div>
            <?php endif; ?>
            
            <?php if ($just_logged_out): ?>
                <div id="logout-notification" class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded success-message flex items-center logout-notification">
                    <i class="fas fa-check-circle mr-3 text-green-500"></i>
                    <div>Anda telah berhasil logout dari sistem.</div>
                </div>
            <?php endif; ?>
            
            <!-- Form Login -->
            <form method="POST" id="login-form" class="space-y-6">
                <div class="input-group">
                    <input type="text" id="username" name="username" 
                           class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                           placeholder="Username" required>
                    <i class="fas fa-user input-icon"></i>
                </div>
                
                <div class="input-group relative">
                    <input type="password" id="password" name="password" 
                           class="w-full pl-12 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                           placeholder="Password" required>
                    <i class="fas fa-lock input-icon"></i>
                    <button type="button" id="toggle-password" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none toggle-password">
                      
                    </button>
                </div>
                
                <button type="submit" name="login" class="login-btn w-full text-white font-semibold py-3 px-4 rounded-lg">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login
                </button>
                
                <div class="mt-4 text-center">
                    <a href="register.php" class="text-indigo-600 hover:text-indigo-800 transition duration-300">
                        <i class="fas fa-user-plus mr-1"></i>Belum punya akun? Registrasi
                    </a>
                </div>
                
                <div class="mt-2 text-center">
                    <a href="#" id="forgot-password-link" class="text-indigo-600 hover:text-indigo-800 transition duration-300">
                        <i class="fas fa-key mr-1"></i>Lupa Password?
                    </a>
                </div>
            </form>
            
            <!-- Form Reset Password (Awalnya Tersembunyi) -->
            <div id="forgot-password-form" class="hidden mt-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Reset Password</h3>
                
                <?php if (isset($reset_error)): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded error-message flex items-center">
                        <i class="fas fa-exclamation-circle mr-3 text-red-500"></i>
                        <div><?php echo $reset_error; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($reset_success)): ?>
                    <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded success-message flex items-center">
                        <i class="fas fa-check-circle mr-3 text-green-500"></i>
                        <div><?php echo $reset_success; ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-4">
                    <div class="input-group">
                        <input type="text" id="reset_username" name="reset_username" 
                               class="w-full pl-12 pr-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                               placeholder="Username" required>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                    
                    <div class="input-group relative">
                        <input type="password" id="new_password" name="new_password" 
                               class="w-full pl-12 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                               placeholder="Password Baru" required>
                        <i class="fas fa-lock input-icon"></i>
                        <button type="button" id="toggle-new-password" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none toggle-password">
                            
                        </button>
                    </div>
                    
                    <div class="input-group relative">
                        <input type="password" id="confirm_password" name="confirm_password" 
                               class="w-full pl-12 pr-12 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent" 
                               placeholder="Konfirmasi Password Baru" required>
                        <i class="fas fa-lock input-icon"></i>
                        <button type="button" id="toggle-confirm-password" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none toggle-password">
                           
                        </button>
                    </div>
                    
                    <button type="submit" name="reset_password" class="login-btn w-full text-white font-semibold py-3 px-4 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Reset Password
                    </button>
                    
                    <div class="mt-2 text-center">
                        <a href="#" id="back-to-login" class="text-indigo-600 hover:text-indigo-800 transition duration-300">
                            <i class="fas fa-arrow-left mr-1"></i>Kembali ke Login
                        </a>
                    </div>
                </form>
            </div>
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
        
        // Sembunyikan notifikasi logout setelah 5 detik
        const logoutNotification = document.getElementById('logout-notification');
        if (logoutNotification) {
            setTimeout(() => {
                logoutNotification.style.transition = 'opacity 0.5s';
                logoutNotification.style.opacity = '0';
                setTimeout(() => {
                    logoutNotification.remove();
                }, 500);
            }, 5000);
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
        
        // Toggle new password visibility
        const toggleNewPassword = document.getElementById('toggle-new-password');
        const newPasswordInput = document.getElementById('new_password');
        const eyeIconNew = document.getElementById('eye-icon-new');
        
        if (toggleNewPassword && newPasswordInput && eyeIconNew) {
            toggleNewPassword.addEventListener('click', function() {
                const type = newPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                newPasswordInput.setAttribute('type', type);
                
                // Toggle icon
                if (type === 'password') {
                    eyeIconNew.classList.remove('fa-eye-slash');
                    eyeIconNew.classList.add('fa-eye');
                } else {
                    eyeIconNew.classList.remove('fa-eye');
                    eyeIconNew.classList.add('fa-eye-slash');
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
        
        // Toggle forgot password form
        const forgotPasswordLink = document.getElementById('forgot-password-link');
        const forgotPasswordForm = document.getElementById('forgot-password-form');
        const backToLogin = document.getElementById('back-to-login');
        const loginForm = document.getElementById('login-form');
        
        forgotPasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            loginForm.style.display = 'none';
            forgotPasswordForm.classList.remove('hidden');
        });
        
        backToLogin.addEventListener('click', function(e) {
            e.preventDefault();
            loginForm.style.display = 'block';
            forgotPasswordForm.classList.add('hidden');
        });
    });
    </script>
</body>
</html>