(function () {
    'use strict';

    const form = document.getElementById('form-makan-ditempat');
    if (!form) return;

    const el = (id) => document.getElementById(id);
    const inputs = [...form.querySelectorAll('.input-qty-menu')];
    const inputById = Object.fromEntries(inputs.map((i) => [i.dataset.id, i]));
    const daftarPilihan = el('daftar-pilihan');
    const totalEl = el('total-pesanan');
    const badgeEl = el('badge-dinein');
    const btnKosongkan = el('btn-kosongkan-keranjang');
    const barMobile = el('bar-dinein');
    const barMobileTeks = el('bar-dinein-teks');

    const aman = (s) => s.replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');

    function aturQty(menuId, qtyBaru) {
        const input = inputById[String(menuId)];
        if (!input) return;
        const maks = Number(input.max) || 50;
        input.value = Math.min(Math.max(parseInt(qtyBaru, 10) || 0, 0), maks);
        segarkanRingkasan();
    }

    function segarkanRingkasan() {
        let total = 0;
        let jumlahItem = 0;
        const baris = [];

        inputs.forEach((input) => {
            const maks = Number(input.max) || 50;
            const qty = Math.min(Math.max(parseInt(input.value, 10) || 0, 0), maks);
            input.value = qty;

            const kartu = input.closest('.kartu-menu');
            if (kartu) kartu.classList.toggle('border-danger', qty > 0);

            if (qty > 0) {
                const id = input.dataset.id;
                const harga = Number(input.dataset.harga);
                const subtotal = harga * qty;
                total += subtotal;
                jumlahItem += qty;
                baris.push(
                    '<div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom text-dark">' +
                        '<div class="min-w-0 flex-grow-1">' +
                            '<div class="fw-semibold text-truncate">' + aman(input.dataset.nama) + '</div>' +
                            '<div class="text-muted" style="font-size:.78rem">' + MejaKu.rupiah(harga) + ' &times; ' + qty + ' = <strong>' + MejaKu.rupiah(subtotal) + '</strong></div>' +
                        '</div>' +
                        '<div class="d-flex align-items-center gap-1 flex-shrink-0">' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 btn-keranjang-kurang" data-id="' + id + '" aria-label="Kurangi ' + aman(input.dataset.nama) + '">-</button>' +
                            '<span class="px-1 fw-semibold text-center" style="min-width:1.4rem">' + qty + '</span>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0 btn-keranjang-tambah" data-id="' + id + '" aria-label="Tambah ' + aman(input.dataset.nama) + '">+</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-danger px-2 py-0 btn-keranjang-hapus" data-id="' + id + '" title="Hapus" aria-label="Hapus ' + aman(input.dataset.nama) + '"><i class="bi bi-trash"></i></button>' +
                        '</div>' +
                    '</div>'
                );
            }
        });

        daftarPilihan.innerHTML = baris.length
            ? baris.join('')
            : 'Keranjang masih kosong. Pilih menu di bawah untuk menambahkan.';
        totalEl.textContent = MejaKu.rupiah(total);

        if (badgeEl) badgeEl.textContent = jumlahItem + ' item';
        if (btnKosongkan) btnKosongkan.classList.toggle('d-none', jumlahItem === 0);

        if (barMobile && barMobileTeks) {
            barMobile.classList.toggle('d-none', jumlahItem === 0);
            barMobileTeks.textContent = jumlahItem + ' item • ' + MejaKu.rupiah(total);
        }

        return { jumlahItem, total };
    }

    // Kontrol +/- langsung dari daftar menu
    form.querySelectorAll('.kontrol-menu').forEach((wrap) => {
        const input = wrap.querySelector('.input-qty-menu');
        wrap.querySelector('.btn-kurang-menu').addEventListener('click', () => {
            aturQty(input.dataset.id, (parseInt(input.value, 10) || 0) - 1);
        });
        wrap.querySelector('.btn-tambah-menu').addEventListener('click', () => {
            aturQty(input.dataset.id, (parseInt(input.value, 10) || 0) + 1);
        });
        input.addEventListener('change', segarkanRingkasan);
    });

    // Kontrol +, -, dan Hapus langsung di dalam Keranjang Pesanan
    daftarPilihan.addEventListener('click', (e) => {
        const tombol = e.target.closest('button[data-id]');
        if (!tombol) return;
        const id = tombol.dataset.id;
        const input = inputById[id];
        if (!input) return;
        const saatIni = parseInt(input.value, 10) || 0;

        if (tombol.classList.contains('btn-keranjang-kurang')) {
            aturQty(id, saatIni - 1);
        } else if (tombol.classList.contains('btn-keranjang-tambah')) {
            aturQty(id, saatIni + 1);
        } else if (tombol.classList.contains('btn-keranjang-hapus')) {
            aturQty(id, 0);
        }
    });

    if (btnKosongkan) {
        btnKosongkan.addEventListener('click', () => {
            inputs.forEach((i) => (i.value = 0));
            segarkanRingkasan();
        });
    }

    el('no_wa').addEventListener('input', (e) => {
        let v = e.target.value.replace(/\D/g, '');
        if (v.startsWith('62')) v = '0' + v.slice(2);
        e.target.value = v.slice(0, 13);
    });

    let disetujui = false;
    form.addEventListener('submit', (e) => {
        if (disetujui) return;
        e.preventDefault();
        form.classList.add('was-validated');

        const { jumlahItem, total } = segarkanRingkasan();
        if (!jumlahItem) {
            Swal.fire({ icon: 'warning', title: 'Keranjang kosong', text: 'Pilih minimal 1 menu terlebih dahulu.', confirmButtonColor: MejaKu.warna });
            return;
        }

        if (!form.checkValidity()) {
            Swal.fire({ icon: 'warning', title: 'Data belum lengkap', text: 'Periksa kembali nama, nomor WhatsApp, jumlah tamu, dan persetujuan.', confirmButtonColor: MejaKu.warna });
            return;
        }

        Swal.fire({
            title: 'Kirim pesanan Meja ' + aman(form.dataset.meja) + '?',
            icon: 'question',
            html: 'Nama: <b>' + aman(el('nama').value) + '</b><br>WhatsApp: <b>' + aman(el('no_wa').value) + '</b><br>Jumlah tamu: <b>' + aman(el('jumlah_tamu').value) + ' orang</b><br>Total: <b>' + MejaKu.rupiah(total) + '</b>',
            showCancelButton: true,
            confirmButtonText: 'Ya, kirim',
            cancelButtonText: 'Periksa lagi',
            confirmButtonColor: MejaKu.warna,
            reverseButtons: true,
        }).then((h) => {
            if (!h.isConfirmed) return;
            disetujui = true;
            form.requestSubmit();
        });
    });

    segarkanRingkasan();
})();
