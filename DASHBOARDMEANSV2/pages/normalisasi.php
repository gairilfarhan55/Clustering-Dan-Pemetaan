<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

/* =========================
   DAFTAR VARIABEL
========================= */
$all_variables = [
    'rasio_bayi_normal' => ['label' => 'Rasio Bayi Normal', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_ibu_normal' => ['label' => 'Rasio Ibu Normal', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_bayi_periksa' => ['label' => 'Rasio Bayi Periksa', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_ibu_periksa' => ['label' => 'Rasio Ibu Periksa', 'satuan' => '%', 'tipe' => 'rasio'],

    'ptri' => ['label' => 'Puskesmas Tanpa Rawat Inap', 'satuan' => '0/1', 'tipe' => 'biner'],
    'jarak_ptri' => ['label' => 'Jarak PTRI Terdekat', 'satuan' => '', 'tipe' => 'jarak'],

    'pustu' => ['label' => 'Puskesmas Pembantu', 'satuan' => '0/1', 'tipe' => 'biner'],
    'jarak_pustu' => ['label' => 'Jarak PUSTU Terdekat', 'satuan' => '', 'tipe' => 'jarak'],

    'rb' => ['label' => 'Rumah Bersalin', 'satuan' => '0/1', 'tipe' => 'biner'],
    'jarak_rb' => ['label' => 'Jarak Rumah Bersalin', 'satuan' => '', 'tipe' => 'jarak'],

    'posyandu' => ['label' => 'Jumlah Posyandu', 'satuan' => 'unit', 'tipe' => 'jumlah']
];

/* =========================
   FORMAT ANGKA TAMPIL 6 DIGIT
   Dipakai untuk data hasil normalisasi (0-1)
========================= */
function tampil_angka($value){
    if(!is_numeric($value)){
        return htmlspecialchars($value);
    }

    return number_format((float)$value, 6, '.', '');
}

/* =========================
   FORMAT TAMPILAN DATA AWAL
   Sesuai tipe variabel (biner/rasio/jarak/jumlah)
========================= */
function tampil_nilai_awal($value, $tipe){
    if($tipe == 'rasio'){
        return $value . '%';
    }

    return $value;
}

/* =========================
   FUNGSI NORMALISASI MINMAX (KOMBINASI)
   Rasio & Posyandu = Benefit -> (x - min) / (max - min)
   Jarak            = Cost    -> (max - x) / (max - min)
========================= */
function normalisasi_minmax($data, $rasio_cols, $jarak_cols, $posyandu_cols){
    $data_norm = $data;

    foreach($rasio_cols as $col){
        if(isset($data_norm[0][$col])){
            $values = array_column($data_norm, $col);
            $min_val = min($values);
            $max_val = max($values);

            if($max_val - $min_val == 0){
                foreach($data_norm as &$row){
                    $row[$col] = 1.0;
                }
                unset($row);
            } else {
                foreach($data_norm as &$row){
                    $row[$col] = ($row[$col] - $min_val) / ($max_val - $min_val);
                }
                unset($row);
            }
        }
    }

    foreach($jarak_cols as $col){
        if(isset($data_norm[0][$col])){
            $values = array_column($data_norm, $col);
            $min_val = min($values);
            $max_val = max($values);

            if($max_val - $min_val == 0){
                foreach($data_norm as &$row){
                    $row[$col] = 0.0;
                }
                unset($row);
            } else {
                foreach($data_norm as &$row){
                    if($row[$col] == 0){
                        $row[$col] = 0.0;
                    } else {
                        $row[$col] = ($max_val - $row[$col]) / ($max_val - $min_val);
                    }
                }
                unset($row);
            }
        }
    }

    foreach($posyandu_cols as $col){
        if(isset($data_norm[0][$col])){
            $values = array_column($data_norm, $col);
            $min_val = min($values);
            $max_val = max($values);

            if($max_val - $min_val == 0){
                foreach($data_norm as &$row){
                    $row[$col] = 1.0;
                }
                unset($row);
            } else {
                foreach($data_norm as &$row){
                    $row[$col] = ($row[$col] - $min_val) / ($max_val - $min_val);
                }
                unset($row);
            }
        }
    }

    return $data_norm;
}

/* =========================
   AMBIL DATA DARI PREPROCESSING
========================= */
$processed_data = $_SESSION['processed_data'] ?? [];
$selected_variables = $_SESSION['processed_variables'] ?? [];

$belum_memilih_variabel = empty($selected_variables) || empty($processed_data);

/* =========================
   VALIDASI AKSES NORMALISASI
========================= */
if($belum_memilih_variabel){
    unset($_SESSION['metode_norm']);
    unset($_SESSION['normalisasi_diproses']);
    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);

    $_SESSION['error_message'] = "Silakan lakukan preprocessing terlebih dahulu sebelum masuk ke tahap normalisasi.";
    header("Location: preprocessing.php");
    exit();
}

/* =========================
   SET METODE (Data Awal / MinMax)
========================= */
$daftar_metode_valid = ['awal', 'minmax'];

if(!isset($_SESSION['metode_norm'])){
    $_SESSION['metode_norm'] = '';
}

if(isset($_GET['metode'])){

    if($belum_memilih_variabel){
        $_SESSION['error_message'] = "Silakan pilih variabel terlebih dahulu pada halaman preprocessing.";
        header("Location: normalisasi.php");
        exit();
    }

    $metode_dipilih = $_GET['metode'];

    if(!in_array($metode_dipilih, $daftar_metode_valid)){
        $_SESSION['error_message'] = "Metode tidak valid.";
        header("Location: normalisasi.php");
        exit();
    }

    $_SESSION['metode_norm'] = $metode_dipilih;
    $_SESSION['normalisasi_diproses'] = true;

    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);

    if($metode_dipilih == 'awal'){
        $_SESSION['success_message'] = "Berhasil memilih Data Awal (tanpa normalisasi).";
    } elseif($metode_dipilih == 'minmax'){
        $_SESSION['success_message'] = "Berhasil memilih Normalisasi MinMax.";
    }

    header("Location: normalisasi.php");
    exit();
}

