<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="topbar">

    <div class="logo">
        <h2>K-Means & Pemetaan</h2>
    </div>

    <ul class="nav-menu">

        <li>
            <a href="dashboard.php"
            class="<?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            Dashboard
            </a>
        </li>

        <li>
            <a href="upload_data.php"
            class="<?= ($current_page == 'upload_data.php') ? 'active' : '' ?>">
            Upload Data
            </a>
        </li>

        <li>
            <a href="preprocessing.php"
            class="<?= ($current_page == 'preprocessing.php') ? 'active' : '' ?>">
            Preprocessing
            </a>
        </li>

        <li>
            <a href="normalisasi.php"
            class="<?= ($current_page == 'normalisasi.php') ? 'active' : '' ?>">
            Normalisasi
            </a>
        </li>

        <li>
            <a href="kmeans.php"
            class="<?= ($current_page == 'kmeans.php') ? 'active' : '' ?>">
            K-Means
            </a>
        </li>

        <li>
            <a href="pemetaan.php"
            class="<?= ($current_page == 'pemetaan.php') ? 'active' : '' ?>">
            Pemetaan
            </a>
        </li>

    </ul>

    <div class="logout-btn">
        <a href="../auth/logout.php">Logout</a>
    </div>

</div>