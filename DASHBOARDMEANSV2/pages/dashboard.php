<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

$query_total_desa = mysqli_query($conn, "SELECT COUNT(*) as total FROM data_kesehatan_desa");
$total_desa = mysqli_fetch_assoc($query_total_desa)['total'] ?? 0;

$query_total_bayi = mysqli_query($conn, "SELECT SUM(Total_Bayi_0_59_Bulan) as total FROM data_kesehatan_desa");
$total_bayi = mysqli_fetch_assoc($query_total_bayi)['total'] ?? 0;

$query_total_ibu = mysqli_query($conn, "SELECT SUM(Total_Ibu_Hamil) as total FROM data_kesehatan_desa");
$total_ibu_hamil = mysqli_fetch_assoc($query_total_ibu)['total'] ?? 0;

$current_page = basename($_SERVER['PHP_SELF']);
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="main-content">

    <div class="card">
        <h1>Sistem Analisis dan Pemetaan Kesehatan Desa</h1>
        <p>
            Sistem ini dibangun untuk mengelola data kesehatan desa,
            melakukan pengelompokan menggunakan metode K-Means Clustering,
            serta menyajikan hasil analisis melalui visualisasi peta digital berbasis web.
        </p>
    </div>

    <div class="dashboard-layout">

        <div class="left-panel">

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa-solid fa-map-location-dot"></i>
                </div>
                <h3><?= number_format($total_desa); ?></h3>
                <p>Total Desa</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa-solid fa-baby"></i>
                </div>
                <h3><?= number_format($total_bayi); ?></h3>
                <p>Total Bayi</p>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fa-solid fa-person-pregnant"></i>
                </div>
                <h3><?= number_format($total_ibu_hamil); ?></h3>
                <p>Total Ibu Hamil</p>
            </div>

        </div>

        <div class="data-panel card">

            <div class="data-header">
                <h2>Data Kesehatan Desa</h2>
                <input type="text" id="searchDesa" placeholder="Cari nama desa...">
            </div>

            <div class="table-wrapper">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <?php
                            $query_columns = mysqli_query($conn, "SHOW COLUMNS FROM data_kesehatan_desa");
                            while($column = mysqli_fetch_assoc($query_columns)):
                            ?>
                                <th><?= str_replace('_', ' ', $column['Field']); ?></th>
                            <?php endwhile; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php
                        $query_data = mysqli_query($conn, "SELECT * FROM data_kesehatan_desa ORDER BY desa ASC");
                        $no = 1;

                        while($row = mysqli_fetch_assoc($query_data)):
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <?php foreach($row as $value): ?>
                                    <td><?= htmlspecialchars($value); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</div>

<a href="upload_data.php" class="next-btn">
    <span class="arrow">→</span>
    <span class="text">Lanjut Ke Upload Data</span>
</a>

<script>
const searchInput = document.getElementById('searchDesa');
const rows = document.querySelectorAll('#dataTable tbody tr');

searchInput.addEventListener('keyup', function(){
    const keyword = this.value.toLowerCase();

    rows.forEach(function(row){
        const desa = row.children[1].textContent.toLowerCase();
        row.style.display = desa.includes(keyword) ? '' : 'none';
    });
});
</script>

<?php include '../includes/footer.php'; ?>