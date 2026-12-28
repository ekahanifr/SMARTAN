# Tasks — SMARTAN (Frontend Sprint)

> Fokus: semua pekerjaan frontend Blade + Tailwind CSS v4. Backend (controller, service, migration) dikerjakan terpisah oleh orang lain.
> Semua view sudah ada skeleton-nya — tugas ini adalah **mengerjakan ulang** tampilan agar mobile-first, bahasa Indonesia, dan ramah pengguna awam.
>
> **Stack frontend:** Blade templates · Tailwind CSS v4 (CSS-first, tanpa config file) · Vite 7
>
> **Prinsip desain (wajib diikuti di semua task):**
> - Tombol aksi utama: full-width, min tinggi 52px, font bold
> - Tap target semua elemen interaktif: min 48×48px
> - Semua angka rupiah: `Rp 1.500.000` (titik pemisah ribuan)
> - Semua angka berat: `50 kg` (sertakan satuan)
> - Tidak ada label status dalam bahasa Inggris/kode sistem yang ditampilkan ke user
> - Setiap halaman ada satu aksi utama yang jelas
> - Halaman kosong wajib ada pesan + instruksi langkah selanjutnya

---

## Kelompok A — Fondasi (kerjakan duluan, semua kelompok lain bergantung ke sini)

- [x] **A-1** Buat Blade layout utama `resources/views/layouts/app.blade.php`
  - Pindahkan header + navbar dari `dashboard.blade.php` ke layout ini
  - Slot `@yield('content')` untuk konten halaman
  - Slot `@yield('title')` untuk judul tab browser
  - Flash message success/error/warning secara global di dalam layout
  - Pastikan `dashboard.blade.php` di-refactor untuk extend layout ini
  - _Ref: UX-01, UX-02, UX-03_

- [x] **A-2** Buat Blade component `resources/views/components/status-badge.blade.php`
  - Props: `status` (string)
  - Map kode internal ke label Indonesia + warna badge Tailwind (lihat tabel di design.md §13.1):
    - PENDING, CONFIRMED, REQUESTED_PICKUP, ASSIGNED, ON_THE_WAY_PICKUP, LOADED, IN_TRANSIT, ARRIVED, COMPLETED, CANCELLED, DISPUTED, REFUNDED
    - pending/approved/rejected (approval stok)
    - verified/maintenance (kondisi armada)
  - _Ref: UX-06, UX-07_

- [x] **A-3** Buat Blade component `resources/views/components/empty-state.blade.php`
  - Props: `icon` (default "📭"), `title`, `description`, `actionLabel` (nullable), `actionUrl` (nullable)
  - Tampilan terpusat, icon besar, judul bold, deskripsi abu-abu, tombol aksi opsional
  - _Ref: UX-14_

- [x] **A-4** Buat Blade component `resources/views/components/confirm-modal.blade.php`
  - Props: `id`, `title`, `message`, `confirmLabel` (default "Ya, Lanjutkan"), `cancelLabel` (default "Batal"), `confirmClass` (default "bg-emerald-600")
  - Tombol pemicu via `data-modal-target="{id}"`
  - Implementasi toggle dengan JavaScript vanilla minimal (tidak butuh Alpine.js)
  - _Ref: UX-11_

- [x] **A-5** Buat Blade component `resources/views/components/shipment-timeline.blade.php`
  - Props: `logs` (Collection), `currentStatus` (string)
  - Timeline vertikal: titik filled = sudah lewat, titik kosong = belum
  - Tiap langkah: `<x-status-badge>`, waktu (dari `created_at` log), catatan jika ada
  - _Ref: UX-16_

---

## Kelompok B — Halaman Autentikasi

- [-] **B-1** Perbarui `resources/views/auth/login.blade.php`
  - Desain mobile-first: logo SMARTAN besar, form di tengah
  - Input username dan password dengan label besar (min 15px)
  - Tombol "Masuk" full-width, tinggi 52px, hijau emerald
  - Pesan error per field di bawah input (bukan hanya di atas form)
  - _Ref: AUTH-01, UX-04, UX-13_

- [-] **B-2** Perbarui `resources/views/auth/pending-approval.blade.php`
  - Ilustrasi emoji besar ⏳, judul ramah, penjelasan proses singkat
  - Tampilkan nama dan role pengguna
  - Tombol "Keluar" di bagian bawah
  - _Ref: AUTH-05, UX-12_

---

## Kelompok C — Halaman Petani

- [-] **C-1** Perbarui `resources/views/petani/stocks/index.blade.php`
  - Extend `layouts.app`
  - Ringkasan stok di atas (jumlah stok aktif, total qty) dalam kartu kecil
  - Kartu per stok: komoditas, qty tersisa (format `X kg`), harga/kg (format rupiah), `<x-status-badge :status="$stock->approval_status">`
  - Stok `pending` → border kuning; stok `rejected` → opacity redup
  - Tombol toggle aktif/nonaktif dengan `<x-confirm-modal>`
  - Form tambah stok: modal atau collapsible — semua field dengan label jelas, termasuk `planting_date`
  - `<x-empty-state icon="🌱" title="Belum ada stok panen" description="Ketuk tombol di bawah untuk mulai jual hasil panenmu!">`
  - _Ref: STOCK-01, STOCK-02, STOCK-05, STOCK-08, UX-05, UX-08_

