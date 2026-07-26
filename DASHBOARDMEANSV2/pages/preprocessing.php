<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

$all_variables = [
    'rasio_bayi_normal' => ['label' => 'Rasio Bayi Normal', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_ibu_normal' => ['label' => 'Rasio Ibu Normal', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_bayi_periksa' => ['label' => 'Rasio Bayi Periksa', 'satuan' => '%', 'tipe' => 'rasio'],
    'rasio_ibu_periksa' => ['label' => 'Rasio Ibu Periksa', 'satuan' => '%', 'tipe' => 'rasio'],
    'ptri' => ['label' => 'Puskesmas Tanpa Rawat Inap', 'satuan' => '0/1', 'tipe' => 'biner'],
    'pustu' => ['label' => 'Puskesmas Pembantu', 'satuan' => '0/1', 'tipe' => 'biner'],
    'rb' => ['label' => 'Rumah Bersalin', 'satuan' => '0/1', 'tipe' => 'biner'],
    'posyandu' => ['label' => 'Jumlah Posyandu', 'satuan' => 'unit', 'tipe' => 'jumlah']
];

if(isset($_GET['select_all'])){
    $all_keys = array_keys($all_variables);

    $_SESSION['selected_variables'] = $all_keys;
    $_SESSION['variables_selected'] = true;
    $_SESSION['variables_count'] = count($all_keys);
    $_SESSION['selected_variables_detail'] = $all_variables;

    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);
    unset($_SESSION['data_cluster']);
    unset($_SESSION['cluster_k']);
    unset($_SESSION['cluster_inertia']);
    unset($_SESSION['cluster_iterations']);
    unset($_SESSION['cluster_labels']);
    unset($_SESSION['cluster_variables']);

    $_SESSION['success_message'] = "Berhasil memilih semua variabel.";

    header("Location: preprocessing.php");
    exit();
}

if(isset($_GET['clear_all'])){
    unset($_SESSION['selected_variables']);
    unset($_SESSION['variables_selected']);
    unset($_SESSION['variables_count']);
    unset($_SESSION['selected_variables_detail']);
    unset($_SESSION['processed_data']);
    unset($_SESSION['processed_variables']);
    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);
    unset($_SESSION['data_cluster']);
    unset($_SESSION['cluster_k']);
    unset($_SESSION['cluster_inertia']);
    unset($_SESSION['cluster_iterations']);
    unset($_SESSION['cluster_labels']);
    unset($_SESSION['cluster_variables']);

    $_SESSION['success_message'] = "Semua pilihan variabel berhasil dihapus.";

    header("Location: preprocessing.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['select_variables'])){
    if(isset($_POST['selected_variables']) && !empty($_POST['selected_variables'])){

        $_SESSION['selected_variables'] = $_POST['selected_variables'];
        $_SESSION['variables_selected'] = true;
        $_SESSION['variables_count'] = count($_POST['selected_variables']);

        $selected_detail = [];
        foreach($_POST['selected_variables'] as $var_key){
            if(isset($all_variables[$var_key])){
                $selected_detail[$var_key] = $all_variables[$var_key];
            }
        }

        $_SESSION['selected_variables_detail'] = $selected_detail;

        unset($_SESSION['data_normalisasi']);
        unset($_SESSION['normalisasi_variables']);
        unset($_SESSION['metode_normalisasi_terpakai']);
        unset($_SESSION['data_cluster']);
        unset($_SESSION['cluster_k']);
        unset($_SESSION['cluster_inertia']);
        unset($_SESSION['cluster_iterations']);
        unset($_SESSION['cluster_labels']);
        unset($_SESSION['cluster_variables']);

        $_SESSION['success_message'] = "Berhasil memilih " . count($_POST['selected_variables']) . " variabel.";

    } else {
        $_SESSION['error_message'] = "Silakan pilih minimal 1 variabel.";
    }

    header("Location: preprocessing.php");
    exit();
}

$is_variables_selected = isset($_SESSION['variables_selected']) && $_SESSION['variables_selected'] === true;
$selected_variables = $is_variables_selected ? $_SESSION['selected_variables'] : [];
$processed_data = [];

