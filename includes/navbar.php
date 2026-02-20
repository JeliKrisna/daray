<nav class="bg-white text-gray-800 p-4 shadow-md border-b border-gray-200">
    <div class="container mx-auto flex justify-between items-center">
        <div class="flex items-center">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-3 rounded-xl mr-4 shadow-md">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <a href="/administrasi_desa/index.php" class="text-xl font-bold">Kantor Desa Majundre</a>
                <p class="text-xs text-gray-500">Kecamatan Barito Utara, Kabupaten Barito Selatan, Provinsi Kalimantan Tengah.</p>
            </div>
        </div>
        <div class="flex items-center space-x-4">
            <div class="flex items-center space-x-3 bg-gray-100 rounded-full px-4 py-2">
                <img src="https://picsum.photos/seed/admin123/32/32.jpg" alt="Admin" class="w-8 h-8 rounded-full">
                <div>
                    <p class="text-sm font-medium"><?php echo $_SESSION['admin']['nama']; ?></p>
                    <p class="text-xs text-gray-500">Administrator</p>
                </div>
            </div>
            <a href="/administrasi_desa/logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg flex items-center transition-colors duration-200 shadow-sm" onclick="return confirmLogout(event)">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </a>
        </div>
    </div>
</nav>

<script>
function confirmLogout(event) {
    // Tampilkan dialog konfirmasi
    const isConfirmed = confirm('Apakah Anda yakin ingin logout dari sistem?');
    
    // Jika tidak dikonfirmasi, batalkan navigasi
    if (!isConfirmed) {
        event.preventDefault();
        return false;
    }
    
    // Jika dikonfirmasi, lanjutkan ke halaman logout
    return true;
}
</script>