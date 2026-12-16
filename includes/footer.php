<?php
/**
 * Menutup elemen utama dari includes/header.php
 */
?>
            </div>
        </main>

        <footer class="bg-white border-t border-gray-200 px-4 sm:px-6 py-4 text-xs text-gray-500 flex flex-col sm:flex-row items-center justify-between gap-2 shrink-0">
            <div>
                <span class="font-semibold text-gray-800">SIM-KM</span> — Sistem Informasi dan Manajemen Kompetisi Mahasiswa
            </div>
            <div>
                Prodi Pendidikan Ilmu Komputer &bull; Universitas Pendidikan Indonesia
            </div>
        </footer>
    </div>
</div>

<script>
function toggleSidebar(open) {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (!sidebar || !backdrop) return;
    if (open) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    }
}
</script>
</body>
</html>
