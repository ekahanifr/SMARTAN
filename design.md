# Design Document — SMARTAN

> **Sistem Manajemen & Distribusi Hasil Panen**  
> Dokumen ini menjabarkan arsitektur teknis, skema database, struktur kode, dan alur sistem aplikasi SMARTAN berdasarkan kondisi kode terkini.

---

## 1. Stack Teknologi

| Komponen | Detail |
|---|---|
| **Framework** | Laravel 12.x |
| **PHP** | ^8.2 |
| **Database** | SQLite (dev default) / MySQL / PostgreSQL |
| **Frontend Build** | Vite + npm |
| **Auth** | Session-based (Laravel built-in) |
| **Queue** | Database queue driver |
| **Cache / Session** | Database |
| **Ongkos Kirim** | RajaOngkir Starter API (+ fallback lokal) |
| **Payment Gateway** | Midtrans *(direncanakan, belum terintegrasi)* |
| **Testing** | PHPUnit 11.x |
| **Dev Tools** | Laravel Pail, Laravel Pint, Laravel Sail |

---

## 2. Arsitektur Aplikasi

```
┌─────────────────────────────────────────────────────┐
│                   Browser / Client                   │
└──────────────────────┬──────────────────────────────┘
                       │  HTTP (web session)
┌──────────────────────▼──────────────────────────────┐
│                  routes/web.php                      │
│   Middleware Stack:                                  │
│   ├── auth (Laravel built-in)                        │
│   ├── EnsureAccountVerified (verified.account)       │
│   └── can:access-admin (Gate untuk admin)            │
└──────────────────────┬──────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────┐
│                   Controllers                        │
│   Admin/   Petani/   Pengepul/   Pengantar/          │
└──────────┬──────────────────────────────────────────┘
           │  Injeksi via constructor (DI)
┌──────────▼──────────────────────────────────────────┐
│                  Service Layer                       │
│   ├── OrderTransactionService  (orkestrasi order)    │
│   ├── EscrowService            (mutasi wallet)       │
│   ├── ShrinkageService         (evaluasi susut)      │
│   └── RajaOngkirService        (kalkulasi ongkir)    │
└──────────┬──────────────────────────────────────────┘
           │  Eloquent ORM
┌──────────▼──────────────────────────────────────────┐
│                     Models                          │
│   User, Order, HarvestStock, Shipment, Wallet, ...  │
└──────────┬──────────────────────────────────────────┘
           │
┌──────────▼──────────────────────────────────────────┐
│                    Database                         │
│           SQLite / MySQL / PostgreSQL                │
└─────────────────────────────────────────────────────┘
```

**Pola desain yang dipakai:**
- **Service Layer** — logika bisnis kompleks dipisahkan dari controller ke service class.
- **Repository-lite** — model Eloquent langsung; tidak ada repository layer terpisah.
- **Constructor DI** — service diinjeksikan ke controller via Laravel IoC container.
- **DB Transaction** — semua operasi multi-tabel dibungkus `DB::transaction()`.

---

## 3. Struktur Direktori

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── Admin/
│   │   │   ├── AdminDashboardController.php
│   │   │   ├── AdminVerificationController.php
│   │   │   ├── StockApprovalController.php      ← BARU
│   │   │   ├── AccommodationController.php      ← BARU
│   │   │   ├── MonitoringController.php         ← BARU
│   │   │   └── DisputeController.php
│   │   ├── Petani/
│   │   │   ├── StockController.php              ← DIPERBARUI
│   │   │   └── OrderController.php
│   │   ├── Pengantar/
│   │   │   └── ShipmentController.php
│   │   └── Pengepul/
│   │       ├── CatalogController.php            ← DIPERBARUI
│   │       ├── OrderController.php              ← BARU
│   │       └── QcController.php
│   └── Middleware/
│       └── EnsureAccountVerified.php
├── Models/
│   ├── User.php
│   ├── FarmerProfile.php, BuyerProfile.php, DriverProfile.php
│   ├── Commodity.php
│   ├── HarvestStock.php                         ← DIPERBARUI
│   ├── StockPriceTier.php
│   ├── Order.php                               ← DIPERBARUI
│   ├── OrderItem.php
│   ├── Shipment.php, ShipmentBag.php, ShipmentLog.php
│   ├── Payment.php
│   ├── Wallet.php, WalletTransaction.php
│   ├── Dispute.php
│   ├── Notification.php
│   ├── Review.php
│   ├── Region.php                              ← BARU
│   └── Accommodation.php                      ← BARU
└── Services/
    ├── EscrowService.php
    ├── OrderTransactionService.php             ← DIPERBARUI
    ├── ShrinkageService.php
    └── RajaOngkirService.php                   ← BARU
