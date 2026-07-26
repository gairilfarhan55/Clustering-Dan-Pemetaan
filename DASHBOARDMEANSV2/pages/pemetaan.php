<?php
session_start();

if(!isset($_SESSION['login']) || $_SESSION['login'] !== true){
    header("Location: ../index.php");
    exit();
}

include '../config/koneksi.php';

/* =========================
   AMBIL DATA SESSION
========================= */
$data_cluster = $_SESSION['data_cluster'] ?? [];
$k = $_SESSION['cluster_k'] ?? 3;
$data_normalisasi = $_SESSION['data_normalisasi'] ?? [];
$selected_variables = $_SESSION['cluster_variables'] ?? ($_SESSION['normalisasi_variables'] ?? ($_SESSION['processed_variables'] ?? []));

$display_labels = [
    'rasio_bayi_normal' => 'Rasio Bayi Normal',
    'rasio_ibu_normal' => 'Rasio Ibu Normal',
    'rasio_bayi_periksa' => 'Rasio Bayi Periksa',
    'rasio_ibu_periksa' => 'Rasio Ibu Periksa',
    'ptri' => 'Puskesmas Tanpa Rawat Inap',
    'jarak_ptri' => 'Jarak PTRI Terdekat',
    'pustu' => 'Puskesmas Pembantu',
    'jarak_pustu' => 'Jarak PUSTU Terdekat',
    'rb' => 'Rumah Bersalin',
    'jarak_rb' => 'Jarak Rumah Bersalin',
    'posyandu' => 'Jumlah Posyandu'
];

/* =========================
   NORMALISASI NAMA DESA
========================= */
function normalizeDesaKeyMap($name){
    $name = strtolower(trim((string)$name));
    $name = str_replace(['kelurahan ', 'desa '], '', $name);
    $name = preg_replace('/[^a-z0-9]+/i', '', $name);
    return $name;
}

/* =========================
   FUNGSI BANTUAN
========================= */
function euclideanDistanceMap($a, $b){
    $sum = 0;
    $count = min(count($a), count($b));

    for($i = 0; $i < $count; $i++){
        $sum += pow((float)$a[$i] - (float)$b[$i], 2);
    }

    return sqrt($sum);
}

