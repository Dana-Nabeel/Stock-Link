# Design System & Visual Standards

> **Governance Standards Document:** Rules for semantic color tokens, palette roles, typography, spacing, and bidirectional layout.

---

## 1. The 70-20-10 Color Architecture

Color usage follows the 70-20-10 rule, so the interface stays calm and the few colored things stand out:

```mermaid
pie title 70-20-10 Visual Distribution
    "Neutral canvas and surfaces (70%)" : 70
    "Structure: navy sidebar, text, lines (20%)" : 20
    "Accent: teal actions, coral alerts (10%)" : 10
```

| Palette role | Ratio | Purpose | Tokens | Rule |
| :----------- | :---- | :------ | :----- | :--- |
| **Neutral** | **70%** | Page background, cards, dialogs, form fields | `canvas`, `surface`, `surface-subtle`, `track` | Cards are white `surface` on the gray-blue `canvas`. |
| **Structure** | **20%** | Navy sidebar, headings, body text, borders, the brand gradient | `ink`, `graphite`, `border`, `field-border`, `sidebar`, `sidebar-ink`, `navy-2` | Navy is structure, not an accent. |
| **Accent** | **10%** | Primary buttons, active states, links, focus, counters, alerts | `accent`, `accent-ink`, `accent-subtle`, `coral` | Teal for actions; coral only for counts and things that need attention now. |

### The accent invariant

> **Rule:** Teal (`accent`) and coral are never a page or card background.
>
> They are used on buttons, pills, badges, focus rings, links and chart lines. The two places that show a large teal
> area (the sidebar header and the panel of the login and registration screens) use the `brand-gradient` token, which
> runs from teal into the sidebar navy and counts as structure.

---

## 2. Semantic Color Tokens

The owner chose this palette on 2026-12-22 from a reference CRM dashboard (navy sidebar, teal primary, coral accent),
and it matches the redrawn StockLink logo. Colors are always referenced through these tokens, never raw hex values:

```css
:root {
  /* Neutral (70%) */
  --color-canvas: #E4E9EF;          /* page background, seen through the active sidebar item */
  --color-surface: #FFFFFF;         /* cards, top bars, dialogs */
  --color-surface-subtle: #F4F6F9;  /* info notes inside a card */
  --color-track: #EEF2F6;           /* search field and icon buttons on a white bar, chart tracks */

  /* Structure (20%) */
  --color-ink: #0B2540;             /* headings and body text */
  --color-graphite: #4F5E72;        /* secondary text */
  --color-border: #E3E8EF;          /* dividers and card lines */
  --color-field-border: #D5DCE4;    /* form field outlines */
  --color-sidebar: #0B2540;
  --color-sidebar-ink: #A6B4C8;     /* inactive sidebar items */
  --color-navy-2: #1E3A5F;          /* secondary stat cards and chart series */
  --color-navy-2-subtle: #E6EDF6;

  /* Accent (10%) */
  --color-accent: #0B7F7C;          /* primary buttons, selected items, today in calendars */
  --color-accent-foreground: #FFFFFF;
  --color-accent-ink: #0A6360;      /* teal text and links on canvas or tints */
  --color-accent-subtle: #E0F4F3;
  --color-coral: #C44328;           /* counters and alert badges, white text */
  --color-focus-on-dark: #14B8A6;   /* focus ring on the navy sidebar and the brand gradient */

  /* Feedback */
  --color-danger: #B93A22;
  --color-danger-subtle: #FDE8E3;
  --color-warning: #8A5200;
  --color-warning-subtle: #FFF3DC;
  --color-success: #0A6360;
  --color-success-subtle: #E0F4F3;

  /* Brand gradient (structure): sidebar header, login and registration panel */
  --brand-gradient: linear-gradient(180deg, #0B7F7C 0%, #0A5F6C 58%, #0B2540 100%);
}
```

| Use | Tokens | Rule |
| :-- | :----- | :--- |
| Page and cards | `canvas`, `surface`, `surface-subtle` | Cards and the top bar are `surface` with a 20px radius on `canvas`. |
| Text and lines | `ink`, `graphite`, `border`, `field-border` | Never put text in a border gray. |
| Actions | `accent` with `accent-foreground`; `accent-ink` for links | One primary button per view. |
| Order status pills | `pending` = `warning-subtle` + `warning`; `confirmed` / `ready` = `navy-2-subtle` + `navy-2`; `completed` = `success-subtle` + `success`; `rejected` / `cancelled` = `danger-subtle` + `danger` (statuses from `03-domain.md`) | A pill always shows the status word too, never color alone. |
| Counters | `coral` with white text | Only for numbers that need action (cart items, new orders, pending registrations). |
| Sidebar | `sidebar` background, `sidebar-ink` items, `brand-gradient` header | See "Sidebar" below. |
| AI suggestions | `navy-2-subtle` background, `navy-2` text and icon, with a visible "suggestion" label | Only for AI restocking suggestions, so users can tell them from normal data. |