```

---

## 4. Skema Database

> Migration dilakukan secara bertahap. Kolom yang ditambah via migration alter juga dicantumkan di tabel ini.

### 4.1 Tabel `users`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `name` | string | Nama lengkap |
| `username` | string (unique) | Credential login |
| `email` | string (unique) | — |
| `password` | string | Hashed Bcrypt |
| `role` | enum | `admin \| petani \| pengantar \| pengepul` |
| `phone` | string (nullable) | — |
| `is_verified` | boolean | Disetujui admin (default: `true`) |
| `is_active` | boolean | Akun aktif/nonaktif (default: `true`) |
| `remember_token` | string | Laravel remember-me |
| `email_verified_at` | timestamp (nullable) | — |

### 4.2 Tabel Profil (1:1 dengan `users`)

**`farmer_profiles`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `user_id` | UUID FK → users | — |
| `farm_name` | string | Nama kebun |
| `address` | text | Alamat kebun |
| `latitude`, `longitude` | decimal (nullable) | Koordinat GPS |
| `ktp_number` | string (nullable) | Nomor KTP |
| `kyc_status` | enum | `pending \| verified \| rejected` |

**`buyer_profiles`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `user_id` | UUID FK → users | — |
| `company_name` | string | Nama perusahaan/toko |
| `business_type` | enum | `supermarket \| restaurant \| pengepul_pasar \| grosir` |
| `address` | text | Alamat bisnis |
| `tax_number` | string (nullable) | NPWP |

**`driver_profiles`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `user_id` | UUID FK → users | — |
| `vehicle_type` | string | Jenis kendaraan |
| `vehicle_plate` | string | Nomor plat |
| `max_capacity_kg` | decimal | Kapasitas angkut |
| `has_cold_chain` | boolean | Mendukung rantai dingin |
| `kyc_status` | enum | `pending \| verified \| rejected` |

### 4.3 Tabel `commodities`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `name` | string (unique) | Nama komoditas |
| `category` | string | Sayuran Buah, Sayuran Daun, Umbi, dll. |
| `unit` | string | Default `kg` |
| `shrinkage_tolerance_pct` | decimal(5,2) | Toleransi susut, default 2.00% |
| `description` | text (nullable) | — |

### 4.4 Tabel `harvest_stocks` *(+ alter migration 2026-12-23)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `farmer_id` | UUID FK → users | Petani pemilik stok |
| `commodity_id` | FK → commodities | — |
| `grade` | enum | `A \| B \| C` |
| `total_qty_kg` | decimal(10,2) | Total qty (tidak berkurang) |
| `available_qty_kg` | decimal(10,2) | Qty tersedia (dikurangi saat checkout) |
| `harvest_date` | date | Tanggal panen |
| `planting_date` | date (nullable) | **Tanggal tanam** *(ditambah via alter)* |
| `status` | enum | `available \| reserved \| sold \| expired` |
| `approval_status` | enum | `pending \| approved \| rejected` *(ditambah via alter)* |
| `admin_notes` | text (nullable) | Catatan admin saat review *(ditambah via alter)* |
| `approved_by` | UUID FK → users (nullable) | Admin yang menyetujui *(ditambah via alter)* |
| `approved_at` | timestamp (nullable) | Waktu persetujuan *(ditambah via alter)* |

**Catatan:** `StockController.store()` menggunakan `farmer_id = user.id` langsung (bukan via `farmer_profiles.id`).

### 4.5 Tabel `stock_price_tiers`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `harvest_stock_id` | UUID FK → harvest_stocks | — |
| `min_qty_kg` | decimal(10,2) | Minimum qty untuk tier ini berlaku |
| `price_per_kg` | decimal(12,2) | Harga per kg pada tier ini |

**Logika tiering:** saat checkout, tier dengan `min_qty_kg` terbesar yang masih ≤ qty dipesan akan dipilih; jika tidak ada yang cocok, tier terendah digunakan.

### 4.6 Tabel `orders` *(+ alter migration 2026-12-23 & 2026-12-24)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `buyer_id` | UUID FK → users | Pengepul pembeli |
| `store_name` | string (nullable) | Nama toko pengepul *(ditambah via alter)* |
| `region_id` | FK → regions (nullable) | Region tujuan pengiriman *(ditambah via alter)* |
| `delivery_address` | text (nullable) | Alamat pengiriman detail *(ditambah via alter)* |
| `buyer_phone` | string (nullable) | HP pengepul *(ditambah via alter)* |
| `buyer_email` | string (nullable) | Email pengepul *(ditambah via alter)* |
| `total_amount` | decimal(12,2) | Goods + shipping |
| `escrow_amount` | decimal(12,2) | Dana yang dikunci |
| `shipping_cost` | decimal(12,2) | Ongkos kirim aktual *(ditambah via alter)* |
| `shipping_courier` | string (nullable) | Kurir yang digunakan *(ditambah via alter)* |
| `shipping_service` | string (nullable) | Layanan kurir (REG, OKE, dll.) *(ditambah via alter)* |
| `status` | string(50) | Lihat State Machine §5.1 *(diubah dari enum ke string)* |
| `shipping_address` | text (nullable) | Alamat lama (kompatibilitas) |
| `notes` | text (nullable) | Catatan dari pengepul |

### 4.7 Tabel `order_items`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `order_id` | UUID FK → orders | — |
| `harvest_stock_id` | UUID FK → harvest_stocks | — |
| `qty_kg` | decimal | Jumlah dipesan |
| `price_per_kg` | decimal | Harga saat transaksi |
| `subtotal` | decimal | qty × price_per_kg |

### 4.8 Tabel `shipments` *(+ alter migration 2026-12-24)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `order_id` | UUID FK → orders | — |
| `driver_id` | UUID FK → users (**nullable**) | Diisi `null` saat baru dibuat, diisi saat kurir claim *(nullable via alter)* |
| `status` | string(50) | Lihat State Machine §5.2 *(diubah dari enum ke string via alter)* |
| `pickup_lat`, `pickup_lng` | decimal (nullable) | GPS titik jemput |
| `delivery_lat`, `delivery_lng` | decimal (nullable) | GPS titik tujuan |
| `pod_photo` | string (nullable) | Proof of Delivery photo |
| `pod_signature` | text (nullable) | Tanda tangan digital |

### 4.9 Tabel `shipment_bags` *(+ alter migration 2026-12-24)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `shipment_id` | UUID FK → shipments | — |
| `order_item_id` | FK → order_items (**nullable**) | *(nullable via alter)* |
| `qr_code_token` | string (unique, **nullable**) | Token QR scan *(nullable via alter)* |
| `weight_estimated_kg` | decimal (nullable) | Estimasi berat saat bagging |
| `weight_pickup_kg` | decimal | Berat saat muat oleh pengantar |
| `weight_buyer_kg` | decimal (nullable) | Berat saat diterima pengepul |
| `shrinkage_kg` | decimal | Selisih susut, default 0 |
| `status` | enum | `packed \| scanned_pickup \| scanned_buyer \| rejected` |

### 4.10 Tabel `shipment_logs` *(+ alter migration 2026-12-24)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `shipment_id` | UUID FK → shipments | — |
| `status` | string(50) | Status saat log dibuat *(diubah dari enum, default diperbaiki)* |
| `status_from` | string(50) (nullable) | Status sebelum *(ditambah via alter)* |
| `status_to` | string(50) (nullable) | Status sesudah *(ditambah via alter)* |
| `actor_id` | UUID (nullable) | User yang mengubah status *(ditambah via alter)* |
| `latitude`, `longitude` | decimal (nullable) | GPS saat log dibuat |
| `notes` | text (nullable) | Keterangan |

### 4.11 Tabel `wallets`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `user_id` | UUID FK → users | — |
| `balance` | decimal(15,2) | Saldo tersedia |
| `escrow_balance` | decimal(15,2) | Dana tertahan escrow |

### 4.12 Tabel `wallet_transactions`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `wallet_id` | FK → wallets | — |
| `type` | enum | `CREDIT \| DEBIT` |
| `amount` | decimal(15,2) | Jumlah transaksi |
| `reference_type` | string (nullable) | `Order`, `Dispute`, dll. |
| `reference_id` | string (nullable) | UUID referensi |
| `description` | text (nullable) | Keterangan bebas |

### 4.13 Tabel `disputes`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `order_id` | UUID FK → orders | — |
| `complainant_id` | UUID FK → users | Pengepul yang membuka sengketa |
| `reason` | text | Alasan sengketa otomatis dari `ShrinkageService` |
| `evidence_photo` | string (nullable) | Foto bukti |
| `resolution_notes` | text (nullable) | Catatan keputusan admin |
| `status` | enum | `OPEN \| INVESTIGATING \| RESOLVED \| REJECTED` *(migration; kode menggunakan PENDING → RESOLVED)* |
| `refunded_amount` | decimal(12,2) | Jumlah yang direfund |

> **Catatan inkonsistensi:** `QcController.store()` menggunakan kolom `opened_by` dan status `PENDING`, sedangkan migration mendefinisikan `complainant_id` dan status enum `OPEN`. Perlu dikonsolidasikan.

### 4.14 Tabel `payments`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `order_id` | UUID FK → orders | — |
| `payment_gateway` | string | Default `midtrans` |
| `amount` | decimal(12,2) | — |
| `payment_status` | enum | `pending \| paid \| failed \| refunded` |
| `payment_channel` | string (nullable) | VA, GoPay, dll. |
| `paid_at` | timestamp (nullable) | Waktu pembayaran |

### 4.15 Tabel `notifications`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `user_id` | UUID FK → users | — |
| `title` | string | — |
| `message` | text | — |
| `type` | string | `info \| success \| warning \| error` |
| `is_read` | boolean | — |
| `data` | JSON (nullable) | Payload tambahan |

### 4.16 Tabel `reviews`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `order_id` | UUID FK → orders | — |
| `reviewer_id` | UUID FK → users | — |
| `reviewee_id` | UUID FK → users | — |
| `rating` | tinyint (1–5) | — |
| `comment` | text (nullable) | — |

### 4.17 Tabel `regions` *(BARU — 2026-12-23)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | bigint (PK) | — |
| `rajaongkir_city_id` | string (nullable) | ID kota di RajaOngkir API |
| `province` | string | Nama provinsi |
| `city` | string | Nama kota/kabupaten |
| `district` | string (nullable) | Nama kecamatan |
| `postal_code` | string (nullable) | Kode pos |
| `label` | string | Label tampilan (e.g. "Bandung, Jawa Barat - Dago (40135)") |

Diisi oleh `RegionSeeder` (10 wilayah awal).

### 4.18 Tabel `accommodations` *(BARU — 2026-12-23)*

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | UUID (PK) | — |
| `name` | string | Nama armada (e.g. "Pickup L300 Bandung") |
| `vehicle_type` | string | Jenis kendaraan (Pickup, Truk Engkel, Box Pendingin) |
| `plate_number` | string (unique) | Nomor plat kendaraan |
| `capacity_kg` | decimal(10,2) | Kapasitas angkut |
| `condition_status` | enum | `pending \| verified \| maintenance` |
| `condition_notes` | text (nullable) | Catatan kondisi |
| `verified_by` | UUID FK → users (nullable) | Admin yang memverifikasi |
| `verified_at` | timestamp (nullable) | Waktu verifikasi |
| `is_active` | boolean | Default `true`; `false` jika maintenance |

---

## 5. State Machines

### 5.1 Order Status

```
                 ┌───────────────────────────────────────┐
                 │              PENDING                   │
                 │  (checkout → escrow terkunci)          │
                 └────────┬──────────────────┬────────────┘
                          │ accept           │ reject
                          ▼                  ▼
                      CONFIRMED           CANCELLED
                          │               (refund escrow)
                          │ request pickup
                          ▼
                   REQUESTED_PICKUP
                          │ driver claim
                          ▼
                       ASSIGNED ←─── (order juga di-sync ke ASSIGNED)
                          │ update status (driver)
                          ▼
                   ON_THE_WAY_PICKUP
                          │
                          ▼
                        LOADED
                          │
                          ▼
                       IN_TRANSIT
                          │
                          ▼
                       ARRIVED
                          │ QC receiving
                   ┌──────┴──────┐
                   │             │
                   ▼             ▼
               COMPLETED      DISPUTED
               (escrow        (escrow
               dicairkan)     ditahan)
                                 │ admin resolve
                       ┌─────────┴─────────┐
                       │                   │
                       ▼                   ▼
                   COMPLETED           REFUNDED
                   (release)           (refund)
