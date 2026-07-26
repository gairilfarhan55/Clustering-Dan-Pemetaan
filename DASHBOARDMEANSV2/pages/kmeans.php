<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

/* =========================
   PANGGIL FILE FUNGSI
========================= */
require_once '../functions/kmeans_function.php';
require_once '../functions/elbow_function.php';
require_once '../functions/silhouette_function.php';

/* =========================
   HITUNG SILHOUETTE PER DATA
========================= */
if(!function_exists('euclideanDistanceLocal')){
    function euclideanDistanceLocal($a, $b){
        $sum = 0;

        for($i = 0; $i < count($a); $i++){
            $sum += pow($a[$i] - $b[$i], 2);
        }

        return sqrt($sum);
    }
}

if(!function_exists('calculateSilhouetteValuesLocal')){
    function calculateSilhouetteValuesLocal($X, $labels){
        $n = count($X);
        $silhouette_values = [];

        for($i = 0; $i < $n; $i++){
            $current_cluster = $labels[$i];

            $a_sum = 0;
            $a_count = 0;
            $cluster_distances = [];

            for($j = 0; $j < $n; $j++){
                if($i == $j){
                    continue;
                }

                $distance = euclideanDistanceLocal($X[$i], $X[$j]);
                $other_cluster = $labels[$j];

                if($other_cluster == $current_cluster){
                    $a_sum += $distance;
                    $a_count++;
                } else {
                    if(!isset($cluster_distances[$other_cluster])){
                        $cluster_distances[$other_cluster] = [
                            'sum' => 0,
                            'count' => 0
                        ];
                    }

                    $cluster_distances[$other_cluster]['sum'] += $distance;
                    $cluster_distances[$other_cluster]['count']++;
                }
            }

            $a = ($a_count > 0) ? $a_sum / $a_count : 0;

            $b = null;

            foreach($cluster_distances as $cluster_data){
                if($cluster_data['count'] > 0){
                    $avg_distance = $cluster_data['sum'] / $cluster_data['count'];

                    if($b === null || $avg_distance < $b){
                        $b = $avg_distance;
                    }
                }
            }

            if($b === null){
                $silhouette_values[] = 0;
            } else {
                $max_ab = max($a, $b);
                $silhouette_values[] = ($max_ab == 0) ? 0 : (($b - $a) / $max_ab);
            }
        }

        return $silhouette_values;
    }
}

/* =========================
   DAFTAR VARIABEL
========================= */
$all_variables = [
    'rasio_bayi_normal' => ['label' => 'Rasio Bayi Normal'],
    'rasio_ibu_normal' => ['label' => 'Rasio Ibu Normal'],
    'rasio_bayi_periksa' => ['label' => 'Rasio Bayi Periksa'],
    'rasio_ibu_periksa' => ['label' => 'Rasio Ibu Periksa'],

    'ptri' => ['label' => 'Puskesmas Tanpa Rawat Inap'],
    'pustu' => ['label' => 'Puskesmas Pembantu'],
    'rb' => ['label' => 'Rumah Bersalin'],

    'posyandu' => ['label' => 'Jumlah Posyandu']
];

/* =========================
   SINGKATAN VARIABEL
========================= */
$variable_codes = [
    'rasio_bayi_normal' => 'RB',
    'rasio_ibu_normal' => 'RI',
    'rasio_bayi_periksa' => 'RBP',
    'rasio_ibu_periksa' => 'RIP',

    'ptri' => 'PTRI',
    'pustu' => 'PUSTU',
    'rb' => 'RBS',

    'posyandu' => 'JP'
];

/* =========================
   CEK ALUR TAHAP
========================= */
$preprocessing_siap =
    isset($_SESSION['processed_data']) &&
    isset($_SESSION['processed_variables']) &&
    !empty($_SESSION['processed_data']) &&
    !empty($_SESSION['processed_variables']);

if(!$preprocessing_siap){
    unset($_SESSION['data_normalisasi']);
    unset($_SESSION['normalisasi_variables']);
    unset($_SESSION['metode_normalisasi_terpakai']);

    unset($_SESSION['elbow_sudah_diproses']);
    unset($_SESSION['kmeans_sudah_diproses']);

    unset($_SESSION['data_cluster']);
    unset($_SESSION['cluster_k']);
    unset($_SESSION['cluster_inertia']);
    unset($_SESSION['cluster_iterations']);
    unset($_SESSION['cluster_labels']);
    unset($_SESSION['cluster_variables']);

    $_SESSION['error_message'] = "Silakan lakukan preprocessing terlebih dahulu sebelum masuk ke tahap K-Means.";
    header("Location: preprocessing.php");
    exit();
}

$normalisasi_siap =
    isset($_SESSION['data_normalisasi']) &&
    isset($_SESSION['normalisasi_variables']) &&
    isset($_SESSION['metode_normalisasi_terpakai']) &&
    !empty($_SESSION['data_normalisasi']) &&
    !empty($_SESSION['normalisasi_variables']);

if(!$normalisasi_siap){
    unset($_SESSION['elbow_sudah_diproses']);
    unset($_SESSION['kmeans_sudah_diproses']);

    unset($_SESSION['data_cluster']);
    unset($_SESSION['cluster_k']);
    unset($_SESSION['cluster_inertia']);
    unset($_SESSION['cluster_iterations']);
    unset($_SESSION['cluster_labels']);
    unset($_SESSION['cluster_variables']);

    $_SESSION['error_message'] = "Silakan lakukan normalisasi terlebih dahulu sebelum masuk ke tahap K-Means.";
    header("Location: normalisasi.php");
    exit();
}

$data_normalisasi = $_SESSION['data_normalisasi'];

/* =========================
   AMBIL VARIABEL NORMALISASI
========================= */
$cluster_cols = $_SESSION['normalisasi_variables'];

if(empty($cluster_cols)){
    $_SESSION['error_message'] = "Variabel normalisasi belum tersedia. Silakan lakukan normalisasi terlebih dahulu.";
    header("Location: normalisasi.php");
    exit();
}

/* =========================
   PARAMETER AWAL
========================= */
if(!isset($_SESSION['kmeans_k'])){
    $_SESSION['kmeans_k'] = 3;
}

$k = $_SESSION['kmeans_k'];

/* =========================
   STATUS PROSES
========================= */
$elbow_sudah_diproses = isset($_SESSION['elbow_sudah_diproses']) && $_SESSION['elbow_sudah_diproses'] === true;
$kmeans_sudah_diproses = isset($_SESSION['kmeans_sudah_diproses']) && $_SESSION['kmeans_sudah_diproses'] === true;

