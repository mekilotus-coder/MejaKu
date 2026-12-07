(function () {
    'use strict';

    const form = document.getElementById('form-pesan');
    if (!form) return;

    const el = (id) => document.getElementById(id);
    const info = el('info-meja');
    const mejaInput = [...form.querySelectorAll('.pilih-meja')];
    const kosong = {};
    let urutan = 0;

    function terapkan() {
        const tamu = parseInt(el('jumlah_tamu').value, 10) || 1;
        let tersedia = 0;
        mejaInput.forEach((m) => {
            let alasan = '';
            const penuh = Object.prototype.hasOwnProperty.call(kosong, m.value)
                ? kosong[m.value] === false
                : m.dataset.penuh === '1';
            if (penuh) alasan = 'Penuh';
            else if (tamu > Number(m.dataset.kapasitas)) alasan = 'Terlalu kecil';
            m.disabled = Boolean(alasan);
            if (alasan) m.checked = false;
            else tersedia++;
            m.nextElementSibling.querySelector('.ket-meja').textContent = alasan || 'Kosong';
        });
        info.textContent = tersedia ? tersedia + ' meja dapat dipilih' : 'Tidak ada meja yang cocok, ubah jadwal atau jumlah tamu';
    }

    async function muatMeja() {
        if (!el('tanggal').value || !el('jam').value) {
            Object.keys(kosong).forEach((k) => delete kosong[k]);
            terapkan();
            info.textContent = 'Isi tanggal dan jam untuk memeriksa jadwal reservasi';
            return;
        }
        const params = new URLSearchParams({
            tanggal: el('tanggal').value,
            jam: el('jam').value,
        });
        const nomor = ++urutan;
        info.textContent = 'Memeriksa meja...';
        try {
            const res = await fetch(form.dataset.urlMeja + '?' + params, { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error();
            const data = await res.json();
            if (nomor !== urutan) return;
            data.forEach((m) => (kosong[m.id] = m.kosong));
            terapkan();
        } catch {
            if (nomor === urutan) info.textContent = 'Gagal memeriksa meja, akan diperiksa ulang saat dikirim';
        }
    }

    el('tanggal').addEventListener('change', muatMeja);
    el('jam').addEventListener('change', muatMeja);
    el('jumlah_tamu').addEventListener('input', terapkan);

    el('no_wa').addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        if (v.startsWith('62')) v = '0' + v.slice(2);
        e.target.value = v.slice(0, 13);
    });

    // validasi dan ringkasan sebelum kirim
    let disetujui = false;
    form.addEventListener('submit', (e) => {
        if (disetujui) return;
        e.preventDefault();
        form.classList.add('was-validated');
        const meja = form.querySelector('.pilih-meja:checked');
        if (!form.checkValidity() || !meja) {
            const salah = form.querySelector('input:invalid:not(.pilih-meja)');
            Swal.fire({ icon: 'warning', title: 'Data belum lengkap', text: !meja && !salah ? 'Silakan pilih meja.' : 'Periksa kembali isian yang ditandai.', confirmButtonColor: MejaKu.warna });
            return;
        }
        const aman = (s) => s.replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');
        const jadwal = el('tanggal').value.split('-').reverse().join('/') + ' pukul ' + el('jam').value;
        const nomorMeja = meja.nextElementSibling.querySelector('strong').textContent;
        Swal.fire({
            title: 'Data reservasi sudah benar?', icon: 'question',
            html: 'Nama: <b>' + aman(el('nama').value) + '</b><br>WhatsApp: <b>' + aman(el('no_wa').value) + '</b><br>Jadwal: <b>' + jadwal + '</b><br>Meja: <b>' + aman(nomorMeja) + '</b>',
            showCancelButton: true, confirmButtonText: 'Ya, kirim', cancelButtonText: 'Periksa lagi', confirmButtonColor: MejaKu.warna, reverseButtons: true,
        }).then((h) => {
            if (!h.isConfirmed) return;
            disetujui = true;
            form.requestSubmit();
        });
    });

    muatMeja();
})();
