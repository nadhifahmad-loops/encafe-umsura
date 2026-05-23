<?php
include 'config/database.php';
$body_class = 'header-light';
include 'partials/header.php';

$limit = 12;
function getHargaVarianRange($conn, $produk_id) {
    $q = mysqli_query($conn, "SELECT MIN(harga_jual) as min_h, MAX(harga_jual) as max_h FROM produk_varian WHERE produk_id = $produk_id AND is_aktif = 1");
    $r = mysqli_fetch_assoc($q);
    return [
        'min' => $r['min_h'] ? (int)$r['min_h'] : 0,
        'max' => $r['max_h'] ? (int)$r['max_h'] : 0,
    ];
}
$page  = max((int)($_GET['page'] ?? 1), 1);
$start = ($page - 1) * $limit;

// Ambil semua kategori
$listKategori = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Ambil kategori yang dipilih
$kategori = $_GET['kategori'] ?? 'all';

$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'terlaris';

$where = [];
$where[] = "p.is_aktif = 1";
$order = "total_terjual DESC, p.created_at DESC";

$totalProdukAktif = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) total FROM produk WHERE is_aktif = 1")
)['total'];

/* SEARCH */
if ($search !== '') {
  $s = mysqli_real_escape_string($conn, $search);
  $where[] = "p.nama_produk LIKE '%$s%'";
}

/* FILTER */
switch ($filter) {
  case 'tersedia':
    $where[] = "p.stok > 0";
    break;
  case 'termurah':
    $order = "p.harga_jual ASC";
    break;
  case 'termahal':
    $order = "p.harga_jual DESC";
    break;
  case 'terlaris':
    $order = "total_terjual DESC, p.created_at DESC";
    break;
}

/* FILTER KATEGORI */
if ($kategori === 'null') {
    $where[] = "p.kategori_id IS NULL";
} elseif ($kategori !== 'all') {
    $where[] = "p.kategori_id = " . (int)$kategori;
}