/* =========================
   STATUS CHECKBOX TAHAP
========================= */
$show_konvergensi = $_SESSION['show_konvergensi'] ?? true;
$show_silhouette = $_SESSION['show_silhouette'] ?? true;

/* =========================
   BENTUK MATRIX DATA
========================= */
$X = [];
$desa_names = [];

foreach($data_normalisasi as $row){

    $nama_desa =
        $row['desa'] ??
        $row['Desa'] ??
        $row['nama_desa'] ??
        $row['Nama_Desa'] ??
        $row['nama desa'] ??
        $row['Nama Desa'] ??
        $row['NAMA_DESA'] ??
        $row['NamaDesa'] ??
        $row['village'] ??
        'Tidak diketahui';

    $desa_names[] = $nama_desa;

    $vector = [];

    foreach($cluster_cols as $col){
        $vector[] = (float)($row[$col] ?? 0);
    }

    $X[] = $vector;
}

/* =========================
   PROSES POST
   1. Elbow dulu
   2. Baru K-Means
========================= */
if($_SERVER['REQUEST_METHOD'] == 'POST'){

    /* =========================
       TAHAP 1: JALANKAN ELBOW
    ========================= */
    if(isset($_POST['proses_elbow'])){
        $_SESSION['elbow_sudah_diproses'] = true;

        unset($_SESSION['kmeans_sudah_diproses']);

        unset($_SESSION['data_cluster']);
        unset($_SESSION['cluster_k']);
        unset($_SESSION['cluster_inertia']);
        unset($_SESSION['cluster_iterations']);
        unset($_SESSION['cluster_labels']);
        unset($_SESSION['cluster_variables']);

        $_SESSION['success_message'] = "Elbow Method berhasil dijalankan. Silakan tentukan jumlah cluster berdasarkan grafik Elbow.";
        header("Location: kmeans.php");
        exit();
    }

    /* =========================
       TAHAP 2: JALANKAN K-MEANS
    ========================= */
    if(isset($_POST['proses_kmeans'])){
        if(!isset($_SESSION['elbow_sudah_diproses']) || $_SESSION['elbow_sudah_diproses'] !== true){
            $_SESSION['error_message'] = "Silakan jalankan Elbow Method terlebih dahulu sebelum memproses K-Means.";
            header("Location: kmeans.php");
            exit();
        }

        $k_post = (int)($_POST['k'] ?? 0);

        if($k_post >= 2 && $k_post <= 10){
            $_SESSION['kmeans_k'] = $k_post;
            $_SESSION['kmeans_sudah_diproses'] = true;

            $_SESSION['show_konvergensi'] = isset($_POST['show_konvergensi']);
            $_SESSION['show_silhouette'] = isset($_POST['show_silhouette']);

            $_SESSION['success_message'] = "Proses K-Means berhasil dijalankan dengan K = " . $k_post . ".";
        } else {
            unset($_SESSION['kmeans_sudah_diproses']);
            $_SESSION['error_message'] = "Jumlah cluster harus berada pada rentang 2 sampai 10.";
        }

        header("Location: kmeans.php");
        exit();
    }
}

/* =========================
   REFRESH STATUS SETELAH POST
========================= */
$elbow_sudah_diproses = isset($_SESSION['elbow_sudah_diproses']) && $_SESSION['elbow_sudah_diproses'] === true;
$kmeans_sudah_diproses = isset($_SESSION['kmeans_sudah_diproses']) && $_SESSION['kmeans_sudah_diproses'] === true;

$k = $_SESSION['kmeans_k'];
$show_konvergensi = $_SESSION['show_konvergensi'] ?? true;
$show_silhouette = $_SESSION['show_silhouette'] ?? true;

/* =========================
   DEFAULT DATA ELBOW
========================= */
$inertias_chart = [];
$elbow_rows = [];
$optimal_k = null;

/* =========================
   HITUNG ELBOW
   Elbow hanya dihitung jika tombol Elbow sudah ditekan.
========================= */
if($elbow_sudah_diproses){
    $inertias_chart = calculate_inertias($X, 10);

    $prev_inertia = null;
    $max_drop = -1;

    foreach($inertias_chart as $k_val => $nilai){
        $drop = null;

        if($prev_inertia !== null){
            // Hitung selisih inertia
            $drop = $prev_inertia - $nilai;

            // Cari penurunan terbesar
            if($drop > $max_drop){
                $max_drop = $drop;
                $optimal_k = $k_val;
            }
        }

        $elbow_rows[] = [
            'k'        => $k_val,
            'inertia'  => $nilai,
            'drop'     => $drop
        ];

        $prev_inertia = $nilai;
    }
}

/* =========================
   DEFAULT DATA K-MEANS
========================= */
$labels = [];
$centroids = [];
$inertia = 0;
$iterations = 0;
$history = [];

$convergence_rows = [];
$converged_iteration = 0;

$label_names = [];
$label_map = [];

$data_cluster = [];
$cluster_counts = [];

$silhouette_avg = 0;
$silhouette_values = [];
$silhouette_rows = [];
$silhouette_detail_rows = [];
$silhouette_chart_labels = [];
$silhouette_chart_values = [];
$silhouette_chart_clusters = [];
$silhouette_chart_desa = [];

$cluster_summary = [];

$chart_labels = [];
$chart_counts = [];

$cluster_color_map = [];
$cluster_text_color_map = [];
$chart_colors = [];