```

> Kolom `status` di tabel `orders` diubah dari `enum` menjadi `string(50)` via migration alter (2026-12-24) agar dapat menampung seluruh status tanpa data truncation.

### 5.2 Shipment Status

```
  REQUESTED_PICKUP  ← (driver_id = null)
        │ assignDriver()
        ▼
     ASSIGNED ← (driver_id diisi, order juga ASSIGNED)
        │ pengantar update
        ▼
  ON_THE_WAY_PICKUP
        │
        ▼
     LOADED  ← (input weight_pickup_kg per bag)
        │
        ▼
    IN_TRANSIT
        │
        ▼
     ARRIVED
        │ QC pengepul
   ┌────┴────┐
   ▼         ▼
COMPLETED  DISPUTED
```

> Kolom `status` di tabel `shipments` juga diubah dari `enum` menjadi `string(50)` via migration alter (2026-12-24) untuk mendukung nilai `REQUESTED_PICKUP` yang sebelumnya tidak ada di enum awal.

### 5.3 Harvest Stock Approval Status

```
     pending  (default saat dibuat petani)
        │ admin approve
        ▼
     approved ← (muncul di katalog pengepul)
        │
        │ admin reject (alternatif dari pending)
        ▼
     rejected
```

### 5.4 Accommodation Condition Status

```
     pending  (default saat baru ditambahkan)
        │ admin verify
        ├──▶ verified   (is_active = true, layak jalan)
        └──▶ maintenance (is_active = false, sedang perbaikan)
     maintenance ──▶ verified  (setelah perbaikan selesai)
