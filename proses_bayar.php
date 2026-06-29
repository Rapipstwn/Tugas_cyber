<?php
// Ambil input dari form secara langsung tanpa sanitasi (Rentan SQLi & XSS)
$nama_pembeli = isset($_POST['nama_pembeli']) ? $_POST['nama_pembeli'] : '';
$alamat = isset($_POST['alamat']) ? $_POST['alamat'] : '';
$item = isset($_POST['item']) ? $_POST['item'] : '';
$kuantitas = isset($_POST['kuantitas']) ? intval($_POST['kuantitas']) : 1;

// Rentan Parameter Tampering: Mempercayai harga langsung dari kiriman client-side
$harga_client = isset($_POST['harga']) ? floatval($_POST['harga']) : 0;
$total_pembayaran = $harga_client * $kuantitas;

// Daftar harga barang asli di server untuk analisis perbandingan celah
$harga_asli_db = [
    "CyberSec Pro Keyboard" => 1500000,
    "SecureMouse Elite" => 750000,
    "Encrypted SSD 1TB" => 1200000
];

$harga_asli = isset($harga_asli_db[$item]) ? $harga_asli_db[$item] : 0;
$total_seharusnya = $harga_asli * $kuantitas;
$is_tampered = ($harga_client !== $harga_asli);
$kerugian = $total_seharusnya - $total_pembayaran;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SecurePay Demo - Status Transaksi (Rentan)</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&family=Space+Grotesk:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0b0f19;
            --card-bg: rgba(17, 24, 39, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --primary: #c084fc;
            --accent-red: #ef4444;
            --accent-green: #10b981;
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
                radial-gradient(at 0% 0%, rgba(239, 68, 68, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(192, 132, 252, 0.1) 0px, transparent 50%);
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
            color: var(--accent-red);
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
            color: var(--accent-red);
        }

        .receipt-label {
            color: var(--text-muted);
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

        .report-card.danger {
            border-left: 4px solid var(--accent-red);
        }

        .report-card.warning {
            border-left: 4px solid var(--accent-warning);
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

        .highlight-danger {
            color: #f87171;
            font-weight: bold;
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

        .btn-secure {
            background: linear-gradient(135deg, var(--accent-green), #059669);
            color: white;
            border: none;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .btn-secure:hover {
            background: linear-gradient(135deg, #059669, #047857);
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.5);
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
            🔴 SecurePay Demo - Status (Rentan)
        </div>
        <div style="font-size: 0.9rem; color: var(--text-muted);">
            Proses Lokal: <code>localhost:8000/proses_bayar.php</code>
        </div>
    </header>

    <main>
        <!-- Tampilan Kuitansi / Struk Pembayaran -->
        <section class="card">
            <h2>📄 Kuitansi Pembayaran</h2>
            <div class="receipt">
                <div class="receipt-header">
                    <h3 style="font-weight: 600; color: var(--text-main);">E-COMMERCE DEMO</h3>
                    <p style="font-size: 0.8rem; margin-top: 4px;">Status Pembayaran: <span style="color: var(--accent-green); font-weight: bold;">SUKSES</span></p>
                </div>
                
                <!-- XSS Vulnerability: Nilai nama pembeli dicetak langsung tanpa htmlspecialchars -->
                <div class="receipt-row">
                    <span class="receipt-label">Nama Pembeli:</span>
                    <span><?php echo $nama_pembeli; ?></span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Alamat:</span>
                    <span><?php echo htmlspecialchars($alamat); ?></span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Barang:</span>
                    <span><?php echo htmlspecialchars($item); ?></span>
                </div>

                <div class="receipt-row">
                    <span class="receipt-label">Harga Satuan:</span>
                    <span>Rp <?php echo number_format($harga_client, 0, ',', '.'); ?></span>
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
                <a href="index.html" class="btn-nav">⬅️ Kembali ke Form Rentan</a>
                <a href="index_aman.html" class="btn-nav btn-secure">🛡️ Pindah ke Versi Aman</a>
            </div>
        </section>

        <!-- Laporan Analisis Keamanan Backend -->
        <section class="report-section">
            <h2 style="color: var(--accent-red); border-bottom: 1px solid var(--border-color); padding-bottom: 10px; font-family: 'Space Grotesk', sans-serif;">
                🔍 Laporan Kerentanan Keamanan
            </h2>

            <!-- 1. Analisis Parameter Tampering -->
            <?php if ($is_tampered): ?>
                <div class="report-card danger">
                    <h3>🚨 1. Parameter Tampering BERHASIL!</h3>
                    <p>Sistem menerima harga yang dikirim dari browser (client) tanpa melakukan pengecekan ulang di server.</p>
                    <div style="background: rgba(239, 68, 68, 0.08); padding: 12px; border-radius: 8px; border: 1px solid var(--accent-red); margin-bottom: 10px; font-size: 0.9rem;">
                        <strong>Detail Manipulasi:</strong><br>
                        • Harga Asli: Rp <?php echo number_format($harga_asli, 0, ',', '.'); ?><br>
                        • Harga yang Dibayar: Rp <?php echo number_format($harga_client, 0, ',', '.'); ?><br>
                        • <span class="highlight-danger">Kerugian Penjual: Rp <?php echo number_format($kerugian, 0, ',', '.'); ?>!</span>
                    </div>
                    <p><strong>Penyebab Kode Rentan:</strong></p>
                    <div class="code-box">
                        $harga_client = <span class="highlight-danger">$_POST['harga']</span>; <span style="color: #6b7280;">// Membaca input hidden langsung</span><br>
                        $total = $harga_client * $kuantitas;
                    </div>
                </div>
            <?php else: ?>
                <div class="report-card warning">
                    <h3>⚠️ 1. Celah Parameter Tampering Aktif</h3>
                    <p>Kali ini Anda membayar dengan harga normal (Rp <?php echo number_format($harga_client, 0, ',', '.'); ?>). Namun, sistem ini tetap rentan karena server mempercayai data harga yang dikirimkan dari browser tanpa validasi database server-side.</p>
                </div>
            <?php endif; ?>

            <!-- 2. Analisis SQL Injection -->
            <div class="report-card danger">
                <h3>🚨 2. Celah SQL Injection Terdeteksi</h3>
                <p>Input dari parameter form (seperti Nama Pembeli) dimasukkan langsung ke dalam query database string tanpa menggunakan Prepared Statements.</p>
                <p><strong>Query Rentan yang Terbentuk:</strong></p>
                <div class="code-box">
                    INSERT INTO transaksi (nama, item, total) VALUES ('<span class="highlight-danger"><?php echo htmlspecialchars($nama_pembeli); ?></span>', '<?php echo htmlspecialchars($item); ?>', <?php echo $total_pembayaran; ?>);
                </div>
                <p style="margin-top: 10px;">Jika penyerang memasukkan kutip satu (<code>'</code>), mereka dapat mengubah struktur sintaks query SQL dan memanipulasi database.</p>
            </div>

            <!-- 3. Analisis XSS -->
            <div class="report-card danger">
                <h3>🚨 3. Celah Cross-Site Scripting (XSS)</h3>
                <p>Nama Pembeli yang dimasukkan ditampilkan kembali ke halaman struk tanpa dibungkus fungsi sanitasi keluaran (output encoding) seperti <code>htmlspecialchars()</code>.</p>
                <p><strong>Kode Rentan di HTML:</strong></p>
                <div class="code-box">
                    &lt;span&gt;<span class="highlight-danger">&lt;?php echo $nama_pembeli; ?&gt;</span>&lt;/span&gt;
                </div>
                <p style="margin-top: 10px;">Jika Nama Pembeli mengandung skrip javascript (misalnya tag <code>&lt;script&gt;</code>), skrip tersebut akan dieksekusi secara otomatis di browser pengguna.</p>
            </div>

            <!-- 4. Analisis CSRF -->
            <div class="report-card danger">
                <h3>🚨 4. Tanpa Proteksi CSRF (Cross-Site Request Forgery)</h3>
                <p>Tidak ada token verifikasi yang memastikan request ini benar-benar dipicu secara sukarela oleh pengguna di halaman checkout. Penyerang dapat membuat halaman jebakan yang secara otomatis mengirim request POST ke server ini atas nama pengguna lain yang sedang login.</p>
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