/* =========================
   PROSES K-MEANS
   Hanya jalan setelah tombol Proses K-Means ditekan.
========================= */
if($kmeans_sudah_diproses){

    $result = kmeans_clustering($X, $k);

    $labels = $result['labels'];
    $centroids = $result['centroids'];
    $inertia = $result['inertia'];
    $iterations = $result['iterations'];
    $history = $result['history'] ?? [];

    if(!empty($history)){
        foreach($history as $iteration_index => $item){

            if(isset($item['centroids'])){
                $centroid_data = $item['centroids'];
            } else {
                $centroid_data = $item;
            }

            $convergence_rows[] = [
                'iteration' => $iteration_index + 1,
                'centroids' => $centroid_data
            ];
        }
    }

    $converged_iteration = count($convergence_rows);

    foreach($labels as $label){
        $label_names[] = 'Cluster ' . ($label + 1);
    }

    foreach($desa_names as $idx => $desa){
        $data_cluster[] = [
            'desa' => $desa,
            'cluster' => $labels[$idx],
            'label' => $label_names[$idx]
        ];
    }

    $_SESSION['data_cluster'] = $data_cluster;
    $_SESSION['cluster_k'] = $k;
    $_SESSION['cluster_inertia'] = $inertia;
    $_SESSION['cluster_iterations'] = $iterations;
    $_SESSION['cluster_labels'] = $label_names;
    $_SESSION['cluster_variables'] = $cluster_cols;

    foreach($label_names as $label){
        if(!isset($cluster_counts[$label])){
            $cluster_counts[$label] = 0;
        }

        $cluster_counts[$label]++;
    }

    $silhouette_avg = average_silhouette_score($X, $labels, $k);
    $silhouette_values = calculateSilhouetteValuesLocal($X, $labels);

    foreach($silhouette_values as $idx => $value){
        $used_variables = [];

        foreach($cluster_cols as $col){
            $used_variables[$col] = (float)($data_normalisasi[$idx][$col] ?? 0);
        }

        $silhouette_rows[] = [
            'desa' => $desa_names[$idx] ?? '-',
            'cluster' => $labels[$idx],
            'label' => $label_names[$idx] ?? ('Cluster ' . ($labels[$idx] + 1)),
            'value' => $value,
            'variables' => $used_variables
        ];
    }

    $silhouette_detail_rows = $silhouette_rows;

    usort($silhouette_rows, function($a, $b){
        if($a['cluster'] == $b['cluster']){
            return $b['value'] <=> $a['value'];
        }

        return $a['cluster'] <=> $b['cluster'];
    });

    foreach($silhouette_rows as $index => $row){
        $silhouette_chart_labels[] = $index + 1;
        $silhouette_chart_values[] = round($row['value'], 6);
        $silhouette_chart_clusters[] = $row['label'];
        $silhouette_chart_desa[] = $row['desa'];
    }

    foreach($silhouette_rows as $row){
        $label = $row['label'];

        if(!isset($cluster_summary[$label])){
            $cluster_summary[$label] = [
                'label' => $label,
                'jumlah' => 0,
                'total_silhouette' => 0,
                'min_silhouette' => $row['value'],
                'max_silhouette' => $row['value']
            ];
        }

        $cluster_summary[$label]['jumlah']++;
        $cluster_summary[$label]['total_silhouette'] += $row['value'];
        $cluster_summary[$label]['min_silhouette'] = min($cluster_summary[$label]['min_silhouette'], $row['value']);
        $cluster_summary[$label]['max_silhouette'] = max($cluster_summary[$label]['max_silhouette'], $row['value']);
    }

    foreach($cluster_summary as $label => $summary){
        $cluster_summary[$label]['avg_silhouette'] =
            $summary['jumlah'] > 0
                ? $summary['total_silhouette'] / $summary['jumlah']
                : 0;
    }

    $chart_labels = array_keys($cluster_counts);
    $chart_counts = array_values($cluster_counts);

    $cluster_palette = [
        '#2563eb',
        '#16a34a',
        '#f97316',
        '#9333ea',
        '#0891b2',
        '#e11d48',
        '#ca8a04',
        '#0f766e',
        '#7c3aed',
        '#dc2626'
    ];

    $all_cluster_labels = array_values(array_unique($label_names));

    usort($all_cluster_labels, function($a, $b){
        preg_match('/(\d+)/', $a, $ma);
        preg_match('/(\d+)/', $b, $mb);

        $na = isset($ma[1]) ? (int)$ma[1] : 999;
        $nb = isset($mb[1]) ? (int)$mb[1] : 999;

        if($na == $nb){
            return strcmp($a, $b);
        }

        return $na <=> $nb;
    });

    foreach($all_cluster_labels as $idx => $label){
        $cluster_color_map[$label] = $cluster_palette[$idx % count($cluster_palette)];
        $cluster_text_color_map[$label] = '#ffffff';
    }

    foreach($chart_labels as $label){
        $chart_colors[] = $cluster_color_map[$label] ?? '#1a1a1a';
    }

    $_SESSION['cluster_color_map'] = $cluster_color_map;
    $_SESSION['cluster_text_color_map'] = $cluster_text_color_map;
    $_SESSION['cluster_sorted_labels'] = $chart_labels;
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<link rel="stylesheet" href="../assets/css/kmeans.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>

<style>
/* =========================
   PERAPIAN KHUSUS HALAMAN K-MEANS
========================= */
.kmeans-stage-wrapper,
.step-box,
.kmeans-run-panel,
.kmeans-empty-state,
.kmeans-chart-card,
.kmeans-box-section,
.silhouette-card,
.convergence-card{
    font-family: "Segoe UI", Arial, sans-serif;
    -webkit-font-smoothing: antialiased;
    text-rendering: geometricPrecision;
}

.kmeans-empty-state{
    width:100%;
    min-height:230px;
    background:#ffffff;
    border:1px solid #e5e7eb;
    border-radius:14px;
    box-shadow:0 1px 3px rgba(15,23,42,0.05);
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    padding:26px 18px;
}

.kmeans-empty-state h3{
    font-size:17px;
    font-weight:700;
    color:#111827;
    margin:0 0 8px;
}

.kmeans-empty-state p{
    max-width:650px;
    font-size:13px;
    color:#4b5563;
    line-height:1.6;
    margin:0;
}

#barChart{
    width:100% !important;
    height:360px !important;
}

#pieChart{
    width:100% !important;
    height:340px !important;
}

.kmeans-chart-card canvas#barChart{
    padding-top:8px;
}

/* =========================
   FORM PILIH CLUSTER - DIBUAT LEBIH HALUS
========================= */
.step-box{
    width:100%;
    border:1px solid #e6e8ee;
    border-radius:14px;
    background:#ffffff;
    padding:14px 16px;
    box-shadow:0 1px 4px rgba(15,23,42,0.04);
    margin-bottom:16px;
}

.step-box-clean{
    background:#ffffff;
}

.kmeans-run-panel{
    margin:0 0 18px;
    padding:0;
    background:transparent;
    border:0;
}

.kmeans-run-panel .step-box{
    margin-bottom:0;
}

.step-grid{
    display:grid;
    grid-template-columns:220px minmax(0,1fr) 170px !important;
    gap:14px;
    align-items:end;
}

.step-grid-elbow{
    display:grid;
    grid-template-columns:minmax(0,1fr) 170px !important;
    gap:14px;
    align-items:center;
}

.step-group label,
.stage-form-title{
    display:block;
    font-size:12px;
    font-weight:650;
    color:#111827;
    margin-bottom:8px;
    letter-spacing:-0.01em;
}

.stage-form-title{
    margin-bottom:0;
}

.step-subtitle{
    display:block;
    font-size:12px;
    font-weight:400;
    color:#6b7280;
    margin-top:4px;
    line-height:1.4;
}

.step-group select{
    width:100%;
    height:42px;
    border:1px solid #d8dce3;
    border-radius:12px;
    background:#ffffff;
    padding:0 14px;
    font-size:13px;
    font-weight:500;
    color:#111827;
    outline:none;
}

