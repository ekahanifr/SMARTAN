# Requirement Document — SMARTAN

> **Sistem Manajemen & Distribusi Hasil Panen**  
> Platform supply-chain pertanian yang menghubungkan Petani, Pengepul (buyer), Pengantar (kurir), dan Admin dalam satu ekosistem terstruktur dengan mekanisme pembayaran escrow.

---

## 1. Latar Belakang

Proses jual beli hasil panen antara petani dan pengepul umumnya tidak terstruktur: harga tidak transparan, kualitas barang saat diterima sering berbeda dari yang dijanjikan, dan tidak ada jaminan pembayaran yang aman bagi kedua pihak. SMARTAN hadir sebagai platform perantara yang:

- Mempertemukan petani dan pengepul secara digital.
- Menjamin pembayaran dengan mekanisme **escrow in-app wallet**.
- Melacak pengiriman fisik dari kebun ke gudang pembeli.
- Mengevaluasi kualitas barang yang diterima menggunakan kalkulasi **susut bobot (shrinkage)**.
- Menghitung ongkos kirim secara otomatis via integrasi **RajaOngkir API**.
- Menyelesaikan sengketa secara adil melalui keputusan admin.

---

## 2. Aktor & Role

| Role | Deskripsi |
|---|---|
| **Admin** | Pengelola platform. Verifikasi akun pengguna, approve/reject stok panen, kelola armada (accommodations), monitor transaksi, dan putuskan sengketa. |
| **Petani** | Produsen hasil panen. Mendaftarkan stok panen untuk disetujui admin, merespons pesanan, dan menyiapkan pengiriman. |
| **Pengepul** | Pembeli/buyer. Menelusuri katalog stok yang sudah disetujui admin, melakukan checkout dengan escrow + ongkir otomatis, dan melakukan QC penerimaan. |
| **Pengantar** | Kurir distribusi. Mengambil tugas pengiriman, memperbarui status perjalanan, dan mengantarkan barang. |

---

## 3. Persyaratan Fungsional

### 3.1 Autentikasi

| ID | Persyaratan |
|---|---|
| AUTH-01 | Sistem menyediakan halaman login menggunakan **username** dan **password**. |
| AUTH-02 | Login diblokir jika akun `is_active = false` (dinonaktifkan admin). |
| AUTH-03 | Setelah login berhasil, pengguna diarahkan ke dashboard sesuai role masing-masing. |
| AUTH-04 | Logout membatalkan sesi dan token CSRF secara eksplisit. |
| AUTH-05 | Pengguna yang belum terverifikasi (`is_verified = false`) tidak dapat mengakses fitur operasional dan diarahkan ke halaman `/menunggu-verifikasi`. |

### 3.2 Verifikasi Akun (Admin)

| ID | Persyaratan |
|---|---|
| VERIF-01 | Admin dapat melihat daftar akun (petani, pengantar, pengepul) dengan filter: `pending`, `verified`, atau semua. |
| VERIF-02 | Admin dapat menyetujui akun: set `is_verified = true`, `is_active = true`. |
| VERIF-03 | Admin dapat menolak akun: set `is_verified = false`, `is_active = false`. |
| VERIF-04 | Admin tidak dapat mengubah status akun dengan role `admin`. |
| VERIF-05 | Daftar verifikasi ditampilkan dengan pagination (15 per halaman). |

### 3.3 Manajemen Stok Panen (Petani)

| ID | Persyaratan |
|---|---|
| STOCK-01 | Petani dapat menambahkan stok panen baru: pilih komoditas, input qty (kg), tanggal panen, **tanggal tanam**, lokasi, dan harga per kg dasar. |
| STOCK-02 | `tanggal_tanam` wajib diisi dan harus sebelum atau sama dengan tanggal panen. |
| STOCK-03 | Saat stok dibuat, `available_qty_kg` diisi sama dengan `total_qty_kg`, `status = 'available'`, dan **`approval_status = 'pending'`** (menunggu admin). |
| STOCK-04 | Sistem otomatis membuat `StockPriceTier` pertama (harga dasar) saat stok dibuat. |
| STOCK-05 | Petani dapat toggle status stok antara `available` dan `expired`. |
| STOCK-06 | Petani hanya dapat melihat dan mengelola stok miliknya sendiri (FK `farmer_id = user.id`). |
| STOCK-07 | Petani harus memiliki `FarmerProfile` terdaftar sebelum bisa mengelola stok. |
| STOCK-08 | Stok yang baru dibuat ditampilkan dengan label "Menunggu ACC harga dari Admin". |

