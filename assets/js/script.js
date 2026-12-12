// Konfirmasi sebelum pembatalan reservasi
document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

// Hitung malam dan total biaya secara langsung di formulir pemesanan
const form = document.getElementById('form-pesan');
if (form) {
  const kamar = document.getElementById('kamar'), inp = document.getElementById('in'),
        out = document.getElementById('out'), box = document.getElementById('summary');
  const rp = n => 'Rp ' + n.toLocaleString('id-ID');
  function hitung() {
    if (inp.value) out.min = inp.value;
    const harga = +(kamar.selectedOptions[0]?.dataset.harga || 0);
    const malam = (new Date(out.value) - new Date(inp.value)) / 864e5;
    if (!harga || !inp.value || !out.value) { box.textContent = 'Pilih kamar dan tanggal untuk melihat total biaya.'; return; }
    box.textContent = malam > 0 ? `${malam} malam x ${rp(harga)} = ${rp(malam * harga)}` : 'Check-out harus setelah check-in.';
  }
  [kamar, inp, out].forEach(el => el.addEventListener('change', hitung));
  hitung();
  // Validasi awal di browser; validasi resmi tetap dilakukan PHP di server
  form.addEventListener('submit', e => {
    if (!form.nama_tamu.value.trim() || !kamar.value || !inp.value || !out.value || out.value <= inp.value) {
      e.preventDefault(); box.textContent = 'Lengkapi semua kolom dan pastikan check-out setelah check-in.'; box.classList.add('err');
    }
  });
}
