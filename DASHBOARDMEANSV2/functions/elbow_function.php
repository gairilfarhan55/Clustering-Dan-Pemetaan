<?php

function calculate_inertias($X, $max_k = 10){
    $inertias = [];

    if(empty($X)){
        return $inertias;
    }

    $max_k = min($max_k, count($X));

    for($k = 2; $k <= $max_k; $k++){
        $result = kmeans_clustering($X, $k);
        $inertias[$k] = round($result['inertia'], 6);
    }

    return $inertias;
}