```

---

## 6. Relasi Antar Model

```
User (1) ──< FarmerProfile  (1:1 via user_id)
User (1) ──< BuyerProfile   (1:1 via user_id)
User (1) ──< DriverProfile  (1:1 via user_id)
User (1) ──< Wallet         (1:1 via user_id)
User (1) ──< Notification   (1:N via user_id)
User (1) ──< HarvestStock   (1:N via farmer_id — sebagai petani)
User (1) ──< Order          (1:N via buyer_id  — sebagai pengepul)
User (1) ──< Shipment       (1:N via driver_id — sebagai pengantar)
User (1) ──< Dispute        (1:N via complainant_id)
User (1) ──< Review         (1:N via reviewer_id | reviewee_id)
User (1) ──< HarvestStock   (1:N via approved_by — sebagai admin)
User (1) ──< Accommodation  (1:N via verified_by — sebagai admin)

Commodity    (1) ──< HarvestStock   (1:N via commodity_id)
HarvestStock (1) ──< StockPriceTier (1:N via harvest_stock_id)
HarvestStock (1) ──< OrderItem      (1:N via harvest_stock_id)

Region    (1) ──< Order         (1:N via region_id)

Order     (1) ──< OrderItem    (1:N via order_id)
Order     (1) ──  Shipment     (1:1 via order_id)
Order     (1) ──  Payment      (1:1 via order_id)
Order     (1) ──< Dispute      (1:N via order_id)
Order     (1) ──< Review       (1:N via order_id)

