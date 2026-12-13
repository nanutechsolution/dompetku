<?php
// Laporan: saldo kantong dan anggaran vs realisasi bulan berjalan.
function custom_laporan() {
    $bulan = date('Y-m');
    layout_header('Laporan Anggaran', 'laporan');
    page_head('Laporan Keuangan & Anggaran', 'Saldo setiap kantong dan realisasi anggaran bulan ' . $bulan . '. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Saldo per kantong</h3><table class="tabel"><thead><tr><th>Kantong</th><th>Jenis</th><th>Saldo awal</th><th>Saldo kini</th></tr></thead><tbody>';
    foreach (q_all('SELECT * FROM kantong ORDER BY nama') as $k) {
        echo '<tr><td>' . e($k['nama']) . '</td><td>' . e($k['tipe']) . '</td><td>' . rp($k['saldo_awal']) . '</td><td><b>' . rp(dompet_saldo($k)) . '</b></td></tr>';
    }
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Anggaran vs Realisasi — ' . $bulan . '</h3>';
    $rows = q_all("SELECT a.batas, k.nama knama, COALESCE((SELECT SUM(t.jumlah) FROM transaksi t WHERE t.kategori_id = a.kategori_id AND t.jenis = 'Pengeluaran' AND substr(t.tanggal,1,7) = ?),0) realisasi FROM anggaran a JOIN kategori_transaksi k ON k.id = a.kategori_id WHERE a.bulan = ? ORDER BY k.nama", [$bulan, $bulan]);
    if (!$rows) echo '<p class="muted">Belum ada anggaran untuk bulan ini. Buat anggaran pada menu Anggaran.</p>';
    else {
        echo '<table class="tabel"><thead><tr><th>Kategori</th><th>Batas anggaran</th><th>Realisasi</th><th>Sisa</th><th>Terpakai</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $batas = (int)$r['batas']; $real = (int)$r['realisasi'];
            $pct = $batas > 0 ? min(100, round($real * 100 / $batas)) : 0;
            $warna = $pct >= 100 ? 'var(--bad)' : ($pct >= 75 ? 'var(--warn)' : 'var(--accent)');
            echo '<tr><td>' . e($r['knama']) . '</td><td>' . rp($batas) . '</td><td>' . rp($real) . '</td><td>' . rp($batas - $real) . '</td><td style="min-width:150px"><div class="progress"><div style="width:' . $pct . '%;background:' . $warna . '"></div></div><span class="muted">' . $pct . '%</span></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';
    echo '<div class="kartu"><h3>Pengeluaran per kategori bulan ini</h3><table class="tabel"><tbody>';
    $rows = q_all("SELECT k.nama, SUM(t.jumlah) s FROM transaksi t JOIN kategori_transaksi k ON k.id = t.kategori_id WHERE t.jenis='Pengeluaran' AND substr(t.tanggal,1,7) = ? GROUP BY k.id ORDER BY s DESC", [$bulan]);
    if (!$rows) echo '<tr><td class="muted">Belum ada pengeluaran bulan ini.</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . e($r['nama']) . '</td><td style="text-align:right">' . rp($r['s']) . '</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard');
}
