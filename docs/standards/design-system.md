# Design System & Visual Standards

> **Governance Standards Document:** Rules for semantic color tokens, palette roles, typography, spacing, and bidirectional layout.

---

## 1. The 70-20-10 Color Architecture

Color usage in the interface is strictly governed by the 70-20-10 distribution rule to ensure visual calm, strong hierarchy, and high legibility:

```mermaid
pie title 70-20-10 Visual Distribution
    "Neutral Canvas & Surface (70%)" : 70
    "Content & Typography (25%)" : 25
    "Accent & Interactive Action (5%)" : 5
```

| Palette Role             | Ratio   | Semantic Purpose                                                    | Token Name                                                                   | Rules & Invariants                                                                          |
| :----------------------- | :------ | :------------------------------------------------------------------ | :--------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------ |
| **Neutral / Canvas**     | **70%** | Page backgrounds, card containers, dialog backdrops, panel surfaces | `--color-canvas`<br/>`--color-surface`<br/>`--color-surface-subtle`          | Provides high contrast, visual breathing room, and low eye fatigue. Dominates the viewport. |
| **Content / Structure**  | **25%** | Primary headlines, body prose, structural dividers, icon outlines   | `--color-ink`<br/>`--color-graphite`<br/>`--color-border`                    | Ensures clear typography, sharp readability, and distinct content boundaries.               |
| **Accent / Interactive** | **5%**  | Primary action buttons, active states, key data highlights, badges  | `--color-accent`<br/>`--color-accent-subtle`<br/>`--color-accent-foreground` | Reserved for user attention and primary calls-to-action.                                    |

### The Golden Accent Invariant

> **Rule:** The Accent color is an interactive accent, NEVER a canvas background.
>
> Solid, full-screen canvas backgrounds filled with the accent color (or vibrant primary brand colors) cause severe eye fatigue and destroy visual hierarchy. The accent color may be applied only to interactive elements, indicator pills, focus rings, and compact callout badges.

---

## 2. Semantic Color Tokens

Colors must always be referenced through CSS semantic tokens rather than hardcoded raw hex values:

```css
:root {
  /* Neutral Canvas & Surfaces (70%) */
  --color-canvas: #F1F5F9;
  --color-surface: #FFFFFF;
  --color-surface-subtle: #F8FAFC;

  /* Content & Structure (25%) */
  --color-ink: #0F172A;
  --color-graphite: #475569;
  --color-border: #E2E8F0;

  /* Accent & Interactive Focus (5%) */
  --color-accent: #2563EB; /* Primary brand accent */
  --color-accent-subtle: #DBEAFE;
  --color-accent-foreground: #FFFFFF;

  /* Feedback & Alerts */
  --color-danger: #B91C1C;
  --color-warning: #B45309;
  --color-success: #15803D;
  --color-danger-subtle: #FEE2E2;
  --color-warning-subtle: #FEF3C7;
  --color-success-subtle: #DCFCE7;

  /* Navigation sidebar (structure, not accent): the logo's navy */
  --color-sidebar: #0F172A;
  --color-sidebar-ink: #CBD5E1;

  /* AI restocking suggestions only: the logo's cyan */
  --color-ai: #0E7490;
  --color-ai-subtle: #ECFEFF;
}
```

### Why these colors

The palette comes from the StockLink logo (navy background, blue-to-cyan "SL" mark) and the interface mockups in the
FYP report (dark sidebar, blue actions, white cards on a light gray canvas, a cyan card for AI suggestions).
The owner chose it on 2026-12-22.

| Use | Tokens | Rule |
| :-- | :----- | :--- |
| Page and cards | `canvas`, `surface`, `surface-subtle` | Cards are `surface` on `canvas`. |
| Text and lines | `ink` (headings, body), `graphite` (secondary text), `border` | Never put text in `border` gray. |
| Actions | `accent` with `accent-foreground` text; `accent-subtle` for the active nav item and selected rows | One primary button per view. |
| Order status pills | `pending` = `warning-subtle` + `warning`; `accepted` / `delivered` = `success-subtle` + `success`; `rejected` / `cancelled` = `danger-subtle` + `danger`; `shipped` = `accent-subtle` + `accent` | A pill always shows the status word too, never color alone. |
| Sidebar | `sidebar` background, `sidebar-ink` text, active item `accent` | The sidebar is structure: it is not the accent and does not count toward the 5%. |
| AI suggestions | `ai-subtle` background, `ai` text and icon | Only for AI restocking suggestions, so users can tell them from normal data. |