### 3.4 Approval Stok Panen (Admin)

| ID | Persyaratan |
|---|---|
| APPR-01 | Admin dapat melihat semua pengajuan stok dari seluruh petani, diurutkan: `pending` → `approved` → `rejected`. |
| APPR-02 | Admin dapat menyetujui stok (`approval_status = 'approved'`), opsional dengan koreksi harga per kg. |
| APPR-03 | Jika admin mengisi harga baru saat approve, `StockPriceTier` pertama diperbarui dengan harga tersebut. |
| APPR-04 | Admin dapat menolak stok (`approval_status = 'rejected'`) dengan catatan wajib (`admin_notes`). |
| APPR-05 | Setiap aksi approval mencatat `approved_by` (UUID admin) dan `approved_at` (timestamp). |
| APPR-06 | Hanya stok dengan `approval_status = 'approved'` yang muncul di katalog pengepul. |

### 3.5 Katalog & Pemesanan (Pengepul)

| ID | Persyaratan |
|---|---|
| CAT-01 | Pengepul dapat menelusuri katalog stok dengan filter: pencarian nama komoditas/petani, atau filter berdasarkan komoditas. |
| CAT-02 | Katalog hanya menampilkan stok dengan `status = 'available'`, `approval_status = 'approved'`, `available_qty_kg > 0`, dan petani `is_verified = true`. |
| CAT-03 | Pengepul dapat meminta estimasi ongkos kirim sebelum checkout dengan memilih **region tujuan** dan memasukkan qty. |
| CAT-04 | Estimasi ongkir dihitung via `RajaOngkirService` dengan kurir JNE; fallback lokal (Rp 3.000/kg, min Rp 10.000) digunakan jika API key kosong atau tidak tersedia. |
| CAT-05 | Formulir checkout memerlukan: qty (kg), nama toko, region tujuan, alamat pengiriman, nomor HP, email, dan catatan opsional. |
| CAT-06 | Sistem memvalidasi bahwa qty yang dipesan tidak melebihi `available_qty_kg` stok. |
| CAT-07 | Harga per kg ditentukan berdasarkan `StockPriceTier` dengan `min_qty_kg` terbesar yang masih ≤ qty dipesan. |
| CAT-08 | Stok harus memiliki `approval_status = 'approved'` untuk dapat dipesan. |
| CAT-09 | Saat checkout berhasil, `available_qty_kg` stok dikurangi; jika habis, `status` stok berubah menjadi `'sold'`. |
| CAT-10 | Dana pengepul dikunci di **escrow** sejumlah `total_amount` (goods + shipping). |
| CAT-11 | Data ongkir yang digunakan (`shipping_cost`, `shipping_courier`, `shipping_service`) disimpan di tabel `orders`. |

### 3.6 Riwayat Pesanan (Pengepul)

| ID | Persyaratan |
|---|---|
| ORD-P-01 | Pengepul dapat melihat seluruh riwayat pesanannya di halaman `/pengepul/orders`. |
| ORD-P-02 | Riwayat menampilkan detail item, status terkini, informasi pengiriman, dan log shipment. |

### 3.7 Konfirmasi & Penolakan Order (Petani)

| ID | Persyaratan |
|---|---|
| ORD-01 | Petani dapat melihat daftar order yang masuk untuk stok miliknya. |
| ORD-02 | Petani dapat menerima (`accept`) atau menolak (`reject`) order berstatus `PENDING`. |
| ORD-03 | Jika diterima: status order berubah menjadi `CONFIRMED`. |
| ORD-04 | Jika ditolak: `available_qty_kg` stok dikembalikan, status order menjadi `CANCELLED`, dan dana escrow direfund ke balance pengepul. |

### 3.8 Bagging & Request Pickup (Petani)