.step-group select:focus{
    border-color:#111827;
    box-shadow:0 0 0 3px rgba(17,24,39,0.08);
}

.kmeans-option-checklist{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:10px;
    align-items:stretch;
}

.kmeans-check-item{
    min-height:42px;
    padding:0 14px;
    border:1px solid #dfe3ea;
    border-radius:12px;
    background:#ffffff;
    display:flex;
    align-items:center;
    gap:9px;
    cursor:pointer;
    font-size:12px;
    font-weight:500;
    color:#111827;
    user-select:none;
    box-shadow:none;
    transition:border-color .15s ease, background .15s ease;
}

.kmeans-check-item:hover{
    border-color:#9ca3af;
    background:#fafafa;
}

.kmeans-check-item input{
    width:15px;
    height:15px;
    accent-color:#111827;
    cursor:pointer;
    flex:0 0 auto;
}

.step-box .btn-primary,
.kmeans-run-panel .btn-primary{
    height:42px;
    min-width:160px;
    border-radius:10px;
    font-size:12px;
    font-weight:600;
    letter-spacing:0;
    display:flex;
    align-items:center;
    justify-content:center;
    white-space:nowrap;
}

.step-desc{
    font-size:13px;
    line-height:1.55;
    color:#555;
    margin:0;
}

.elbow-action-title{
    display:flex;
    flex-direction:column;
    gap:2px;
}

.elbow-note{
    margin-top:12px;
    padding:12px 14px;
    border-radius:10px;
    background:#f8f8f8;
    border:1px solid #e8e8e8;
    font-size:13px;
    color:#444;
    line-height:1.6;
}

/* =========================
   HEADER SECTION LEBIH RAPI
========================= */
.stage-title-full{
    border-radius:10px !important;
    padding:11px 12px !important;
    background:#f8f8f8 !important;
}

.stage-title-full span{
    font-size:13px !important;
    font-weight:650 !important;
}

.btn-info{
    min-width:92px !important;
    height:30px !important;
    border-radius:8px !important;
    font-size:12px !important;
    font-weight:500 !important;
}

.kmeans-chart-card h3,
.silhouette-header h3,
.convergence-header h3{
    font-weight:650 !important;
    letter-spacing:-0.01em;
}

/* =========================
   TABEL KONVERGENSI
========================= */
.convergence-table th.centroid-group-header{
    text-align:center !important;
    background:#f8f8f8 !important;
    border-left:2px solid #bdbdbd !important;
    border-right:2px solid #bdbdbd !important;
}

.convergence-table th.centroid-start,
.convergence-table td.centroid-start{
    border-left:2px solid #bdbdbd !important;
}

.convergence-table tbody tr.converged-row td:first-child{
    color:#155724 !important;
    font-weight:700 !important;
}

/* =========================
   RINGKASAN SILHOUETTE
========================= */
.silhouette-summary-card{
    width:100%;
}

.cluster-summary-list{
    padding:12px;
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:12px;
    overflow:visible;
}

.cluster-summary-item{
    border:1px solid #e8e8e8;
    border-radius:12px;
    background:#ffffff;
    padding:12px;
    box-shadow:0 1px 3px rgba(0,0,0,0.05);
}

.cluster-summary-top{
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:10px;
    margin-bottom:10px;
}

.cluster-summary-grid{
    display:grid;
    grid-template-columns:repeat(2, minmax(0, 1fr));
    gap:8px;
}

.cluster-summary-grid div{
    min-height:54px;
    padding:8px 10px;
    border:1px solid #eeeeee;
    border-radius:10px;
    background:#fafafa;
}

.cluster-summary-grid small{
    display:block;
    font-size:10px;
    font-weight:500;
    color:#777777;
    line-height:1.25;
    margin-bottom:4px;
}

.cluster-summary-grid strong{
    display:block;
    font-size:12px;
    font-weight:650;
    color:#1a1a1a;
    line-height:1.3;
}

@media (max-width:1000px){
    .cluster-summary-list{
        grid-template-columns:1fr;
    }
}

@media (max-width:900px){
    .step-grid,
    .step-grid-elbow{
        grid-template-columns:1fr !important;
    }

    .kmeans-option-checklist{
        grid-template-columns:1fr;
    }

    .step-box .btn-primary,
    .kmeans-run-panel .btn-primary{
        width:100%;
    }
}
</style>