### Contrast (WCAG 2.1 AA)

Every text pair reaches at least 4.5:1, measured with the WCAG 2.1 formula:

| Pair | Ratio |
| :--- | :---- |
| `ink` on `canvas` / on `surface` | 12.71:1 / 15.52:1 |
| `graphite` on `canvas` / on `surface` | 5.41:1 / 6.61:1 |
| `accent-foreground` on `accent`, and `accent` on `surface` | 4.84:1 |
| `accent-ink` on `canvas` / on `accent-subtle` | 5.80:1 / 6.20:1 |
| white on `coral` | 5.02:1 |
| `danger` on `danger-subtle` | 4.83:1 |
| `warning` on `warning-subtle` | 5.81:1 |
| `navy-2` on `navy-2-subtle` | 9.75:1 |
| `sidebar-ink` on `sidebar` / white on `sidebar` | 7.38:1 / 15.52:1 |
| white on the top of `brand-gradient` | 4.84:1 |

Focus rings are a 2px outline with a 2px offset: `accent` on light backgrounds (4.84:1 on white) and
`focus-on-dark` on the sidebar and the gradient (6.24:1 on navy). The lighter `#14B8A6` is never used for focus on
white, where it reaches only 2.49:1. Coral `#E8553A` may draw a decorative chart line but never carries text
(3.63:1 with white).

### Sidebar

The sidebar is the navigation for the store, supplier and administrator screens:

1. A 256px navy column with a 28px radius, raised by one soft navy shadow (`sidebar-shadow`), held in place with `position: sticky` at the full height of
   the screen. Only the main area scrolls. On short screens the menu and calendar scroll inside the sidebar, while
   the header and "log out" stay put.
2. The header uses `brand-gradient` with square bottom corners. It holds the logo and the account's avatar, business
   name and person name.