- [-] **C-2** Perbarui `resources/views/petani/orders/index.blade.php`
  - Extend `layouts.app`
  - Section "Pesanan Baru" (status PENDING) dan section "Riwayat"
  - Kartu pesanan: nama pengepul, komoditas, qty, total rupiah
  - Tombol "Terima" dan "Tolak" dengan `<x-confirm-modal>` masing-masing
  - Konfirmasi tolak: jelaskan "Stok kamu akan dikembalikan dan uang pembeli dikembalikan otomatis"
  - Pesanan CONFIRMED: tampilkan form input berat per karung + tombol "Minta Penjemputan Kurir"
  - `<x-status-badge>` di kartu riwayat; `<x-empty-state>` jika kosong
  - _Ref: ORD-01, ORD-02, ORD-03, ORD-04, BAG-01, UX-11, UX-12_

---

## Kelompok D — Halaman Pengepul

- [ ] **D-1** Perbarui `resources/views/pengepul/catalog/index.blade.php`
  - Extend `layouts.app`
  - Search bar + filter dropdown komoditas di atas
  - Kartu per stok: komoditas, grade, nama petani, qty tersisa, harga/kg (rupiah), `<x-status-badge :status="$stock->approval_status">`
  - Tombol "Pesan" hanya tampil jika `approval_status = approved`
  - Klik "Pesan" → expand form: input qty, pilih region (dropdown), tombol "Hitung Ongkir" (fetch ke `/pengepul/shipping/estimate`), tampilkan estimasi, field alamat/nama toko/HP/email/catatan
  - `<x-confirm-modal>` ringkasan (komoditas, qty, total rupiah, ongkir) sebelum submit
  - `<x-empty-state icon="🛒" title="Katalog kosong" description="Belum ada stok panen yang tersedia saat ini.">`
  - _Ref: CAT-01, CAT-02, CAT-03, CAT-05, UX-04, UX-11_

- [~] **D-2** Perbarui `resources/views/pengepul/orders/index.blade.php`
  - Extend `layouts.app`
  - Kartu per order: `<x-status-badge>`, komoditas, qty, total rupiah, nama petani
  - Expandable section: `<x-shipment-timeline>` jika shipment ada
  - `<x-empty-state icon="📋" title="Belum ada pesanan" description="Pesan sekarang dari halaman Katalog.">`
  - _Ref: ORD-P-01, ORD-P-02, UX-16_

- [~] **D-3** Periksa & perbarui view QC di `resources/views/pengepul/qc/`
  - Extend `layouts.app`
  - Kartu per order: nama petani, komoditas, nama kurir, waktu tiba
  - Per karung: berat saat muat, input berat diterima, dropdown kondisi (👍 Bagus / ⚠️ Rusak / ✗ Ditolak)
  - Hitung selisih berat live dengan JavaScript
  - `<x-confirm-modal>` menjelaskan: "Jika semua oke, dana langsung cair ke petani. Jika ada masalah, dana ditahan dulu."
  - `<x-empty-state icon="✅" title="Tidak ada barang yang perlu dicek" description="Barang yang sudah sampai akan muncul di sini.">`
  - _Ref: QC-01, QC-02, UX-07, UX-11_

---

## Kelompok E — Halaman Pengantar

- [~] **E-1** Perbarui `resources/views/pengantar/shipments/index.blade.php`
  - Extend `layouts.app`
  - Section "Tugas Tersedia": kartu dengan nama petani, alamat kebun, daftar karung + total estimasi berat, tombol besar "Ambil Tugas Ini" dengan `<x-confirm-modal>`
  - Section "Pengirimanku": kartu per shipment aktif, `<x-status-badge>`, `<x-shipment-timeline>`
  - Tombol "Perbarui Status" → tampilkan hanya pilihan status berikutnya yang valid
  - Saat status berikutnya = LOADED: tampilkan input berat aktual per karung sebelum submit
  - `<x-empty-state>` di tiap section jika kosong
  - _Ref: DRV-01, DRV-02, DRV-03, DRV-04, UX-04, UX-11_

---

## Kelompok F — Halaman Admin

- [~] **F-1** Perbarui `resources/views/admin/dashboard.blade.php`
  - Kartu statistik: total per role, pending verifikasi (angka merah jika > 0), total order aktif, total escrow (format rupiah)
  - Kartu "Butuh Perhatian": dispute pending dan stok menunggu approval — dengan link langsung
  - _Ref: ADM-01, ADM-02, ADM-03, UX-08_