<div class="main-content">

    <div class="data-panel">

        <!-- HEADER -->
        <div class="data-header">
            <h2>K-Means Clustering</h2>
        </div>

        <!-- ALERT -->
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

        <!-- FORM TAHAP 1: ELBOW METHOD -->
        <?php if(!$elbow_sudah_diproses): ?>
        <form method="POST" class="step-box step-box-clean">
            <div class="step-grid-elbow">
                <div class="elbow-action-title">
                    <div class="stage-form-title">Elbow Method</div>
                    <span class="step-subtitle">Jalankan tahap ini terlebih dahulu sebelum memilih jumlah cluster.</span>
                </div>

                <button type="submit" name="proses_elbow" class="btn-primary">
                    Jalankan Elbow
                </button>
            </div>
        </form>
        <?php endif; ?>

        <!-- AREA YANG BISA DISCROLL -->
        <div class="kmeans-scroll">

            <div class="kmeans-stage-wrapper">

                <?php if(!$elbow_sudah_diproses): ?>

                    <div class="kmeans-empty-state">
                        <h3>Elbow Method belum dijalankan</h3>
                        <p>
                            Silakan jalankan <strong>Elbow Method</strong> terlebih dahulu.
                            Setelah hasil Elbow tampil, pilih jumlah cluster yang sesuai, lalu lanjutkan ke proses K-Means.
                        </p>
                    </div>

                <?php endif; ?>

                <?php if($elbow_sudah_diproses): ?>

                    <!-- TAHAP 1: ELBOW METHOD -->
                    <div class="stage-title-full stage-title-with-action">
                        <span>Elbow Method</span>

                        <button type="button" id="btnElbowInfo" class="btn-info">
                            Informasi
                        </button>
                    </div>

                    <div id="elbowInfoPopup" class="info-popup elbow-info-popup" style="display:none;">
                        <h3>Keterangan Elbow Method</h3>

                        <p>
                            <strong>Grafik Elbow Method</strong> digunakan untuk membantu menentukan jumlah cluster optimal
                            dengan melihat penurunan nilai inertia.
                        </p>

                        <p>
                            <strong>Nilai Inertia untuk Setiap K</strong> menampilkan angka detail dari setiap jumlah cluster,
                            sehingga peneliti dapat melihat perubahan penurunan nilai inertia.
                        </p>


                    </div>

                    <div class="kmeans-stage-row">

                        <div class="kmeans-chart-card">
                            <h3>Grafik Elbow Method</h3>
                            <canvas id="elbowChart"></canvas>
                        </div>

                        <div class="kmeans-box-section elbow-detail-card">
                            <div class="kmeans-section-title">Nilai Inertia untuk Setiap K</div>

                            <div class="table-wrapper elbow-detail-wrapper">
                                <table class="elbow-detail-table">
                                    <thead>
                                        <tr>
                                            <th>Jumlah Cluster (K)</th>
                                            <th>Nilai Inertia</th>
                                            <th>Penurunan</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php foreach($elbow_rows as $row): ?>
                                            <tr class="<?= ($row['k'] == $optimal_k) ? 'selected-elbow-row' : ''; ?>">
                                                <td><strong><?= $row['k']; ?> Cluster</strong></td>
                                                <td><?= number_format($row['inertia'], 2); ?></td>
                                                <td>
                                                    <?= ($row['drop'] !== null) ? number_format($row['drop'], 2) : '-'; ?>
                                                </td>
                                                <td>
                                                    <div class="rekomendasi-wrap">
                                                        <?php if($row['k'] == $optimal_k): ?>
                                                            <span class="rekom-badge optimal">★ Penurunan Terbesar</span>
                                                        <?php else: ?>
                                                            -
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    <div class="kmeans-divider"></div>

                    <!-- FORM TAHAP 2: K-MEANS -->
                    <div class="kmeans-run-panel">
                        <form method="POST" class="step-box step-box-clean">
                            <div class="step-grid">

                                <div class="step-group">
                                    <label>Jumlah Cluster</label>
                                    <select name="k">
                                        <?php for($i = 2; $i <= 10; $i++): ?>
                                            <option value="<?= $i; ?>" <?= ($k == $i) ? 'selected' : ''; ?>>
                                                <?= $i; ?> Cluster
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>

                                <div class="step-group">
                                    <label>Tahap yang Ditampilkan</label>
                                    <div class="kmeans-option-checklist">
                                        <label class="kmeans-check-item">
                                            <input type="checkbox" name="show_konvergensi" value="1" <?= ($show_konvergensi) ? 'checked' : ''; ?>>
                                            <span>Proses Konvergensi</span>
                                        </label>

                                        <label class="kmeans-check-item">
                                            <input type="checkbox" name="show_silhouette" value="1" <?= ($show_silhouette) ? 'checked' : ''; ?>>
                                            <span>Silhouette Score</span>
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" name="proses_kmeans" class="btn-primary">
                                    Proses K-Means
                                </button>

                            </div>
                        </form>
                    </div>

                <?php endif; ?>

                <?php if($elbow_sudah_diproses && !$kmeans_sudah_diproses): ?>

                    <div class="kmeans-empty-state">
                        <h3>K-Means belum diproses</h3>
                        <p>
                            Hasil Elbow Method sudah tampil. Silakan pilih jumlah cluster berdasarkan grafik dan tabel Elbow,
                            kemudian klik <strong>Proses K-Means</strong> untuk menampilkan hasil clustering.
                        </p>
                    </div>

                <?php endif; ?>

                <?php if($kmeans_sudah_diproses): ?>

                    <!-- TAHAP 2: HASIL CLUSTERING -->
                    <div class="stage-title-full stage-title-with-action">
                        <span>Hasil Clustering</span>

                        <button type="button" id="btnClusterInfo" class="btn-info">
                            Informasi
                        </button>
                    </div>

                    <div id="clusterInfoPopup" class="info-popup stage-info-popup" style="display:none;">
                        <h3>Keterangan Hasil Clustering</h3>

                        <p>
                            <strong>Diagram Batang Cluster</strong> menunjukkan jumlah desa pada setiap cluster.
                        </p>

                        <p>
                            <strong>Pie Chart Cluster</strong> menunjukkan perbandingan persentase jumlah desa pada setiap cluster.
                        </p>
                    </div>

                    <div class="kmeans-stage-row">

                        <div class="kmeans-chart-card">
                            <h3>Diagram Batang Cluster</h3>
                            <canvas id="barChart"></canvas>
                        </div>

                        <div class="kmeans-chart-card">
                            <h3>Pie Chart Cluster</h3>
                            <canvas id="pieChart"></canvas>
                        </div>

                    </div>

                    <?php if($show_konvergensi): ?>

                        <!-- PROSES KONVERGENSI -->
                        <div class="convergence-card">

                            <div class="convergence-header">
                                <h3>
                                    <span class="convergence-title-text">Proses Konvergensi - Perubahan Centroid Setiap Iterasi</span>
                                    <span class="convergence-badge title-badge">
                                        ✓ Konvergen pada Iterasi ke-<?= $converged_iteration ?: $iterations; ?>
                                    </span>
                                </h3>

                                <div class="convergence-header-action" style="display:flex; gap:8px;">
                                    <button type="button" id="btnExportConvergenceExcel" class="btn-secondary" style="white-space:nowrap;">
                                        Export ke Excel
                                    </button>

                                    <button type="button" id="btnConvergenceInfo" class="btn-info">
                                        Informasi
                                    </button>
                                </div>
                            </div>

                            <div id="convergenceInfoPopup" class="info-popup stage-info-popup" style="display:none;">
                                <h3>Keterangan Proses Konvergensi</h3>

                                <p>
                                    <strong>INISIALISASI</strong> adalah tahap penentuan centroid awal sebelum proses K-Means dimulai.
                                </p>

                                <p>
                                    <strong>ITERASI</strong> adalah tahap pembaruan centroid berdasarkan rata-rata data pada setiap cluster.
                                </p>

                                <p>
                                    <strong>KONVERGEN</strong> adalah kondisi ketika centroid sudah stabil sehingga proses K-Means berhenti.
                                </p>

                                <p>
                                    <?php foreach($cluster_cols as $col): ?>
                                        <?= htmlspecialchars($variable_codes[$col] ?? strtoupper($col)); ?>
                                        =
                                        <?= htmlspecialchars($all_variables[$col]['label'] ?? $col); ?>
                                        |
                                    <?php endforeach; ?>
                                </p>
                            </div>

                            <div class="convergence-table-wrapper">
                                <table class="convergence-table" id="convergenceTable">
                                    <thead>
                                        <tr>
                                            <th rowspan="2">Iterasi</th>

                                            <?php for($c = 0; $c < $k; $c++): ?>
                                                <th class="centroid-group-header" colspan="<?= count($cluster_cols); ?>">
                                                    Centroid Cluster <?= $c + 1; ?>
                                                </th>
                                            <?php endfor; ?>
                                        </tr>

                                        <tr>
                                            <?php for($c = 0; $c < $k; $c++): ?>
                                                <?php foreach($cluster_cols as $col_index => $col): ?>
                                                    <th class="<?= ($col_index == 0) ? 'centroid-start' : ''; ?>">
                                                        <?= htmlspecialchars($variable_codes[$col] ?? strtoupper($col)); ?>
                                                    </th>
                                                <?php endforeach; ?>
                                            <?php endfor; ?>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if(!empty($convergence_rows)): ?>
                                            <?php foreach($convergence_rows as $row): ?>
                                                <tr class="<?= ($row['iteration'] == $converged_iteration) ? 'converged-row' : ''; ?>">
                                                    <td>
                                                        <?php
                                                            if($row['iteration'] == 1){
                                                                echo 'INISIALISASI';
                                                            } elseif($row['iteration'] == $converged_iteration){
                                                                echo 'KONVERGEN';
                                                            } else {
                                                                echo 'ITERASI ' . ($row['iteration'] - 1);
                                                            }
                                                        ?>
                                                    </td>

                                                    <?php foreach($row['centroids'] as $centroid_index => $centroid): ?>
                                                        <?php foreach($centroid as $value_index => $value): ?>
                                                            <td class="<?= ($value_index == 0) ? 'centroid-start' : ''; ?>">
                                                                <?= number_format((float)$value, 6); ?>
                                                            </td>
                                                        <?php endforeach; ?>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="<?= 1 + ($k * count($cluster_cols)); ?>">
                                                    Data proses konvergensi belum tersedia.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                        </div>

                        <div class="kmeans-divider"></div>

                    <?php endif; ?>

                    <?php if($show_silhouette): ?>

                        <!-- TAHAP 3: SILHOUETTE -->
                        <div class="stage-title-full stage-title-with-action">
                            <span>Evaluasi Silhouette Score</span>

                            <button type="button" id="btnSilhouetteInfo" class="btn-info">
                                Informasi
                            </button>
                        </div>

                        <div id="silhouetteInfoPopup" class="info-popup stage-info-popup" style="display:none;">
                            <h3>Keterangan Evaluasi Silhouette Score</h3>

                            <p>
                                <strong>Silhouette Score</strong> digunakan untuk menilai seberapa baik setiap desa masuk ke dalam cluster hasil K-Means.
                            </p>

                            <p>
                                Nilai mendekati <strong>1</strong> berarti data sesuai dengan clusternya,
                                nilai mendekati <strong>0</strong> berarti berada di antara dua cluster,
                                sedangkan nilai negatif menunjukkan data kurang tepat pada clusternya.
                            </p>

                            <p>
                                <strong>Ringkasan per cluster</strong> menampilkan jumlah desa, rata-rata silhouette,
                                nilai minimum, dan nilai maksimum pada setiap cluster.
                            </p>
                        </div>

                        <div class="silhouette-full-wrapper">

                            <div class="silhouette-card silhouette-full-chart">
                                <div class="silhouette-header">
                                    <h3>Grafik Silhouette Score Setiap Desa</h3>

                                    <span class="silhouette-badge">
                                        Rata-rata : <?= number_format($silhouette_avg, 4); ?>
                                    </span>
                                </div>

                                <div class="silhouette-chart-box">
                                    <canvas id="silhouetteChart"></canvas>
                                </div>
                            </div>

                            <div class="silhouette-card silhouette-summary-card">
                                <div class="silhouette-header">
                                    <h3>Ringkasan Nilai Silhouette per Cluster</h3>
                                </div>

                                <div class="cluster-summary-list">
                                    <?php foreach($cluster_summary as $summary): ?>
                                        <div class="cluster-summary-item">
                                            <div class="cluster-summary-top">
                                                <span class="badge" style="background: <?= htmlspecialchars($cluster_color_map[$summary['label']] ?? '#1a1a1a'); ?>; color: <?= htmlspecialchars($cluster_text_color_map[$summary['label']] ?? '#ffffff'); ?>;">
                                                    <?= htmlspecialchars($summary['label']); ?>
                                                </span>
                                            </div>

                                            <div class="cluster-summary-grid">
                                                <div>
                                                    <small>Rata-rata Silhouette</small>
                                                    <strong><?= number_format($summary['avg_silhouette'], 6); ?></strong>
                                                </div>

                                                <div>
                                                    <small>Nilai Minimum</small>
                                                    <strong><?= number_format($summary['min_silhouette'], 6); ?></strong>
                                                </div>

                                                <div>
                                                    <small>Nilai Maksimum</small>
                                                    <strong><?= number_format($summary['max_silhouette'], 6); ?></strong>
                                                </div>

                                                <div>
                                                    <small>Jumlah Desa</small>
                                                    <strong><?= $summary['jumlah']; ?> Desa</strong>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                        </div>

                    <?php endif; ?>

                    <!-- DETAIL HASIL CLUSTERING DAN SILHOUETTE -->
                    <div class="silhouette-full-wrapper">
                        <div class="silhouette-card silhouette-process-table-card">
                            <div class="silhouette-header silhouette-process-header">
                                <h3>Detail Hasil Clustering dan Silhouette</h3>

                                <div class="silhouette-search-box" style="display:flex; align-items:center; gap:8px;">
                                    <input
                                        type="text"
                                        id="searchDesa"
                                        placeholder="Cari nama desa..."
                                        autocomplete="off"
                                    >
                                    <button type="button" id="btnExportExcel" class="btn-secondary" style="white-space:nowrap;">
                                        Export ke Excel
                                    </button>
                                </div>
                            </div>

                            <div class="table-wrapper silhouette-process-wrapper">
                                <table class="silhouette-process-table" id="silhouetteProcessTable">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Desa</th>
                                            <th>Cluster</th>
                                            <th>Nilai Silhouette</th>

                                            <?php foreach($cluster_cols as $col): ?>
                                                <th>
                                                    <?= htmlspecialchars($all_variables[$col]['label'] ?? $col); ?>
                                                </th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>

                                    <tbody id="silhouetteProcessTableBody">
                                        <?php $no = 1; ?>
                                        <?php foreach($silhouette_detail_rows as $row): ?>
                                            <tr data-desa="<?= htmlspecialchars(strtolower($row['desa'])); ?>">
                                                <td class="row-number"><?= $no++; ?></td>

                                                <td><?= htmlspecialchars($row['desa']); ?></td>

                                                <td>
                                                    <span class="badge" style="background: <?= htmlspecialchars($cluster_color_map[$row['label']] ?? '#1a1a1a'); ?>; color: <?= htmlspecialchars($cluster_text_color_map[$row['label']] ?? '#ffffff'); ?>;">
                                                        <?= htmlspecialchars($row['label']); ?>
                                                    </span>
                                                </td>

                                                <td>
                                                    <strong><?= number_format($row['value'], 6); ?></strong>
                                                </td>

                                                <?php foreach($cluster_cols as $col): ?>
                                                    <td>
                                                        <?= number_format((float)($row['variables'][$col] ?? 0), 6); ?>
                                                    </td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php endif; ?>

            </div>
        </div>
    </div>

    <?php if($kmeans_sudah_diproses): ?>
        <a href="pemetaan.php" class="next-btn">
            <span class="arrow">→</span>
            <span class="text">Lanjut Ke Pemetaan</span>
        </a>
    <?php endif; ?>

