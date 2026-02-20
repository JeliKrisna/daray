<aside class="bg-white text-gray-800 w-64 min-h-screen shadow-lg border-r border-gray-200">
    <div class="p-6">
        <div class="flex items-center mb-1"> 
    </div>        
        <nav>
            <ul class="space-y-1">
                <li>
                    <a href="/administrasi_desa/dashboard.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-blue-100 p-2 rounded-lg mr-3 group-hover:bg-blue-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                        </div>
                        <span class="font-medium">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="/administrasi_desa/kk/kk.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-green-100 p-2 rounded-lg mr-3 group-hover:bg-green-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656-.126-1.283-.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <span class="font-medium">Data KK</span>
                    </a>
                </li>
                <li>
                    <a href="/administrasi_desa/penduduk/penduduk.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-purple-100 p-2 rounded-lg mr-3 group-hover:bg-purple-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <span class="font-medium">Data Penduduk</span>
                    </a>
                </li>
                
                <!-- Menu Data Pegawai -->
                <li>
                    <a href="/administrasi_desa/pegawai/pegawai.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-orange-100 p-2 rounded-lg mr-3 group-hover:bg-orange-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span class="font-medium">Data Pegawai</span>
                    </a>
                </li>
                
                <li>
                    <a href="/administrasi_desa/surat/surat.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-yellow-100 p-2 rounded-lg mr-3 group-hover:bg-yellow-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <span class="font-medium">Surat Keterangan</span>
                    </a>
                </li>
                
                <!-- Menu Absensi dengan Dropdown -->
                <li>
                    <div class="relative">
                        <button onclick="toggleAbsensiMenu()" class="flex items-center justify-between w-full p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                            <div class="flex items-center">
                                <div class="bg-teal-100 p-2 rounded-lg mr-3 group-hover:bg-teal-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <span class="font-medium">Absensi</span>
                            </div>
                            <svg id="absensi-arrow" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500 transform transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <div id="absensi-submenu" class="hidden mt-1 ml-10 space-y-1">
                            <a href="/administrasi_desa/absensi/absensi_harian.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-sm">Absensi Harian</span>
                            </a>
                            <a href="/administrasi_desa/absensi/izin.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-sm">Pengajuan Izin</span>
                            </a>
                        </div>
                    </div>
                </li>

                <!-- Menu Arsip dengan Dropdown -->
                <li>
                    <div class="relative">
                        <button onclick="toggleArsipMenu()" class="flex items-center justify-between w-full p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                            <div class="flex items-center">
                                <div class="bg-indigo-100 p-2 rounded-lg mr-3 group-hover:bg-indigo-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                    </svg>
                                </div>
                                <span class="font-medium">Arsip</span>
                            </div>
                            <svg id="arsip-arrow" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500 transform transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <div id="arsip-submenu" class="hidden mt-1 ml-10 space-y-1">
                            <a href="/administrasi_desa/arsip/arsip.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-sm">Arsip Surat</span>
                            </a>
                            <a href="/administrasi_desa/arsip/arsip_absen.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span class="text-sm">Arsip Absensi</span>
                            </a>
                        </div>
                    </div>
                </li>
                
                <!-- Menu Laporan dengan Dropdown -->
                <li>
                    <div class="relative">
                        <button onclick="toggleLaporanMenu()" class="flex items-center justify-between w-full p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                            <div class="flex items-center">
                                <div class="bg-red-100 p-2 rounded-lg mr-3 group-hover:bg-red-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <span class="font-medium">Laporan</span>
                            </div>
                            <svg id="laporan-arrow" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-500 transform transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <div id="laporan-submenu" class="hidden mt-1 ml-10 space-y-1">
                            <a href="/administrasi_desa/absensi/laporan_absensi.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01$.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-sm">Laporan Absensi</span>
                            </a>
                            <a href="/administrasi_desa/laporan/laporan_bulanan.php" class="flex items-center p-2 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-sm">Laporan Surat</span>
                            </a>
                        </div>
                    </div>
                </li>
                
                <!-- Menu Admin Cadangan - Hanya tampil untuk admin utama -->
                <?php 
                // Pastikan session sudah dimulai dan admin sudah login
                if (session_status() == PHP_SESSION_NONE) {
                    session_start();
                }
                
                // Periksa apakah admin sudah login dan memiliki role utama
                if (isset($_SESSION['admin']) && isset($_SESSION['admin']['role']) && $_SESSION['admin']['role'] == 'utama'): 
                ?>
                <li>
                    <a href="/administrasi_desa/daftar_admin.php" class="flex items-center p-3 rounded-lg hover:bg-blue-50 text-gray-700 hover:text-blue-600 group transition-colors duration-200">
                        <div class="bg-cyan-100 p-2 rounded-lg mr-3 group-hover:bg-cyan-200">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-cyan-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                        </div>
                        <span class="font-medium">Admin Cadangan</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
    
    <div class="absolute bottom-0 w-64 p-6 border-t border-gray-200">
        <div class="flex items-center">
            
        </div>
    </div>
</aside>

<script>
    function toggleLaporanMenu() {
        const submenu = document.getElementById('laporan-submenu');
        const arrow = document.getElementById('laporan-arrow');
        
        if (submenu.classList.contains('hidden')) {
            submenu.classList.remove('hidden');
            arrow.classList.add('rotate-180');
        } else {
            submenu.classList.add('hidden');
            arrow.classList.remove('rotate-180');
        }
    }
    
    function toggleAbsensiMenu() {
        const submenu = document.getElementById('absensi-submenu');
        const arrow = document.getElementById('absensi-arrow');
        
        if (submenu.classList.contains('hidden')) {
            submenu.classList.remove('hidden');
            arrow.classList.add('rotate-180');
        } else {
            submenu.classList.add('hidden');
            arrow.classList.remove('rotate-180');
        }
    }
    
    function toggleArsipMenu() {
        const submenu = document.getElementById('arsip-submenu');
        const arrow = document.getElementById('arsip-arrow');
        
        if (submenu.classList.contains('hidden')) {
            submenu.classList.remove('hidden');
            arrow.classList.add('rotate-180');
        } else {
            submenu.classList.add('hidden');
            arrow.classList.remove('rotate-180');
        }
    }
</script>