if($is_variables_selected && !empty($selected_variables)){

    $query = "SELECT * FROM data_kesehatan_desa ORDER BY Desa ASC";
    $result = mysqli_query($conn, $query);

    if($result && mysqli_num_rows($result) > 0){

        while($row = mysqli_fetch_assoc($result)){

            $total_bayi = (int)($row['Total_Bayi_0_59_Bulan'] ?? 0);
            $bayi_normal = (int)($row['Bayi_Gizi_Normal'] ?? 0);
            $total_ibu = (int)($row['Total_Ibu_Hamil'] ?? 0);
            $ibu_normal = (int)($row['Ibu_Hamil_Kondisi_Normal'] ?? 0);
            $bayi_periksa = (int)($row['Bayi_Periksa_Kesehatan'] ?? 0);
            $ibu_periksa = (int)($row['Ibu_Periksa_Kehamilan_Nifas'] ?? 0);

            $rasio_bayi_normal = ($total_bayi > 0) ? round(($bayi_normal / $total_bayi) * 100, 2) : 100;
            $rasio_ibu_normal = ($total_ibu > 0) ? round(($ibu_normal / $total_ibu) * 100, 2) : 100;
            $rasio_bayi_periksa = ($total_bayi > 0) ? round(($bayi_periksa / $total_bayi) * 100, 2) : 100;
            $rasio_ibu_periksa = ($total_ibu > 0) ? round(($ibu_periksa / $total_ibu) * 100, 2) : 100;

            $ptri = ($row['Ketersediaan_Puskesmas_Tanpa_Rawat_Inap'] == 'Ada') ? 1 : 0;
            $pustu = ($row['Ketersediaan_Puskesmas_Pembantu'] == 'Ada') ? 1 : 0;
            $rb = ($row['Ketersediaan_Rumah_Bersalin'] == 'Ada') ? 1 : 0;

            $data_item = [
                'desa' => $row['Desa']
            ];

            foreach($selected_variables as $var_key){
                switch($var_key){
                    case 'rasio_bayi_normal':
                        $data_item[$var_key] = $rasio_bayi_normal;
                        break;

                    case 'rasio_ibu_normal':
                        $data_item[$var_key] = $rasio_ibu_normal;
                        break;

                    case 'rasio_bayi_periksa':
                        $data_item[$var_key] = $rasio_bayi_periksa;
                        break;

                    case 'rasio_ibu_periksa':
                        $data_item[$var_key] = $rasio_ibu_periksa;
                        break;

                    case 'ptri':
                        $data_item[$var_key] = $ptri;
                        break;

                    case 'pustu':
                        $data_item[$var_key] = $pustu;
                        break;

                    case 'rb':
                        $data_item[$var_key] = $rb;
                        break;

                    case 'posyandu':
                        $data_item[$var_key] = (int)$row['Jumlah_Posyandu'];
                        break;
                }
            }

            $processed_data[] = $data_item;
        }
    }

    $_SESSION['processed_data'] = $processed_data;
    $_SESSION['processed_variables'] = $selected_variables;
}

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM data_kesehatan_desa");
$total_data = mysqli_fetch_assoc($total_query)['total'] ?? 0;

$preprocessing_ready =
    $is_variables_selected &&
    !empty($selected_variables) &&
    !empty($processed_data);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<style>