$normalisasi_diproses = (
    isset($_SESSION['normalisasi_diproses']) &&
    $_SESSION['normalisasi_diproses'] === true &&
    !empty($_SESSION['metode_norm']) &&
    in_array($_SESSION['metode_norm'], $daftar_metode_valid)
);

/* =========================
   KELOMPOK VARIABEL (dipakai untuk MinMax)
========================= */
$rasio_cols = [
    'rasio_bayi_normal',
    'rasio_ibu_normal',
    'rasio_bayi_periksa',
    'rasio_ibu_periksa'
];

$jarak_cols = [
    'jarak_ptri',
    'jarak_pustu',
    'jarak_rb'
];

$posyandu_cols = [
    'posyandu'
];

$rasio_cols = array_values(array_intersect($rasio_cols, $selected_variables));
$jarak_cols = array_values(array_intersect($jarak_cols, $selected_variables));
$posyandu_cols = array_values(array_intersect($posyandu_cols, $selected_variables));

$data_norm = [];

if(!$belum_memilih_variabel && $normalisasi_diproses){

    if($_SESSION['metode_norm'] == 'awal'){

        /* Data Awal: tidak diubah sama sekali, dipakai apa adanya */
        $data_norm = $processed_data;

    } elseif($_SESSION['metode_norm'] == 'minmax'){

        $data_norm = normalisasi_minmax(
            $processed_data,
            $rasio_cols,
            $jarak_cols,
            $posyandu_cols
        );

    }

    /*
       PENTING:
       Tidak memakai round() di sini.
       Jadi nilai asli tetap disimpan ke session.
       Tampilan saja yang diformat (tampil_angka / tampil_nilai_awal).
    */

    $_SESSION['data_normalisasi'] = $data_norm;
    $_SESSION['normalisasi_variables'] = $selected_variables;
    $_SESSION['metode_normalisasi_terpakai'] = $_SESSION['metode_norm'];

} elseif(!$belum_memilih_variabel && !$normalisasi_diproses){

    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);
}