function calculateSilhouetteValuesMap($X, $labels){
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

            $distance = euclideanDistanceMap($X[$i], $X[$j]);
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

/* =========================
   WARNA CLUSTER
========================= */
$cluster_color_map = [];
$cluster_text_color_map = [];
$sorted_labels = [];

if(!empty($data_cluster)){
    $unique_labels = array_values(array_unique(array_column($data_cluster, 'label')));

    if(in_array('Tinggi', $unique_labels) || in_array('Sedang', $unique_labels) || in_array('Rendah', $unique_labels)){
        foreach(['Tinggi', 'Sedang', 'Rendah'] as $label){
            if(in_array($label, $unique_labels)){
                $sorted_labels[] = $label;
            }
        }

        foreach($unique_labels as $label){
            if(!in_array($label, $sorted_labels)){
                $sorted_labels[] = $label;
            }
        }
    } else {
        usort($unique_labels, function($a, $b){
            preg_match('/(\d+)/', $a, $ma);
            preg_match('/(\d+)/', $b, $mb);

            $na = isset($ma[1]) ? (int)$ma[1] : 999;
            $nb = isset($mb[1]) ? (int)$mb[1] : 999;

            if($na == $nb){
                return strcmp($a, $b);
            }

            return $na <=> $nb;
        });

        $sorted_labels = $unique_labels;
    }

    $priority_colors = [
        'Tinggi' => '#dc3545',
        'Sedang' => '#ffc107',
        'Rendah' => '#198754'
    ];

    $default_colors = [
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

    foreach($sorted_labels as $i => $label){
        if(isset($priority_colors[$label])){
            $cluster_color_map[$label] = $priority_colors[$label];
        } else {
            $cluster_color_map[$label] = $default_colors[$i % count($default_colors)];
        }

        $cluster_text_color_map[$label] = ($label == 'Sedang') ? '#1a1a1a' : '#ffffff';
    }

    if(!empty($_SESSION['cluster_color_map']) && is_array($_SESSION['cluster_color_map'])){
        foreach($sorted_labels as $label){
            if(isset($_SESSION['cluster_color_map'][$label])){
                $cluster_color_map[$label] = $_SESSION['cluster_color_map'][$label];
            }

            if(isset($_SESSION['cluster_text_color_map'][$label])){
                $cluster_text_color_map[$label] = $_SESSION['cluster_text_color_map'][$label];
            }
        }
    }

    if(!empty($_SESSION['cluster_sorted_labels']) && is_array($_SESSION['cluster_sorted_labels'])){
        $session_sorted = [];

        foreach($_SESSION['cluster_sorted_labels'] as $label){
            if(in_array($label, $sorted_labels) && !in_array($label, $session_sorted)){
                $session_sorted[] = $label;
            }
        }

        foreach($sorted_labels as $label){
            if(!in_array($label, $session_sorted)){
                $session_sorted[] = $label;
            }
        }

        $sorted_labels = $session_sorted;
    }
}

/* =========================
   DATA RINGKASAN DAN TABEL
========================= */
$cluster_counts = [];
$cluster_map = [];

foreach($data_cluster as $idx => $item){
    $label = $item['label'] ?? 'Tidak Ada';
    $desa = $item['desa'] ?? '-';

    if(!isset($cluster_counts[$label])){
        $cluster_counts[$label] = 0;
    }

    $cluster_counts[$label]++;

    $desa_key_raw = strtolower(trim($desa));
    $desa_key_norm = normalizeDesaKeyMap($desa);

    $cluster_map[$desa_key_raw] = [
        'label' => $label,
        'cluster' => $item['cluster'] ?? null,
        'index' => $idx
    ];

    $cluster_map[$desa_key_norm] = [
        'label' => $label,
        'cluster' => $item['cluster'] ?? null,
        'index' => $idx
    ];
}

$ordered_cluster_counts = [];

foreach($sorted_labels as $label){
    if(isset($cluster_counts[$label])){
        $ordered_cluster_counts[$label] = $cluster_counts[$label];
    }
}

foreach($cluster_counts as $label => $count){
    if(!isset($ordered_cluster_counts[$label])){
        $ordered_cluster_counts[$label] = $count;
    }
}

$cluster_counts = $ordered_cluster_counts;

$silhouette_values = [];
$X = [];
$labels_for_silhouette = [];

if(!empty($data_normalisasi) && !empty($selected_variables) && !empty($data_cluster)){
    foreach($data_normalisasi as $idx => $row){
        $vector = [];

        foreach($selected_variables as $col){
            $vector[] = (float)($row[$col] ?? 0);
        }

        $X[] = $vector;

        $desa_name_raw = strtolower(trim($row['desa'] ?? $row['Desa'] ?? ''));
        $desa_name_norm = normalizeDesaKeyMap($row['desa'] ?? $row['Desa'] ?? '');

        $labels_for_silhouette[] = $cluster_map[$desa_name_raw]['label'] ?? ($cluster_map[$desa_name_norm]['label'] ?? ($data_cluster[$idx]['label'] ?? 'Tidak Ada'));
    }

    $silhouette_values = calculateSilhouetteValuesMap($X, $labels_for_silhouette);
}

$combined_data = [];

if(!empty($data_normalisasi)){
    foreach($data_normalisasi as $idx => $row){
        $desa = $row['desa'] ?? $row['Desa'] ?? '-';
        $desa_key = strtolower(trim($desa));
        $desa_key_norm = normalizeDesaKeyMap($desa);

        $cluster_label = $cluster_map[$desa_key]['label'] ?? ($cluster_map[$desa_key_norm]['label'] ?? ($data_cluster[$idx]['label'] ?? 'Tidak Ada'));
        $silhouette = $silhouette_values[$idx] ?? 0;

        $item = [
            'desa' => $desa,
            'cluster_label' => $cluster_label,
            'silhouette_score' => $silhouette
        ];

        foreach($selected_variables as $var){
            $item[$var] = $row[$var] ?? 0;
        }

        $combined_data[] = $item;
    }
}
?>

<?php include '../includes/header.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="../assets/css/pemetaan.css">

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- LIBRARY UNTUK DOWNLOAD PETA -->
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>

<style>
.btn-download-map {
    border: none;
    outline: none;
    background: #2563eb;
    color: #ffffff;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.2s ease;
}

.btn-download-map:hover {
    background: #1d4ed8;
}

.btn-download-map:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}
</style>

<div class="main-content pemetaan-main-content">

    <?php if(empty($data_cluster)): ?>

        <div class="data-panel pemetaan-empty-panel">
            <div class="empty-data">
                <div>
                    <strong>Data clustering belum tersedia.</strong><br>
                    <?php if(!empty($data_normalisasi)): ?>
                        Silakan lakukan proses K-Means terlebih dahulu sebelum membuka halaman pemetaan.
                    <?php else: ?>
                        Silakan lakukan preprocessing dan normalisasi terlebih dahulu.
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if(!empty($data_normalisasi)): ?>
            <a href="kmeans.php" class="next-btn">
                <span class="arrow">→</span>
                <span class="text">Ke K-Means</span>
            </a>
        <?php else: ?>
            <a href="preprocessing.php" class="next-btn">
                <span class="arrow">←</span>
                <span class="text">Ke Preprocessing</span>
            </a>
        <?php endif; ?>

    <?php else: ?>

        <!-- RINGKASAN CLUSTER -->
        <div class="crud-menu-wrapper">
            <div class="crud-menu pemetaan-summary-grid">
                <?php foreach($cluster_counts as $label => $count): ?>
                    <div class="menu-card pemetaan-summary-card">
                        <div class="menu-info">
                            <h3><?= (int)$count; ?> Desa</h3>
                            <p><?= htmlspecialchars($label); ?></p>
                        </div>

                        <div class="menu-icon" style="background: <?= htmlspecialchars($cluster_color_map[$label] ?? '#1a1a1a'); ?>; color: <?= htmlspecialchars($cluster_text_color_map[$label] ?? '#ffffff'); ?>;">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- PANEL PETA -->
        <div class="data-panel pemetaan-panel peta-panel" id="downloadMapArea">
            <div class="data-header">
                <h2>Peta Sebaran Cluster</h2>

                <div class="header-action">
                    <button type="button" id="btnDownloadMap" class="btn-download-map">
                        Download Peta
                    </button>

                    <button type="button" id="btnInfoMap" class="btn-info">
                        Informasi
                    </button>

                    <input type="text" id="searchDesaMap" placeholder="Cari nama desa...">
                </div>
            </div>

            <div id="infoMapPopup" class="info-popup" style="display:none;">
                <h3>Informasi Pemetaan Cluster</h3>
                <p>
                    1. Peta menampilkan sebaran desa berdasarkan hasil cluster K-Means.
                </p>
                <p>
                    2. Warna wilayah mengikuti kategori cluster, sehingga persebaran desa dapat dilihat secara visual.
                </p>
                <p>
                    3. Gunakan kolom pencarian untuk menemukan desa tertentu pada peta.
                </p>
                <p>
                    4. Tombol Download Peta digunakan untuk menyimpan peta sebaran cluster (dipotong pas mengikuti batas GeoJSON) dalam format gambar PNG.
                </p>
            </div>

            <div class="map-scroll-wrapper">
                <div id="map"></div>
            </div>
        </div>

        <!-- PANEL TABEL -->
        <div class="data-panel pemetaan-panel tabel-panel">
            <div class="data-header">
                <h2>Data Hasil Clustering</h2>

                <div class="header-action">
                    <input type="text" id="searchDesa" placeholder="Cari nama desa...">
                </div>
            </div>

            <div class="table-wrapper pemetaan-table-wrapper">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Desa</th>
                            <th>Cluster</th>
                            <th>Silhouette Score</th>

                            <?php foreach($selected_variables as $var): ?>
                                <th><?= htmlspecialchars($display_labels[$var] ?? $var); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody id="tableBody">
                        <?php $no = 1; ?>
                        <?php foreach($combined_data as $row): ?>
                            <?php
                                $cluster_label = $row['cluster_label'] ?? 'Tidak Ada';
                                $badge_color = $cluster_color_map[$cluster_label] ?? '#6c757d';
                                $text_color = $cluster_text_color_map[$cluster_label] ?? '#ffffff';
                            ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><strong><?= htmlspecialchars($row['desa']); ?></strong></td>
                                <td>
                                    <span class="badge-cluster" style="background: <?= htmlspecialchars($badge_color); ?>; color: <?= htmlspecialchars($text_color); ?>;">
                                        <?= htmlspecialchars($cluster_label); ?>
                                    </span>
                                </td>
                                <td><?= number_format((float)$row['silhouette_score'], 6); ?></td>

                                <?php foreach($selected_variables as $var): ?>
                                    <td><?= number_format((float)($row[$var] ?? 0), 6); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

</div>

<?php if(!empty($data_cluster)): ?>
<script>
/* =========================
   DATA DARI PHP
========================= */
const clusterData = <?= json_encode(array_reduce($data_cluster, function($carry, $item){
    $desa = $item['desa'] ?? '';
    $label = $item['label'] ?? 'Tidak Ada';

    $carry[strtolower(trim($desa))] = $label;
    $carry[normalizeDesaKeyMap($desa)] = $label;

    return $carry;
}, [])); ?>;

const clusterColorsFromPHP = <?= json_encode($cluster_color_map); ?>;

function normalizeDesaName(name){
    return String(name || '')
        .toLowerCase()
        .trim()
        .replace(/^desa\s+/i, '')
        .replace(/^kelurahan\s+/i, '')
        .replace(/[^a-z0-9]+/gi, '');
}

function getFeatureDesaName(feature){
    return feature.properties.NAME_4 ||
           feature.properties.Desa ||
           feature.properties.desa ||
           feature.properties.NAMOBJ ||
           feature.properties.NAME ||
           feature.properties.name ||
           '';
}

function getClusterByDesaName(desaName){
    const rawKey = String(desaName || '').toLowerCase().trim();
    const normalizedKey = normalizeDesaName(desaName);

    return clusterData[rawKey] || clusterData[normalizedKey] || null;
}

/* =========================
   MAP LEAFLET
========================= */
const map = L.map('map', {
    scrollWheelZoom: true,
    dragging: true,
    zoomControl: true,
    preferCanvas: true
}).setView([-1.8, 116.3], 9);

L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
    attribution: '&copy; OpenStreetMap &copy; CartoDB',
    subdomains: 'abcd',
    maxZoom: 19,
    crossOrigin: true
}).addTo(map);

