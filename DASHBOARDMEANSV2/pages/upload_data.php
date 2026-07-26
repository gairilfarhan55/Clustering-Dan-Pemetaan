<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

/* =========================
   PROSES TAMBAH DATA
========================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'tambah') {

    $desa = mysqli_real_escape_string($conn, $_POST['desa']);
    $total_bayi = (int)$_POST['total_bayi'];
    $bayi_normal = (int)$_POST['bayi_normal'];
    $total_ibu = (int)$_POST['total_ibu'];
    $ibu_normal = (int)$_POST['ibu_normal'];
    $bayi_periksa = (int)$_POST['bayi_periksa'];
    $ibu_periksa = (int)$_POST['ibu_periksa'];
    $ptri = mysqli_real_escape_string($conn, $_POST['ptri']);
    $pustu = mysqli_real_escape_string($conn, $_POST['pustu']);
    $rb = mysqli_real_escape_string($conn, $_POST['rb']);
    $posyandu = (int)$_POST['posyandu'];

    $cek = mysqli_query($conn, "SELECT Desa FROM data_kesehatan_desa WHERE Desa = '$desa'");

    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['error_message'] = "Nama desa sudah ada!";
    } else {
        $query = "INSERT INTO data_kesehatan_desa (
            Desa,
            Total_Bayi_0_59_Bulan,
            Bayi_Gizi_Normal,
            Total_Ibu_Hamil,
            Ibu_Hamil_Kondisi_Normal,
            Bayi_Periksa_Kesehatan,
            Ibu_Periksa_Kehamilan_Nifas,
            Ketersediaan_Puskesmas_Tanpa_Rawat_Inap,
            Ketersediaan_Puskesmas_Pembantu,
            Ketersediaan_Rumah_Bersalin,
            Jumlah_Posyandu
        ) VALUES (
            '$desa',
            $total_bayi,
            $bayi_normal,
            $total_ibu,
            $ibu_normal,
            $bayi_periksa,
            $ibu_periksa,
            '$ptri',
            '$pustu',
            '$rb',
            $posyandu
        )";

        if (mysqli_query($conn, $query)) {
            $_SESSION['success_message'] = "Data berhasil ditambahkan!";
        } else {
            $_SESSION['error_message'] = "Gagal menambahkan data: " . mysqli_error($conn);
        }
    }

    header("Location: upload_data.php");
    exit();
}

/* =========================
   PROSES UPDATE DATA
========================= */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update') {

    $desa_lama = mysqli_real_escape_string($conn, $_POST['desa_lama']);
    $desa_baru = mysqli_real_escape_string($conn, $_POST['desa_baru']);
    $total_bayi = (int)$_POST['total_bayi'];
    $bayi_normal = (int)$_POST['bayi_normal'];
    $total_ibu = (int)$_POST['total_ibu'];
    $ibu_normal = (int)$_POST['ibu_normal'];
    $bayi_periksa = (int)$_POST['bayi_periksa'];
    $ibu_periksa = (int)$_POST['ibu_periksa'];
    $ptri = mysqli_real_escape_string($conn, $_POST['ptri']);
    $pustu = mysqli_real_escape_string($conn, $_POST['pustu']);
    $rb = mysqli_real_escape_string($conn, $_POST['rb']);
    $posyandu = (int)$_POST['posyandu'];

    $query = "UPDATE data_kesehatan_desa SET
        Desa = '$desa_baru',
        Total_Bayi_0_59_Bulan = $total_bayi,
        Bayi_Gizi_Normal = $bayi_normal,
        Total_Ibu_Hamil = $total_ibu,
        Ibu_Hamil_Kondisi_Normal = $ibu_normal,
        Bayi_Periksa_Kesehatan = $bayi_periksa,
        Ibu_Periksa_Kehamilan_Nifas = $ibu_periksa,
        Ketersediaan_Puskesmas_Tanpa_Rawat_Inap = '$ptri',
        Ketersediaan_Puskesmas_Pembantu = '$pustu',
        Ketersediaan_Rumah_Bersalin = '$rb',
        Jumlah_Posyandu = $posyandu
    WHERE Desa = '$desa_lama'";

    if (mysqli_query($conn, $query)) {
        $_SESSION['success_message'] = "Data berhasil diupdate!";
    } else {
        $_SESSION['error_message'] = "Gagal mengupdate data: " . mysqli_error($conn);
    }

    header("Location: upload_data.php");
    exit();
}

/* =========================
   PROSES HAPUS DATA
========================= */
if (isset($_GET['hapus'])) {

    $desa = mysqli_real_escape_string($conn, $_GET['hapus']);

    if (mysqli_query($conn, "DELETE FROM data_kesehatan_desa WHERE Desa = '$desa'")) {
        $_SESSION['success_message'] = "Data berhasil dihapus!";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus data: " . mysqli_error($conn);
    }

    header("Location: upload_data.php");
    exit();
}

$page = $_GET['page'] ?? 'utama';