| ID | Persyaratan |
|---|---|
| BAG-01 | Setelah order `CONFIRMED`, petani menyiapkan barang dalam karung/krat dan mencatat berat per karung. |
| BAG-02 | Sistem membuat `Shipment` (status `REQUESTED_PICKUP`) + `ShipmentBag` per karung dengan kolom `weight_estimated_kg` dan `weight_pickup_kg`. |
| BAG-03 | Setiap karung mendapat token QR unik otomatis (`qr_code_token`). |
| BAG-04 | `order_item_id` dan `qr_code_token` di `shipment_bags` bersifat nullable. |
| BAG-05 | Status order diperbarui menjadi `REQUESTED_PICKUP` dan `ShipmentLog` dibuat dengan `actor_id`, `status_from`, `status_to`. |

### 3.9 Pengambilan & Pengiriman (Pengantar)

| ID | Persyaratan |
|---|---|
| DRV-01 | Pengantar dapat melihat pool tugas penjemputan yang tersedia (shipment `REQUESTED_PICKUP`). |
| DRV-02 | Pengantar dapat mengklaim satu tugas; tugas yang sudah diklaim tidak dapat diklaim kurir lain. |
| DRV-03 | Pengantar memperbarui status perjalanan: `ASSIGNED` → `ON_THE_WAY_PICKUP` → `LOADED` → `IN_TRANSIT` → `ARRIVED`. |
| DRV-04 | Saat status `LOADED`, pengantar menginput berat aktual per karung (`weight_pickup_kg`). |
| DRV-05 | Setiap perubahan status dicatat di `ShipmentLog` dengan `actor_id`, `status_from`, `status_to`, dan catatan. |
| DRV-06 | Saat claim berhasil, status order juga diperbarui ke `ASSIGNED` secara atomik dalam satu transaksi. |
| DRV-07 | Kolom `driver_id` di `shipments` bersifat nullable (diisi `null` saat baru dibuat, diisi saat kurir claim). |

### 3.10 QC Penerimaan & Evaluasi Susut (Pengepul)

| ID | Persyaratan |
|---|---|
| QC-01 | Pengepul melihat daftar order yang shipmentnya sudah `ARRIVED`. |
| QC-02 | Pengepul menginput berat akhir per karung (`weight_buyer_kg`) dan kondisi (`GOOD`, `DAMAGED`, `REJECTED`). |
| QC-03 | Sistem menghitung susut per karung: `shrinkage_kg = weight_pickup_kg - weight_buyer_kg`. |
| QC-04 | Sistem menghitung total persentase susut: `(total_shrinkage_kg / total_pickup_kg) × 100`. |
| QC-05 | Toleransi susut diambil dari `Commodity.shrinkage_tolerance_pct` (default 2%). |
| QC-06 | Jika ada karung kondisi `REJECTED` **atau** total susut melampaui toleransi → order masuk `DISPUTED`. |
| QC-07 | Jika tidak ada dispute → escrow dicairkan: dana barang ke petani, ongkir ke pengantar. Status order `COMPLETED`. |

### 3.11 Mekanisme Escrow Wallet

| ID | Persyaratan |
|---|---|
| ESC-01 | Setiap user memiliki satu `Wallet` dengan dua saldo: `balance` (tersedia) dan `escrow_balance` (tertahan). |
| ESC-02 | Saat checkout, `balance` pengepul dikurangi dan `escrow_balance` ditambah sejumlah `total_amount`. |
| ESC-03 | Setiap pergerakan dana dicatat sebagai `WalletTransaction` bertipe `CREDIT` atau `DEBIT`. |
| ESC-04 | Jika order dibatalkan/ditolak petani, `escrow_balance` dikurangi dan `balance` pengepul dikembalikan. |
| ESC-05 | Jika order selesai tanpa dispute, `escrow_balance` pengepul dikurangi; `balance` petani dan pengantar ditambah secara terpisah. |
| ESC-06 | Semua operasi wallet menggunakan `DB::transaction()` dan `lockForUpdate()` untuk mencegah race condition. |

### 3.12 Resolusi Sengketa (Admin)