### Contrast (WCAG 2.1 AA)

Every text pair above reaches at least 4.5:1: `ink` on `canvas` 16.3:1, `graphite` on `surface` 7.6:1,
`accent-foreground` on `accent` 5.2:1, `accent` on `surface` 5.2:1, `danger` on `danger-subtle` 5.3:1,
`warning` on `warning-subtle` 4.5:1, `success` on `success-subtle` 4.6:1, `ai` on `ai-subtle` 5.2:1,
`sidebar-ink` on `sidebar` 12.0:1. Focus rings are a 2px `accent` outline with a 2px offset.

---

## 3. Typography Hierarchy

Typography must harmonize bilingual interfaces across all weights and sizes:

```css
font-family:
  "Cairo",
  ui-sans-serif,
  system-ui,
  -apple-system,
  sans-serif;
```

**Cairo** (Arabic and Latin in one family), chosen by the owner on 2026-12-22 because it matches the report mockups.
The font files (weights 400 and 600, WOFF2) are served from the application itself, not from Google Fonts: the
Content-Security-Policy in spec 4.1 allows fonts only from our own origin, and no visitor IP goes to a third party.
Cairo is under the SIL Open Font License 1.1; it is a font asset, not a code dependency, so it is not listed in
`dependencies.md`.

| Role | Size / line height | Weight |
| :--- | :----------------- | :----- |
| Page title | 1.5rem / 1.6 | 600 |
| Section and card title | 1.125rem / 1.6 | 600 |
| Body and table cells | 0.9375rem / 1.7 | 400 |
| Labels, pills, captions | 0.8125rem / 1.6 | 400 |

Arabic needs taller line heights than Latin; never go below 1.5.

### Typographical Rules

1. **Explicit Line Heights:** Always pair font size with appropriate line-height (`font-size: 1rem; line-height: 1.5;`) to avoid glyph clipping in complex scripts.
2. **Tabular Figures for Data:** Numerical data, dates, and currency values must use monospace or tabular numbers (`font-variant-numeric: tabular-nums`) to prevent jitter in tables and timers.
3. **Hierarchy Contrast:** Headlines must be distinguished by weight and size, not by decorative coloring.

---

## 4. Spacing & Bidirectional (RTL / LTR) Layout

All layouts must use standard fluid spacing tokens and CSS Logical Properties to guarantee seamless bidirectional rendering:

### Mandatory CSS Logical Properties

| Forbidden Physical Property      | Mandatory Logical Property                   |
| :------------------------------- | :------------------------------------------- |
| `margin-left`, `margin-right`    | `margin-inline-start`, `margin-inline-end`   |
| `padding-left`, `padding-right`  | `padding-inline-start`, `padding-inline-end` |
| `left`, `right` (in positioning) | `inset-inline-start`, `inset-inline-end`     |
| `border-left`, `border-right`    | `border-inline-start`, `border-inline-end`   |
| `text-align: left`               | `text-align: start`                          |
| `text-align: right`              | `text-align: end`                            |

---

### Tailwind CSS (how the tokens reach the code)

