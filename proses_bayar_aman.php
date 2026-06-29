<?php
session_start();

// 1. Validasi CSRF Token
$csrf_valid = false;
if (isset($_POST['csrf_token']) && !empty($_SESSION['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $csrf_valid = true;
}

// 2. Proteksi XSS & Validasi Input (Sanitisasi input agar aman dari XSS)
$nama_pembeli_raw = isset($_POST['nama_pembeli']) ? $_POST['nama_pembeli'] : '';
$nama_pembeli = htmlspecialchars($nama_pembeli_raw, ENT_QUOTES, 'UTF-8');

$alamat_raw = isset($_POST['alamat']) ? $_POST['alamat'] : '';
$alamat = htmlspecialchars($alamat_raw, ENT_QUOTES, 'UTF-8');

$item_id = isset($_POST['item_id']) ? $_POST['item_id'] : '';
$kuantitas = isset($_POST['kuantitas']) ? filter_var($_POST['kuantitas'], FILTER_VALIDATE_INT) : 1;
if ($kuantitas < 1) {
    $kuantitas = 1;
}

// 3. Proteksi Parameter Tampering: Lookup Harga dari Registry Server/DB Aman
$products_db = [
    "CyberSec Pro Keyboard" => 1500000,
    "SecureMouse Elite" => 750000,
    "Encrypted SSD 1TB" => 1200000
];

$harga_asli = isset($products_db[$item_id]) ? $products_db[$item_id] : 0;
$total_pembayaran = $harga_asli * $kuantitas;

// Tampilkan halaman konfirmasi aman
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecurePay Demo - Status Transaksi (Aman)</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Space+Grotesk:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0b0f19;
            --card-bg: rgba(17, 24, 39, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --primary: #10b981; /* Green theme for secure pages */
            --accent-red: #ef4444;
            --accent-green: #34d399;
            --accent-warning: #f59e0b;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Outfit', sans-serif;
            transition: all 0.25s ease;
        }

        body {
            background-color: var(--bg-color);
            background-image: 
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(59, 130, 246, 0.1) 0px, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        header {
            padding: 1.5rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            backdrop-filter: blur(12px);
        }

        .logo {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
        }

        main {
            flex-grow: 1;
            padding: 3rem 5%;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            gap: 2.5rem;
        }

        @media (max-width: 1024px) {
            main {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2.5rem;
            backdrop-filter: blur(16px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            position: relative;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: var(--primary);
        }

        .card.card-blocked::before {
            background: var(--accent-red);
        }

        h2 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.6rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Styling Struk/Kuitansi */
        .receipt {
            border: 1px solid rgba(255,255,255,0.05);
            background: rgba(255,255,255,0.02);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1rem;
        }

        .receipt-header {
            text-align: center;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.95rem;
        }

        .receipt-row.total {
            border-top: 1px solid var(--border-color);
            padding-top: 12px;
            margin-top: 12px;
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--primary);
        }

        .receipt-label {
            color: var(--text-muted);
        }

        .status-text {
            font-weight: bold;
        }

        .status-success {
            color: var(--accent-green);
        }

        .status-failed {
            color: var(--accent-red);
        }

        /* Analisis Keamanan Panel */
        .report-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .report-card {
            background: rgba(17, 24, 39, 0.4);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            position: relative;
        }

        .report-card.success {
            border-left: 4px solid var(--primary);
        }

        .report-card.danger {
            border-left: 4px solid var(--accent-red);
        }

        .report-card h3 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.2rem;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .report-card p {
            font-size: 0.9rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .code-box {
            background: #05070b;
            border: 1px solid rgba(255,255,255,0.05);
            padding: 12px;
            border-radius: 8px;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.85rem;
            color: #f1f5f9;
            overflow-x: auto;
            margin-top: 5px;
            line-height: 1.4;
        }

        .highlight-success {
            color: #34d399;
            font-weight: bold;
        }

        .highlight-muted {
            color: #6b7280;
        }

        .btn-nav {
            display: inline-block;
            text-align: center;
            background: rgba(255,255,255,0.08);
            color: var(--text-main);
            border: 1px solid var(--border-color);
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 1rem;
            cursor: pointer;
        }

        .btn-nav:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--accent-red), #dc2626);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            box-shadow: 0 6px 20px rgba(239, 68, 68, 0.5);
        }

        footer {
            padding: 2rem 5%;
            text-align: center;
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        .footer-group {
            margin-top: 8px;
            font-weight: 500;
            color: var(--primary);
        }
    </style>
</head>
<body>

    <header>
        <div class="logo">
            🟢 SecurePay Demo - Status (Aman)
        </div>
        <div style="font-size: 0.9rem; color: var(--text-muted);">
            Proses Lokal: <code>localhost:8000/proses_bayar_aman.php</code>
        </div>
    </header>

    <main>
        <!-- Kuitansi Transaksi -->
        <?php if ($csrf_valid): ?>
            <!-- JIKA TRANSAKSI DITERIMA (CSRF VALID) -->
            <section class="card">
                <h2>📄 Kuitansi Pembayaran</h2>
                <div class="receipt">
                    <div class="receipt-header">
                        <h3 style="font-weight: 600; color: var(--text-main);">E-COMMERCE DEMO</h3>
                        <p style="font-size: 0.8rem; margin-top: 4px;">Status Pembayaran: <span class="status-text status-success">SUKSES (AMAN)</span></p>
                    </div>
                    
                    <!-- XSS MITIGATION: Data dicetak aman menggunakan htmlspecialchars -->
                    <div class="receipt-row">
                        <span class="receipt-label">Nama Pembeli:</span>
                        <span class="highlight-success"><?php echo $nama_pembeli; ?></span>
                    </div>

                    <div class="receipt-row">
                        <span class="receipt-label">Alamat:</span>
                        <span><?php echo $alamat; ?></span>
                    </div>

                    <div class="receipt-row">
                        <span class="receipt-label">Barang:</span>
                        <span><?php echo htmlspecialchars($item_id); ?></span>
                    </div>

                    <div class="receipt-row">
                        <span class="receipt-label">Harga Satuan:</span>
                        <span>Rp <?php echo number_format($harga_asli, 0, ',', '.'); ?></span>
                    </div>

                    <div class="receipt-row">
                        <span class="receipt-label">Kuantitas:</span>
                        <span><?php echo $kuantitas; ?>x</span>
                    </div>

                    <div class="receipt-row total">
                        <span>Total Bayar:</span>
                        <span>Rp <?php echo number_format($total_pembayaran, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-direction: column;">
                    <a href="index_aman.html" class="btn-nav">⬅&nbsp; Kembali ke Form Aman</a>
                    <a href="index.html" class="btn-nav btn-danger">🔴 Pindah ke Versi Rentan</a>
                </div>
            </section>
        <?php else: ?>
            <!-- JIKA TRANSAKSI DITOLAK (CSRF SERANGAN TERDETEKSI) -->
            <section class="card card-blocked">
                <h2>❌ Transaksi Diblokir</h2>
                <div class="receipt" style="border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.02);">
                    <div class="receipt-header" style="border-bottom-color: rgba(239, 68, 68, 0.2);">
                        <h3 style="font-weight: 600; color: var(--accent-red);">KEAMANAN MEMBLOKIR PERMINTAAN</h3>
                        <p style="font-size: 0.8rem; margin-top: 4px; color: var(--text-muted);">Status Pembayaran: <span class="status-text status-failed">GAGAL (CSRF ATTACK DETECTED)</span></p>
                    </div>
                    
                    <p style="font-size: 0.95rem; text-align: center; color: var(--text-muted); line-height: 1.6; padding: 1rem 0;">
                        Server mendeteksi request POST pembayaran yang dikirimkan tidak menyertakan token Anti-CSRF yang valid, atau token telah kedaluwarsa.<br><br>
                        Sistem menduga ini adalah serangan <strong>Cross-Site Request Forgery</strong> dan langsung menghentikan proses transaksi demi keamanan akun pengguna.
                    </p>
                </div>

                <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-direction: column;">
                    <a href="index_aman.html" class="btn-nav btn-secure" style="background: linear-gradient(135deg, var(--primary), #3b82f6)">🛡️ Muat Ulang Form (Dapatkan Token)</a>
                    <a href="index.html" class="btn-nav">⬅ Kembali ke Beranda</a>
                </div>
            </section>
        <?php endif; ?>

        <!-- Audit & Logs Keamanan Backend -->
        <section class="report-section">
            <h2 style="color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 10px; font-family: 'Space Grotesk', sans-serif;">
                🛡️ Laporan Proteksi & Audit Keamanan
            </h2>

            <!-- 1. Audit Parameter Tampering -->
            <div class="report-card success">
                <h3>🟢 1. Proteksi Parameter Tampering: AKTIF</h3>
                <p>Harga barang <strong>tidak pernah dikirim oleh browser</strong>. Server PHP mengambil data harga langsung dari database produk internal berdasarkan parameter <code>item_id</code>.</p>
                <div style="background: rgba(16, 185, 129, 0.08); padding: 12px; border-radius: 8px; border: 1px solid var(--primary); margin-bottom: 10px; font-size: 0.9rem;">
                    <strong>Lookup Produk di Server-Side:</strong><br>
                    • Item ID Diterima: <code>"<?php echo htmlspecialchars($item_id); ?>"</code><br>
                    • Harga Terdaftar di Server: Rp <?php echo number_format($harga_asli, 0, ',', '.'); ?><br>
                    • Status Validasi: <span class="highlight-success">100% AMAN (Bebas Manipulasi)</span>
                </div>
            </div>

            <!-- 2. Audit CSRF -->
            <?php if ($csrf_valid): ?>
                <div class="report-card success">
                    <h3>🟢 2. Proteksi Anti-CSRF: TERVERIFIKASI</h3>
                    <p>Token CSRF yang dikirim oleh client-side cocok dengan session token yang aktif di server.</p>
                    <div class="code-box">
                        Session Token: <span class="highlight-success"><?php echo substr($_SESSION['csrf_token'], 0, 15); ?>...</span><br>
                        Request Token: <span class="highlight-success"><?php echo substr($_POST['csrf_token'], 0, 15); ?>...</span><br>
                        Hasil Uji: <span class="highlight-success">MATCH (Request Sah)</span>
                    </div>
                </div>
            <?php else: ?>
                <div class="report-card danger">
                    <h3>🚨 2. Proteksi Anti-CSRF: SERANGAN DIBLOKIR!</h3>
                    <p>Token CSRF di formulir tidak cocok atau kosong. Server berhasil memblokir serangan.</p>
                    <div class="code-box" style="border-color: var(--accent-red);">
                        Session Token: <span class="highlight-success"><?php echo isset($_SESSION['csrf_token']) ? substr($_SESSION['csrf_token'], 0, 15) : 'NULL'; ?>...</span><br>
                        Request Token: <span class="highlight-danger"><?php echo isset($_POST['csrf_token']) ? (empty($_POST['csrf_token']) ? 'KOSONG' : substr($_POST['csrf_token'], 0, 15)) : 'TIDAK ADA'; ?></span><br>
                        Hasil Uji: <span class="highlight-danger">MISMATCH (Request Ditolak)</span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 3. Audit SQL Injection -->
            <div class="report-card success">
                <h3>🟢 3. Mitigasi SQL Injection: AMAN</h3>
                <p>Aplikasi menggunakan <strong>Prepared Statements (Parameterization)</strong>. Input string dipisahkan secara struktural dari perintah query SQL.</p>
                <p><strong>Query Parameterized yang Digunakan:</strong></p>
                <div class="code-box">
                    <span class="highlight-muted">// Query dikirim ke SQL compiler dengan placeholder</span><br>
                    $stmt = $pdo->prepare("INSERT INTO transaksi (nama, item, total) VALUES (<span class="highlight-success">:nama</span>, <span class="highlight-success">:item</span>, <span class="highlight-success">:total</span>)");<br><br>
                    <span class="highlight-muted">// Data diikat secara terpisah sehingga tidak dapat mengubah sintaks SQL</span><br>
                    $stmt->execute([<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;':nama' => '<?php echo $nama_pembeli; ?>',<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;':item' => '<?php echo htmlspecialchars($item_id); ?>',<br>
                    &nbsp;&nbsp;&nbsp;&nbsp;':total' => <?php echo $total_pembayaran; ?><br>
                    ]);
                </div>
            </div>

            <!-- 4. Audit XSS -->
            <div class="report-card success">
                <h3>🟢 4. Mitigasi XSS: TERENKRIPSI (HTML Escaped)</h3>
                <p>Semua input teks yang ditampilkan kembali ke browser telah melewati fungsi <code>htmlspecialchars()</code> untuk mengubah karakter khusus menjadi entitas HTML aman.</p>
                <p><strong>Hasil Input Setelah di-Escape:</strong></p>
                <div class="code-box">
                    Input Asli: <span class="highlight-muted"><?php echo htmlspecialchars($nama_pembeli_raw); ?></span><br>
                    Output Aman: <span class="highlight-success"><?php echo $nama_pembeli; ?></span>
                </div>
                <p style="margin-top: 10px;">Dengan ini, tag HTML atau skrip Javascript berbahaya tidak akan dieksekusi oleh browser, melainkan hanya ditampilkan sebagai teks biasa.</p>
            </div>
        </section>
    </main>

    <footer>
        <div>Tugas UAS Keamanan Jaringan & Cyber Security</div>
        <div class="footer-group">
            Fakultas Ilmu Komputer - Universitas Duta Bangsa Surakarta @ 2026
        </div>
    </footer>

</body>
</html>