Shipment  (1) ──< ShipmentBag  (1:N via shipment_id)
Shipment  (1) ──< ShipmentLog  (1:N via shipment_id)
OrderItem (1) ──< ShipmentBag  (1:N via order_item_id, nullable)

Wallet    (1) ──< WalletTransaction (1:N via wallet_id)
```

---

## 7. Service Layer — Detail Metode

### 7.1 `EscrowService`

| Metode | Trigger | Efek |
|---|---|---|
| `lockEscrowForOrder(Order, float amount)` | Checkout | `balance -= amount`, `escrow_balance += amount`, catat DEBIT |
| `releaseEscrow(Order, float goodsAmount, float shippingFee, farmerId, driverId)` | QC COMPLETED / Admin release | `escrow_balance -= total`, `farmerWallet.balance += goodsAmount`, `driverWallet.balance += shippingFee`, catat CREDIT ×2 |
| `refundEscrow(Order, float amount, string reason)` | Cancel/Reject/Dispute Refund | `escrow_balance -= amount`, `buyerWallet.balance += amount`, catat CREDIT |

Semua operasi menggunakan `lockForUpdate()` untuk safety concurrency.

### 7.2 `OrderTransactionService`

| Metode | Deskripsi |
|---|---|
| `checkout(buyerId, harvestStockId, qtyKg, shippingFee, shippingAddress, notes)` | Lock stok → validasi `available_qty_kg` & `approval_status` → hitung harga tiering → buat Order + OrderItem → lock escrow |
| `respondOrder(Order, 'accept'\|'reject')` | Accept: status CONFIRMED. Reject: kembalikan `available_qty_kg` stok + refund escrow + CANCELLED |
| `requestPickup(Order, array bagsData)` | Buat Shipment (driver_id=null) + ShipmentBag per karung + catat ShipmentLog |
| `assignDriver(Shipment, driverId)` | Set driver_id + status ASSIGNED + update order ke ASSIGNED + catat ShipmentLog (dalam DB transaction) |

**Perubahan dari versi sebelumnya:**
- Checkout kini memvalidasi `available_qty_kg` (bukan `total_qty_kg`) dan `approval_status = 'approved'`.
- `available_qty_kg` yang dikurangi; jika habis, `status` stok → `'sold'`.
- `assignDriver()` sekarang membungkus dalam `DB::transaction()` dan sync status order ke `ASSIGNED`.
- `ShipmentBag` kini menyimpan `weight_estimated_kg` di samping `weight_pickup_kg`.
- `checkout()` menerima parameter opsional `shippingAddress` dan `notes`.

### 7.3 `ShrinkageService`

**Metode:** `evaluateReceiving(Order, array bagReceivingData)`

**Proses:**
1. Iterasi setiap bag dalam `bagReceivingData`.
2. Hitung `shrinkage_kg = weight_pickup_kg - weight_buyer_kg`.
3. Update `ShipmentBag` dengan `weight_buyer_kg`, `shrinkage_kg`, `condition`.
4. Akumulasi `total_pickup_kg` dan `total_buyer_kg`.
5. Hitung `total_shrinkage_pct = (total_shrinkage_kg / total_pickup_kg) × 100`.
6. Ambil `shrinkage_tolerance_pct` dari komoditas (default 2%).
7. Set `is_disputed = true` jika ada bag `REJECTED` **atau** `total_shrinkage_pct > tolerance_pct`.

**Return:** array hasil evaluasi lengkap termasuk flag `is_disputed` dan `dispute_reason`.

### 7.4 `RajaOngkirService` *(BARU)*

| Metode | Deskripsi |
|---|---|
| `getCities()` | Ambil daftar kota dari RajaOngkir API. Return `[]` jika API key kosong. |
| `calculateCost(?originId, ?destId, weightGram, courier)` | Hitung ongkir via API; fallback ke Rp 3.000/kg (min Rp 10.000) jika API key kosong atau request gagal. |

**Konfigurasi:**
- `RAJAONGKIR_API_KEY` di `.env`
- `RAJAONGKIR_BASE_URL` di `.env` (default: `https://api.rajaongkir.com/starter`)
- Origin default: Bandung (`city_id = '23'`)
- Kurir default: JNE
- Minimum berat ke API: 1.000 gram (1 kg)

