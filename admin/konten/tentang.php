<?php
session_start();
include '../../partials/auth.php';
include '../../config/database.php';
$page = "Halaman Tentang Kami";
include '../includes/header.php';
include '../includes/sidebar.php';

if (!isset($_SESSION['user_session']) || $_SESSION['user_session']['role'] !== 'admin') {
    header("Location: " . BASE_URL . "auth/login.php");
    exit;
}
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
function getSetting($conn, $name, $default = ''){
  $q = mysqli_query($conn,"SELECT nilai FROM settings WHERE nama_setting='$name' LIMIT 1");
  $d = mysqli_fetch_assoc($q);
  return $d ? $d['nilai'] : $default;
}

function getGallery($conn){
  $arr = [];
  $q = mysqli_query($conn,"
    SELECT nama_setting,nilai FROM settings
    WHERE nama_setting LIKE 'gallery_%'
    ORDER BY nama_setting ASC
  ");
  while($d = mysqli_fetch_assoc($q)){
    if($d['nilai']) $arr[] = $d;
  }
  return $arr;
}

/* =====================
   PROSES SIMPAN
===================== */
/* =====================
   PROSES SIMPAN (REVISED)
===================== */
if($_SERVER['REQUEST_METHOD'] === 'POST'){

  /* 1. VIDEO PROFIL */
  if(isset($_POST['about_video'])){
    $v = mysqli_real_escape_string($conn, $_POST['about_video']);
    mysqli_query($conn, "INSERT INTO settings (nama_setting,nilai) VALUES ('about_video','$v') ON DUPLICATE KEY UPDATE nilai='$v'");
  }

/* 2. STRUKTUR ORGANISASI */
  if(!empty($_FILES['struktur_image']['tmp_name'])){
    // 1. Ubah direktori fisik tempat file akan diupload
    $dir = '../../assets/img/struktur/'; 
    if(!is_dir($dir)) mkdir($dir, 0777, true);
    
    $old_struktur = getSetting($conn, 'struktur_image');
    if($old_struktur && file_exists('../../'.$old_struktur)) {
        unlink('../../'.$old_struktur);
    }

    $ext = pathinfo($_FILES['struktur_image']['name'], PATHINFO_EXTENSION);
    $name = 'struktur_'.time().'.'.$ext;
    
    if(move_uploaded_file($_FILES['struktur_image']['tmp_name'], $dir.$name)) {
        // 2. Sesuaikan path DB dengan folder struktur yang baru
        $path = 'assets/img/struktur/'.$name; 
        mysqli_query($conn, "INSERT INTO settings (nama_setting,nilai) VALUES ('struktur_image','$path') ON DUPLICATE KEY UPDATE nilai='$path'");
    }
  }

  /* 3. PROSES FOTO BARU & URUTAN (SINKRON) */
  $new_uploaded_paths = [];
  if(!empty($_FILES['new_gallery']['name'][0])){
    $dir = '../../assets/img/tentang/';
    if(!is_dir($dir)) mkdir($dir, 0777, true);

    foreach($_FILES['new_gallery']['tmp_name'] as $i => $tmp){
      if(empty($tmp)) continue;
      $ext = pathinfo($_FILES['new_gallery']['name'][$i], PATHINFO_EXTENSION);
      $name = 'gallery_new_'.time().'_'.$i.'.'.$ext;
      if(move_uploaded_file($tmp, $dir.$name)){
          $new_uploaded_paths[] = 'assets/img/tentang/'.$name;
      }
    }
  }

  /* 4. SINKRONISASI URUTAN */
  if (!empty($_POST['gallery_order'])) {
    $order_data = json_decode($_POST['gallery_order'], true);
    $final_paths = [];
    $upload_idx = 0;

    foreach($order_data as $path_item) {
        if($path_item === '__NEW__') {
            // Ganti penanda __NEW__ dengan hasil upload yang sebenarnya
            if(isset($new_uploaded_paths[$upload_idx])) {
                $final_paths[] = $new_uploaded_paths[$upload_idx];
                $upload_idx++;
            }
        } else {
            $final_paths[] = $path_item;
        }
    }

    // Identifikasi file yang benar-benar dihapus untuk dibersihkan dari server
    $q_old = mysqli_query($conn, "SELECT nilai FROM settings WHERE nama_setting LIKE 'gallery_%'");
    while($row = mysqli_fetch_assoc($q_old)) {
        if (!empty($row['nilai']) && !in_array($row['nilai'], $final_paths)) {
            if (file_exists('../../' . $row['nilai'])) unlink('../../' . $row['nilai']);
        }
    }

    // Tulis ulang ke slot gallery_1 s/d gallery_12
    for ($i = 1; $i <= 12; $i++) {
      $val = isset($final_paths[$i-1]) ? mysqli_real_escape_string($conn, $final_paths[$i-1]) : '';
      mysqli_query($conn, "INSERT INTO settings (nama_setting, nilai) VALUES ('gallery_$i', '$val') ON DUPLICATE KEY UPDATE nilai = '$val'");
    }
  }

  echo "<script>sessionStorage.setItem('success','Konten diperbarui'); location.href='';</script>";
  exit;
}

/* =====================
   DATA
===================== */
$video    = getSetting($conn,'about_video');
$struktur = getSetting($conn,'struktur_image');
$gallery  = getGallery($conn);
?>


<style>
#contentForm {
    max-width: none;
    width: 100%;
    margin-bottom: 100px;
}

