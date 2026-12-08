# FPK Official Visual Identity & Design System (`DESIGN.md`)

Extracted directly from `https://www.forumprogrammerkaputama.my.id/`, its production CSS bundles (`/_next/static/chunks/0e70280717cf8e1d.css`, `/_next/static/chunks/7935ae10bc2d5468.css`), and official SVG logo (`/images/logo.svg`).

## Brand Identity
- **Organization:** UKM Forum Programmer Kaputama (FPK), STMIK Kaputama
- **Tagline:** `#fromzerotohero`
- **Default Theme:** Dark mode (`class="dark"`, `data-theme="dark"`), with full light mode parity (`:root, .light`).
- **Official Logo (`public/images/logo-fpk.svg` & `public/favicon.svg`):**
  - Source match: `https://www.forumprogrammerkaputama.my.id/images/logo.svg` (`viewBox="0 0 44 41"`).
  - Motif: Geometric crown, code brackets (`< >`), and vertical pillar monogram.
  - Logo Hex Swatches: Deep Gold `#C89C00`, Bright Gold `#E9C638`, Dark Charcoal `#303030`.

## Color Palette (Hex & Semantic CSS Tokens)

### Brand Accent
- `--primary`: `#e1a91f` (FPK Gold)
- `--primary-foreground`: `#3f2009` (Deep Espresso text on gold, WCAG AA > 6.8:1)
- `--ring`: `#e1a91f`
- Text Selection: `rgba(225, 169, 31, 0.30)` (`bg-primary/30`)

### Dark Theme Surfaces (Default)
- `--background`: `#000000` (App canvas; dashboard surface fallback `#090d16` where layered)
- `--foreground`: `#fafafa`
- `--card`: `#020202` (Elevated cards use `bg-card/80` or `bg-white/[0.02]`)
- `--card-foreground`: `#fafafa`
- `--popover`: `#020202`
- `--secondary`: `#121212` (`--secondary-foreground`: `#fafafa`)
- `--muted`: `#0d0d0d` (`--muted-foreground`: `#8f8f8f`)
- `--accent`: `#0d0d0d` (`--accent-foreground`: `#fafafa`)
- `--border`: `rgba(255, 255, 255, 0.10)`
- `--input`: `rgba(255, 255, 255, 0.12)`
- `--destructive`: `#ee0b2a` (`--destructive-foreground`: `#fafafa`)

### Light Theme Surfaces
- `--background`: `#ffffff`
- `--foreground`: `#0a0a0a`
- `--card`: `#ffffff` (`--card-foreground`: `#0a0a0a`)
- `--secondary`: `#f5f5f5` (`--secondary-foreground`: `#171717`)
- `--muted`: `#f5f5f5` (`--muted-foreground`: `#737373`)
- `--accent`: `#f5f5f5` (`--accent-foreground`: `#171717`)
- `--border`: `#e5e5e5`
- `--input`: `#e5e5e5`
- `--destructive`: `#e40014` (`--destructive-foreground`: `#fafafa`)

### Semantic Status Accents (Tailwind v4 Bundle Tokens)
- **Success / Hadir / Income:** `#00bb7f` (Emerald `#10b981` / `#00d294` on dark, `#009767` on light)
- **Warning / Terlambat / Reversal:** `#f99c00` (Amber `#fcbb00` / `#e1a91f` on dark, `#b75000` on light)
- **Danger / Alfa / Expense:** `#ee0b2a` (Rose/Red `#ff2357` / `#f43f5e` on dark, `#e40014` on light)
- **Info / Izin:** `#3080ff` (Blue `#54a2ff` on dark, `#155dfc` on light)

## Typography
- **Primary UI Sans:** `"Inter", ui-sans-serif, system-ui, sans-serif` (variable weight `100..900`), tight tracking (`tracking-tight`) on headings.
- **Display / Editorial (Landing Accents):** `"Anton"` (Google Fonts) and `"Bitcount Grid Single"` (`400`, WOFF2).
- **Monospace & Numeric:** `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace` with `tabular-nums` required on Rupiah currency, 6-digit PINs, NPMs, timestamps, and counters.

## Surfaces, Borders & Elevation
- **Radius Scale:** `--radius: 0.5rem` (`8px`), interactive inputs and buttons `rounded-xl` (`12px`), cards and floating chrome `rounded-2xl` (`16px`), filter tabs `rounded-full`.
- **Cards:** `rounded-2xl border border-border bg-card/80` (or `bg-white/[0.02]` in dark mode) with `1px solid` hairline borders (`rgba(255, 255, 255, 0.10)` dark / `#e5e5e5` light).
- **Floating Chrome:** `border border-border/40 bg-background/80 dark:bg-background/20 backdrop-blur-md rounded-2xl` (limit `backdrop-filter` to at most 1-2 chrome elements).

## Buttons & Interactive Controls
- **Touch Target Floor:** `min-h-11` (`44px`) on mobile/primary interactive controls.
- **Primary CTA:** `bg-[#e1a91f] text-[#3f2009] hover:bg-[#e1a91f]/90 font-semibold rounded-xl shadow-sm` (compact nav variant `h-8 px-4 rounded-md`).
- **Secondary / Outline:** `border border-border bg-card/80 hover:bg-accent hover:text-accent-foreground rounded-xl shadow-sm`.
- **Generation / Filter Pill:** `rounded-full px-6 py-2.5 text-sm font-semibold` (active: `bg-primary text-primary-foreground shadow-sm`; inactive: `bg-white/[0.05] border border-border text-muted-foreground`).
- **Icons:** SVG line icons (`stroke-width="1.75"`), `aria-hidden="true"` when paired with text, zero emojis.

## Antislop Dials (UI Stage Direction)
- **ENERGY:** 2 (Balanced: confident gold-on-obsidian brand identity without noisy glow stacking)
- **RHYTHM:** 2 (Consistent operational layout with intentional focal anchors for balances, QR codes, and tables)
- **MOTION:** 1 (Functional hover/focus transitions and modal state changes only; respect `prefers-reduced-motion`)