$edit_data = null;
if (isset($_GET['id'])) {
    $id_desa = mysqli_real_escape_string($conn, $_GET['id']);
    $edit_query = mysqli_query($conn, "SELECT * FROM data_kesehatan_desa WHERE Desa = '$id_desa'");
    $edit_data = mysqli_fetch_assoc($edit_query);
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<style>
/* =========================
   ALERT BISA DITUTUP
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

            <a href="upload_data.php?page=tambah" class="menu-card <?= ($page == 'tambah') ? 'active' : ''; ?>">
                <div class="menu-info">
                    <h3>Tambah Data</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-plus"></i>
                </div>
            </a>

            <a href="upload_data.php?page=edit" class="menu-card <?= ($page == 'edit') ? 'active' : ''; ?>">
                <div class="menu-info">
                    <h3>Edit Data</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-edit"></i>
                </div>
            </a>

            <a href="upload_data.php?page=hapus" class="menu-card <?= ($page == 'hapus') ? 'active' : ''; ?>">
                <div class="menu-info">
                    <h3>Hapus Data</h3>
                </div>
                <div class="menu-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
            </a>

        </div>
    </div>

    <div class="data-panel">

        <?php if ($page == 'tambah'): ?>

            <div class="data-header">
                <h2>Form Tambah Data Desa</h2>
            </div>

            <form method="POST" class="form-crud">
                <input type="hidden" name="action" value="tambah">

                <div class="form-group full">
                    <label>Nama Desa <span style="color:red;">*</span></label>
                    <input type="text" name="desa" required placeholder="Masukkan nama desa">
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Total Bayi 0-59 Bulan</label>
                        <input type="number" name="total_bayi" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Bayi Gizi Normal</label>
                        <input type="number" name="bayi_normal" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Bayi Periksa Kesehatan</label>
                        <input type="number" name="bayi_periksa" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Total Ibu Hamil</label>
                        <input type="number" name="total_ibu" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Ibu Hamil Kondisi Normal</label>
                        <input type="number" name="ibu_normal" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Ibu Periksa Kehamilan/Nifas</label>
                        <input type="number" name="ibu_periksa" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Puskesmas Tanpa Rawat Inap</label>
                        <select name="ptri" required>
                            <option value="Ada">Ada</option>
                            <option value="Tidak Ada">Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Puskesmas Pembantu</label>
                        <select name="pustu" required>
                            <option value="Ada">Ada</option>
                            <option value="Tidak Ada">Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Rumah Bersalin</label>
                        <select name="rb" required>
                            <option value="Ada">Ada</option>
                            <option value="Tidak Ada">Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Posyandu</label>
                        <input type="number" name="posyandu" value="0" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn-primary form-btn">Simpan Data</button>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <a href="upload_data.php" class="btn-secondary form-btn">Batal</a>
                    </div>

                </div>
            </form>

        <?php elseif ($page == 'edit' && isset($_GET['id']) && $edit_data): ?>

            <div class="data-header">
                <h2>Edit Data Desa</h2>
            </div>

            <form method="POST" class="form-crud">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="desa_lama" value="<?= htmlspecialchars($edit_data['Desa']); ?>">

                <div class="form-group full">
                    <label>Nama Desa <span style="color:red;">*</span></label>
                    <input type="text" name="desa_baru" value="<?= htmlspecialchars($edit_data['Desa']); ?>" required>
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>Total Bayi 0-59 Bulan</label>
                        <input type="number" name="total_bayi" value="<?= $edit_data['Total_Bayi_0_59_Bulan']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Bayi Gizi Normal</label>
                        <input type="number" name="bayi_normal" value="<?= $edit_data['Bayi_Gizi_Normal']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Bayi Periksa Kesehatan</label>
                        <input type="number" name="bayi_periksa" value="<?= $edit_data['Bayi_Periksa_Kesehatan']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Total Ibu Hamil</label>
                        <input type="number" name="total_ibu" value="<?= $edit_data['Total_Ibu_Hamil']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Ibu Hamil Kondisi Normal</label>
                        <input type="number" name="ibu_normal" value="<?= $edit_data['Ibu_Hamil_Kondisi_Normal']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Ibu Periksa Kehamilan/Nifas</label>
                        <input type="number" name="ibu_periksa" value="<?= $edit_data['Ibu_Periksa_Kehamilan_Nifas']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Ketersediaan Puskesmas Tanpa Rawat Inap</label>
                        <select name="ptri">
                            <option value="Ada" <?= $edit_data['Ketersediaan_Puskesmas_Tanpa_Rawat_Inap'] == 'Ada' ? 'selected' : ''; ?>>Ada</option>
                            <option value="Tidak Ada" <?= $edit_data['Ketersediaan_Puskesmas_Tanpa_Rawat_Inap'] == 'Tidak Ada' ? 'selected' : ''; ?>>Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Ketersediaan Puskesmas Pembantu</label>
                        <select name="pustu">
                            <option value="Ada" <?= $edit_data['Ketersediaan_Puskesmas_Pembantu'] == 'Ada' ? 'selected' : ''; ?>>Ada</option>
                            <option value="Tidak Ada" <?= $edit_data['Ketersediaan_Puskesmas_Pembantu'] == 'Tidak Ada' ? 'selected' : ''; ?>>Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Ketersediaan Rumah Bersalin</label>
                        <select name="rb">
                            <option value="Ada" <?= $edit_data['Ketersediaan_Rumah_Bersalin'] == 'Ada' ? 'selected' : ''; ?>>Ada</option>
                            <option value="Tidak Ada" <?= $edit_data['Ketersediaan_Rumah_Bersalin'] == 'Tidak Ada' ? 'selected' : ''; ?>>Tidak Ada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Posyandu</label>
                        <input type="number" name="posyandu" value="<?= $edit_data['Jumlah_Posyandu']; ?>" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn-primary form-btn">Update Data</button>
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <a href="upload_data.php?page=edit" class="btn-secondary form-btn">Batal</a>
                    </div>

                </div>
            </form>

        <?php else: ?>


            <div class="data-header">
                <h2>
                    <?= $page == 'edit' ? 'Pilih Data Untuk Diedit' : ($page == 'hapus' ? 'Pilih Data Untuk Dihapus' : 'Data Kesehatan Desa'); ?>
                </h2>

                <div class="header-action">
                <button type="button" id="btnInfo" class="btn-info">
                    Informasi
                </button>

                    <input type="text" id="searchDesa" placeholder="Cari nama desa...">
                </div>
            </div>

            <div id="infoPopup" class="info-popup" style="display:none;">
                <h3>Informasi Upload Data</h3>

                <p>1. Menu <strong>Tambah Data </strong>berfungsi untuk memasukkan data kesehatan desa baru ke dalam sistem.</p>

                <p>2. Menu <strong>Edit Data  </strong>berfungsi untuk memperbaiki atau memperbarui data desa yang sudah tersimpan apabila terdapat kesalahan atau perubahan data.</p>

                <p>3. Menu <strong>Hapus Data </strong>berfungsi untuk menghapus data desa yang tidak diperlukan atau data yang salah dari database.</p>
            </div>
            <div class="table-wrapper">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>

                            <?php
                            $query_columns = mysqli_query($conn, "SHOW COLUMNS FROM data_kesehatan_desa");

                            while($column = mysqli_fetch_assoc($query_columns)):
                                if($column['Field'] == 'Desa'):
                            ?>
                                    <th>Desa</th>

                                    <?php if($page == 'edit' || $page == 'hapus'): ?>
                                        <th>Aksi</th>
                                    <?php endif; ?>

                            <?php else: ?>
                                    <th><?= str_replace('_', ' ', $column['Field']); ?></th>
                            <?php
                                endif;
                            endwhile;
                            ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $query_data = mysqli_query($conn, "SELECT * FROM data_kesehatan_desa ORDER BY Desa ASC");
                        $no = 1;

                        if(mysqli_num_rows($query_data) > 0):
                            while($row = mysqli_fetch_assoc($query_data)):
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <?php foreach($row as $key => $value): ?>

                                    <?php if($key == 'Desa'): ?>

                                        <td><?= htmlspecialchars($value); ?></td>

                                        <?php if($page == 'edit'): ?>
                                            <td>
                                                <a href="upload_data.php?page=edit&id=<?= urlencode($row['Desa']); ?>" class="btn-sm btn-edit">
                                                    Edit
                                                </a>
                                            </td>
                                        <?php elseif($page == 'hapus'): ?>
                                            <td>
                                                <a href="upload_data.php?hapus=<?= urlencode($row['Desa']); ?>"
                                                   class="btn-sm btn-delete"
                                                   onclick="return confirm('Yakin hapus data <?= htmlspecialchars($row['Desa']); ?>?')">
                                                    Hapus
                                                </a>
                                            </td>
                                        <?php endif; ?>

                                    <?php else: ?>

                                        <td><?= htmlspecialchars($value); ?></td>

                                    <?php endif; ?>

                                <?php endforeach; ?>
                            </tr>
                        <?php
                            endwhile;
                        else:
                        ?>
                            <tr>
                                <td colspan="20" style="text-align:center; padding:40px;">
                                    Belum ada data. Silakan tambah data desa.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <a href="preprocessing.php" class="next-btn">
                <span class="arrow">→</span>
                <span class="text">Lanjut Ke Preprocessing</span>
            </a>

        <?php endif; ?>

    </div>

</div>
<script>
// Search desa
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

// Info popup
const btnInfo = document.getElementById('btnInfo');
const infoPopup = document.getElementById('infoPopup');
if (btnInfo && infoPopup) {
    btnInfo.addEventListener('click', function () {
        const isVisible = infoPopup.style.display === 'block';
        infoPopup.style.display = isVisible ? 'none' : 'block';
    });
    // Tutup popup klik di luar
    document.addEventListener('click', function (e) {
        if (!btnInfo.contains(e.target) && !infoPopup.contains(e.target)) {
            infoPopup.style.display = 'none';
        }
    });
}
</script>
<?php include '../includes/footer.php'; ?>