let geoJsonLayer = null;
let geoJsonBounds = null;

$.getJSON('../data/Paser1.geojson', function(data){
    geoJsonLayer = L.geoJSON(data, {
        style: function(feature){
            const desaName = getFeatureDesaName(feature);
            const cluster = getClusterByDesaName(desaName);
            const color = clusterColorsFromPHP[cluster] || '#cccccc';

            return {
                fillColor: color,
                color: '#333333',
                weight: 1,
                fillOpacity: 0.72,
                opacity: 0.85
            };
        },
        onEachFeature: function(feature, layer){
            const desaName = getFeatureDesaName(feature);
            const cluster = getClusterByDesaName(desaName) || 'Tidak Ada Data';

            layer.bindTooltip(
                '<b>Desa:</b> ' + desaName + '<br><b>Cluster:</b> ' + cluster,
                {
                    sticky: true,
                    className: 'custom-tooltip'
                }
            );

            layer.on('mouseover', function(){
                layer.setStyle({
                    weight: 3,
                    color: '#000000',
                    fillOpacity: 0.9
                });
            });

            layer.on('mouseout', function(){
                const clusterNow = getClusterByDesaName(desaName);
                const colorNow = clusterColorsFromPHP[clusterNow] || '#cccccc';

                layer.setStyle({
                    fillColor: colorNow,
                    color: '#333333',
                    weight: 1,
                    fillOpacity: 0.72,
                    opacity: 0.85
                });
            });
        }
    }).addTo(map);

    geoJsonBounds = geoJsonLayer.getBounds();

    if(geoJsonBounds.isValid()){
        map.fitBounds(geoJsonBounds);
    }

    setTimeout(function(){
        map.invalidateSize();
    }, 700);

}).fail(function(){
    alert('File GeoJSON tidak ditemukan. Pastikan path benar: ../data/Paser1.geojson');
});

