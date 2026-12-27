# Approved dependencies

Every dependency is pinned to an exact version and listed here before it is installed.
An agent never adds a row: it proposes one in the pull request, and a person approves it.

Only direct dependencies are listed ("Development only" ones are Composer `require-dev` / npm `devDependencies`); everything they pull in is pinned by `composer.lock` and `package-lock.json`,
which are committed. Runtime: PHP 8.5.13, Composer 2.11.3, Node 26.13.1, npm 11.20.0, PostgreSQL 18.

### PHP (Composer)

| Package                       | Version | License      | Why we need it                                                                 | Approved by                         |
| :---------------------------- | :------ | :----------- | :----------------------------------------------------------------------------- | :---------------------------------- |
| laravel/framework             | 13.48.0 | MIT          | The application framework (ADR-0001).                                          | Dana Nabeel Salem, 2026-12-22       |
| laravel/sanctum               | 4.5.0   | MIT          | SPA cookie authentication with CSRF protection (ADR-0001).                     | Dana Nabeel Salem, 2026-12-22       |
| laravel/reverb                | 1.15.0  | MIT          | Self-hosted WebSocket server for live notifications (ADR-0005).                | Dana Nabeel Salem, 2026-12-22       |
| pestphp/pest                  | 5.5.0   | MIT          | Development only. Test runner for the `ac_*`, `sec_*` tests and the architecture test. | Dana Nabeel Salem, 2026-12-22       |
| pestphp/pest-plugin-laravel       | 5.0.1 | MIT        | Development only. Laravel helpers for Pest (HTTP and database assertions). | Dana Nabeel Salem, 2026-12-22       |
| pestphp/pest-plugin-arch       | 5.0.0  | MIT          | Development only. Fails the build if `app/Domain` imports Laravel or infrastructure (ADR-0004). | Dana Nabeel Salem, 2026-12-22       |
| larastan/larastan             | 3.16.0  | MIT          | Development only. Static analysis (PHPStan for Laravel) for the lint gate. | Dana Nabeel Salem, 2026-12-22       |
| laravel/pint                  | 1.33.0  | MIT          | Development only. PHP code formatter for the format gate. | Dana Nabeel Salem, 2026-12-22       |
| fakerphp/faker                | 1.24.1  | MIT          | Development only. Test data in model factories. | Dana Nabeel Salem, 2026-12-22       |

### JavaScript (npm)