</div>

<script>
function initStageInfo(buttonId, popupId){
    const button = document.getElementById(buttonId);
    const popup = document.getElementById(popupId);

    if(button && popup){
        button.addEventListener('click', function(e){
            e.stopPropagation();
            const isVisible = popup.style.display === 'block';
            popup.style.display = isVisible ? 'none' : 'block';
        });

        document.addEventListener('click', function(e){
            if(!button.contains(e.target) && !popup.contains(e.target)){
                popup.style.display = 'none';
            }
        });
    }
}

initStageInfo('btnElbowInfo', 'elbowInfoPopup');
initStageInfo('btnClusterInfo', 'clusterInfoPopup');
initStageInfo('btnConvergenceInfo', 'convergenceInfoPopup');
initStageInfo('btnSilhouetteInfo', 'silhouetteInfoPopup');

<?php if($elbow_sudah_diproses): ?>

const elbowLabels = <?= json_encode(array_keys($inertias_chart)); ?>;
const elbowValues = <?= json_encode(array_values($inertias_chart)); ?>;

const elbowCanvas = document.getElementById('elbowChart');

if(elbowCanvas){
    const elbowCtx = elbowCanvas.getContext('2d');

    new Chart(elbowCtx, {
        type: 'line',
        data: {
            labels: elbowLabels.map(k => k + ' Cluster'),
            datasets: [{
                label: 'Nilai Inertia',
                data: elbowValues,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                borderWidth: 3,
                fill: true,
                tension: 0.35,
                pointRadius: 6,
                pointHoverRadius: 9,
                pointHitRadius: 18,
                pointBackgroundColor: '#2563eb',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            resizeDelay: 100,
            interaction: {
                mode: 'nearest',
                intersect: false
            },
            hover: {
                mode: 'nearest',
                intersect: false,
                onHover: function(event, activeElements){
                    event.native.target.style.cursor = activeElements.length ? 'pointer' : 'default';
                }
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        boxHeight: 12,
                        font: {
                            size: 12,
                            weight: '600'
                        }
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(26, 26, 26, 0.92)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        title: function(context){
                            return context[0].label;
                        },
                        label: function(context){
                            return 'Inertia: ' + Number(context.raw).toLocaleString('id-ID', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            });
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Jumlah Cluster (K)',
                        font: {
                            size: 12,
                            weight: '700'
                        }
                    },
                    ticks: {
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Nilai Inertia',
                        font: {
                            size: 12,
                            weight: '700'
                        }
                    },
                    ticks: {
                        font: {
                            size: 12
                        },
                        callback: function(value){
                            return Number(value).toLocaleString('id-ID');
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.06)'
                    }
                }
            }
        }
    });
}