---

## 8. Routing & Middleware

### Middleware Stack

| Alias | Class | Fungsi |
|---|---|---|
| `auth` | Laravel built-in | Wajib login |
| `guest` | Laravel built-in | Hanya untuk tamu |
| `verified.account` | `EnsureAccountVerified` | Wajib `is_verified = true` |
| `can:access-admin` | Laravel Gate | Wajib `role = admin` |

### Tabel Route Lengkap

| Method | Path | Controller@Method | Middleware |
|---|---|---|---|
| GET | `/` | (closure redirect) | — |
| GET | `/login` | `AuthController@showLoginForm` | guest |
| POST | `/login` | `AuthController@login` | guest |
| POST | `/logout` | `AuthController@logout` | auth |
| GET | `/menunggu-verifikasi` | (closure view) | auth |
| **— Admin —** | | | |
| GET | `/admin/dashboard` | `AdminDashboardController@index` | auth, can:access-admin |
| GET | `/admin/verifikasi` | `AdminVerificationController@index` | auth, can:access-admin |
| POST | `/admin/verifikasi/{user}/approve` | `AdminVerificationController@approve` | auth, can:access-admin |
| POST | `/admin/verifikasi/{user}/reject` | `AdminVerificationController@reject` | auth, can:access-admin |
| GET | `/admin/stock-approvals` | `StockApprovalController@index` | auth, can:access-admin |
| PATCH | `/admin/stock-approvals/{stock}/approve` | `StockApprovalController@approve` | auth, can:access-admin |
| PATCH | `/admin/stock-approvals/{stock}/reject` | `StockApprovalController@reject` | auth, can:access-admin |
| GET | `/admin/disputes` | `DisputeController@index` | auth, can:access-admin |
| POST | `/admin/disputes/{dispute}/resolve` | `DisputeController@resolve` | auth, can:access-admin |
| GET | `/admin/accommodations` | `AccommodationController@index` | auth, can:access-admin |
| POST | `/admin/accommodations` | `AccommodationController@store` | auth, can:access-admin |
| PUT | `/admin/accommodations/{accommodation}` | `AccommodationController@update` | auth, can:access-admin |
| PATCH | `/admin/accommodations/{accommodation}/verify` | `AccommodationController@verify` | auth, can:access-admin |
| DELETE | `/admin/accommodations/{accommodation}` | `AccommodationController@destroy` | auth, can:access-admin |
| GET | `/admin/monitoring` | `MonitoringController@index` | auth, can:access-admin |
| GET | `/admin/monitoring/{order}` | `MonitoringController@show` | auth, can:access-admin |
| **— Petani —** | | | |
| GET | `/petani/dashboard` | (closure view) | auth, verified.account |
| GET | `/petani/stocks` | `StockController@index` | auth, verified.account |
| POST | `/petani/stocks` | `StockController@store` | auth, verified.account |
| PATCH | `/petani/stocks/{stock}/toggle` | `StockController@toggle` | auth, verified.account |
| GET | `/petani/orders` | `OrderController@index` | auth, verified.account |
| POST | `/petani/orders/{order}/respond` | `OrderController@respond` | auth, verified.account |
| POST | `/petani/orders/{order}/pickup` | `OrderController@requestPickup` | auth, verified.account |
| **— Pengantar —** | | | |
| GET | `/pengantar/dashboard` | (closure view) | auth, verified.account |
| GET | `/pengantar/shipments` | `ShipmentController@index` | auth, verified.account |
| POST | `/pengantar/shipments/{shipment}/claim` | `ShipmentController@claim` | auth, verified.account |
| PATCH | `/pengantar/shipments/{shipment}/status` | `ShipmentController@updateStatus` | auth, verified.account |
| **— Pengepul —** | | | |
| GET | `/pengepul/dashboard` | (closure view) | auth, verified.account |
| GET | `/pengepul/catalog` | `CatalogController@index` | auth, verified.account |
| POST | `/pengepul/shipping/estimate` | `CatalogController@estimateShipping` | auth, verified.account |
| POST | `/pengepul/catalog/{stock}/order` | `CatalogController@storeOrder` | auth, verified.account |
| GET | `/pengepul/orders` | `OrderController@index` | auth, verified.account |
| GET | `/pengepul/qc` | `QcController@index` | auth, verified.account |
| POST | `/pengepul/qc/{order}` | `QcController@store` | auth, verified.account |