| ID | Persyaratan |
|---|---|
| DIS-01 | Sengketa (`Dispute`) dibuat otomatis saat QC menghasilkan evaluasi `is_disputed = true`. |
| DIS-02 | Admin dapat melihat semua sengketa beserta detail order, petani, pengepul, dan alasan sengketa. |
| DIS-03 | Admin dapat memutuskan: **refund** (kembalikan dana ke pengepul) atau **release** (cairkan ke petani & pengantar). |
| DIS-04 | Setelah diputuskan, status dispute berubah menjadi `RESOLVED` dan catatan admin tersimpan. |
| DIS-05 | Jika diputuskan refund: order menjadi `REFUNDED`. Jika release: order menjadi `COMPLETED`. |

### 3.13 Manajemen Armada / Akomodasi (Admin)

| ID | Persyaratan |
|---|---|
| ACC-01 | Admin dapat menambahkan armada kendaraan baru (nama, jenis kendaraan, nomor plat unik, kapasitas kg). |
| ACC-02 | Nomor plat kendaraan harus unik di seluruh sistem. |
| ACC-03 | Armada baru dibuat dengan status `condition_status = 'pending'` dan `is_active = true`. |
| ACC-04 | Admin dapat memperbarui data armada (nama, jenis, plat, kapasitas, catatan kondisi). |
| ACC-05 | Admin dapat mengubah status kondisi armada: `verified` (layak jalan) → `is_active = true`; `maintenance` → `is_active = false`; `pending`. |
| ACC-06 | Setiap perubahan kondisi mencatat `verified_by` (admin) dan `verified_at` (timestamp). |
| ACC-07 | Admin dapat menghapus armada dari sistem. |
| ACC-08 | Halaman daftar armada mendukung filter berdasarkan `condition_status` dan pencarian (nama, plat, jenis). |
| ACC-09 | Halaman menampilkan ringkasan jumlah per status (total, verified, pending, maintenance). |
| ACC-10 | Daftar ditampilkan dengan pagination (10 per halaman), diurutkan pending di atas. |

### 3.14 Monitoring Transaksi (Admin)

| ID | Persyaratan |
|---|---|
| MON-01 | Admin dapat melihat seluruh order di halaman `/admin/monitoring` dengan pagination. |
| MON-02 | Halaman mendukung pencarian berdasarkan ID order, nama toko, atau nama pengepul. |
| MON-03 | Halaman mendukung filter berdasarkan status order. |
| MON-04 | Admin dapat membuka detail satu order lengkap: buyer, items, shipment, bags, dan logs pengiriman. |
| MON-05 | Statistik ringkasan ditampilkan: total order, order dalam pengiriman, dan order selesai. |

### 3.15 Dashboard Admin

| ID | Persyaratan |
|---|---|
| ADM-01 | Admin dapat melihat statistik real-time: jumlah petani/pengantar/pengepul aktif dan pending verifikasi. |
| ADM-02 | Admin dapat melihat total order, jumlah order aktif, dan total dana di escrow. |
| ADM-03 | Admin dapat melihat jumlah dispute yang masih `PENDING`. |
| ADM-04 | Dashboard terbagi dalam empat tab: **Overview**, **Verifikasi Akun**, **Monitoring Transaksi**, **Pusat Sengketa**. |

### 3.16 Kalkulasi Ongkos Kirim (RajaOngkir)

| ID | Persyaratan |
|---|---|
| ROK-01 | Sistem menggunakan RajaOngkir Starter API untuk menghitung ongkos kirim berdasarkan kota asal dan tujuan. |
| ROK-02 | Origin default adalah Bandung (city ID `23`). |
| ROK-03 | Jika API key kosong atau tujuan tidak tersedia, sistem menggunakan fallback lokal: Rp 3.000/kg, minimum Rp 10.000. |
| ROK-04 | Bobot dikirim ke API dalam gram dengan minimum 1 kg (1.000 gram). |
| ROK-05 | Respons mencakup: `shipping_cost`, `courier`, `service`, dan flag `is_fallback`. |
| ROK-06 | Region tujuan tersimpan di tabel `regions` yang sudah di-seed (mencakup Bandung, Jakarta, Bogor, Garut, Cimahi, Sumedang, dsb). |

---

## 4. Persyaratan Non-Fungsional