/* =========================
   MAP RESIZE OTOMATIS
   Supaya peta tetap besar dan tidak terpotong
========================= */
window.addEventListener('load', function(){
    setTimeout(function(){
        map.invalidateSize();
    }, 900);
});

window.addEventListener('resize', function(){
    setTimeout(function(){
        map.invalidateSize();
    }, 300);
});

/* =========================
   LEGEND
========================= */
const legend = L.control({position: 'bottomleft'});

legend.onAdd = function(){
    const div = L.DomUtil.create('div', 'legend-box');
    let html = '<span class="legend-title">Keterangan Cluster</span>';

    <?php foreach($cluster_color_map as $label => $color): ?>
        html += `
            <div class="legend-item">
                <span class="legend-color" style="background: <?= htmlspecialchars($color); ?>;"></span>
                <span><?= htmlspecialchars($label); ?></span>
            </div>
        `;
    <?php endforeach; ?>

    html += `
        <div class="legend-item">
            <span class="legend-color" style="background:#cccccc;"></span>
            <span>Tidak Ada Data</span>
        </div>
    `;

    div.innerHTML = html;
    return div;
};

legend.addTo(map);

/* =========================
   DOWNLOAD PETA
   Peta di-fit persis ke batas GeoJSON dulu,
   lalu hasil capture di-crop mengikuti bounding box
   GeoJSON tersebut saja (basemap di luar area dan
   kontrol/legend disembunyikan sementara).
========================= */
const btnDownloadMap = document.getElementById('btnDownloadMap');

