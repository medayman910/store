# ADRIN — Master Design System (UI/UX Pro Max Source of Truth)

> **Brand Identity:** BLACK ACTIVE LUXURY · Fashion. Function. Freedom. · Designed & Crafted in Morocco.
> **Rule:** Every storefront page (Homepage, Collections, PDP, COD Checkout Modal, Bag Drawer, Legal Pages) MUST strictly follow this monochrome system.

---

## 1. Color System (Exclusively Monochrome — Zero Orange/Gold/Playful Colors)

| Token | Hex | Usage | Contrast Target |
| :--- | :--- | :--- | :--- |
| Carbon Black | `#0A0A0A` | Primary text, dark chapters, primary CTAs on light surfaces, headers, footer | `19.8:1` on `#FFFFFF` |
| Deep Graphite | `#18181B` / `#27272A` | CTA hover states, secondary dark surfaces | `14.6:1` on `#FFFFFF` |
| Muted Slate (WCAG AA) | `#52525B` | Secondary copy, captions, helper text on light surfaces | `7.5:1` on `#FFFFFF` |
| Titanium Grey | `#A1A1AA` | Subtle kickers, separators, captions on `#0A0A0A` dark surfaces | `7.9:1` on `#0A0A0A` |
| Hairline Border | `#E4E4E7` | Clean architectural borders on light surfaces | Subtle structural framing |
| Studio White | `#F4F4F5` | Secondary light bands (`#lifestyle`, recap cards, reviews) | Crisp separation from `#FFFFFF` |
| Pure White | `#FFFFFF` | Primary product gallery canvas (`#the-black-drop`, PDP, Collections) & CTAs on `#0A0A0A` | Maximum bag contrast |

**Strict Anti-Patterns:**
- Never use terracotta/orange (`#B85032`), gold gradients, neon accents, or glassmorphism over product photos.
- Never use emojis as UI icons — use crisp `24x24` stroke SVG icons only.
- Never place floating badges or cluttered stickers over cut-out or portrait lookbook photography.

---

## 2. Typography

- **Editorial Display (Homepage):** `Space Grotesk` (700/600, tight tracking `-0.03em`) + `Bodoni Moda` (kinetic hero monumental letters) + `IBM Plex Mono` (technical metadata, prices, codes).
- **Storefront & PDP Display:** `Outfit` (600–800) + `Plus Jakarta Sans` (body copy) + `Instrument Serif` (subtle editorial subheads).

---

## 3. Layout & Conversion Architecture

- **Homepage (4 Focused Chapters):**
  1. Kinetic 4-Layer `A · D · R · I · N` Hero (`#hero`)
  2. Pure-White Borderless Gallery (`#the-black-drop`) — 3-col desktop hover / 2-col mobile swipe, cut-out ready (`.bm-drop-grid--cutout`)
  3. Admin-Managed Lifestyle Lookbook (`#lifestyle` — `WORN IN MOTION.`) — 4-col desktop / 80% horizontal peek swipe mobile, direct `Shop the Look` PDP links below photos
  4. Compact Brand DNA & Interactive 3-Tab Material Switcher (`#materials` — `NOT JUST BLACK.`) flowing into the dark monochrome Footer
- **Product Detail Page (PDP):**
  - Description accordion (`DÉTAILS & DIMENSIONS`) open by default
  - Zero filler manifesto sections
  - Same-category horizontal carousel (`#pdpRelated`) BEFORE Customer Reviews (`#pdpReviews`)
  - High-contrast Carbon Black sticky mobile bar with Pure White `COMMANDER →` CTA
- **COD Checkout Modal (`#codModal`):**
  - Sharp architectural monochrome (`#0A0A0A` header, `#F4F4F5` summary card, `#FFFFFF` body)
  - Zero card-payment friction, clear free-shipping indicator, `role="alert"` validation errors

---

## 4. UI/UX Pro Max Pre-Delivery Checklist (Enforced)

- [x] Zero emoji UI icons (SVG icons only)
- [x] `cursor: pointer` on all interactive controls
- [x] Smooth transitions (`150–300ms`) with `@media (prefers-reduced-motion: reduce)` support
- [x] WCAG AA contrast (`>= 4.5:1`) on both light (`#52525B` / `#0A0A0A` on `#FFFFFF`) and dark (`#A1A1AA` / `#FFFFFF` on `#0A0A0A`) surfaces
- [x] Visible `:focus-visible` keyboard outline (`2px solid #0A0A0A` on light, `2px solid #FFFFFF` on dark)
- [x] `role="alert"` / `aria-live` on dynamic error & search feedback + `aria-label` on all icon-only buttons
- [x] Zero horizontal overflow across `360px`, `390px`, `768px`, `1024px`, `1440px`