<?php endif; ?>

<?php if($kmeans_sudah_diproses): ?>

const chartLabels = <?= json_encode($chart_labels); ?>;
const chartCounts = <?= json_encode($chart_counts); ?>;
const chartColors = <?= json_encode($chart_colors); ?>;
const clusterColorMap = <?= json_encode($cluster_color_map); ?>;

const silhouetteLabels = <?= json_encode($silhouette_chart_labels); ?>;
const silhouetteValues = <?= json_encode($silhouette_chart_values); ?>;
const silhouetteClusters = <?= json_encode($silhouette_chart_clusters); ?>;
const silhouetteDesa = <?= json_encode($silhouette_chart_desa); ?>;
const silhouetteAverage = <?= json_encode(round($silhouette_avg, 6)); ?>;

const barValueLabelPlugin = {
    id: 'barValueLabelPlugin',
    afterDatasetsDraw(chart){
        if(!chart.canvas || chart.canvas.id !== 'barChart'){
            return;
        }

        const {ctx} = chart;
        const dataset = chart.data.datasets[0];
        const meta = chart.getDatasetMeta(0);

        ctx.save();
        ctx.fillStyle = '#1a1a1a';
        ctx.font = 'bold 12px Arial';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';

        meta.data.forEach(function(bar, index){
            const value = dataset.data[index];

            if(value === null || value === undefined){
                return;
            }

            const safeY = Math.max(bar.y - 8, chart.chartArea.top + 14);
            ctx.fillText(value + ' Desa', bar.x, safeY);
        });

        ctx.restore();
    }
};

if(typeof Chart !== 'undefined'){
    Chart.register(barValueLabelPlugin);
}

const barCanvas = document.getElementById('barChart');

if(barCanvas){
    const barCtx = barCanvas.getContext('2d');

    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: chartLabels,
            datasets: [{
                label: 'Jumlah Desa',
                data: chartCounts,
                backgroundColor: chartColors,
                borderColor: chartColors,
                borderWidth: 1,
                borderRadius: 8,
                barPercentage: 0.65,
                categoryPercentage: 0.70
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            resizeDelay: 100,
            layout: {
                padding: {
                    top: 30,
                    right: 12,
                    left: 8,
                    bottom: 8
                }
            },
            interaction: {
                mode: 'index',
                intersect: false
            },
            hover: {
                mode: 'index',
                intersect: false,
                onHover: function(event, activeElements){
                    event.native.target.style.cursor = activeElements.length ? 'pointer' : 'default';
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(26, 26, 26, 0.92)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    padding: 12,
                    displayColors: true,
                    callbacks: {
                        title: function(context){
                            return 'Cluster: ' + context[0].label;
                        },
                        label: function(context){
                            return 'Jumlah Desa: ' + Number(context.raw).toLocaleString('id-ID') + ' Desa';
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Cluster',
                        font: {
                            size: 12,
                            weight: '700'
                        }
                    },
                    ticks: {
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grace: '25%',
                    title: {
                        display: true,
                        text: 'Jumlah Desa',
                        font: {
                            size: 12,
                            weight: '700'
                        }
                    },
                    ticks: {
                        precision: 0,
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.06)'
                    }
                }
            }
        }
    });
}