$kategoriNamaAktif = null;
if ($kategori !== 'all' && $kategori !== 'null') {
    $katId = (int)$kategori;
    $katQ = mysqli_query($conn, "SELECT nama_kategori FROM kategori WHERE id = $katId LIMIT 1");
    if ($katQ && mysqli_num_rows($katQ) > 0) {
        $kategoriNamaAktif = mysqli_fetch_assoc($katQ)['nama_kategori'];
    }
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* TOTAL DATA */
$total = mysqli_fetch_assoc(
  mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM produk p
    LEFT JOIN (
        SELECT td.produk_id, SUM(td.qty) as total_terjual
        FROM transaksi_detail td
        JOIN transaksi t ON td.transaksi_id = t.id
        WHERE t.status = 'paid'
        GROUP BY td.produk_id
    ) AS penjualan ON p.id = penjualan.produk_id
    $whereSql
  ")
)['total'];

$pages = ceil($total / $limit);

/* DATA */
$data = mysqli_query($conn,"
  SELECT p.*, COALESCE(penjualan.total_terjual, 0) as total_terjual
  FROM produk p
  LEFT JOIN (
      SELECT td.produk_id, SUM(td.qty) as total_terjual
      FROM transaksi_detail td
      JOIN transaksi t ON td.transaksi_id = t.id
      WHERE t.status = 'paid'
      GROUP BY td.produk_id
  ) AS penjualan ON p.id = penjualan.produk_id
  $whereSql
  ORDER BY $order
  LIMIT $start, $limit
");

function formatTerjual($angka) {
    if ($angka >= 1000) return "1rb+ terjual";
    if ($angka > 0)     return "$angka terjual";
    return "Baru";
}

// =============================================
// FUNGSI SMART PAGINATION (dengan ellipsis)
// =============================================
function buildPaginationLinks($currentPage, $totalPages, $search, $filter, $kategori) {
    if ($totalPages <= 1) return '';

    $baseUrl = '?q=' . urlencode($search) . '&filter=' . urlencode($filter) . '&kategori=' . urlencode($kategori);
    $links = [];

    // Tentukan range halaman yang ditampilkan
    $range  = 2; // jumlah halaman di kiri-kanan halaman aktif
    $start  = max(1, $currentPage - $range);
    $end    = min($totalPages, $currentPage + $range);

    // Selalu tampilkan halaman 1
    if ($start > 1) {
        $links[] = ['type' => 'page', 'num' => 1];
        if ($start > 2) $links[] = ['type' => 'ellipsis'];
    }

    // Halaman tengah
    for ($i = $start; $i <= $end; $i++) {
        $links[] = ['type' => 'page', 'num' => $i];
    }

    // Selalu tampilkan halaman terakhir
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) $links[] = ['type' => 'ellipsis'];
        $links[] = ['type' => 'page', 'num' => $totalPages];
    }

    $html = '<div class="pagination">';

    // Tombol Prev
    $prevDisabled = $currentPage <= 1;
    $prevHref     = $prevDisabled ? '#' : "$baseUrl&page=" . ($currentPage - 1);
    $html .= '<a href="' . $prevHref . '" class="page-btn prev' . ($prevDisabled ? ' disabled' : '') . '" aria-label="Halaman sebelumnya">';
    $html .= '<i class="fas fa-chevron-left"></i></a>';

    // Nomor halaman
    $html .= '<div class="page-numbers">';
    foreach ($links as $link) {
        if ($link['type'] === 'ellipsis') {
            $html .= '<span class="page-ellipsis">…</span>';
        } else {
            $isActive = ($link['num'] === $currentPage);
            $href = "$baseUrl&page={$link['num']}";
            $html .= '<a href="' . $href . '" class="page-num' . ($isActive ? ' active' : '') . '">' . $link['num'] . '</a>';
        }
    }
    $html .= '</div>';

    // Tombol Next
    $nextDisabled = $currentPage >= $totalPages;
    $nextHref     = $nextDisabled ? '#' : "$baseUrl&page=" . ($currentPage + 1);
    $html .= '<a href="' . $nextHref . '" class="page-btn next' . ($nextDisabled ? ' disabled' : '') . '" aria-label="Halaman berikutnya">';
    $html .= '<i class="fas fa-chevron-right"></i></a>';

    // Info halaman
    $html .= '<span class="page-info">' . $currentPage . ' / ' . $totalPages . '</span>';

    $html .= '</div>';
    return $html;
}
?>

