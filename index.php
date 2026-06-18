<?php
namespace CoffeeShopSystem;

interface OrderInterface {
    public function hitungTotal();
}

trait VoucherTrait {
    public function gunakanVoucher($kode, $total) {
        if ($kode === "123456") {
            return [
                'potongan' => 1500,
                'status' => "123456 (Diskon Rp 1.500)"
            ];
        }
        return ['potongan' => 0, 'status' => $kode ? "$kode (Tidak Valid)" : "Tidak Ada"];
    }
}

abstract class Menu {
    protected $namaMenu;
    protected $harga;

    const PAJAK = 0.1;

    public function __construct($namaMenu, $harga) {
        $this->namaMenu = $namaMenu;
        $this->harga = $harga;
    }

    abstract public function getSpesifikasi();

    public function getNamaMenu() { return $this->namaMenu; }
    public function getHarga() { return $this->harga; }

    public function __destruct() {
    }
}

class Kopi extends Menu {
    private $ukuran;

    public function __construct($namaMenu, $harga, $ukuran) {
        parent::__construct($namaMenu, $harga);
        $this->ukuran = $ukuran;
    }

    public function getSpesifikasi() {
        return "Ukuran: " . $this->ukuran;
    }
    public function getUkuran() { return $this->ukuran; }
}

class NonKopi extends Menu {
    private $rasa;

    public function __construct($namaMenu, $harga, $rasa) {
        parent::__construct($namaMenu, $harga);
        $this->rasa = $rasa;
    }

    public function getSpesifikasi() {
        return "Rasa: " . $this->rasa;
    }
}

class User {
    private $nama;
    private $poinMember = 0;

    public static $minimalPoin = 1;

    public function __construct($nama) {
        $this->nama = $nama;
    }

    public function tambahPoin() {
        $this->poinMember += self::$minimalPoin;
    }

    public function tambahPoinBerdasarkanHarga($hargaBase) {
        if ($hargaBase >= 20000) {
            $this->poinMember += 2;
        } else if ($hargaBase >= 10000) {
            $this->poinMember += 1;
        }
    }

    public function getNama() { return $this->nama; }
    public function getPoin() { return $this->poinMember; }
}

class Pesanan implements OrderInterface {
    use VoucherTrait;

    private $user;
    private $menuObj;
    private $totalHarga;
    private $voucherStatus;

    public function __construct(User $user, Menu $menuObj) {
        $this->user = $user;
        $this->menuObj = $menuObj;
    }

    public function tambahPesanan($kodeVoucher) {
        $hargaAwal = $this->menuObj->getHarga();
        $vouchData = $this->gunakanVoucher($kodeVoucher, $hargaAwal);
        
        $this->totalHarga = $hargaAwal - $vouchData['potongan'];
        if ($this->totalHarga < 0) $this->totalHarga = 0;
        
        $this->voucherStatus = $vouchData['status'];
        $this->user->tambahPoinBerdasarkanHarga($hargaAwal);
    }

    public function hitungTotal() {
        return $this->totalHarga;
    }

    public function getSummary() {
        return [
            'nama' => $this->user->getNama(),
            'menu' => $this->menuObj->getNamaMenu(),
            'hargaAwal' => $this->menuObj->getHarga(),
            'totalBayar' => $this->hitungTotal(),
            'voucher' => $this->voucherStatus,
            'poin' => $this->user->getPoin()
        ];
    }
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['riwayat'])) {
    $_SESSION['riwayat'] = [];
}

$summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $namaInput   = $_POST['nama'] ?? 'Pelanggan';
    $tipeMenu    = $_POST['menu'] ?? 'Kopi';
    $rasaInput   = $_POST['rasa'] ?? 'Americano';
    $ukuranInput = $_POST['ukuran'] ?? 'Reguler';
    $voucherInput= $_POST['voucher'] ?? '';

    $hargaBase = 15000;
    if ($rasaInput === 'Latte') $hargaBase = 18000;
    if ($rasaInput === 'Matcha') $hargaBase = 21000;
    if ($rasaInput === 'Chocolate') $hargaBase = 19000;
    if ($ukuranInput === 'Small') $hargaBase -= 2000;

    if ($tipeMenu === 'Kopi') {
        $objMenu = new Kopi($rasaInput, $hargaBase, $ukuranInput);
    } else {
        $objMenu = new NonKopi($rasaInput, $hargaBase, $rasaInput);
    }

    $objUser = new User($namaInput);
    $objPesanan = new Pesanan($objUser, $objMenu);
    $objPesanan->tambahPesanan($voucherInput);

    $summary = $objPesanan->getSummary();

    date_default_timezone_set('Asia/Jakarta');
    $_SESSION['riwayat'][] = [
        'waktu' => date('H:i:s'),
        'rasa' => $rasaInput,
        'total' => $summary['totalBayar']
    ];
}

