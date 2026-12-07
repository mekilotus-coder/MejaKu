(function () {
    'use strict';

    const warna = '#b5472b';
    const toast = Swal.mixin({ toast: true, position: 'top', showConfirmButton: false, timer: 2500, timerProgressBar: true });
    const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
    window.MejaKu = { toast, rupiah, warna };

    const flash = window.pesanFlash || {};
    if (flash.sukses) toast.fire({ icon: 'success', title: flash.sukses });
    else if (flash.gagal) Swal.fire({ icon: 'error', title: 'Gagal', text: flash.gagal, confirmButtonColor: warna });
    else if (flash.peringatan) Swal.fire({ icon: 'warning', title: 'Perhatian', text: flash.peringatan, confirmButtonColor: warna });

    // Konfirmasi, alasan, dan pencegahan klik ganda untuk semua form
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (e.defaultPrevented || form.classList.contains('form-tambah') || form.method === 'get') return;

        if ((form.dataset.konfirmasi || form.dataset.alasan) && !form.dataset.disetujui) {
            e.preventDefault();
            const opsi = {
                icon: 'question', title: form.dataset.konfirmasi || form.dataset.alasan,
                showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Tidak',
                confirmButtonColor: warna, reverseButtons: true, focusCancel: true,
            };
            if (form.dataset.alasan) {
                Object.assign(opsi, {
                    input: 'text', inputPlaceholder: 'Tulis alasan', inputAttributes: { maxlength: 255 },
                    inputValidator: (v) => (v.trim().length < 5 ? 'Alasan minimal 5 karakter.' : undefined),
                });
            }
            const hasil = await Swal.fire(opsi);
            if (!hasil.isConfirmed) return;
            if (form.dataset.alasan) form.querySelector('[name=alasan]').value = hasil.value.trim();
            form.dataset.disetujui = '1';
            form.requestSubmit();
            return;
        }

        if (form.dataset.terkirim) { e.preventDefault(); return; }
        form.dataset.terkirim = '1';
        form.querySelectorAll('button:not([type=button])').forEach((b) => {
            b.disabled = true;
            b.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1"></span>');
        });
    });

    // halaman dibuka lagi lewat tombol "kembali"
    window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });

    // Tambah ke keranjang tanpa pindah halaman
    document.querySelectorAll('.form-tambah').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const tombol = form.querySelector('button');
            tombol.disabled = true;
            try {
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (res.status === 419) return location.reload();
                if (!res.ok) throw new Error(data.pesan || data.message);
                const badge = document.getElementById('badge-keranjang');
                badge.textContent = data.jumlah;
                badge.classList.remove('d-none');
                document.querySelectorAll('.angka-keranjang').forEach((el) => (el.textContent = data.jumlah));
                document.getElementById('bar-keranjang')?.classList.remove('d-none');
                toast.fire({ icon: 'success', title: data.pesan });
            } catch (err) {
                toast.fire({ icon: 'error', title: err.message || 'Gagal menambah menu.' });
            } finally {
                tombol.disabled = false;
            }
        });
    });

    // Filter dan pencarian menu
    const cari = document.getElementById('cari-menu');
    if (cari) {
        let kategori = 'semua';
        const saring = () => {
            const kata = cari.value.trim().toLowerCase();
            let total = 0;
            document.querySelectorAll('.bagian-menu').forEach((bagian) => {
                let tampil = 0;
                bagian.querySelectorAll('.item-menu').forEach((item) => {
                    const cocok = item.dataset.nama.includes(kata);
                    item.classList.toggle('d-none', !cocok);
                    if (cocok) tampil++;
                });
                const sembunyi = (kategori !== 'semua' && bagian.dataset.bagian !== kategori) || (kata && !tampil);
                bagian.classList.toggle('d-none', Boolean(sembunyi));
                if (!sembunyi) total += tampil;
            });
            document.getElementById('menu-kosong').classList.toggle('d-none', total > 0);
        };
        cari.addEventListener('input', saring);
        document.querySelectorAll('[data-kategori]').forEach((b) => b.addEventListener('click', () => {
            kategori = b.dataset.kategori;
            document.querySelectorAll('[data-kategori]').forEach((x) => x.classList.toggle('active', x === b));
            saring();
        }));
    }

    // Jumlah di keranjang
    document.querySelectorAll('.form-qty').forEach((form) => {
        const input = form.querySelector('input[name=qty]');
        const kirim = () => {
            const n = Math.min(Math.max(parseInt(input.value, 10) || 1, 1), Number(input.max));
            input.value = n;
            form.requestSubmit();
        };
        form.querySelectorAll('[data-ubah]').forEach((b) => b.addEventListener('click', () => {
            input.value = (parseInt(input.value, 10) || 1) + Number(b.dataset.ubah);
            kirim();
        }));
        input.addEventListener('change', kirim);
    });

    // Salin teks
    document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(b.dataset.salin);
            toast.fire({ icon: 'success', title: 'Disalin' });
        } catch {
            Swal.fire({ title: 'Salin manual', input: 'text', inputValue: b.dataset.salin });
        }
    }));

    document.querySelectorAll('[data-lihat]').forEach((b) => b.addEventListener('click', () => {
        const el = document.querySelector(b.dataset.lihat);
        el.type = el.type === 'password' ? 'text' : 'password';
    }));

    // Cek ukuran dan jenis berkas sebelum diunggah
    document.querySelectorAll('input[type=file][data-maks-mb]').forEach((input) => input.addEventListener('change', () => {
        const f = input.files[0];
        if (!f) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type) || f.size > Number(input.dataset.maksMb) * 1024 * 1024) {
            input.value = '';
            Swal.fire({ icon: 'warning', title: 'Berkas tidak sesuai', text: 'Gunakan JPG, PNG, atau WEBP maksimal ' + input.dataset.maksMb + ' MB.', confirmButtonColor: warna });
            return;
        }
        if (input.dataset.pratinjau) document.querySelector(input.dataset.pratinjau).src = URL.createObjectURL(f);
    }));

    // Format ribuan otomatis
    const angka = (v) => v.replace(/\D/g, '').slice(0, 9);
    document.querySelectorAll('[data-rupiah]').forEach((el) => el.addEventListener('input', () => {
        const n = angka(el.value);
        el.value = n ? Number(n).toLocaleString('id-ID') : '';
    }));

    // Pembayaran di kasir
    const bayar = document.getElementById('form-bayar');
    if (bayar) {
        const total = Number(bayar.dataset.total);
        const metode = document.getElementById('metode');
        const uang = document.getElementById('uang');
        const kembali = document.getElementById('kembalian');
        const hitung = () => {
            const n = Number(angka(uang.value));
            kembali.textContent = !n ? '-' : n < total ? 'Kurang ' + rupiah(total - n) : rupiah(n - total);
            kembali.className = n && n < total ? 'text-danger' : 'text-success';
        };
        metode.addEventListener('change', () => {
            document.getElementById('blok-tunai').classList.toggle('d-none', metode.value !== 'tunai');
            uang.required = metode.value === 'tunai';
        });
        uang.addEventListener('input', hitung);
        document.getElementById('uang-pas').addEventListener('click', () => { uang.value = total.toLocaleString('id-ID'); hitung(); });
        bayar.addEventListener('submit', (e) => {
            if (metode.value === 'tunai' && Number(angka(uang.value)) < total) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Uang kurang', text: 'Tagihan ' + rupiah(total), confirmButtonColor: warna });
                return;
            }
            if (!bayar.dataset.disetujui) {
                bayar.dataset.konfirmasi = 'Terima pembayaran ' + rupiah(total) + ' via ' + metode.options[metode.selectedIndex].text + '?';
            }
        });
    }

    // Notifikasi pesanan baru di halaman admin kasir
    const pantau = document.getElementById('pantau');
    if (pantau) {
        const timer = setInterval(async () => {
            if (document.hidden || Swal.isVisible()) return;
            try {
                const res = await fetch(pantau.dataset.url, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.id > Number(pantau.dataset.id)) {
                    clearInterval(timer);
                    const hasil = await Swal.fire({ icon: 'info', title: 'Ada pesanan baru', text: data.menunggu + ' pesanan menunggu konfirmasi.', confirmButtonText: 'Muat ulang', showCancelButton: true, cancelButtonText: 'Nanti', confirmButtonColor: warna });
                    if (hasil.isConfirmed) location.reload();
                }
            } catch { /* koneksi terputus, coba lagi nanti */ }
        }, 8000);
    }
})();