<section class="product-section">
    <div class="container">

        <!-- HEADER -->
        <div class="product-header">
            <div class="header-left">
                <h2>Semua Produk</h2>
                <?php if ($total > 0): ?>
                <span class="result-count"><?= number_format($total, 0, ',', '.') ?> produk ditemukan</span>
                <?php endif ?>
            </div>

            <form method="get" class="filter-box" id="filterForm">
                <div class="search-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="q" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>"
                        class="search-input" autocomplete="off">
                    <?php if ($search): ?>
                    <button type="button" class="clear-search" onclick="clearSearch()">
                        <i class="fas fa-times"></i>
                    </button>
                    <?php endif ?>
                </div>

                <div class="selects-row">
                    <select name="kategori">
                        <option value="all" <?= $kategori=='all'?'selected':'' ?>>Semua Kategori</option>
                        <option value="null" <?= $kategori=='null'?'selected':'' ?>>Tanpa Kategori</option>
                        <?php
                        // Reset pointer karena mungkin sudah diiterasi
                        mysqli_data_seek($listKategori, 0);
                        while($k = mysqli_fetch_assoc($listKategori)): ?>
                        <option value="<?= $k['id'] ?>" <?= $kategori==$k['id']?'selected':'' ?>>
                            <?= htmlspecialchars($k['nama_kategori']) ?>
                        </option>
                        <?php endwhile ?>
                    </select>

                    <select name="filter">
                        <option value="">Urutkan</option>
                        <option value="tersedia" <?= $filter=='tersedia'?'selected':'' ?>>Tersedia</option>
                        <option value="terlaris" <?= $filter=='terlaris'?'selected':'' ?>>Terlaris</option>
                        <option value="termurah" <?= $filter=='termurah'?'selected':'' ?>>Termurah</option>
                        <option value="termahal" <?= $filter=='termahal'?'selected':'' ?>>Termahal</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- ACTIVE FILTERS -->
        <?php
        $activeFilters = [];
        if ($search) $activeFilters[] = ['label' => "Pencarian: \"$search\"", 'param' => 'q'];
        if ($kategoriNamaAktif) $activeFilters[] = ['label' => "Kategori: $kategoriNamaAktif", 'param' => 'kategori'];
        if ($filter && $filter !== 'terlaris') {
            $filterLabel = ['tersedia'=>'Produk Tersedia','termurah'=>'Termurah','termahal'=>'Termahal'][$filter] ?? $filter;
            $activeFilters[] = ['label' => $filterLabel, 'param' => 'filter'];
        }
        if (!empty($activeFilters)): ?>
        <div class="active-filters">
            <?php foreach($activeFilters as $af): ?>
            <span class="filter-chip">
                <?= htmlspecialchars($af['label']) ?>
            </span>
            <?php endforeach ?>
            <a href="produk.php" class="chip-reset">
                <i class="fas fa-times"></i> Reset
            </a>
        </div>
        <?php endif ?>

        <!-- PRODUCT GRID -->
        <div class="product-grid">

            <?php if($total == 0): ?>
            <div class="empty-product">
                <img src="assets/img/Empty-cuate.svg" width="260" alt="Kosong">
                <?php if($totalProdukAktif == 0): ?>
                <h3>Produk Segera Hadir</h3>
                <p>Saat ini toko belum memiliki produk.<br>Silakan kunjungi kembali dalam waktu dekat.</p>
                <?php else: ?>
                <h3>Produk Tidak Ditemukan</h3>
                <p>Coba gunakan kata kunci atau filter lain.</p>
                <a href="produk.php" class="btn-reset">
                    <i class="fas fa-undo"></i> Reset Filter
                </a>
                <?php endif ?>
            </div>

            <?php else: ?>

            <?php while($p = mysqli_fetch_assoc($data)):
                $has_varian   = (bool)$p['has_varian'];
                $harga_normal = $p['harga_asli'] + $p['margin_admin'];
                
                // Tentukan Harga Jual berdasarkan Varian
                if ($has_varian) {
                    $harga_range = getHargaVarianRange($conn, $p['id']);
                    $harga_min   = $harga_range['min'];
                    $harga_max   = $harga_range['max'];
                    $harga_final = $harga_min;
                } else {
                    $harga_final = $p['harga_jual'];
                    $harga_min   = $harga_final;
                    $harga_max   = $harga_final;
                }

                $is_diskon    = (!$has_varian && $harga_final < $harga_normal);
                $diskon_label = null;
                if ($is_diskon && !empty($p['diskon_nilai'])) {
                    $diskon_label = $p['diskon_tipe'] === 'persen' ? $p['diskon_nilai'] . '%' : 'Rp ' . number_format($p['diskon_nilai'], 0, ',', '.');
                }

                $path_foto    = "assets/img/produk/" . $p['foto'];
                $gambar_tampil = (!empty($p['foto']) && file_exists($path_foto)) ? $path_foto : "assets/img/default-produk.jpg";
            ?>

            <div class="product-card <?= ($p['stok'] == 0 && !$has_varian) ? 'out-of-stock' : '' ?>">
                <a href="produk-detail.php?id=<?= $p['id'] ?>" class="product-link">

                    <div class="img-box">
                        <img src="<?= $gambar_tampil ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>"
                            loading="lazy">
                        <div class="badges-top-left">
                            <?php if($p['stok'] == 0 && !$has_varian): ?>
                            <span class="badge badge-habis">Habis</span>
                            <?php endif ?>
                        </div>
                        <?php if($diskon_label): ?>
                        <span class="badge badge-diskon">-<?= $diskon_label ?></span>
                        <?php endif ?>
                    </div>

                    <div class="info">
                        <h3>
                            <?= htmlspecialchars($p['nama_produk']) ?>
                        </h3>

                        <div class="price-wrap">
                            <?php if ($has_varian): ?>
                            <?php if ($harga_min !== $harga_max): ?>
                            <span class="price-final">Rp <?= number_format($harga_min, 0, ',', '.') ?> - Rp
                                <?= number_format($harga_max, 0, ',', '.') ?></span>
                            <?php else: ?>
                            <span class="price-final">Rp <?= number_format($harga_min, 0, ',', '.') ?></span>
                            <?php endif; ?>
                            <?php else: ?>
                            <?php if($is_diskon): ?>
                            <del class="price-original">Rp <?= number_format($harga_normal, 0, ',', '.') ?></del>
                            <?php endif ?>
                            <span class="price-final">Rp <?= number_format($harga_final, 0, ',', '.') ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="meta-row">
                            <span class="sold-count">
                                <i class="fas fa-fire-alt"></i> <?= formatTerjual($p['total_terjual']) ?>
                            </span>
                            <?php if($p['bisa_reseller']): ?>
                            <span class="badge badge-reseller">Grosir</span>
                            <?php endif ?>
                        </div>
                    </div>
                </a>

                <?php if ($has_varian): ?>
                <!-- Jika ada varian, arahkan ke detail produk -->
                <a href="produk-detail.php?id=<?= $p['id'] ?>" class="btn-cart" style="text-decoration:none;">
                    <i class="fa-solid fa-layer-group"></i> Pilih Varian
                </a>
                <?php else: ?>
                <!-- Tombol Keranjang Normal -->
                <button class="btn-cart <?= $p['stok']==0 ? 'disabled' : '' ?>" <?= $p['stok']==0 ? 'disabled' : '' ?>
                    onclick="addProductToCart(event, <?= $p['id'] ?>, <?= htmlspecialchars(json_encode($p['nama_produk'])) ?>, <?= $harga_final ?>, '<?= $p['foto'] ?>', <?= $p['stok'] ?>)">
                    <?php if($p['stok']==0): ?>
                    <i class="fas fa-ban"></i> Stok Habis
                    <?php else: ?>
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php endif ?>
                </button>
                <?php endif; ?>
            </div>

            <?php endwhile ?>
            <?php endif ?>

        </div><!-- /.product-grid -->

    </div><!-- /.container -->

    <!-- ===================== SMART PAGINATION ===================== -->
    <?php if ($pages > 1): ?>
    <div class="pagination-wrapper">
        <?= buildPaginationLinks($page, $pages, $search, $filter, $kategori) ?>
    </div>
    <?php endif ?>

