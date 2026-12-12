
<?php
require_once __DIR__ . '/../../includes/functions.php';

if (!function_exists('status_kamar')) {
    /**
     * Mengubah status ketersediaan kamar menjadi:
     * - true  => 'Sedang Dipesan'
     * - false => 'Siap Dipesan'
     */
    function status_kamar(bool $sedangDipesan): string
    {
        return $sedangDipesan ? 'Sedang Dipesan' : 'Siap Dipesan';
    }
}

$kamar = daftar_kamar();
page_header('Daftar Kamar', 'kamar');
?>

<style>
  .page-head {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: flex-end;
    gap: 1rem;
    margin-bottom: 1.25rem;
  }
  .page-head h1 {
    margin: 0 0 0.25rem;
  }
  .toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    align-items: center;
    margin-bottom: 1.5rem;
  }
  .search-box {
    flex: 1 1 260px;
    position: relative;
  }
  .search-input {
    width: 100%;
    padding: 0.65rem 0.9rem;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.95rem;
  }
  .filter-group {
    display: flex;
    gap: 0.4rem;
    flex-wrap: wrap;
  }
  .filter-btn {
    padding: 0.55rem 0.9rem;
    border: 1px solid #cbd5e1;
    background: #fff;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.9rem;
  }
  .filter-btn.active {
    background: #1e293b;
    color: #fff;
    border-color: #1e293b;
  }
  .cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
    gap: 1.1rem;
  }
  .card {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.15rem;
    background: #fff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 0.9rem;
  }
  .card.is-occupied {
    border-color: #fecaca;
    background: #fffafa;
  }
  .card.is-available {
    border-color: #bbf7d0;
  }
  .card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 0.5rem;
  }
  .card-top h3 {
    margin: 0;
    font-size: 1.15rem;
  }
  .room-sub {
    margin: 0.15rem 0 0;
    font-size: 0.88rem;
    font-weight: 600;
    color: #475569;
  }
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.3rem 0.65rem;
    border-radius: 999px;
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
  }
  .badge.ok {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
  }
  .badge.bad {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
  }
  .badge .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
  }
  .meta-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin: 0.65rem 0;
  }
  .meta-tag {
    background: #f1f5f9;
    color: #334155;
    padding: 0.25rem 0.55rem;
    border-radius: 6px;
    font-size: 0.82rem;
  }
  .status-note {
    font-size: 0.82rem;
    margin: 0.35rem 0 0;
  }
  .status-note.ok { color: #15803d; }
  .status-note.bad { color: #b91c1c; }
  .fasilitas-box {
    font-size: 0.9rem;
    color: #475569;
    margin: 0;
    line-height: 1.45;
  }
  .card-footer {
    border-top: 1px solid #f1f5f9;
    padding-top: 0.85rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
  }
  .price {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: #0f172a;
  }
  .price small {
    font-weight: 400;
    color: #64748b;
  }
  .empty-state {
    display: none;
    padding: 2rem;
    text-align: center;
    border: 1px dashed #cbd5e1;
    border-radius: 12px;
    color: #64748b;
    margin-top: 1rem;
  }
</style>

<div class="page-head">
  <div>
    <h1>Daftar Kamar</h1>
    <p class="muted">Status dihitung dari reservasi aktif yang mencakup hari ini. Kamar berstatus <strong>Sedang Dipesan</strong> tetap bisa dipesan untuk tanggal lain.</p>
  </div>
  <div class="muted" id="resultCount">Menampilkan <?= count($kamar) ?> kamar</div>
</div>

<div class="toolbar">
  <div class="search-box">
    <input
      type="search"
      id="searchKamar"
      class="search-input"
      placeholder="Cari nomor kamar (cth: 101) atau tipe (cth: Deluxe, Standard)..."
      aria-label="Cari nomor atau tipe kamar"
    >
  </div>
  <div class="filter-group" role="group" aria-label="Filter status kamar">
    <button type="button" class="filter-btn active" data-status="all">Semua</button>
    <button type="button" class="filter-btn" data-status="siap_dipesan">Siap Dipesan</button>
    <button type="button" class="filter-btn" data-status="sedang_dipesan">Sedang Dipesan</button>
  </div>
</div>

<div class="cards" id="kamarList">
<?php foreach ($kamar as $k): ?>
  <?php
    $sedangDipesan = !empty($k['terisi']);
    $labelStatus = status_kamar($sedangDipesan);
    $statusKey = $sedangDipesan ? 'sedang_dipesan' : 'siap_dipesan';
    $nomor = (string)$k['nomor_kamar'];
    $tipe = (string)$k['tipe'];
    $fasilitas = trim((string)$k['fasilitas']) !== '' ? $k['fasilitas'] : 'Fasilitas standar';
  ?>
  <article
    class="card <?= $sedangDipesan ? 'is-occupied' : 'is-available' ?>"
    data-status="<?= $statusKey ?>"
    data-nomor="<?= e(mb_strtolower($nomor)) ?>"
    data-tipe="<?= e(mb_strtolower($tipe)) ?>"
  >
    <div>
      <div class="card-top">
        <div>
          <h3>Kamar <?= e($nomor) ?></h3>
          <p class="room-sub"><?= e($tipe) ?></p>
        </div>
        <span class="badge <?= $sedangDipesan ? 'bad' : 'ok' ?>">
          <span class="dot" aria-hidden="true"></span>
          <?= e($labelStatus) ?>
        </span>
      </div>

      <div class="meta-tags">
        <span class="meta-tag">Lantai <?= (int)$k['lantai'] ?></span>
        <span class="meta-tag">Maks. <?= (int)$k['kapasitas'] ?> Tamu</span>
      </div>

      <p class="fasilitas-box"><strong>Fasilitas:</strong> <?= e($fasilitas) ?></p>
      <p class="status-note <?= $sedangDipesan ? 'bad' : 'ok' ?>">
        <?= $sedangDipesan ? 'Sedang dipesan/ditempati hari ini (bisa dipesan tanggal lain)' : 'Siap dipesan untuk hari ini' ?>
      </p>
    </div>

    <div class="card-footer">
      <p class="price"><?= rupiah($k['harga_per_malam']) ?> <small>/ malam</small></p>
      <a class="btn" href="<?= BASE_URL ?>/modules/reservasi/tambah.php?kamar=<?= (int)$k['id'] ?>">
        <?= $sedangDipesan ? 'Pesan Tanggal Lain' : 'Pesan Kamar' ?>
      </a>
    </div>
  </article>
<?php endforeach; ?>
</div>

<div class="empty-state" id="emptyState">
  Tidak ada kamar yang sesuai dengan kata kunci atau filter status yang dipilih.
</div>

<script>
(function () {
  const searchInput = document.getElementById('searchKamar');
  const filterButtons = document.querySelectorAll('.filter-btn');
  const cards = Array.from(document.querySelectorAll('#kamarList .card'));
  const resultCount = document.getElementById('resultCount');
  const emptyState = document.getElementById('emptyState');

  let activeStatus = 'all';

  function applyFilter() {
    const keyword = searchInput.value.trim().toLowerCase();
    let visibleCount = 0;

    cards.forEach((card) => {
      const nomor = card.dataset.nomor || '';
      const tipe = card.dataset.tipe || '';
      const status = card.dataset.status || '';

      const matchesKeyword = keyword === '' || nomor.includes(keyword) || tipe.includes(keyword);
      const matchesStatus = activeStatus === 'all' || status === activeStatus;

      const show = matchesKeyword && matchesStatus;
      card.style.display = show ? '' : 'none';
      if (show) visibleCount++;
    });

    resultCount.textContent = 'Menampilkan ' + visibleCount + ' dari ' + cards.length + ' kamar';
    emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
  }

  searchInput.addEventListener('input', applyFilter);

  filterButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      filterButtons.forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      activeStatus = btn.dataset.status;
      applyFilter();
    });
  });
})();
</script>

<?php page_footer(); ?>