if(btnDownloadMap){
    btnDownloadMap.addEventListener('click', function(){
        const mapElement = document.getElementById('map');
        const infoMapPopup = document.getElementById('infoMapPopup');

        if(!mapElement){
            alert('Elemen peta tidak ditemukan.');
            return;
        }

        if(!geoJsonLayer || !geoJsonBounds || !geoJsonBounds.isValid()){
            alert('Data GeoJSON belum selesai dimuat. Silakan tunggu sebentar lalu coba lagi.');
            return;
        }

        btnDownloadMap.disabled = true;
        btnDownloadMap.textContent = 'Memproses...';

        if(infoMapPopup){
            infoMapPopup.style.display = 'none';
        }

        const legendEl = document.querySelector('.legend-box');
        const zoomEl = document.querySelector('.leaflet-control-zoom');
        const attribEl = document.querySelector('.leaflet-control-attribution');

        const hiddenEls = [legendEl, zoomEl, attribEl].filter(Boolean);
        hiddenEls.forEach(function(el){
            el.dataset.prevVisibility = el.style.visibility;
            el.style.visibility = 'hidden';
        });

        function restoreAfterCapture(){
            btnDownloadMap.disabled = false;
            btnDownloadMap.textContent = 'Download Peta';

            hiddenEls.forEach(function(el){
                el.style.visibility = el.dataset.prevVisibility || 'visible';
            });
        }

        // Fit peta persis ke batas GeoJSON tanpa animasi/padding ekstra
        map.fitBounds(geoJsonBounds, { padding: [0, 0], animate: false });
        map.invalidateSize();

        // Beri jeda agar tile & style selesai render sebelum di-capture
        setTimeout(function(){
            const EXPORT_SCALE = 2;

            html2canvas(mapElement, {
                useCORS: true,
                allowTaint: true,
                backgroundColor: '#ffffff',
                scale: EXPORT_SCALE,
                logging: false
            }).then(function(fullCanvas){
                // Hitung posisi piksel batas GeoJSON pada tampilan saat ini,
                // lalu crop manual dari hasil capture penuh menggunakan Canvas API
                // (lebih andal dibanding opsi x/y/width/height bawaan html2canvas).
                const nw = map.latLngToContainerPoint(geoJsonBounds.getNorthWest());
                const se = map.latLngToContainerPoint(geoJsonBounds.getSouthEast());

                const sx = Math.max(0, Math.round(Math.min(nw.x, se.x) * EXPORT_SCALE));
                const sy = Math.max(0, Math.round(Math.min(nw.y, se.y) * EXPORT_SCALE));
                const sw = Math.min(
                    fullCanvas.width - sx,
                    Math.round(Math.abs(se.x - nw.x) * EXPORT_SCALE)
                );
                const sh = Math.min(
                    fullCanvas.height - sy,
                    Math.round(Math.abs(se.y - nw.y) * EXPORT_SCALE)
                );

                const croppedCanvas = document.createElement('canvas');
                croppedCanvas.width = sw;
                croppedCanvas.height = sh;

                const ctx = croppedCanvas.getContext('2d');
                ctx.drawImage(fullCanvas, sx, sy, sw, sh, 0, 0, sw, sh);

                const link = document.createElement('a');
                link.download = 'peta-sebaran-cluster.png';
                link.href = croppedCanvas.toDataURL('image/png');
                link.click();

                restoreAfterCapture();
            }).catch(function(error){
                console.error(error);
                alert('Gagal download peta. Coba ulangi atau gunakan screenshot manual.');

                restoreAfterCapture();
            });
        }, 800);
    });
}

