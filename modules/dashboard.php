<?php
function dompet_saldo($kantong) {
    $r = q_one("SELECT COALESCE(SUM(CASE WHEN jenis='Pemasukan' THEN jumlah ELSE -jumlah END),0) s FROM transaksi WHERE kantong_id = ?", [$kantong['id']]);
    return (int)$kantong['saldo_awal'] + (int)($r['s'] ?? 0);
}
function dashboard_render() {
    $bulan = date('Y-m');
    $kantongs = q_all('SELECT * FROM kantong ORDER BY nama');
    $totalSaldo = 0; foreach ($kantongs as $k) $totalSaldo += dompet_saldo($k);
    $masuk = q_one("SELECT COALESCE(SUM(jumlah),0) s FROM transaksi WHERE jenis='Pemasukan' AND substr(tanggal,1,7) = ?", [$bulan])['s'] ?? 0;
    $keluar = q_one("SELECT COALESCE(SUM(jumlah),0) s FROM transaksi WHERE jenis='Pengeluaran' AND substr(tanggal,1,7) = ?", [$bulan])['s'] ?? 0;
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard DompetKu', 'Posisi keuangan dari seluruh kantong dan dompet Anda.', '<a class="btn btn-utama" href="?r=transaksi&action=create">+ Catat Transaksi</a> <a class="btn btn-hantu" href="?r=laporan">Laporan Anggaran</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Total saldo semua kantong', rp($totalSaldo), count($kantongs) . ' kantong aktif');
    echo stat_card('Pemasukan bulan ini', rp((int)$masuk), $bulan);
    echo stat_card('Pengeluaran bulan ini', rp((int)$keluar), $bulan);
    echo stat_card('Sisa bulan ini', rp((int)$masuk - (int)$keluar), 'pemasukan − pengeluaran');
    echo '</div>';
    echo '<div class="grid-2"><div class="kartu"><h3>Saldo per kantong</h3><table class="tabel"><tbody>';
    foreach ($kantongs as $k) echo '<tr><td><b>' . e($k['nama']) . '</b><br><span class="muted">' . e($k['tipe']) . '</span></td><td style="text-align:right"><b>' . rp(dompet_saldo($k)) . '</b></td></tr>';
    if (!$kantongs) echo '<tr><td class="muted">Belum ada kantong.</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Transaksi terakhir</h3>';
    $rows = q_all('SELECT * FROM transaksi ORDER BY tanggal DESC, id DESC LIMIT 8');
    if (!$rows) echo '<p class="muted">Belum ada transaksi.</p>'; else {
        echo '<table class="tabel"><tbody>';
        foreach ($rows as $r) echo '<tr><td>' . tgl($r['tanggal']) . '<br>' . e($r['keterangan']) . '</td><td style="text-align:right;color:' . ($r['jenis'] === 'Pemasukan' ? 'var(--ok)' : 'var(--bad)') . '"><b>' . ($r['jenis'] === 'Pemasukan' ? '+ ' : '− ') . rp($r['jumlah']) . '</b></td></tr>';
        echo '</tbody></table>';
    }
    echo '</div></div>';
    layout_footer();
}