| Package                       | Version | License      | Why we need it                                                                 | Approved by                         |
| :---------------------------- | :------ | :----------- | :----------------------------------------------------------------------------- | :---------------------------------- |
| react                         | 19.3.1  | MIT          | User interface library (ADR-0001).                                             | Dana Nabeel Salem, 2026-12-22       |
| react-dom                     | 19.3.1  | MIT          | Renders React in the browser.                                                  | Dana Nabeel Salem, 2026-12-22       |
| react-router                  | 8.5.5   | MIT          | Pages and navigation inside the SPA.                                           | Dana Nabeel Salem, 2026-12-22       |
| laravel-echo                  | 2.6.3   | MIT          | Listens to private notification channels (ADR-0005).                           | Dana Nabeel Salem, 2026-12-22       |
| pusher-js                     | 8.6.0   | MIT          | WebSocket client protocol used by Echo with Reverb (ADR-0005).                 | Dana Nabeel Salem, 2026-12-22       |
| sweetalert2                   | 11.26.28 | MIT         | Alert toasts for live notifications (spec section 7). See the note below.      | Dana Nabeel Salem, 2026-12-22       |
| lucide-react                  | 1.95.0  | ISC          | Icons as React components; only the icons we import are bundled.               | Dana Nabeel Salem, 2026-12-22       |
| radix-ui                      | 1.9.1   | MIT          | Accessible primitives (dialog, menu, select) under the shadcn/ui components.   | Dana Nabeel Salem, 2026-12-22       |
| class-variance-authority      | 0.7.1   | Apache-2.0   | Component variants (button sizes, pill states) in shadcn/ui components.        | Dana Nabeel Salem, 2026-12-22       |
| clsx                          | 2.1.1   | MIT          | Joins conditional class names (used by shadcn/ui's `cn` helper).               | Dana Nabeel Salem, 2026-12-22       |
| tailwind-merge                | 3.7.3   | MIT          | Resolves conflicting Tailwind classes in the `cn` helper.                      | Dana Nabeel Salem, 2026-12-22       |
| tw-animate-css                | 1.5.0   | MIT          | Enter and exit animations used by shadcn/ui dialogs and menus.                 | Dana Nabeel Salem, 2026-12-22       |
| gsap                          | 3.15.1  | GSAP-Standard| Interface animations. Standard No Charge license, see the GSAP note below.     | Dana Nabeel Salem, 2026-12-22       |
| @gsap/react                   | 2.1.2   | GSAP-Standard| `useGSAP` hook: cleans up animations when React components unmount.            | Dana Nabeel Salem, 2026-12-22       |
| vite                          | 8.4.5   | MIT          | Development only. Builds the SPA (ADR-0001). | Dana Nabeel Salem, 2026-12-22       |
| laravel-vite-plugin           | 3.2.1   | MIT          | Development only. Connects Vite to Laravel (asset paths, `envDir` from ADR-0003). | Dana Nabeel Salem, 2026-12-22       |
| @vitejs/plugin-react          | 6.4.0   | MIT          | Development only. React support in Vite. | Dana Nabeel Salem, 2026-12-22       |
| tailwindcss                   | 4.3.5   | MIT          | Development only. Styling, including RTL logical properties. | Dana Nabeel Salem, 2026-12-22       |
| @tailwindcss/vite             | 4.3.5   | MIT          | Development only. Tailwind integration for Vite. | Dana Nabeel Salem, 2026-12-22       |
| eslint                        | 9.39.5  | MIT          | Development only. JavaScript lint gate (9.x because eslint-plugin-react does not support 10). | Dana Nabeel Salem, 2026-12-22       |
| @eslint/js                    | 9.39.5  | MIT          | Development only. ESLint's recommended rules. | Dana Nabeel Salem, 2026-12-22       |
| eslint-plugin-react           | 7.37.5  | MIT          | Development only. `react/no-danger` rule against raw HTML (threat models 3, 6, 9, 12). | Dana Nabeel Salem, 2026-12-22       |
| eslint-plugin-react-hooks       | 7.1.1 | MIT          | Development only. Catches wrong use of React hooks. | Dana Nabeel Salem, 2026-12-22       |
| globals                       | 17.15.1 | MIT          | Development only. Browser global names for the ESLint config. | Dana Nabeel Salem, 2026-12-22       |
| prettier                      | 3.10.3  | MIT          | Development only. JavaScript and CSS formatter for the format gate. | Dana Nabeel Salem, 2026-12-22       |
| shadcn                        | 4.24.1  | MIT          | Development only. CLI that copies shadcn/ui component source into `resources/js/components/ui`.| Dana Nabeel Salem, 2026-12-22       |
| @playwright/test              | 1.66.1  | Apache-2.0   | Development only. End-to-end tests on Chromium, Firefox and WebKit (NFR-7, `e2e_*` tests). | Dana Nabeel Salem, 2026-12-22       |

**SweetAlert2 note:** some 11.x releases contain protest code that runs only on sites with `.ru`, `.su`, `.by` or
`.рф` domains; it never runs on StockLink's domain. It is pinned exactly and upgraded only by a new approval.

**GSAP note:** GSAP is not under an open-source license. It is used under Webflow's Standard "No Charge" GSAP
License (free, commercial use allowed, no attribution); the only forbidden use is building a no-code animation tool
that competes with Webflow, which StockLink is not. The owner accepted it on 2026-12-22. An upgrade needs a new row and a fresh reading of
https://gsap.com/standard-license.

License exception: GSAP-Standard for gsap, @gsap/react

**shadcn/ui note:** shadcn/ui is not installed as one package. The `shadcn` CLI copies each component's source into
our repository, where it becomes our code (reviewed, tested, and restyled with our tokens). Only its runtime helpers
above are dependencies.

**Left out on purpose:** `axios` (the browser's `fetch` plus a few lines for the CSRF header is enough),
`laravel/tinker`, `laravel/pail`, `laravel/sail`, `mockery/mockery` and `nunomaduro/collision` (Laravel skeleton
defaults we do not need; Pest brings what it needs), TypeScript and an i18n library (a small translation helper with
key-parity tests covers NFR-4).

### CI (GitHub Actions and images)

Each action is pinned to the full commit SHA of its release tag, so a moved tag cannot change what CI runs.

| Name                    | Version (pinned)                                      | License    | Why                                                                                    | Approved by                   |
| ----------------------- | ----------------------------------------------------- | ---------- | -------------------------------------------------------------------------------------- | ----------------------------- |
| actions/checkout        | v7.0.1 (`3d3c42e5aac5ba805825da76410c181273ba90b1`)   | MIT        | CI only. Checks out the pull request's code.                                           | Dana Nabeel Salem, 2026-12-26 |
| shivammathur/setup-php  | 2.41.0 (`c91f2a269170e088f7ac26baf75b2ed61772ce8a`)   | MIT        | CI only. Installs PHP 8.5 with pdo_pgsql and PCOV for the tests and mutation testing.  | Dana Nabeel Salem, 2026-12-26 |
| actions/setup-node      | v7.2.0 (`8fccf151e3ba8038c300f83b40c8fd1e94f9c5ce`)   | MIT        | CI only. Installs Node 26.13.1 for npm ci, ESLint, Prettier and the Vite build.        | Dana Nabeel Salem, 2026-12-26 |
| postgres (Docker image) | 18                                                    | PostgreSQL | CI only. The test database service (ADR-0002: CI needs a PostgreSQL service).          | Dana Nabeel Salem, 2026-12-26 |
| ai-governance-engine    | v1.02.16 (`8f7b6269579df152c134a9644f80279a2a5f3965`) | see repo   | CI only. Cloned from github.com/muathrabuouda/ai-governance to run `governance check`, with `.github/governance/license-exception.patch` applied for the GSAP licence exception. | Dana Nabeel Salem, 2026-12-26 |

## Before you approve a new row

1. The package exists on the registry under exactly this name, and its repository and maintainers look real (not a hallucinated or look-alike name).
2. It is maintained: recent releases, open issues answered.
3. The license is in our allowed list: MIT, Apache-2.0, BSD-2-Clause, BSD-3-Clause, ISC.
4. Nothing we already have, or ten lines of our own code, does the same job.