</section>

<?php include 'partials/footer.php'; ?>

<style>
/* ========================================
   PRODUK PAGE — IMPROVED UI
   ======================================== */
:root {
    --green: #0a6b4e;
    --green-lt: #ecfdf5;
    --green-mid: #d1fae5;
    --red: #dc2626;
    --text: #1e293b;
    --muted: #64748b;
    --border: #e2e8f0;
    --card-bg: #ffffff;
    --bg: #f8fafc;
    --radius: 16px;
    --shadow: 0 4px 20px rgba(0, 0, 0, .07);
    --shadow-lg: 0 12px 40px rgba(0, 0, 0, .12);
}

/* PAGE */
.product-section {
    padding: 110px 0 80px;
    background: var(--bg);
    min-height: 80vh;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 0 24px;
}

/* ---- HEADER ---- */
.product-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}

.header-left h2 {
    font-size: 28px;
    font-weight: 800;
    color: var(--text);
    margin: 0 0 4px 0;
}

.result-count {
    font-size: 13px;
    color: var(--muted);
}

/* ---- FILTER BOX ---- */
.filter-box {
    display: flex;
    flex-direction: column;
    gap: 10px;
    min-width: 380px;
}

.search-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 14px;
    color: var(--muted);
    font-size: 14px;
    pointer-events: none;
}

.search-input {
    width: 100%;
    padding: 11px 40px 11px 40px;
    border-radius: 12px;
    border: 1.5px solid var(--border);
    background: #fff;
    font-size: 14px;
    color: var(--text);
    transition: border-color .2s;
    box-shadow: var(--shadow);
}