**Perubahan routing dari versi sebelumnya:**
- `AdminVerificationController` dipindahkan ke namespace `Admin/`.
- Route checkout pengepul berubah dari `POST /pengepul/catalog/checkout` → `POST /pengepul/catalog/{stock}/order`.
- Ditambahkan route estimasi ongkir: `POST /pengepul/shipping/estimate`.
- Ditambahkan route riwayat order pengepul: `GET /pengepul/orders`.
- Ditambahkan seluruh route admin baru: stock-approvals, accommodations, monitoring.

---

## 9. Alur Escrow — Diagram Dana

```
Wallet Pengepul
┌────────────────────┐
│ balance:  100.000  │
│ escrow:         0  │
└────────────────────┘
         │ CHECKOUT (total_amount = 80.000)
         ▼
┌────────────────────┐
│ balance:   20.000  │
│ escrow:    80.000  │  ← dana dikunci
└────────────────────┘
         │
    ┌────┴────────────────────────────────────────┐
    │ QC OK (goods = 70.000, shipping = 10.000)    │
    └────┬────────────────────────────────────────┘
         │
         ▼
Wallet Pengepul          Wallet Petani         Wallet Pengantar
┌──────────────┐        ┌──────────────┐      ┌──────────────┐
│ escrow:  0   │        │ balance:+70k │      │ balance:+10k │
└──────────────┘        └──────────────┘      └──────────────┘

    ── ATAU ──

    │ Reject / Cancel / Dispute Refund
    ▼
Wallet Pengepul
┌────────────────────┐
│ balance:  100.000  │  ← dana kembali penuh
│ escrow:         0  │
└────────────────────┘
```

---

## 10. Inkonsistensi yang Masih Ada