const pieCanvas = document.getElementById('pieChart');

if(pieCanvas){
    const pieCtx = pieCanvas.getContext('2d');

    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: chartLabels,
            datasets: [{
                data: chartCounts,
                backgroundColor: chartColors,
                borderColor: '#ffffff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: {
                        font: {
                            size: 12,
                            weight: '600'
                        },
                        padding: 14
                    }
                },
                tooltip: {
                    enabled: true,
                    backgroundColor: 'rgba(26, 26, 26, 0.92)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    padding: 12,
                    callbacks: {
                        title: function(context){
                            return 'Cluster: ' + context[0].label;
                        },
                        label: function(context){
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const value = context.raw;
                            const percent = total > 0 ? ((value / total) * 100).toFixed(2) : 0;

                            return [
                                'Jumlah Desa: ' + Number(value).toLocaleString('id-ID') + ' Desa',
                                'Persentase: ' + percent + '%'
                            ];
                        }
                    }
                }
            }
        }
    });
}

let silhouetteColors = silhouetteClusters.map(label => {
    return clusterColorMap[label] || '#1a1a1a';
});

const averageLinePlugin = {
    id: 'averageLinePlugin',
    afterDatasetsDraw(chart){
        const {ctx, chartArea, scales} = chart;
        const yScale = scales.y;
        const y = yScale.getPixelForValue(silhouetteAverage);

        ctx.save();
        ctx.beginPath();
        ctx.setLineDash([6, 6]);
        ctx.moveTo(chartArea.left, y);
        ctx.lineTo(chartArea.right, y);
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'red';
        ctx.stroke();

        ctx.setLineDash([]);
        ctx.fillStyle = 'red';
        ctx.font = 'bold 11px Arial';
        ctx.fillText('Rata-rata: ' + Number(silhouetteAverage).toFixed(4), chartArea.right - 120, y - 6);

        ctx.restore();
    }
};

const silhouetteCanvas = document.getElementById('silhouetteChart');

if(silhouetteCanvas){
    new Chart(silhouetteCanvas, {
        type: 'bar',
        data: {
            labels: silhouetteLabels,
            datasets: [{
                label: 'Silhouette Coefficient',
                data: silhouetteValues,
                backgroundColor: silhouetteColors,
                borderColor: silhouetteColors,
                borderWidth: 1,
                borderRadius: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 10,
                    callbacks: {
                        title: function(context){
                            const index = context[0].dataIndex;
                            return silhouetteDesa[index];
                        },
                        label: function(context){
                            const index = context.dataIndex;
                            return [
                                'Cluster: ' + silhouetteClusters[index],
                                'Silhouette: ' + Number(context.raw).toFixed(4)
                            ];
                        }
                    }
                }
            },
            scales: {
                x: {
                    title: {
                        display: true,
                        text: 'Data Point (Desa) - Diurutkan per Cluster'
                    },
                    ticks: {
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 12
                    },
                    grid: {
                        display: false
                    }
                },
                y: {
                    min: -0.2,
                    max: 1,
                    title: {
                        display: true,
                        text: 'Silhouette Coefficient (S)'
                    },
                    ticks: {
                        stepSize: 0.1
                    }
                }
            }
        },
        plugins: [averageLinePlugin]
    });
}

const searchDesa = document.getElementById('searchDesa');
const silhouetteProcessTableBody = document.getElementById('silhouetteProcessTableBody');

if(searchDesa && silhouetteProcessTableBody){
    const allRows = Array.from(silhouetteProcessTableBody.querySelectorAll('tr'));

    searchDesa.addEventListener('input', function(){
        const keyword = this.value.toLowerCase().trim();
        let nomor = 1;

        allRows.forEach(function(row){
            const namaDesa = row.dataset.desa || row.cells[1].textContent.toLowerCase();

            if(namaDesa.includes(keyword)){
                row.style.display = '';

                const numberCell = row.querySelector('.row-number');

                if(numberCell){
                    numberCell.textContent = nomor++;
                }
            } else {
                row.style.display = 'none';
            }
        });
    });
}

/* =========================
   EXPORT KE EXCEL
   Menggunakan SheetJS (xlsx.full.min.js)
   Mengambil data langsung dari tabel #silhouetteProcessTable
   (mengikuti baris yang sedang tampil / hasil pencarian)
========================= */
const btnExportExcel = document.getElementById('btnExportExcel');

if(btnExportExcel){
    btnExportExcel.addEventListener('click', function(){
        const table = document.getElementById('silhouetteProcessTable');

        if(!table || typeof XLSX === 'undefined'){
            alert('Gagal export: tabel atau library Excel tidak ditemukan.');
            return;
        }

        // Ambil hanya baris yang sedang terlihat (menghormati hasil pencarian)
        const visibleTable = table.cloneNode(true);
        const tbody = visibleTable.querySelector('tbody');

        if(tbody){
            Array.from(tbody.querySelectorAll('tr')).forEach(function(row){
                const originalRow = document.querySelector('#silhouetteProcessTableBody tr[data-desa="' + row.getAttribute('data-desa') + '"]');

                if(originalRow && originalRow.style.display === 'none'){
                    row.remove();
                }
            });
        }

        const worksheet = XLSX.utils.table_to_sheet(visibleTable, { raw: false });
        const workbook = XLSX.utils.book_new();

        XLSX.utils.book_append_sheet(workbook, worksheet, 'Hasil Clustering');

        const today = new Date();
        const tanggal = today.toISOString().slice(0, 10);

        XLSX.writeFile(workbook, 'Hasil_Clustering_KMeans_' + tanggal + '.xlsx');
    });
}

/* =========================
   EXPORT TABEL KONVERGENSI KE EXCEL
========================= */
const btnExportConvergenceExcel = document.getElementById('btnExportConvergenceExcel');

if(btnExportConvergenceExcel){
    btnExportConvergenceExcel.addEventListener('click', function(){
        const convergenceTable = document.getElementById('convergenceTable');

        if(!convergenceTable || typeof XLSX === 'undefined'){
            alert('Gagal export: tabel konvergensi atau library Excel tidak ditemukan.');
            return;
        }

        const worksheet = XLSX.utils.table_to_sheet(convergenceTable, { raw: false });
        const workbook = XLSX.utils.book_new();

        XLSX.utils.book_append_sheet(workbook, worksheet, 'Proses Konvergensi');

        const today = new Date();
        const tanggal = today.toISOString().slice(0, 10);

        XLSX.writeFile(workbook, 'Proses_Konvergensi_KMeans_' + tanggal + '.xlsx');
    });
}

<?php endif; ?>
</script>

<?php include '../includes/footer.php'; ?>