if (isset($_POST['reset_riwayat'])) {
    $_SESSION['riwayat'] = [];
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Coffee System Modern UI</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 20px;
            color: #333;
        }
        .container {
            display: flex;
            max-width: 900px;
            margin: 0 auto;
            gap: 20px;
        }
        .left-panel {
            flex: 1;
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        .right-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .box {
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
        }
        h3 {
            margin-top: 0;
            border-bottom: 2px solid #333;
            padding-bottom: 5px;
        }
        .form-group {
            margin-bottom: 12px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 6px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 3px;
        }
        .btn {
            background-color: #1a1a1a;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            width: 100%;
        }
        .btn:hover { background-color: #333; }
        .btn-reset {
            background-color: #b22222;
            margin-top: 10px;
        }
        .summary-item {
            margin-bottom: 6px;
            font-size: 14px;
        }
        .summary-item span {
            font-weight: bold;
        }
        .riwayat-item {
            font-family: monospace;
            font-size: 13px;
            padding: 4px 0;
            border-bottom: 1px dashed #ddd;
        }
    </style>
</head>
<body>

<h2 style="text-align: center;">KopiNesia Coffee System Modern UI</h2>

<div class="container">
    <div class="left-panel">
        <h3>Form Pemesanan</h3>
        <form action="" method="POST">
            <div class="form-group">
                <label>Nama Customer</label>
                <input type="text" name="nama" required placeholder="Masukkan nama...">
            </div>
            <div class="form-group">
                <label>Menu</label>
                <select name="menu" id="menu" onchange="updateRasa()">
                    <option value="Kopi">Kopi</option>
                    <option value="NonKopi">NonKopi</option>
                </select>
            </div>
            <div class="form-group">
                <label>Rasa</label>
                <select name="rasa" id="rasa">
                    </select>
            </div>
            <div class="form-group">
                <label>Ukuran</label>
                <select name="ukuran">
                    <option value="Reguler">Reguler</option>
                    <option value="Small">Small</option>
                </select>
            </div>
            <div class="form-group">
                <label>Voucher (Opsional)</label>
                <input type="text" name="voucher" placeholder="Contoh: 123456">
            </div>
            <button type="submit" name="submit" class="btn">Order Now</button>
        </form>
    </div>

    <div class="right-panel">
        <div class="box">
            <h3>Order Summary</h3>
            <?php if ($summary): ?>
                <div class="summary-item">Nama: <span><?= htmlspecialchars($summary['nama']) ?></span></div>
                <div class="summary-item">Menu: <span><?= htmlspecialchars($summary['menu']) ?></span></div>
                <div class="summary-item">Harga Awal: <span>Rp <?= number_format($summary['hargaAwal'], 0, ',', '.') ?></span></div>
                <div class="summary-item">Total Bayar: <span>Rp <?= number_format($summary['totalBayar'], 0, ',', '.') ?></span></div>
                <div class="summary-item">Voucher: <span><?= htmlspecialchars($summary['voucher']) ?></span></div>
                <div class="summary-item">Poin: <span><?= htmlspecialchars($summary['poin']) ?></span></div>
            <?php else: ?>
                <p style="color: #777; font-size: 13px;">Belum ada pesanan yang diproses.</p>
            <?php endif; ?>
        </div>

        <div class="box">
            <h3>Riwayat Transaksi</h3>
            <?php if (!empty($_SESSION['riwayat'])): ?>
                <?php foreach (array_reverse($_SESSION['riwayat']) as $row): ?>
                    <div class="riwayat-item">
                        <?= $row['waktu'] ?> - <?= htmlspecialchars($row['rasa']) ?> - Rp <?= number_format($row['total'], 0, ',', '.') ?>
                    </div>
                <?php endforeach; ?>
                <form action="" method="POST">
                    <button type="submit" name="reset_riwayat" class="btn btn-reset">Clear History</button>
                </form>
            <?php else: ?>
                <p style="color: #777; font-size: 13px;">Belum ada riwayat transaksi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function updateRasa() {
        const menuSelect = document.getElementById('menu');
        const rasaSelect = document.getElementById('rasa');
        const pilihanMenu = menuSelect.value;
        
        rasaSelect.innerHTML = '';

        let opsiRasa = [];
        if (pilihanMenu === 'Kopi') {
            opsiRasa = [
                { value: 'Americano', text: 'Americano'},
                { value: 'Latte', text: 'Latte'}
            ];
        } else if (pilihanMenu === 'NonKopi') {
            opsiRasa = [
                { value: 'Matcha', text: 'Matcha'},
                { value: 'Chocolate', text: 'Chocolate'}
            ];
        }

        opsiRasa.forEach(function(item) {
            const option = document.createElement('option');
            option.value = item.value;
            option.text = item.text;
            rasaSelect.appendChild(option);
        });
    }

    document.addEventListener("DOMContentLoaded", updateRasa);
</script>
</body>
</html>