.search-input:focus {
    outline: none;
    border-color: var(--green);
}

.clear-search {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    color: var(--muted);
    cursor: pointer;
    padding: 4px;
    font-size: 12px;
    line-height: 1;
    border-radius: 50%;
    transition: color .2s;
}

.clear-search:hover {
    color: var(--red);
}

.selects-row {
    display: flex;
    gap: 10px;
}

.selects-row select {
    flex: 1;
    padding: 10px 14px;
    border-radius: 12px;
    border: 1.5px solid var(--border);
    background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%2364748b' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat right 12px center;
    -webkit-appearance: none;
    appearance: none;
    font-size: 13.5px;
    color: var(--text);
    cursor: pointer;
    box-shadow: var(--shadow);
    transition: border-color .2s;
}

.selects-row select:focus {
    outline: none;
    border-color: var(--green);
}

/* ---- ACTIVE FILTERS CHIPS ---- */
.active-filters {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 20px;
}

.filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 20px;
    background: var(--green-lt);
    color: var(--green);
    font-size: 12px;
    font-weight: 600;
    border: 1px solid var(--green-mid);
}

.chip-reset {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #fef2f2;
    color: var(--red);
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid #fecaca;
    transition: background .2s;
}

.chip-reset:hover {
    background: #fee2e2;
}

/* ---- GRID ---- */
.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 48px;
}

/* ---- PRODUCT CARD ---- */
.product-card {
    background: var(--card-bg);
    border-radius: var(--radius);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    transition: transform .25s ease, box-shadow .25s ease;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
}

.product-card.out-of-stock {
    opacity: .75;
}

.product-link {
    text-decoration: none;
    color: inherit;
    flex: 1;
}

/* Image */
.img-box {
    position: relative;
    width: 100%;
    height: 200px;
    overflow: hidden;
    background: #f1f5f9;
}

.img-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .4s ease;
}

.product-card:hover .img-box img {
    transform: scale(1.07);
}

/* Hover overlay */
.img-overlay {
    position: absolute;
    inset: 0;
    background: rgba(10, 107, 78, .55);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity .25s ease;
}

.product-card:hover .img-overlay {
    opacity: 1;
}

.img-overlay span {
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Badges */
.badges-top-left {
    position: absolute;
    top: 10px;
    left: 10px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    z-index: 2;
}

.badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .3px;
}

.badge-habis {
    background: #1e293b;
    color: #fff;
}

.badge-diskon {
    position: absolute;
    top: 10px;
    right: 10px;
    background: var(--red);
    color: #fff;
    z-index: 2;
}

.badge-reseller {
    background: var(--green-lt);
    color: var(--green);
    border: 1px solid var(--green-mid);
    font-size: 11px;
    padding: 3px 8px;
}

/* Info */
.info {
    padding: 14px 16px 10px;
    display: flex;
    flex-direction: column;
    gap: 7px;
    flex: 1;
}