| # | Masalah | Lokasi | Status |
|---|---|---|---|
| 1 | Gate `access-admin` tidak terdefinisi di `AppServiceProvider` | `AppServiceProvider.php` | **Belum diperbaiki** — tambahkan `Gate::define('access-admin', fn($u) => $u->role === 'admin')` |
| 2 | `Dispute.complainant_id` (migration) vs `opened_by` (di QcController.store) | `create_disputes_table.php` / `QcController.php` | **Belum diperbaiki** — pilih satu nama kolom |
| 3 | `Dispute.status` di migration (`OPEN/INVESTIGATING/RESOLVED/REJECTED`) vs kode (`PENDING/RESOLVED`) | `create_disputes_table.php` / `DisputeController.php` | **Belum diperbaiki** — seragamkan ke `PENDING \| RESOLVED` |
| 4 | Kolom `location` di `StockController.store()` lama sudah dihapus di versi baru | — | **Sudah diperbaiki** di `StockController` terbaru |
| 5 | `FarmerProfile` dipanggil via `$user->farmerProfile` tapi relasi belum ada di model `User` | `User.php` | **Belum diperbaiki** — tambahkan `hasOne(FarmerProfile::class)` |
| 6 | `StockPriceTier.id` dibuat sebagai UUID di controller tapi migration mendefinisikan `bigint` auto-increment | `create_stock_price_tiers_table.php` | **Belum diperbaiki** — atau hapus UUID manual dan biarkan auto-increment |
| 7 | Typo di migration `shipment_logs`: default `'REQUESTED_PNICKUP'` (ada "N" ekstra) | `2026_12_24_060700_add_columns_to_shipment_logs_table.php` | **Belum diperbaiki** — koreksi ke `'REQUESTED_PICKUP'` |

---

## 11. Keamanan

| Aspek | Implementasi |
|---|---|
| **Race condition wallet** | `lockForUpdate()` + `DB::transaction()` di semua mutasi saldo |
| **Race condition stok** | `lockForUpdate()` di `HarvestStock` saat checkout |
| **Enumeration ID** | Semua PK entitas utama menggunakan UUID v4 |
| **Password** | Hash Bcrypt via Laravel `hashed` cast |
| **CSRF** | Regenerasi token CSRF saat logout |
| **Akses role** | Middleware `EnsureAccountVerified` + Gate `access-admin` per route group |
| **Input validation** | `$request->validate()` di semua controller sebelum pemrosesan |
| **SQL injection** | Eloquent ORM + binding parameter — tidak ada raw query yang berbahaya |
| **API key** | `RAJAONGKIR_API_KEY` disimpan di `.env`, tidak di kode sumber |

---

## 12. Setup & Menjalankan Proyek

```bash
# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Tambahkan ke .env jika menggunakan RajaOngkir:
# RAJAONGKIR_API_KEY=your_api_key_here
# RAJAONGKIR_BASE_URL=https://api.rajaongkir.com/starter

# Migrasi & seed database
php artisan migrate
php artisan db:seed

# Jalankan semua service sekaligus (dev mode)
composer run dev
```

Command `composer run dev` menjalankan secara bersamaan:
- `php artisan serve` — web server
- `php artisan queue:listen` — antrian background job
- `php artisan pail` — log tailing realtime
- `npm run dev` — Vite HMR frontend

---

## 13. Ringkasan Perubahan Sejak Versi Sebelumnya

| Kategori | Perubahan |
|---|---|
| **Model baru** | `Region`, `Accommodation` |
| **Service baru** | `RajaOngkirService` |
| **Controller baru** | `StockApprovalController`, `AccommodationController`, `MonitoringController`, `Pengepul\OrderController` |
| **Skema DB baru** | Tabel `regions`, `accommodations` |
| **Kolom baru di orders** | `store_name`, `region_id`, `delivery_address`, `buyer_phone`, `buyer_email`, `shipping_cost`, `shipping_courier`, `shipping_service` |
| **Kolom baru di harvest_stocks** | `planting_date`, `approval_status`, `admin_notes`, `approved_by`, `approved_at` |
| **Kolom baru di shipment_logs** | `status_from`, `status_to`, `actor_id` |
| **Perubahan tipe kolom** | `orders.status` → `string(50)`, `shipments.status` → `string(50)` |
| **Nullable** | `shipments.driver_id`, `shipment_bags.order_item_id`, `shipment_bags.qr_code_token` |
| **Alur baru** | Stok harus melalui persetujuan admin (`approval_status`) sebelum muncul di katalog |
| **Alur baru** | Ongkir dihitung otomatis via RajaOngkir berdasarkan Region yang dipilih pengepul |
| **Alur baru** | Checkout menggunakan `available_qty_kg` (bukan `total_qty_kg`) |
| **Routing** | `AdminVerificationController` dipindah ke namespace `Admin/`; route checkout dan estimasi ongkir berubah |
