<?php

function silhouette_scores($X, $labels, $k){
    $n = count($X);
    $scores = [];

    if($n == 0){
        return $scores;
    }

    for($i = 0; $i < $n; $i++){
        $same_cluster_dist = [];
        $other_cluster_dist = [];

        for($j = 0; $j < $n; $j++){
            if($i == $j){
                continue;
            }

            $dist = euclidean_distance($X[$i], $X[$j]);

            if($labels[$i] == $labels[$j]){
                $same_cluster_dist[] = $dist;
            } else {
                $other_cluster_dist[$labels[$j]][] = $dist;
            }
        }

        $a = count($same_cluster_dist) > 0
            ? array_sum($same_cluster_dist) / count($same_cluster_dist)
            : 0;

        $b_values = [];

        foreach($other_cluster_dist as $cluster => $distances){
            if(count($distances) > 0){
                $b_values[] = array_sum($distances) / count($distances);
            }
        }

        $b = count($b_values) > 0 ? min($b_values) : 0;

        if(max($a, $b) == 0){
            $scores[$i] = 0;
        } else {
            $scores[$i] = ($b - $a) / max($a, $b);
        }
    }

    return $scores;
}

function average_silhouette_score($X, $labels, $k){
    $scores = silhouette_scores($X, $labels, $k);

    if(empty($scores)){
        return 0;
    }

    return round(array_sum($scores) / count($scores), 6);
}