.info h3 {
    font-size: 14.5px;
    font-weight: 600;
    color: var(--text);
    margin: 0;
    line-height: 1.45;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.price-wrap {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.price-original {
    font-size: 12px;
    color: #94a3b8;
    text-decoration: line-through;
}

.price-final {
    font-size: 16px;
    font-weight: 800;
    color: var(--green);
}

.meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}

.sold-count {
    font-size: 12px;
    color: var(--muted);
    display: flex;
    align-items: center;
    gap: 4px;
}

.sold-count .fa-fire-alt {
    color: #f97316;
    font-size: 11px;
}

/* Cart button */
.btn-cart {
    margin: 0 14px 14px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1.5px solid var(--green);
    background: transparent;
    color: var(--green);
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all .2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.btn-cart:hover:not(.disabled) {
    background: var(--green);
    color: #fff;
}

.btn-cart.disabled {
    background: #f1f5f9;
    color: #94a3b8;
    border-color: #e2e8f0;
    cursor: not-allowed;
}

/* ---- EMPTY STATE ---- */
.empty-product {
    grid-column: 1/-1;
    text-align: center;
    padding: 80px 20px;
}

.empty-product img {
    max-width: 260px;
    margin-bottom: 20px;
}

.empty-product h3 {
    font-size: 22px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 8px;
}

.empty-product p {
    color: var(--muted);
    font-size: 15px;
    line-height: 1.6;
    margin-bottom: 24px;
}

.btn-reset {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    background: var(--green);
    color: white;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    font-size: 14px;
    transition: background .2s;
}

.btn-reset:hover {
    background: #085c43;
}

/* ============================================
   SMART PAGINATION
   ============================================ */
.pagination-wrapper {
    display: flex;
    justify-content: center;
    padding: 10px 0 20px;
}

.pagination {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #fff;
    padding: 10px 16px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
    border: 1px solid var(--border);
    flex-wrap: wrap;
    justify-content: center;
}

/* Prev / Next arrow buttons */
.page-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: var(--bg);
    border: 1.5px solid var(--border);
    color: var(--text);
    text-decoration: none;
    font-size: 13px;
    transition: all .2s ease;
    flex-shrink: 0;
}

.page-btn:hover:not(.disabled) {
    background: var(--green);
    border-color: var(--green);
    color: #fff;
}

.page-btn.disabled {
    opacity: .4;
    cursor: not-allowed;
    pointer-events: none;
}

/* Page number container */
.page-numbers {
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Individual page number */
.page-num {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
    height: 38px;
    border-radius: 10px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    color: var(--muted);
    background: transparent;
    border: 1.5px solid transparent;
    transition: all .2s ease;
    padding: 0 6px;
}

.page-num:hover {
    background: var(--green-lt);
    color: var(--green);
    border-color: var(--green-mid);
}

.page-num.active {
    background: var(--green);
    color: #fff;
    border-color: var(--green);
    box-shadow: 0 4px 12px rgba(10, 107, 78, .35);
}

/* Ellipsis */
.page-ellipsis {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 38px;
    color: var(--muted);
    font-size: 15px;
    letter-spacing: 1px;
    user-select: none;
}

/* Page info "X / Y" */
.page-info {
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    padding: 0 8px;
    border-left: 1.5px solid var(--border);
    margin-left: 4px;
    white-space: nowrap;
}

/* ============================================
   RESPONSIVE
   ============================================ */
@media (max-width: 1024px) {
    .product-section {
        padding: 100px 0 60px;
    }

    .container {
        padding: 0 20px;
    }

    .product-header {
        flex-direction: column;
        gap: 16px;
    }

    .filter-box {
        min-width: 100%;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    }
}

@media (max-width: 767px) {
    .product-section {
        padding: 80px 0 50px;
    }

    .container {
        padding: 0 14px;
    }

    .header-left h2 {
        font-size: 22px;
    }

    .filter-box {
        gap: 8px;
    }

    .product-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .img-box {
        height: 160px;
    }

    .info {
        padding: 12px 12px 8px;
        gap: 5px;
    }

    .info h3 {
        font-size: 13.5px;
    }

    .price-final {
        font-size: 14.5px;
    }

    .btn-cart {
        margin: 0 10px 10px;
        font-size: 12px;
        padding: 9px 10px;
    }

    /* Pagination mobile */
    .pagination {
        gap: 4px;
        padding: 8px 12px;
    }

    .page-btn,
    .page-num {
        width: 34px;
        height: 34px;
        font-size: 13px;
        border-radius: 8px;
        min-width: 34px;
    }

    .page-info {
        display: none;
    }
}

@media (max-width: 480px) {
    .product-grid {
        gap: 10px;
    }

    .img-box {
        height: 140px;
    }

    .pagination {
        gap: 3px;
        padding: 8px 10px;
    }

    .page-btn,
    .page-num {
        width: 32px;
        height: 32px;
        min-width: 32px;
        font-size: 12px;
    }
}

@media (max-width: 767px) and (orientation: landscape) {
    .product-grid {
        grid-template-columns: repeat(3, 1fr);
    }

    .img-box {
        height: 140px;
    }
}

/* Flying cart animation */
.flying-img {
    position: fixed;
    object-fit: cover;
    border-radius: 12px;
    z-index: 9999;
    pointer-events: none;
    transition: all 0.8s cubic-bezier(.2, .8, .2, 1);
    box-shadow: 0 10px 25px rgba(0, 0, 0, .2);
}
</style>

<script>
const form = document.getElementById('filterForm');
let typingTimer;

// Auto-submit search
form.querySelector('.search-input').addEventListener('input', () => {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => form.submit(), 450);
});

// Auto-submit select
form.querySelectorAll('select').forEach(s => s.addEventListener('change', () => form.submit()));

// Clear search button
function clearSearch() {
    form.querySelector('.search-input').value = '';
    form.submit();
}

// Fokus di akhir input saat load
window.addEventListener('load', () => {
    const inp = document.querySelector('[name="q"]');
    if (inp && inp.value) {
        inp.focus();
        inp.selectionStart = inp.value.length;
    }
});

/* ---------- TOAST ---------- */
function showToast(message, type = 'success') {
    let toast = document.createElement('div');
    toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
    Object.assign(toast.style, {
        position: 'fixed',
        bottom: '24px',
        left: '50%',
        transform: 'translateX(-50%) translateY(10px)',
        background: type === 'success' ? '#0a6b4e' : '#dc2626',
        color: '#fff',
        padding: '12px 20px',
        borderRadius: '12px',
        zIndex: '99999',
        boxShadow: '0 10px 30px rgba(0,0,0,.2)',
        fontSize: '14px',
        fontWeight: '600',
        opacity: '0',
        transition: 'all 0.3s ease',
        display: 'flex',
        alignItems: 'center',
        gap: '8px',
        whiteSpace: 'nowrap'
    });
    document.body.appendChild(toast);
    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) translateY(0)';
    });
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(-50%) translateY(10px)';
        setTimeout(() => toast.remove(), 350);
    }, 2200);
}