$normalisasi_siap = (
    !$belum_memilih_variabel &&
    $normalisasi_diproses &&
    !empty($data_norm) &&
    !empty($_SESSION['data_normalisasi']) &&
    !empty($_SESSION['normalisasi_variables'])
);

/* =========================
   LABEL METODE
========================= */
$label_metode = 'Belum Dipilih';

if($_SESSION['metode_norm'] == 'awal'){
    $label_metode = 'Data Awal (Tanpa Normalisasi)';
} elseif($_SESSION['metode_norm'] == 'minmax'){
    $label_metode = 'Normalisasi MinMax';
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<style>
/* =========================
   ALERT DISMISSIBLE
   Samakan dengan halaman Preprocessing / K-Means
========================= */
.alert-dismissible {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.alert-dismissible span {
    flex: 1;
}

.alert-close {
    width: 24px;
    height: 24px;

    border: none;
    border-radius: 50%;

    background: transparent;
    color: inherit;

    font-size: 18px;
    font-weight: 800;
    line-height: 1;

    cursor: pointer;

    display: flex;
    align-items: center;
    justify-content: center;
}

.alert-close:hover {
    background: rgba(0,0,0,0.08);
}

/* =========================
   MENU 2 PILIHAN PENUH
   Khusus halaman normalisasi (hanya 2 opsi),
   tidak memengaruhi crud-menu di halaman lain
========================= */
.crud-menu-2col {
    display: flex !important;
    gap: 16px;
}

.crud-menu-2col .menu-card {
    flex: 1 1 0 !important;
    width: auto !important;
}

@media (max-width: 700px){
    .crud-menu-2col {
        flex-direction: column;
    }
}
</style>

<div class="main-content">

    <div id="pageAlertContainer"></div>

    <?php if(isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible">
            <span><?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';">
                ×
            </button>
        </div>
    <?php endif; ?>

    <?php if(isset($_SESSION['error_message'])): ?>
        <div class="alert alert-error alert-dismissible">
            <span><?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';">
                ×
            </button>
        </div>
    <?php endif; ?>

    <?php if(!$belum_memilih_variabel): ?>
    <div class="crud-menu-wrapper">
        <div class="crud-menu crud-menu-2col">

            <a href="normalisasi.php?metode=awal"
               class="menu-card <?= ($_SESSION['metode_norm'] == 'awal') ? 'active' : ''; ?>">

                <div class="menu-info">
                    <h3>Data Awal</h3>
                </div>

                <div class="menu-icon">
                    <i class="fas fa-table"></i>
                </div>
            </a>

            <a href="normalisasi.php?metode=minmax"
               class="menu-card <?= ($_SESSION['metode_norm'] == 'minmax') ? 'active' : ''; ?>">

                <div class="menu-info">
                    <h3>Normalisasi MinMax</h3>
                </div>

                <div class="menu-icon">
                    <i class="fas fa-code-branch"></i>
                </div>
            </a>

        </div>
    </div>
    <?php endif; ?>

    <div class="data-panel">

        <?php if($belum_memilih_variabel): ?>

            <div class="empty-data">
                Silakan pilih variabel terlebih dahulu pada halaman preprocessing.
            </div>

            <a href="preprocessing.php" class="next-btn">
                <span class="arrow">←</span>
                <span class="text">Ke Preprocessing</span>
            </a>

        <?php elseif(!$normalisasi_diproses): ?>

            <div class="empty-data">
                Silakan pilih Data Awal atau Normalisasi MinMax terlebih dahulu.
            </div>

        <?php else: ?>

            <div id="hasilNormalisasi">

            <div class="data-header">

                <h2><?= htmlspecialchars($label_metode); ?></h2>

                <div class="header-action">

                    <button type="button" id="btnInfo" class="btn-info">
                        Informasi
                    </button>

                    <input type="text" id="searchDesa" placeholder="Cari nama desa...">

                </div>

            </div>

            <div id="infoPopup" class="info-popup" style="display:none;">
                <h3>Informasi Normalisasi Data</h3>

                <p>
                    1. Menu <strong>Data Awal</strong> menampilkan data hasil preprocessing apa adanya,
                    tanpa proses normalisasi. Data ini tetap bisa disimpan dan dilanjutkan ke proses K-Means.
                </p>

                <p>
                    2. Menu <strong>Normalisasi MinMax</strong> mengubah seluruh variabel ke rentang
                    <strong>0 sampai 1</strong>. Variabel rasio dan jumlah posyandu dihitung sebagai
                    <strong>benefit</strong> dengan rumus <strong>(x - min) / (max - min)</strong>,
                    sedangkan variabel jarak dihitung sebagai <strong>cost</strong> dengan rumus
                    <strong>(max - x) / (max - min)</strong>.
                </p>

                <p>
                    3. Pada hasil Normalisasi MinMax, semakin nilai mendekati <strong>1</strong>,
                    maka semakin baik kondisinya.
                </p>
            </div>

            <div class="table-wrapper">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Desa</th>

                            <?php foreach($selected_variables as $var_key): ?>
                                <?php if(isset($all_variables[$var_key])): ?>
                                    <th><?= $all_variables[$var_key]['label']; ?></th>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; foreach($data_norm as $data): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <strong><?= htmlspecialchars($data['desa']); ?></strong>
                                </td>

                                <?php foreach($selected_variables as $var_key): ?>
                                    <?php
                                    $value = $data[$var_key] ?? 0;
                                    $tipe = $all_variables[$var_key]['tipe'] ?? '';
                                    ?>

                                    <td>
                                        <?php if($_SESSION['metode_norm'] == 'awal'): ?>
                                            <?= tampil_nilai_awal($value, $tipe); ?>
                                        <?php else: ?>
                                            <?= tampil_angka($value); ?>
                                        <?php endif; ?>
                                    </td>

                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if($normalisasi_siap): ?>
                <a href="kmeans.php" class="next-btn">
                    <span class="arrow">→</span>
                    <span class="text">Lanjut Ke K-Means</span>
                </a>
            <?php else: ?>
                <div class="empty-data">
                    Data belum siap. Silakan pilih Data Awal atau Normalisasi MinMax terlebih dahulu.
                </div>
            <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</div>

<script>

const normalisasiReady = <?= json_encode($normalisasi_siap); ?>;

function showNormalisasiAlert(message){
    const container = document.getElementById('pageAlertContainer');
    if(!container){
        alert(message);
        return;
    }

    container.innerHTML = `
        <div class="alert alert-error alert-dismissible">
            <span>${message}</span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none';">
                ×
            </button>
        </div>
    `;

    container.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

document.querySelectorAll('a[href*="kmeans.php"]').forEach(function(link){
    link.addEventListener('click', function(e){
        if(!normalisasiReady){
            e.preventDefault();
            showNormalisasiAlert('Silakan pilih Data Awal atau Normalisasi MinMax terlebih dahulu.');
        }
    });
});

const searchInput = document.getElementById('searchDesa');

if(searchInput){
    searchInput.addEventListener('keyup', function(){
        const keyword = this.value.toLowerCase();
        const rows = document.querySelectorAll('#dataTable tbody tr');

        rows.forEach(function(row){
            if(row.cells && row.cells[1]){
                const desa = row.cells[1].textContent.toLowerCase();
                row.style.display = desa.includes(keyword) ? '' : 'none';
            }
        });
    });
}

const btnInfo = document.getElementById('btnInfo');
const infoPopup = document.getElementById('infoPopup');

if(btnInfo && infoPopup){
    btnInfo.addEventListener('click', function(){
        const isVisible = infoPopup.style.display === 'block';
        infoPopup.style.display = isVisible ? 'none' : 'block';
    });

    document.addEventListener('click', function(e){
        if(!btnInfo.contains(e.target) && !infoPopup.contains(e.target)){
            infoPopup.style.display = 'none';
        }
    });
}
</script>

<?php include '../includes/footer.php'; ?>