/* =========================
   ALERT DISMISSIBLE
   Samakan dengan halaman K-Means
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

    <div class="crud-menu-wrapper">
        <div class="crud-menu">

            <div class="menu-card" id="btnManual">
                <div class="menu-info">
                    <h3>Pilih Manual</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-hand-pointer"></i>
                </div>
            </div>

            <a href="preprocessing.php?select_all=1" class="menu-card" onclick="return confirm('Pilih semua variabel?')">
                <div class="menu-info">
                    <h3>Pilih Semua</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-check-double"></i>
                </div>
            </a>

            <a href="preprocessing.php?clear_all=1" class="menu-card" onclick="return confirm('Hapus semua pilihan variabel?')">
                <div class="menu-info">
                    <h3>Hapus Semua</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-times"></i>
                </div>
            </a>

        </div>
    </div>

    <div class="data-panel">

        <div id="formManual" style="display:none;">

            <div class="data-header">
                <h2>Pilih Variabel Manual</h2>
            </div>

            <form method="POST">

                <div class="var-grid">
                    <?php foreach($all_variables as $key => $var): ?>
                        <label class="var-checkbox">
                            <input type="checkbox" name="selected_variables[]" value="<?= $key; ?>" <?= in_array($key, $selected_variables) ? 'checked' : ''; ?>>
                            <span>
                                <?= $var['label']; ?>
                                <small><?= $var['satuan']; ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <button type="submit" name="select_variables" class="btn-primary form-btn">
                            Proses Variabel
                        </button>
                    </div>

                    <div class="form-group">
                        <button type="button" id="btnCancelManual" class="btn-secondary form-btn">
                            Batal
                        </button>
                    </div>
                </div>

            </form>

        </div>

        <?php if($preprocessing_ready): ?>

        <div id="hasilPreprocessing">

        <div class="data-header">
            <h2>Hasil Preprocessing Data</h2>

            <div class="header-action">
                <button type="button" id="btnInfo" class="btn-info">
                    Informasi
                </button>

                <input type="text" id="searchDesa" placeholder="Cari nama desa...">
            </div>
        </div>

<div id="infoPopup" class="info-popup" style="display:none;">
    <h3>Informasi Preprocessing Data</h3>

    <p>
        1. Menu <strong>Pilih Manual</strong> digunakan untuk memilih variabel tertentu saja.
        Menu ini cocok digunakan jika hanya beberapa variabel yang ingin dianalisis.
    </p>

    <p>
        2. Menu <strong>Pilih Semua</strong> digunakan untuk memilih seluruh variabel yang tersedia.
        Dengan menu ini, semua variabel kesehatan desa akan diproses secara otomatis.
    </p>

    <p>
        3. Menu <strong>Hapus Semua</strong> digunakan untuk menghapus pilihan variabel sebelumnya.
        Setelah dihapus, pengguna dapat memilih ulang variabel yang ingin digunakan.
    </p>
    <p>

        4. Perhitungan rasio dilakukan berdasarkan data yang tersedia. Apabila total bernilai 0, maka rasio secara otomatis ditetapkan sebesar 100%.

    </p>
    <p>
        5. Variabel ketersediaan dikonversi ke dalam bentuk biner, yaitu 1 untuk menunjukkan Ada dan 0 untuk menunjukkan Tidak Ada.
    </p>
</div>

            <div class="table-wrapper">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Desa</th>

                            <?php foreach($selected_variables as $var_key): ?>
                                <th><?= $all_variables[$var_key]['label']; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; foreach($processed_data as $data): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= htmlspecialchars($data['desa']); ?></strong></td>

                                <?php foreach($selected_variables as $var_key): ?>
                                    <?php
                                    $value = $data[$var_key] ?? 0;
                                    $tipe = $all_variables[$var_key]['tipe'];
                                    ?>

                                    <td>
                                        <?php if($tipe == 'biner'): ?>
                                            <?= $value; ?>
                                        <?php elseif($tipe == 'rasio'): ?>
                                            <?= $value; ?>%
                                        <?php else: ?>
                                            <?= $value; ?>
                                        <?php endif; ?>
                                    </td>

                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <a href="normalisasi.php" class="next-btn">
                <span class="arrow">→</span>
                <span class="text">Lanjut Ke Normalisasi</span>
            </a>

        </div>

        <?php elseif($total_data == 0): ?>

            <div class="empty-data">
                Belum ada data desa. Silakan tambah data terlebih dahulu.
            </div>

        <?php else: ?>

            <div class="empty-data">
                Silakan pilih variabel terlebih dahulu untuk melakukan preprocessing.
            </div>

        <?php endif; ?>

    </div>

</div>

<script>

const preprocessingReady = <?= json_encode($preprocessing_ready); ?>;

function showPreprocessingAlert(message){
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

document.querySelectorAll('a[href*="normalisasi.php"], a[href*="kmeans.php"]').forEach(function(link){
    link.addEventListener('click', function(e){
        if(!preprocessingReady){
            e.preventDefault();
            showPreprocessingAlert('Silakan lakukan preprocessing terlebih dahulu.');
        }
    });
});

const btnManual = document.getElementById('btnManual');
const formManual = document.getElementById('formManual');
const btnCancelManual = document.getElementById('btnCancelManual');
const hasilPreprocessing = document.getElementById('hasilPreprocessing');

if(btnManual && formManual){
    btnManual.addEventListener('click', function(){
        const isOpen = formManual.style.display === 'block';

        formManual.style.display = isOpen ? 'none' : 'block';

        if(hasilPreprocessing){
            hasilPreprocessing.style.display = isOpen ? 'block' : 'none';
        }

        if(!isOpen){
            formManual.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
}

if(btnCancelManual && formManual){
    btnCancelManual.addEventListener('click', function(){
        formManual.style.display = 'none';

        if(hasilPreprocessing){
            hasilPreprocessing.style.display = 'block';
        }
    });
}

const searchInput = document.getElementById('searchDesa');

if(searchInput){
    searchInput.addEventListener('keyup', function(){
        const keyword = this.value.toLowerCase();
        const rows = document.querySelectorAll('#dataTable tbody tr');

        rows.forEach(function(row){
            const desa = row.children[1].textContent.toLowerCase();
            row.style.display = desa.includes(keyword) ? '' : 'none';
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