/* HEADER ATAS */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin: 9px 0 30px;
    background: #f6f8fa;
    padding: 10px 0;
}

/* GRID KONTEN */
.content-grid-3 {
    display: grid;
    grid-template-columns: 2.1fr 3.1fr;
    gap: 25px;
}

.left-column {
    display: grid;
    gap: 25px;
}

/* CARD */
.form-card {
    background: #fff;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, .08);
}

/* VIDEO */
.video-input-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
}

.video-input-wrapper input {
    flex: 1;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
}

input.readonly {
    background: #f1f3f5;
    cursor: not-allowed;
}

.video-actions {
    display: flex;
    gap: 6px;
}

.btn-edit,
.btn-ok,
.btn-cancel {
    border: none;
    padding: 10px 12px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 14px;
}

.btn-edit {
    background: #0a6b4e;
    color: #fff;
}

.btn-ok {
    background: #0a6b4e;
    color: #fff;
}

.btn-cancel {
    background: #c62828;
    color: #fff;
}


/* GAMBAR */
.img-picker {
    position: relative;
    cursor: pointer;
    border-radius: 12px;
    overflow: hidden;
    border: 2px dashed #cfd8dc;
}

.img-picker.large img {
    height: 260px;
}

.img-picker img {
    width: 100%;
    height: 360px;
    object-fit: cover;
    transition: 0.3s;
}

.img-picker:hover img {
    filter: brightness(0.85);
}

.img-picker::after {
    content: "Klik untuk mengganti gambar";
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #fff;
    background: rgba(0, 0, 0, 0.35);
    opacity: 0;
    transition: 0.3s;
}

.img-picker:hover::after {
    opacity: 1;
}


/* SIMPAN */
.btn-save {
    background: #0a6b4e;
    color: #fff;
    border: none;
    padding: 12px 18px;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .15);
}

.btn-save:hover {
    background: #095c42;
}

/* RESPONSIVE */
@media(max-width:768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .top-save {
        width: 100%;
        text-align: center;
    }
}

/* GALERY CSS */
.preview-img {
    width: 100%;
    max-height: 260px;
    object-fit: contain;
    background: #f5f7f9;
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
    margin-bottom: 15px;
    scroll-behavior: smooth;
}

.gallery-item {
    position: relative;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .1);
    cursor: grab;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    user-select: none;
    background: #fff;
}

.gallery-item:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, .15);
    transform: translateY(-2px);
}