/* ---------- FLY TO CART ---------- */
function flyToCart(e) {
    const card = e.currentTarget?.closest?.('.product-card') ?? e.target?.closest?.('.product-card');
    if (!card) return;
    const img = card.querySelector('img');
    const cart = document.getElementById('cartTrigger');
    if (!img || !cart) return;

    const ir = img.getBoundingClientRect();
    const cr = cart.getBoundingClientRect();
    const clone = img.cloneNode(true);
    Object.assign(clone.style, {
        position: 'fixed',
        left: ir.left + 'px',
        top: ir.top + 'px',
        width: ir.width + 'px',
        height: ir.height + 'px',
        zIndex: 99999,
        transition: 'all .85s cubic-bezier(.2,.8,.2,1)',
        borderRadius: '12px',
        pointerEvents: 'none',
    });
    document.body.appendChild(clone);
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            Object.assign(clone.style, {
                left: cr.left + 'px',
                top: cr.top + 'px',
                width: '28px',
                height: '28px',
                opacity: '0.2'
            });
        });
    });
    setTimeout(() => {
        clone.remove();
        cart.style.transform = 'scale(1.35)';
        setTimeout(() => cart.style.transform = '', 200);
    }, 850);
}

/* ---------- ADD TO CART ---------- */
function addProductToCart(event, id, nama, harga, gambar, stok) {
    event.preventDefault();
    event.stopPropagation();

    if (stok <= 0) {
        showToast('Stok produk habis', 'error');
        return;
    }

    const cart = JSON.parse(localStorage.getItem('cart')) || [];
    const existing = cart.find(item => item.id === id);

    if (existing) {
        if (existing.qty >= stok) {
            showToast('Jumlah melebihi stok tersedia', 'error');
            return;
        }
        existing.qty += 1;
    } else {
        cart.push({
            id,
            name: nama,
            price: harga,
            qty: 1,
            image: gambar
        });
    }

    localStorage.setItem('cart', JSON.stringify(cart));
    if (typeof updateCartCount === 'function') updateCartCount();

    showToast('Ditambahkan ke keranjang');
    flyToCart(event);
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof updateCartCount === 'function') updateCartCount();
});
</script>