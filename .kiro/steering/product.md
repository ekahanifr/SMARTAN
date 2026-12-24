# Product: SMARTAN

**Sistem Manajemen & Distribusi Hasil Panen** — a web-based agricultural supply-chain platform that connects four roles in one ecosystem:

| Role | Responsibility |
|---|---|
| **Admin** | Verifies new accounts, monitors transactions, resolves disputes |
| **Petani** (Farmer) | Lists harvest stock, confirms/rejects orders, prepares shipments |
| **Pengepul** (Buyer) | Browses catalog, places orders, performs QC on received goods |
| **Pengantar** (Courier) | Claims pickup tasks, updates shipment status, records actual bag weights |

## Core Mechanics

- **Escrow wallet**: funds are locked from the buyer's balance on checkout and only released to the farmer and courier after a successful QC, or refunded on cancellation/dispute.
- **Tiered pricing** (`StockPriceTier`): price-per-kg is selected from the tier closest below the ordered quantity.
- **Shrinkage evaluation** (`ShrinkageService`): compares pickup weight vs. buyer-measured weight; disputes are auto-raised when shrinkage exceeds the commodity tolerance or a bag is rejected.
- **Dispute resolution**: an admin manually decides to refund (back to buyer) or release (forward to farmer + courier).
- **Shipment audit trail**: every status transition is logged in `ShipmentLog`.

## Current Scope

All routing is session-based web (no REST API). Registration is seeder-only; Midtrans, notifications, reviews, and GPS tracking are stubbed but not implemented.