.gallery-item.dragging {
    opacity: 0.5;
    cursor: grabbing;
    transform: scale(0.95) rotate(2deg);
    z-index: 1000;
    box-shadow: 0 8px 24px rgba(0, 0, 0, .2);
}

.gallery-item:active {
    cursor: grabbing;
}

.drag-handle {
    position: absolute;
    top: 8px;
    left: 8px;
    background: rgba(10, 107, 78, 0.9);
    color: #fff;
    font-size: 16px;
    padding: 6px 8px;
    border-radius: 8px;
    cursor: grab;
    z-index: 3;
    transition: all 0.2s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
}

.drag-handle:hover {
    background: rgba(10, 107, 78, 1);
    transform: scale(1.1);
}

.gallery-item:active .drag-handle {
    cursor: grabbing;
}


.gallery-item img {
    width: 100%;
    height: 150px;
    object-fit: cover;
    display: block;
    pointer-events: none;
    /* 🔥 PENTING */
}

.gallery-item.placeholder {
    border: 3px dashed #0a6b4e;
    background: rgba(10, 107, 78, .12);
    animation: pulse .6s ease-in-out infinite alternate;
    min-height: 150px;
}

.gallery-item.placeholder img {
    opacity: 0;
}

@keyframes pulse {
    from {
        transform: scale(0.97);
        opacity: 0.7;
    }

    to {
        transform: scale(1);
        opacity: 1;
    }
}

/* BUTTON REMOVE */
.btn-remove {
    position: absolute;
    top: 5px;
    right: 5px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: none;
    background: rgba(220, 53, 69, 0.9);
    color: #fff;
    font-size: 20px;
    font-weight: bold;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 10;
    transition: all 0.2s ease;
    box-shadow: 0 2px 6px rgba(0, 0, 0, .2);
}


.btn-remove:hover {
    background: #c82333;
    transform: scale(1.15);
    box-shadow: 0 4px 10px rgba(0, 0, 0, .3);
}

/* MUNCUL SAAT HOVER */



.btn-add {
    cursor: pointer;
    background: #0a6b4e;
    color: #fff;
    padding: 10px 16px;
    border: none;
    border-radius: 8px;
}

.hint {
    font-size: 13px;
    color: #666;
}
</style>


<div class="content">


    <div class="page-header">
        <h2 class="title">Edit Konten Halaman Tentang Kami</h2>
        <div class="form-actions">
            <button type="submit" class="btn-save top-save" form="contentForm">
                Simpan Perubahan
            </button>

        </div>
    </div>

    <form method="post" enctype="multipart/form-data" id="contentForm">

        <div class="content-grid-3">
            <div class="left-column">

                <!-- VIDEO -->
                <div class="form-card">
                    <h4>Video Profil UMKM</h4>

                    <div class="video-input-wrapper">
                        <input type="text" name="about_video" id="videoInput" value="<?= htmlspecialchars($video) ?>"
                            readonly class="readonly">

                        <div class="video-actions">
                            <button type="button" id="btnEdit" class="btn-edit" onclick="startEdit()">Edit</button>

                            <button type="button" id="btnOk" class="btn-ok" onclick="confirmEdit()"
                                hidden>Lanjut</button>
                            <button type="button" id="btnCancel" class="btn-cancel" onclick="cancelEdit()"
                                hidden>Batal</button>
                        </div>
                    </div>
                </div>


                <!-- STRUKTUR -->
                <div class="form-card">
                    <h4>Struktur Organisasi</h4>
                    <p class="hint">JPG/PNG • Maks 2MB</p>
                    <div class="img-picker">
                        <img src="../../<?= $struktur ?>?v=<?= time() ?>" id="strukturPreview">
                        <input type="file" name="struktur_image" accept="image/png, image/jpeg" hidden>
                    </div>
                </div>
            </div>

            <div class="right-column">

                <div class="form-card">
                    <h4>Galeri UMKM</h4>

                    <p class="hint">
                        Minimal <b>3</b> foto • Maksimal <b>12</b> foto<br>
                        JPG / PNG / WebP • Maks 2MB
                    </p>

                    <div class="gallery-grid" id="galleryGrid">
                        <?php foreach($gallery as $g): ?>
                        <div class="gallery-item" draggable="true" data-key="<?= $g['nama_setting'] ?>"
                            data-path="<?= $g['nilai'] ?>">
                            <span class="drag-handle">☰</span>
                            <img src="../../<?= $g['nilai'] ?>?v=<?= time() ?>">
                            <button type="button" class="btn-remove">&times;</button>
                        </div>
                        <?php endforeach ?>
                    </div>

                    <input type="hidden" name="gallery_order" id="galleryOrder">

                    <input type="file" id="galleryInput" name="new_gallery[]" multiple accept="image/*" hidden>


                    <button type="button" class="btn-add" onclick="addPhotos()">
                        + Tambah Foto
                    </button>

                    <!-- DATA TERSIMPAN -->
                    <input type="hidden" name="deleted_photos" id="deletedPhotos">
                </div>
            </div>
        </div>
    </form>

