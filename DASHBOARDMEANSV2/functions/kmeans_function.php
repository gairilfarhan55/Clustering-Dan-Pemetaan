<?php

function euclidean_distance($a, $b){
    $sum = 0;

    for($i = 0; $i < count($a); $i++){
        $sum += pow($a[$i] - $b[$i], 2);
    }

    return sqrt($sum);
}

/**
 * Memilih index berdasarkan bobot probabilitas.
 */
function weighted_random_index($weights){
    $total = array_sum($weights);

    if($total <= 0){
        return array_rand($weights);
    }

    $rand = mt_rand() / mt_getrandmax() * $total;
    $cumulative = 0;

    foreach($weights as $index => $weight){
        $cumulative += $weight;

        if($rand <= $cumulative){
            return $index;
        }
    }

    return array_key_last($weights);
}

/**
 * Inisialisasi centroid awal menggunakan K-Means++.
 */
function kmeans_plus_plus_init($X, $k, $random_state = 42){
    $n_samples = count($X);
    $centroids = [];
    $selected_indices = [];

    mt_srand($random_state);

    // 1. Pilih centroid pertama secara acak
    $first_index = array_rand($X);
    $centroids[] = $X[$first_index];
    $selected_indices[] = $first_index;

    // 2. Pilih centroid berikutnya berdasarkan jarak terjauh/probabilitas jarak kuadrat
    while(count($centroids) < $k){
        $distances = [];

        for($i = 0; $i < $n_samples; $i++){
            // Jika data sudah terpilih sebagai centroid, bobotnya dibuat 0
            if(in_array($i, $selected_indices)){
                $distances[$i] = 0;
                continue;
            }

            $min_dist = INF;

            foreach($centroids as $centroid){
                $dist = euclidean_distance($X[$i], $centroid);

                if($dist < $min_dist){
                    $min_dist = $dist;
                }
            }

            // K-Means++ memakai jarak kuadrat sebagai bobot
            $distances[$i] = pow($min_dist, 2);
        }

        $next_index = weighted_random_index($distances);

        // Jaga-jaga agar centroid tidak dobel
        if(!in_array($next_index, $selected_indices)){
            $centroids[] = $X[$next_index];
            $selected_indices[] = $next_index;
        } else {
            // Fallback jika index terpilih sudah ada
            $available_indices = array_values(array_diff(array_keys($X), $selected_indices));

            if(empty($available_indices)){
                break;
            }

            $next_index = $available_indices[array_rand($available_indices)];
            $centroids[] = $X[$next_index];
            $selected_indices[] = $next_index;
        }
    }

    return $centroids;
}

function kmeans_clustering($X, $k, $random_state = 42){
    $n_samples = count($X);

    if($n_samples == 0){
        return [
            'labels' => [],
            'centroids' => [],
            'inertia' => 0,
            'iterations' => 0,
            'history' => []
        ];
    }

    $n_features = count($X[0]);

    if($k > $n_samples){
        $k = $n_samples;
    }

    // Semua K sekarang memakai K-Means++
    $n_init = 10;

    $best_labels = [];
    $best_centroids = [];
    $best_inertia = INF;
    $best_iterations = 0;
    $best_history = [];

    for($init = 0; $init < $n_init; $init++){

        // Centroid awal menggunakan K-Means++
        $centroids = kmeans_plus_plus_init($X, $k, $random_state + $init);

        $max_iterations = 300;
        $tol = 0.0001;
        $history = [];

        // Simpan centroid awal
        $history[0] = $centroids;

        for($iter = 0; $iter < $max_iterations; $iter++){

            $labels = [];

            // 1. Hitung jarak setiap data ke centroid
            for($i = 0; $i < $n_samples; $i++){
                $min_dist = INF;
                $best_cluster = 0;

                for($c = 0; $c < $k; $c++){
                    $dist = euclidean_distance($X[$i], $centroids[$c]);

                    if($dist < $min_dist){
                        $min_dist = $dist;
                        $best_cluster = $c;
                    }
                }

                $labels[$i] = $best_cluster;
            }

            // 2. Hitung centroid baru
            $new_centroids = array_fill(0, $k, array_fill(0, $n_features, 0));
            $counts = array_fill(0, $k, 0);

            for($i = 0; $i < $n_samples; $i++){
                $cluster = $labels[$i];
                $counts[$cluster]++;

                for($j = 0; $j < $n_features; $j++){
                    $new_centroids[$cluster][$j] += $X[$i][$j];
                }
            }

            for($c = 0; $c < $k; $c++){
                if($counts[$c] > 0){
                    for($j = 0; $j < $n_features; $j++){
                        $new_centroids[$c][$j] /= $counts[$c];
                    }
                } else {
                    // Jika cluster kosong, centroid lama dipertahankan
                    $new_centroids[$c] = $centroids[$c];
                }
            }

            // 3. Cek perubahan centroid
            $max_shift = 0;

            for($c = 0; $c < $k; $c++){
                for($j = 0; $j < $n_features; $j++){
                    $shift = abs($new_centroids[$c][$j] - $centroids[$c][$j]);

                    if($shift > $max_shift){
                        $max_shift = $shift;
                    }
                }
            }

            $centroids = $new_centroids;
            $iterations = $iter + 1;

            // Simpan riwayat centroid setiap iterasi
            $history[$iterations] = $centroids;

            // Jika perubahan centroid sangat kecil, proses berhenti
            if($max_shift < $tol){
                break;
            }
        }

        // 4. Hitung inertia
        $inertia = 0;

        for($i = 0; $i < $n_samples; $i++){
            $cluster = $labels[$i];
            $dist = euclidean_distance($X[$i], $centroids[$cluster]);
            $inertia += pow($dist, 2);
        }

        // 5. Simpan hasil terbaik dari beberapa inisialisasi
        if($inertia < $best_inertia){
            $best_inertia = $inertia;
            $best_labels = $labels;
            $best_centroids = $centroids;
            $best_iterations = $iterations;
            $best_history = $history;
        }
    }

    return [
        'labels' => $best_labels,
        'centroids' => $best_centroids,
        'inertia' => $best_inertia,
        'iterations' => $best_iterations,
        'history' => $best_history
    ];
}

function getClusterColor($label){
    if($label == 'Tinggi') return 'badge-tinggi';
    if($label == 'Sedang') return 'badge-sedang';
    if($label == 'Rendah') return 'badge-rendah';

    return 'badge-default';
}
?>