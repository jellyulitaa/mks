<?php

$jsonPath = __DIR__ . '/data_sekolah.json';
$jsonRaw  = file_get_contents($jsonPath);
if ($jsonRaw === false) die("Gagal membaca file JSON.");
$records = json_decode($jsonRaw, true);
if (json_last_error() !== JSON_ERROR_NONE) die("Format JSON rusak: " . json_last_error_msg());

$alert = "";

function cekKode(array $records, string $sch, string $pend, string $code): ?string {
    $code = trim($code);
    foreach ($records as $rec) {
        if (($rec['sekolah'] ?? '') !== $sch) continue;

        $lp = $rec['pendamping'] ?? [];
        $lc = $rec['verification_codes'] ?? [];
        $lp = is_array($lp) ? $lp : [$lp];
        $lc = is_array($lc) ? $lc : [$lc];

        foreach ($lp as $i => $p) {
            if ($p !== $pend) continue;

            if (count($lp) === count($lc)) {
                $exp = $lc[$i] ?? null;
                if ($exp !== null && $exp === $code) return $rec['pdf_file'] ?? null;
            } else {
                if (in_array($code, $lc, true)) return $rec['pdf_file'] ?? null;
            }
        }
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === "POST" && ($_POST['action'] ?? "") === "verify_download") {
    $sch  = trim($_POST['school_name'] ?? "");
    $pend = trim($_POST['pendamping_name'] ?? "");
    $kode = trim($_POST['code_input'] ?? "");

    if (!preg_match('/^[0-9]{4}$/', $kode)) {
        $alert = "Kode harus 4 digit.";
    } else {
        $pdf = cekKode($records, $sch, $pend, $kode);
        if ($pdf === null) {
            $alert = "Kode salah atau data tidak cocok.";
        } else {
            $path = __DIR__ . "/pdf_files/" . basename($pdf);
            if (!is_file($path)) {
                $alert = "PDF tidak ditemukan. Hubungi panitia.";
            } else {
                if (ob_get_length()) ob_end_clean();
                header("Content-Type: application/pdf");
                header("Content-Disposition: attachment; filename=\"" . basename($pdf) . "\"");
                header("Content-Length: " . filesize($path));
                header("Cache-Control: must-revalidate");
                readfile($path);
                exit;
            }
        }
    }
}

$perSekolah = [];
foreach ($records as $row) {
    $nm = $row['sekolah'] ?? "";
    if ($nm === "") continue;
    if (!isset($perSekolah[$nm])) {
        $perSekolah[$nm] = ["pdf" => $row['pdf_file'] ?? "", "pend" => []];
    }
    $p = $row['pendamping'] ?? [];
    $p = is_array($p) ? $p : [$p];
    foreach ($p as $x) $perSekolah[$nm]["pend"][] = $x;
}
ksort($perSekolah);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Peserta Bebras 2025</title>
<style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        margin: 0;
        padding: 0;
        background: #f5f7ef;
        color: #333;
    }
    h1 {
        text-align: center;
        margin: 30px 0;
        color: #4a6c48;
    }
    .container {
        max-width: 900px;
        margin: auto;
        padding: 0 20px 40px;
    }
    .box {
        border: 1px solid #c8d3b5;
        padding: 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        background: #ffffff;
        box-shadow: 0 3px 6px rgba(0,0,0,0.05);
        transition: transform 0.2s;
    }
    .box:hover {
        transform: translateY(-2px);
    }
    .err {
        background: #f8d7da;
        padding: 12px;
        border: 1px solid #d88a90;
        margin-bottom: 20px;
        color: #7a1f27;
        border-radius: 6px;
    }
    .btn-download {
        padding: 6px 12px;
        cursor: pointer;
        background: #7da87b;
        border: none;
        border-radius: 5px;
        color: white;
        font-size: 0.95em;
        transition: background 0.2s;
    }
    .btn-download:hover {
        background: #6b9469;
    }
    ul {
        padding-left: 18px;
        margin-top: 10px;
    }
    li {
        margin-bottom: 8px;
    }
    .overlay {
        display: none;
        position: fixed;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background: rgba(0,0,0,0.35);
        z-index: 99;
    }
    .pop {
        background: #ffffff;
        margin: 8% auto;
        padding: 25px 20px;
        max-width: 380px;
        border-radius: 8px;
        border: 1px solid #c9c9c9;
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }
    .close {
        float: right;
        font-size: 22px;
        cursor: pointer;
        color: #444;
    }
    .close:hover {
        color: #000;
    }
    .err-small {
        color: #7a1f27;
        font-size: 0.9em;
        margin-bottom: 10px;
    }
    input[type=text] {
        width: 100%;
        padding: 8px;
        margin-bottom: 12px;
        border: 1px solid #bcd0b8;
        border-radius: 5px;
        box-sizing: border-box;
    }
    input[type=text]:focus {
        border-color: #7da87b;
        outline: none;
    }
    .btn-submit {
        width: 100%;
        padding: 8px;
        font-size: 1em;
        background: #7da87b;
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: background 0.2s;
    }
    .btn-submit:hover {
        background: #6b9469;
    }
</style>
</head>
<body>

<h1>Daftar Peserta Bebras Challenge 2025</h1>

<div class="container">
<?php if ($alert !== ""): ?>
    <div class="err"><?= htmlspecialchars($alert) ?></div>
<?php endif; ?>

<?php foreach ($perSekolah as $namasek => $blk): ?>
<div class="box">
    <h3><?= htmlspecialchars($namasek) ?></h3>
    <ul>
        <?php foreach ($blk["pend"] as $p): ?>
        <li>
            <b>Pendamping:</b> <?= htmlspecialchars($p) ?>
            <button class="btn-download" data-sch="<?= htmlspecialchars($namasek) ?>" data-p="<?= htmlspecialchars($p) ?>">Download PDF</button>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endforeach; ?>
</div>

<div id="modal" class="overlay">
    <div class="pop">
        <span class="close">&#10006;</span>
        <h3>Verifikasi Unduhan</h3>
        <p id="tampilPendamping"></p>
        <p>Masukkan 4 digit terakhir nomor pendamping.</p>
        <form id="formVerif" method="post">
            <input type="hidden" name="action" value="verify_download">
            <input type="hidden" id="fSek" name="school_name">
            <input type="hidden" id="fPend" name="pendamping_name">
            <input type="text" id="kode" name="code_input" maxlength="4" placeholder="XXXX">
            <div id="clErr" class="err-small"></div>
            <button type="submit" class="btn-submit">Verifikasi & Unduh</button>
        </form>
    </div>
</div>

<script>
const modal=document.getElementById("modal");
const closeBtn=document.querySelector(".close");
const err=document.getElementById("clErr");

// Tombol download sekolah
document.querySelectorAll(".btn-download").forEach(b=>{
    b.onclick=()=>{
        document.getElementById("fSek").value=b.dataset.sch;
        document.getElementById("fPend").value=b.dataset.p;
        document.getElementById("tampilPendamping").textContent="Pendamping: "+b.dataset.p;
        document.getElementById("kode").value="";
        err.textContent="";
        modal.style.display="block";
    };
});

closeBtn.onclick=()=>modal.style.display="none";
window.onclick=e=>{if(e.target===modal)modal.style.display="none"};

document.getElementById("formVerif").addEventListener("submit",e=>{
    let v=document.getElementById("kode").value.trim();
    err.textContent="";
    if(!/^[0-9]{4}$/.test(v)){
        err.textContent="Kode wajib 4 digit angka.";
        e.preventDefault();
    }
});
</script>

</body>
</html>