</div>




<script>
let originalValue = '';

function startEdit() {
    const input = document.getElementById('videoInput');

    originalValue = input.value;
    input.removeAttribute('readonly');
    input.classList.remove('readonly');
    input.focus();

    document.getElementById('btnEdit').hidden = true;
    document.getElementById('btnOk').hidden = false;
    document.getElementById('btnCancel').hidden = false;
}

function confirmEdit() {
    const input = document.getElementById('videoInput');

    input.setAttribute('readonly', true);
    input.classList.add('readonly');

    document.getElementById('btnEdit').hidden = false;
    document.getElementById('btnOk').hidden = true;
    document.getElementById('btnCancel').hidden = true;
}

function cancelEdit() {
    const input = document.getElementById('videoInput');

    input.value = originalValue;
    input.setAttribute('readonly', true);
    input.classList.add('readonly');

    document.getElementById('btnEdit').hidden = false;
    document.getElementById('btnOk').hidden = true;
    document.getElementById('btnCancel').hidden = true;
}
</script>


<script>
document.querySelector('.img-picker').onclick = () =>
    document.querySelector('input[name="struktur_image"]').click();

document.querySelector('input[name="struktur_image"]').onchange = e => {
    const f = e.target.files[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = ev => strukturPreview.src = ev.target.result;
    r.readAsDataURL(f);
};
</script>


<script>
let deleted = [];
let galleryGrid = document.getElementById('galleryGrid');

document.querySelectorAll('.btn-remove').forEach(btn => {
    btn.onclick = e => {
        const item = e.target.closest('.gallery-item');
        const key = item.dataset.key;
        if (key) deleted.push(key);
        item.remove();
        updateOrder();
        document.getElementById('deletedPhotos').value = deleted.join(',');
    }
});


function addPhotos() {
    document.getElementById('galleryInput').click();
}

document.getElementById('galleryInput').addEventListener('change', e => {
    const files = [...e.target.files];
    let total = galleryGrid.children.length + files.length;

    if (total > 12) {
        Swal.fire('Maksimal 12 foto');
        e.target.value = '';
        return;
    }

    files.forEach(file => {
        const reader = new FileReader();
        reader.onload = ev => {
            const div = document.createElement('div');
            div.className = 'gallery-item';
            div.setAttribute('draggable', 'true');
            div.dataset.path = '__NEW__';
            div.innerHTML = `
                <span class="drag-handle">☰</span>
                <img src="${ev.target.result}">
                <button type="button" class="btn-remove">&times;</button>
            `;
            galleryGrid.appendChild(div);

            div.querySelector('.btn-remove').onclick = () => {
                div.remove();
                updateOrder();
            };
        };
        reader.readAsDataURL(file);
    });
});


document.getElementById('contentForm').onsubmit = () => {
    const count = galleryGrid.children.length;
    if (count < 3 || count > 12) {
        Swal.fire('Jumlah foto harus 3 – 12');
        return false;
    }
    updateOrder();
};
</script>

<script>
const grid = document.getElementById('galleryGrid');
let draggedItem = null;
let placeholder = document.createElement('div');

placeholder.className = 'gallery-item placeholder';

grid.addEventListener('dragstart', e => {
    draggedItem = e.target.closest('.gallery-item');
    if (!draggedItem) return;

    // Menambahkan class dragging untuk visual feedback
    draggedItem.classList.add('dragging');

    // Set data transfer untuk kompatibilitas browser
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/html', draggedItem.innerHTML);
});

grid.addEventListener('dragend', e => {
    if (!draggedItem) return;

    // Hapus class dragging
    draggedItem.classList.remove('dragging');

    // Hapus placeholder
    if (placeholder.parentNode) {
        placeholder.remove();
    }

    draggedItem = null;

    // Update urutan setelah selesai drag
    updateOrder();
});

grid.addEventListener('dragover', e => {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';

    if (!draggedItem) return;

    const target = getClosestItem(e.clientX, e.clientY);

    if (!target) {
        // Jika tidak ada target, tambahkan di akhir
        if (!placeholder.parentNode) {
            grid.appendChild(placeholder);
        }
    } else if (target !== draggedItem && target !== placeholder) {
        const rect = target.getBoundingClientRect();

        // Deteksi posisi insert berdasarkan mouse position
        const isAfter = e.clientY > rect.top + rect.height / 2 ||
            (e.clientY > rect.top && e.clientX > rect.left + rect.width / 2);

        grid.insertBefore(placeholder, isAfter ? target.nextSibling : target);
    }
});

grid.addEventListener('drop', e => {
    e.preventDefault();
    e.stopPropagation();

    if (!draggedItem || !placeholder.parentNode) return;

    // Insert dragged item di posisi placeholder
    grid.insertBefore(draggedItem, placeholder);
});

function getClosestItem(x, y) {
    const items = [...grid.querySelectorAll('.gallery-item:not(.dragging):not(.placeholder)')];

    let closest = null;
    let closestDistance = Infinity;

    items.forEach(item => {
        const rect = item.getBoundingClientRect();
        const cx = rect.left + rect.width / 2;
        const cy = rect.top + rect.height / 2;
        const distance = Math.hypot(cx - x, cy - y);

        if (distance < closestDistance) {
            closestDistance = distance;
            closest = item;
        }
    });

    return closest;
}
</script>

<script>
/* ======================
   SIMPAN URUTAN
====================== */
function updateOrder() {
    const items = document.querySelectorAll('#galleryGrid .gallery-item:not(.placeholder)');
    const order = [];

    items.forEach(item => {
        // Prioritaskan data-path jika ada
        if (item.dataset.path) {
            order.push(item.dataset.path);
        } else {
            // Fallback ke src image
            let img = item.querySelector('img');
            if (img) {
                let path = img.getAttribute('src');

                // Cek apakah ini gambar baru (Base64) atau gambar server
                if (path.startsWith('data:')) {
                    order.push('__NEW__');
                } else {
                    // Hilangkan ../../ dan query string cache agar path bersih sesuai database
                    let cleanPath = path.replace('../../', '').split('?')[0];
                    order.push(cleanPath);
                }
            }
        }
    });

    document.getElementById('galleryOrder').value = JSON.stringify(order);
}
</script>



<script>
if (sessionStorage.getItem('success')) {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Konten berhasil diperbarui',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true
    });
    sessionStorage.removeItem('success');
}

if (sessionStorage.getItem('error')) {
    Swal.fire({
        icon: 'error',
        title: 'Gagal',
        text: sessionStorage.getItem('error'),
        confirmButtonColor: '#0a6b4e'
    });
    sessionStorage.removeItem('error');
}
</script>