3. The active item is an opening cut out of the navy, so the `canvas` behind it shows and it reads as part of the page
   (owner's request, 2026-12-30). It is fully round at its start, the navy has 24px round corners where the opening
   meets the page, and the shadow follows its outline. When another item is chosen, the opening slides to it in 400 ms
   (`useSlidingOpening`); with reduced motion it is there at once. On a page outside the menu the navy is whole.
4. Below the menu every role has a plain calendar of the current month (Story 17). Today's number stands very large and
   faint (`navy-2`) behind the days, at the bottom corner on the end side; it is decoration, hidden from screen readers.
   The week starts on Saturday, and today is a filled `accent` circle (owner's choice, 2026-12-31).
5. "Log out" is at the foot of the sidebar, under a thin line. Below 1024px, where the sidebar is hidden, it is beside
   the bell: icon and text, and on a phone the icon only, with its text for screen readers (owner's choice, 2026-12-30).

### Boxes

On signed-in pages every box stands a little above the page (owner's request, 2026-12-30). There is one shadow for all of them,
`shadow-box`: soft, navy, and falling downwards.

1. It goes on the white frames of the page (header, main area) and on every card, list and table with an outline,
   together with the outline. The log in and registration pages stay flat.
2. Skeletons of these boxes have it too, so nothing changes shape when the content arrives.
3. Tinted notes inside a card (`surface-subtle`, `warning-subtle` and the like), form fields, buttons and pills stay
   flat. So do dashed boxes, which mark an empty place.
4. Dialogs, side panels, menus and alerts float over the page and keep their own, larger shadows.

### Logo

The mark is the "SL" monogram redrawn as one continuous double-line stroke. The files are in `docs/standards/brand/`:

| File | Use |
| :--- | :-- |
| `stocklink-mark-dark-bg.svg` | On navy or the gradient: teal `#0FA3A0` to `#7FE3D8` |
| `stocklink-mark-light-bg.svg` | On white or `canvas`: navy-2 `#1E3A5F` to `accent` |
| `stocklink-mark-solid.svg` | Filled stroke without the inner line, for the favicon and sizes below 24px |

The wordmark is "ستوك لينك" in Arabic screens and "STOCK LINK" (Tajawal 700, letter spacing 0.06em) in English
and in the watermark on the login and registration panel, where it is drawn like the mark (a wide stroke with a
hollow line through it, the mark gradient at 10%) and always shown whole. The logo is never stretched, recolored outside these
files, or placed on coral.

---

## 3. Typography Hierarchy

```css
font-family:
  "Tajawal",
  ui-sans-serif,
  system-ui,
  -apple-system,
  sans-serif;
```

**Tajawal** (Arabic and Latin in one family, weights 400, 500 and 700) is the platform font, chosen by the owner on
2026-12-24 to replace Readex Pro (which had replaced Cairo on 2026-12-22). It has fixed weights, so a `600` request
renders at 700. Arabic glyphs are drawn at 90% (`size-adjust` on the Arabic `@font-face` rules) because Arabic read
too large next to Latin at the same size; English and every rem-based spacing are unchanged. The font files (WOFF2,
one per script and weight) are served from the application itself, not from Google Fonts: the
Content-Security-Policy in spec 4.1 allows fonts only from our own origin, and no visitor IP goes to a third party.
Tajawal is under the SIL Open Font License 1.1 (`public/fonts/OFL.txt`); it is a font asset, not a code dependency,
so it is not listed in `dependencies.md`.

Every text uses one of five sizes, defined once in `resources/css/app.css` as `--text-*` tokens and used as
`text-title`, `text-lead`, `text-body`, `text-label` and `text-caption` (owner, 2026-12-24: one consistent scale).
Never write an arbitrary size such as `text-[0.8125rem]` or a Tailwind default such as `text-sm` in a screen.
`resources/js/lib/utils.js` teaches tailwind-merge these names; without that, `cn()` reads `text-label` as a color and
drops it. `e2e_13_type_scale` checks the computed sizes.

| Token | Size / line height | Weight | Used for |
| :---- | :----------------- | :----- | :------- |
| `title` | 1.625rem / 1.4 | 700 | Page title, panel title, greeting |
| `lead` | 1rem / 1.75 | 400 | The paragraph under a title |
| `body` | 0.9375rem / 1.6 | 400; 700 for card titles | Inputs, buttons, card titles, table cells |
| `label` | 0.875rem / 1.5 | 500 | Form labels, legends, small headings, notices |
| `caption` | 0.8125rem / 1.6 | 400 | Hints, errors, card descriptions |

Spacing follows a 4px grid: 8px from a title to its lead, 32px from the lead to the form, 20px between fields, 8px
from a label to its input, 16px between columns. The log in and registration screens fill the window with an 8px
margin around and between the two sections.

Arabic needs taller line heights than Latin; body text never goes below 1.5.

### Language of the interface

Arabic interface text (labels, buttons, errors, notifications, emails) is written in Modern Standard Arabic, not a
spoken dialect: "يُلغى بعد يومين", not "بيُلغى بعد 2 يوم". Numbers agree with what they count ("صنفان", "3 أصناف",
"14 طلبًا"). Every string exists in Arabic and English.

### Typographical Rules

1. **Explicit Line Heights:** Always pair font size with a line height to avoid glyph clipping in Arabic.
2. **Tabular Figures for Data:** Prices, quantities, dates and timers use `font-variant-numeric: tabular-nums`.
3. **Hierarchy Contrast:** Headlines are set apart by weight and size, not by decorative coloring.
4. **Latin data in Arabic text:** emails, order references (`SL-20261222-000418`) and phone numbers are wrapped in
   `dir="ltr"` so their characters keep their order.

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
`text-accent-foreground`, `text-accent-ink`, `bg-coral`, `bg-sidebar`, `bg-navy-2-subtle` and the status colors are real Tailwind classes:

```css
@import "tailwindcss";

@theme {
  --color-*: initial; /* only our tokens exist: no default blue-500 or slate-100 */
  --color-canvas: #E4E9EF;
  /* ...every token from section 2... */
  --font-sans: "Tajawal", ui-sans-serif, system-ui, sans-serif;
}
```

1. **Tokens only.** No arbitrary color values such as `bg-[#0B7F7C]` or `text-[#333]`, and no default palette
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
   `--color-input: var(--color-field-border)`, `--color-ring: var(--color-accent)`,
   `--color-destructive: var(--color-danger)`), so the components need no color edits.
2. **RTL check on every added component.** After `shadcn add`, replace any physical class (`ml-`, `pr-`, `left-`,
   `text-left`, `space-x-` without `rtl:space-x-reverse`) with its logical form, and flip direction icons with
   `rtl:rotate-180`.
3. **Keep the accessibility.** Do not remove the Radix focus handling, `aria-*` attributes or keyboard support from a
   copied component.
4. **Pin the source.** Components are added with the approved CLI version only (`npx shadcn@4.24.1 add <name>`).
5. **Clickable means the hand cursor.** Tailwind 4 resets buttons to the default cursor, so `resources/css/app.css`
   gives every enabled `button`, `[role=button]` and `summary` `cursor: pointer` in the base layer. A new clickable
   element that is none of these (a link styled as a card, a clickable label) adds `cursor-pointer` itself.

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
5. **Lists reveal their content** (owner's request, 2026-12-26). Every list, grid or table of records uses
   `useReveal` from `resources/js/lib/motion/useReveal.js`: when its content arrives, its page changes, or the user
   switches its view, the items marked `data-reveal` fade in and rise 10px in turn, the whole wave under 0.5 s.
6. **Lists can switch view** (owner's request, 2026-12-26). A list of records that can be read as cards or as rows
   (suppliers, products) offers both with `ViewToggle` beside the page title; the choice is kept on the device
   (`useView`), and cards are the first view.

### Notifications

Story 9 (owner's choices, 2026-12-28):

1. **The bell** is in the header of every signed-in page, after the language switch, with the unread count in `coral`
   ("99+" at most). It opens the five newest notifications over the page and links to `/notifications`.
2. **A row** is a round icon in the colours of the order status pills, the sentence and how long ago it came. An unread
   one is bold on `surface-subtle` with an `accent` dot. Opening it marks it as read. This list has no cards view.
3. **A live notification** is a SweetAlert2 toast (`resources/js/lib/noticeToast.jsx`) on the end side, 16px clear of
   the header and in line with the bell: one at a time, eight seconds that a thin `accent` line counts down, and it waits
   while the pointer or the focus is on it. Its words go in the `text` option only, never `title` or `html`.
4. **The page behind it** reads its data again when a notification about it arrives, without a skeleton
   (`useNews`, owner's request, 2026-12-29).

### Loading states

On a slow network a screen never shows a blank area or a bare "loading" line. It shows a skeleton: neutral blocks in
the shape of the content on its way, so the page does not jump when the content arrives (owner's request, 2026-12-23).

1. **Three places, every screen.** The static skeleton in `resources/views/app.blade.php` shows until the JavaScript
   starts; each page is loaded with `React.lazy`, and its `Suspense` fallback is a skeleton of that page; every API
   request that fills content (a list, a table, a card, a result) shows a skeleton of that content while it waits.
2. **Submitting is not loading.** A form being sent keeps its fields and shows the busy button ("جارٍ الإرسال…",
   `aria-busy`), not a skeleton.
3. **Component.** shadcn/ui `Skeleton` (`resources/js/components/ui/skeleton.jsx`) on `bg-track`, with the
   `rounded-*` of the element it stands for. Shapes for a whole page live in `components/PageSkeleton.jsx`.
4. **Motion.** The pulse is the one looping animation allowed (a loading indicator, see "Motion"); it is CSS, since
   it must run before JavaScript, and stops under `prefers-reduced-motion`.
5. **Accessibility.** The skeleton's container has `role="status"`, `aria-busy="true"` and one spoken label
   ("جارٍ التحميل…" or what is being done); the blocks themselves are `aria-hidden`.
6. **Tested.** Each screen has an `e2e_*` test that delays its request with `page.route` and checks that the skeleton
   shows and then leaves.
7. **The frame stays.** A page's frame (`AuthLayout`, `HomeLayout`) is a parent route in `resources/js/app.jsx`
   with the `Suspense` inside it, and pages draw only their content. So the logo, the language switch and the panel are
   drawn once: they do not flash or replay their entrance while a page loads or when moving between pages, and a click
   on them is never lost to a redraw.

---

## 5. Automated Verification (`governance audit:design`)

The design system scanner validates the following invariants:

- Zero occurrences of `accent` or `coral` applied as container or canvas background (`brand-gradient` is structure).
- Zero hardcoded hex colors inside component markup.
- Zero physical directional CSS rules (`margin-left`, `padding-right`) in directional containers.
