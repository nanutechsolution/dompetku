<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS kantong (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, tipe TEXT, saldo_awal INTEGER, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS kategori_transaksi (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, jenis TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS transaksi (id INTEGER PRIMARY KEY AUTOINCREMENT, kantong_id INTEGER REFERENCES kantong(id), kategori_id INTEGER REFERENCES kategori_transaksi(id), tanggal TEXT, keterangan TEXT, jumlah INTEGER, jenis TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS anggaran (id INTEGER PRIMARY KEY AUTOINCREMENT, kategori_id INTEGER REFERENCES kategori_transaksi(id), bulan TEXT, batas INTEGER, keterangan TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Pemilik Dompet', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Anggota Keluarga', 'role' => 'anggota']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['kantong' => [['nama' => 'Dompet Tunai', 'tipe' => 'Tunai', 'saldo_awal' => 750000], ['nama' => 'Rekening BCA', 'tipe' => 'Bank', 'saldo_awal' => 7500000], ['nama' => 'OVO', 'tipe' => 'E-wallet', 'saldo_awal' => 350000]], 'kategori_transaksi' => [['nama' => 'Gaji', 'jenis' => 'Pemasukan'], ['nama' => 'Penjualan Toko', 'jenis' => 'Pemasukan'], ['nama' => 'Makanan & Minuman', 'jenis' => 'Pengeluaran'], ['nama' => 'Transportasi', 'jenis' => 'Pengeluaran'], ['nama' => 'Belanja Toko', 'jenis' => 'Pengeluaran'], ['nama' => 'Tagihan & Utilitas', 'jenis' => 'Pengeluaran']], 'transaksi' => [['kantong_id' => 2, 'kategori_id' => 1, 'tanggal' => '2026-12-01', 'keterangan' => 'Gaji bulan Desember', 'jumlah' => 6000000, 'jenis' => 'Pemasukan'], ['kantong_id' => 3, 'kategori_id' => 2, 'tanggal' => '2026-12-05', 'keterangan' => 'Penjualan akhir pekan', 'jumlah' => 850000, 'jenis' => 'Pemasukan'], ['kantong_id' => 1, 'kategori_id' => 3, 'tanggal' => '2026-12-03', 'keterangan' => 'Belanja dapur mingguan', 'jumlah' => 320000, 'jenis' => 'Pengeluaran'], ['kantong_id' => 1, 'kategori_id' => 4, 'tanggal' => '2026-12-06', 'keterangan' => 'Bensin motor', 'jumlah' => 50000, 'jenis' => 'Pengeluaran'], ['kantong_id' => 2, 'kategori_id' => 5, 'tanggal' => '2026-12-08', 'keterangan' => 'Stok sembako toko', 'jumlah' => 1250000, 'jenis' => 'Pengeluaran'], ['kantong_id' => 3, 'kategori_id' => 6, 'tanggal' => '2026-12-10', 'keterangan' => 'Tagihan listrik', 'jumlah' => 210000, 'jenis' => 'Pengeluaran'], ['kantong_id' => 1, 'kategori_id' => 3, 'tanggal' => '2026-12-11', 'keterangan' => 'Makan siang keluarga', 'jumlah' => 135000, 'jenis' => 'Pengeluaran']], 'anggaran' => [['kategori_id' => 3, 'bulan' => '2026-12', 'batas' => 1500000, 'keterangan' => 'Makan keluarga satu bulan'], ['kategori_id' => 4, 'bulan' => '2026-12', 'batas' => 400000, 'keterangan' => 'BBM dan parkir'], ['kategori_id' => 5, 'bulan' => '2026-12', 'batas' => 3000000, 'keterangan' => 'Kulakan toko'], ['kategori_id' => 6, 'bulan' => '2026-12', 'batas' => 600000, 'keterangan' => 'Listrik, air, internet']]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }
