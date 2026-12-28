---
name: "KasKu Personal Finance Design System"
description: "Dark Mode Native design system for personal cashflow, budget alerts, and debt tracking"
version: "1.0.0"
tokens:
  primitives:
    zinc-950: "#0A0A0B"
    zinc-925: "#121215"
    zinc-900: "#1B1B20"
    zinc-800: "#232328"
    zinc-400: "#A1A1AA"
    zinc-350: "#94949E"
    zinc-100: "#F4F4F5"
    emerald-500: "#10B981"
    emerald-600: "#059669"
    blue-500: "#3B82F6"
    amber-500: "#F59E0B"
    red-500: "#EF4444"
    violet-400: "#A78BFA"
  semantic:
    color-canvas: "{primitives.zinc-950}"
    color-surface: "{primitives.zinc-925}"
    color-surface-elevated: "{primitives.zinc-900}"
    color-border: "{primitives.zinc-800}"
    color-text-primary: "{primitives.zinc-100}"
    color-text-secondary: "{primitives.zinc-400}"
    color-text-muted: "{primitives.zinc-350}"
    color-primary: "{primitives.emerald-500}"
    color-primary-hover: "{primitives.emerald-600}"
    color-on-primary: "#042F2E"
    color-info: "{primitives.blue-500}"
    color-warning: "{primitives.amber-500}"
    color-error: "{primitives.red-500}"
    color-debt: "{primitives.violet-400}"
  components:
    card-bg: "{semantic.color-surface}"
    card-border: "{semantic.color-border}"
    card-radius: "16px"
    inner-card-bg: "{semantic.color-surface-elevated}"
    inner-card-radius: "10px"
    button-height: "44px"
    bottom-nav-height: "68px"
  typography:
    font-sans: "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    scale:
      page-title: { size: "1.5rem", lineHeight: "1.25", weight: "600", letterSpacing: "-0.02em" }
      kpi-value: { size: "1.5rem", lineHeight: "1.15", weight: "700", letterSpacing: "-0.02em" }
      section-title: { size: "1.0625rem", lineHeight: "1.3", weight: "600", letterSpacing: "-0.01em" }
      body: { size: "0.875rem", lineHeight: "1.5", weight: "400" }
      caption: { size: "0.75rem", lineHeight: "1.4", weight: "500" }
  spacing:
    xs: "4px"
    sm: "8px"
    md: "12px"
    base: "16px"
    lg: "20px"
    xl: "24px"
    2xl: "32px"
---

# KasKu Design System Guidelines

## 1. Visual Philosophy
Antarmuka ini dibangun agar angka keuangan langsung terbaca dalam satu detik. Latar gelap lembut (`#0A0A0B`) mengurangi silau saat mencatat pengeluaran malam hari, sementara elevasi dicapai lewat perbedaan tonal permukaan (`#121215` dan `#1B1B20`) dan hairline border `1px` tanpa shadow berat.

## 2. Color & Contrast Rules
- **Single Primary Accent:** Emerald `#10B981` hanya dipakai untuk aksi utama (Catat Transaksi), grafik pemasukan, dan penanda navigasi aktif.
- **Semantic Discipline:** Merah (`#EF4444`) dan kuning (`#F59E0B`) hanya muncul pada status pengeluaran overbudget atau peringatan jatuh tempo hutang.
- **WCAG AA Compliance:** Semua pasangan teks dan latar belakang memenuhi rasio kontras minimal `4.5:1`.

## 3. Typography & Tabular Figures
- Semua nominal Rupiah, persentase delta, dan angka grafik wajib menggunakan `tabular-nums` agar digit sejajar vertikal.
- Ukuran teks menggunakan skala 1.25 dengan `line-height` unitless kelipatan 4px.

## 4. Responsive & Mobile Navigation Rules
- **3 Breakpoint States:** Mobile (`<768px`) memakai 2 kolom KPI dan fixed bottom navigation bar; Tablet (`768px-1199px`) memakai grid adaptif 2-4 kolom; Desktop (`>=1200px`) menampilkan collapsible sidebar kiri dan bento grid penuh.
- **Safe Area & Tap Targets:** Semua tombol di bottom nav dan form memiliki area sentuh minimal `44x44px`. Kontainer utama wajib menyisakan padding bawah untuk tinggi bottom nav ditambah `env(safe-area-inset-bottom)`.