| ID | Persyaratan |
|---|---|
| NFR-01 | Semua transaksi yang melibatkan mutasi saldo atau stok berjalan dalam `DB::transaction()`. |
| NFR-02 | Saldo wallet dikunci dengan `lockForUpdate()` untuk mencegah double-spend saat request bersamaan. |
| NFR-03 | Semua primary key entitas utama menggunakan UUID untuk mencegah enumeration attack. |
| NFR-04 | Password disimpan sebagai hash Bcrypt; tidak pernah disimpan atau dicatat plaintext. |
| NFR-05 | Akses ke fitur operasional memerlukan verifikasi admin (`is_verified = true`). |
| NFR-06 | Setiap perubahan status shipment tercatat secara audit di `ShipmentLog` (`actor_id`, `status_from`, `status_to`). |
| NFR-07 | Sistem berjalan di atas Laravel 12.x dengan PHP ^8.2 dan database SQLite/MySQL/PostgreSQL. |
| NFR-08 | Semua form input divalidasi di controller menggunakan `$request->validate()`. |
| NFR-09 | Error RajaOngkir API dicatat ke Laravel log (`Log::warning`) dan tidak menyebabkan proses checkout gagal (fallback). |

---

## 5. Skenario Alur Utama (Happy Path)

```
[Petani] Daftarkan Stok
    → approval_status: pending

[Admin] Approve Stok
    → approval_status: approved (harga dikonfirmasi)

[Pengepul] Estimasi Ongkir → pilih Region → Checkout
    → RajaOngkirService.calculateCost()
    → EscrowService.lockEscrowForOrder()
    → Order: PENDING

[Petani] Accept Order
    → Order: CONFIRMED

[Petani] Request Pickup (bagging)
    → Shipment: REQUESTED_PICKUP
    → ShipmentBag dibuat per karung

[Pengantar] Claim & Update Status
    → ASSIGNED → ON_THE_WAY_PICKUP → LOADED (input berat pickup) → IN_TRANSIT → ARRIVED
    → Setiap langkah: ShipmentLog dibuat

[Pengepul] QC Receiving (input berat & kondisi)
    → ShrinkageService.evaluateReceiving()
    → Jika OK  → EscrowService.releaseEscrow() → Order: COMPLETED
    → Jika NOK → Dispute dibuat → Order: DISPUTED

[Admin] Resolve Dispute
    → Decision: refund  → EscrowService.refundEscrow() → Order: REFUNDED
    → Decision: release → EscrowService.releaseEscrow() → Order: COMPLETED
```

---

## 6. Data Seed Awal

**Akun demo** (`UserSeeder`):

| Username | Role | Password |
|---|---|---|
| `admin1` | admin | `admin 123$` |
| `petani1` | petani | `petani$1` |
| `distribusi1` | pengantar | `distribusi$1` |
| `pengepul1` | pengepul | `pengepul$1` |

**Region tujuan pengiriman** (`RegionSeeder` — 10 wilayah):

Bandung (Coblong, Dago, Cidadap), Bandung Barat (Lembang), Cimahi, Sumedang (Jatinangor), Garut, Bogor, Jakarta Selatan, Jakarta Pusat.

---

## 7. Hal yang Belum Diimplementasikan (Backlog)

| Item | Keterangan |
|---|---|
| Registrasi user baru | Belum ada route/halaman daftar akun; saat ini hanya via seeder. |
| Integrasi Midtrans | Model `Payment` sudah ada tapi belum ada kode integrasi gateway pembayaran eksternal. |
| Notifikasi push | Model `Notification` tersedia tapi belum ada trigger pengiriman notifikasi ke user. |
| Review & Rating | Model `Review` tersedia tapi belum ada alur pengisian setelah order selesai. |
| API endpoint | Semua routing saat ini hanya web (session-based); belum ada REST API. |
| GPS tracking realtime | Kolom koordinat tersedia di `Shipment` dan `ShipmentLog` tapi belum ada fitur peta interaktif. |
| Multi-tier harga tambahan | Saat ini satu tier harga per stok (harga dasar); tambah tier masih manual via DB. |
| Laporan & ekspor | Belum ada fitur laporan transaksi yang bisa diunduh. |