/* =========================
   SEARCH MAP OTOMATIS
========================= */
let lastHighlightedLayer = null;
let mapSearchTimer = null;

function resetHighlightedLayer(){
    if(!lastHighlightedLayer){
        return;
    }

    const feature = lastHighlightedLayer.feature;
    const desaName = getFeatureDesaName(feature);
    const cluster = getClusterByDesaName(desaName);
    const color = clusterColorsFromPHP[cluster] || '#cccccc';

    lastHighlightedLayer.setStyle({
        fillColor: color,
        color: '#333333',
        weight: 1,
        fillOpacity: 0.72,
        opacity: 0.85
    });

    lastHighlightedLayer = null;
}

function searchDesaInMap(keyword){
    if(!geoJsonLayer){
        return;
    }

    keyword = keyword.toLowerCase().trim();

    if(keyword === ''){
        resetHighlightedLayer();
        return;
    }

    let targetLayer = null;

    geoJsonLayer.eachLayer(function(layer){
        if(targetLayer){
            return;
        }

        const feature = layer.feature;
        const desaName = getFeatureDesaName(feature);
        const desaLower = desaName.toLowerCase().trim();
        const desaNorm = normalizeDesaName(desaName);
        const keywordNorm = normalizeDesaName(keyword);

        if(desaLower.includes(keyword) || desaNorm.includes(keywordNorm)){
            targetLayer = layer;
        }
    });

    if(targetLayer){
        resetHighlightedLayer();

        map.fitBounds(targetLayer.getBounds(), {
            padding: [40, 40]
        });

        targetLayer.setStyle({
            weight: 4,
            color: '#000000',
            fillOpacity: 0.95
        });

        targetLayer.openTooltip();
        lastHighlightedLayer = targetLayer;
    }
}

const searchDesaMap = document.getElementById('searchDesaMap');

if(searchDesaMap){
    searchDesaMap.addEventListener('input', function(){
        clearTimeout(mapSearchTimer);

        const keyword = this.value.trim();

        mapSearchTimer = setTimeout(function(){
            searchDesaInMap(keyword);
        }, 300);
    });
}

/* =========================
   SEARCH TABEL
========================= */
const searchDesa = document.getElementById('searchDesa');
const tableBody = document.getElementById('tableBody');
const clearSearch = document.getElementById('clearSearch');

if(searchDesa && tableBody){
    const rows = Array.from(tableBody.querySelectorAll('tr'));

    searchDesa.addEventListener('input', function(){
        const keyword = this.value.toLowerCase().trim();

        rows.forEach(function(row){
            const desa = row.cells[1].textContent.toLowerCase();
            row.style.display = desa.includes(keyword) ? '' : 'none';
        });
    });

    if(clearSearch){
        clearSearch.addEventListener('click', function(){
            searchDesa.value = '';
            rows.forEach(function(row){
                row.style.display = '';
            });
        });
    }
}

/* =========================
   POPUP INFORMASI PETA
========================= */
const btnInfoMap = document.getElementById('btnInfoMap');
const infoMapPopup = document.getElementById('infoMapPopup');

if(btnInfoMap && infoMapPopup){
    btnInfoMap.addEventListener('click', function(e){
        e.stopPropagation();

        const isVisible = infoMapPopup.style.display === 'block';
        infoMapPopup.style.display = isVisible ? 'none' : 'block';
    });

    document.addEventListener('click', function(e){
        if(!btnInfoMap.contains(e.target) && !infoMapPopup.contains(e.target)){
            infoMapPopup.style.display = 'none';
        }
    });
}
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>