Styling is written with Tailwind CSS 4 utility classes. Tailwind is installed as two npm packages, `tailwindcss` and
`@tailwindcss/vite` (they come in Laravel's starter `package.json` and are pinned in `dependencies.md`); it is not
part of React or Vite itself. The tokens above are declared once in `resources/css/app.css` and exposed to Tailwind
with `@theme`, so `bg-canvas`, `bg-surface`, `text-ink`, `text-graphite`, `border-border`, `bg-accent`,
`text-accent-foreground`, `bg-sidebar`, `bg-ai-subtle`, `text-ai` and the status colors are real Tailwind classes:

```css
@import "tailwindcss";

@theme {
  --color-*: initial; /* only our tokens exist: no default blue-500 or slate-100 */
  --color-canvas: #F1F5F9;
  /* ...every token from section 2... */
  --font-sans: "Cairo", ui-sans-serif, system-ui, sans-serif;
}
```

1. **Tokens only.** No arbitrary color values such as `bg-[#2563EB]` or `text-[#333]`, and no default palette
   classes: `--color-*: initial` removes them, so a stray `bg-blue-500` produces no style and is caught in review.
2. **Logical utilities only.** Use `ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `border-s`, `border-e`,
   `rounded-s-*`, `rounded-e-*`, `text-start`, `text-end`. Never `ml-*`, `mr-*`, `pl-*`, `pr-*`, `left-*`, `right-*`,
   `border-l`, `border-r`, `text-left`, `text-right`. The page sets `dir="rtl"` for Arabic and `dir="ltr"` for English.
3. **Direction-dependent icons** (arrows, chevrons) flip with `rtl:rotate-180`.
4. **Numbers** in tables, prices and dates use `tabular-nums`.
5. **No inline `style` colors** in components; dynamic states switch between token classes.

### Components: shadcn/ui

Interface components (button, input, dialog, dropdown, select, table, badge, toast container, sheet for the mobile
sidebar) come from shadcn/ui. The `shadcn` CLI copies their source into `resources/js/components/ui/`; from then on
they are our code and follow every rule in this file.

1. **Map shadcn's names to our tokens, never the other way round.** shadcn components use `bg-background`,
   `bg-card`, `bg-primary`, `text-muted-foreground`, `border-input`, `ring-ring`, `bg-destructive` and so on.
   `@theme` defines these as aliases of our tokens (`--color-background: var(--color-canvas)`,
   `--color-card: var(--color-surface)`, `--color-primary: var(--color-accent)`,
   `--color-primary-foreground: var(--color-accent-foreground)`, `--color-muted-foreground: var(--color-graphite)`,
   `--color-border` and `--color-input: var(--color-border)`, `--color-ring: var(--color-accent)`,
   `--color-destructive: var(--color-danger)`), so the components need no color edits.
2. **RTL check on every added component.** After `shadcn add`, replace any physical class (`ml-`, `pr-`, `left-`,
   `text-left`, `space-x-` without `rtl:space-x-reverse`) with its logical form, and flip direction icons with
   `rtl:rotate-180`.
3. **Keep the accessibility.** Do not remove the Radix focus handling, `aria-*` attributes or keyboard support from a
   copied component.
4. **Pin the source.** Components are added with the approved CLI version only (`npx shadcn@4.24.1 add <name>`).

### Icons: Lucide

All icons come from `lucide-react`. No other icon set, no inline SVG paths copied from elsewhere, no emoji as icons.

1. Import each icon by name (`import { ShoppingCart } from "lucide-react"`), so only used icons are bundled.
2. Sizes: 16px inside buttons, pills and table cells; 20px in the sidebar and page headers; 24px at most for
   decorative icons. Stroke width stays at Lucide's default 2.
3. Icons take the text color of their parent (`currentColor`), so they follow the color tokens automatically.
4. A decorative icon next to text gets `aria-hidden="true"`; an icon-only button gets an `aria-label` in the current
   language.
5. Direction icons (`ArrowRight`, `ChevronLeft`, ...) get `rtl:rotate-180`.

### Motion

Animations are short and functional: they show where something came from or that something changed, never decoration
that delays work. Animations use GSAP with the `useGSAP` hook from `@gsap/react`, kept in `resources/js/lib/motion/`. Every timeline is created inside `useGSAP` so it is cleaned up when the component unmounts, and reduced motion is handled with `gsap.matchMedia()`.

1. Durations: 150 to 250 ms for hover, press and menus; up to 400 ms for page and dialog transitions. Nothing loops,
   except a loading indicator.
2. Animate only `transform` and `opacity`, never width, height, top or left.
3. **Respect reduced motion.** When the user's system has `prefers-reduced-motion: reduce`, animations are turned off
   or replaced by an instant change. Every animation is written so that the interface works the same without it.
4. Animated movement on the inline axis follows the page direction: a panel that slides in from the start side comes
   from the right in Arabic and from the left in English.

---

## 5. Automated Verification (`governance audit:design`)

The design system scanner validates the following invariants:

- Zero occurrences of accent color applied as container or canvas background.
- Zero hardcoded hex colors inside component markup.
- Zero physical directional CSS rules (`margin-left`, `padding-right`) in directional containers.