- [~] **F-2** Cek & perbarui view di `resources/views/admin/verification/`
  - Tab filter: Menunggu / Sudah Diverifikasi / Semua
  - Per baris: nama, role badge, username, HP, tanggal daftar
  - Tombol "Setujui" dan "Tolak" masing-masing dengan `<x-confirm-modal>`; pagination
  - _Ref: VERIF-01, VERIF-02, VERIF-03, UX-11_

- [~] **F-3** Cek & perbarui view di `resources/views/admin/stock-approvals/`
  - Kartu per stok: nama petani, komoditas, grade, qty, tanggal, harga usulan (rupiah), `<x-status-badge>`
  - Modal "Setujui" dengan field opsional koreksi harga + catatan
  - Modal "Tolak" dengan field catatan wajib
  - _Ref: APPR-01, APPR-02, APPR-04, UX-11_

- [~] **F-4** Cek & perbarui view di `resources/views/admin/disputes/`
  - Kartu: nama pengepul, nama petani, komoditas, alasan, dana tertahan (rupiah), `<x-status-badge>`
  - Dua tombol dengan `<x-confirm-modal>` masing-masing: "Kembalikan Dana ke Pembeli" dan "Cairkan ke Petani & Kurir" + catatan wajib
  - _Ref: DIS-02, DIS-03, UX-11_

- [~] **F-5** Cek & perbarui `resources/views/admin/monitoring/index.blade.php` dan `show.blade.php`
  - `index`: search, filter status, `<x-status-badge>`, format rupiah, pagination
  - `show`: detail order, info pengiriman, `<x-shipment-timeline>`, daftar karung dengan berat pickup dan diterima
  - _Ref: MON-01, MON-04, UX-08, UX-16_

- [~] **F-6** Cek & perbarui view di `resources/views/admin/accommodations/`
  - 4 kartu statistik di atas: Total, Layak Jalan, Pending, Perbaikan
  - Daftar dengan pagination, `<x-status-badge :status="$item->condition_status">`
  - Modal tambah armada; modal ubah kondisi dengan dropdown + catatan
  - _Ref: ACC-08, ACC-09, UX-08_

---

## Kelompok G — Info Tani (View saja, backend dikerjakan temanmu)

- [~] **G-1** Buat `resources/views/info-tani/index.blade.php`
  - Extend `layouts.app`
  - Tab filter kategori: Semua · Hak Petani · Ilmu Bisnis · Kebijakan · Tips Bertani
  - Grid kartu: judul bold, badge kategori berwarna, 2 baris pratinjau body
  - `<x-empty-state icon="📚" title="Belum ada artikel" description="Konten edukasi akan segera hadir.">`
  - _Ref: EDU-06, EDU-07, EDU-10_

- [~] **G-2** Buat `resources/views/info-tani/show.blade.php`
  - Extend `layouts.app`
  - Judul besar (22px+), badge kategori, tanggal publish
  - Body dengan font 16px, line-height longgar
  - Tombol "📲 Bagikan ke WhatsApp" — link `https://wa.me/?text=` dengan judul + 2 kalimat pertama + teks "Baca di SMARTAN"
  - Tombol "← Kembali ke Info Tani"
  - _Ref: EDU-08, EDU-09_

- [~] **G-3** Buat view admin kelola artikel: `resources/views/admin/articles/index.blade.php` + `form.blade.php`
  - `index`: tabel, filter status draft/published, tombol buat baru, aksi edit/hapus
  - `form`: field judul, textarea body, dropdown kategori, radio status, tombol simpan
  - _Ref: EDU-01, EDU-02, EDU-03_

- [~] **G-4** Tambahkan link "📚 Info Tani" ke navbar di `dashboard.blade.php` untuk semua role
  - Gunakan route `info-tani.index` (non-admin) dan `admin.articles.index` (admin)
  - _Ref: EDU-06_

---

## Urutan Pengerjaan

```
Wave 1 (kerjakan dulu):  A-1  A-2  A-3  A-4  A-5
Wave 2 (setelah Wave 1): B-1  B-2
Wave 3 (setelah Wave 1): C-1  C-2  D-1  D-2  D-3  E-1
Wave 4 (setelah Wave 1): F-1  F-2  F-3  F-4  F-5  F-6
Wave 5 (bebas):          G-1  G-2  G-3  G-4
```

Wave 1 wajib selesai lebih dulu karena semua halaman bergantung pada `layouts.app` dan komponen A-2 s.d. A-5.

---

## Catatan Kolaborasi

Semua komponen (A-2 s.d. A-5) bisa dirender dan ditest secara independen tanpa data dari database — cukup passing data dummy langsung di view:

```php
{{-- Data dummy untuk preview tampilan --}}
@php
    $dummyStatus = 'PENDING';
@endphp
<x-status-badge :status="$dummyStatus" />
```

Jika controller belum siap, buat view dulu dengan variable hardcoded, lalu sambungkan ke controller nanti.
