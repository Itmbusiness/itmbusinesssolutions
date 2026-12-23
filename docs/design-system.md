# ITM Business Solutions design system

The light palette source is `docs/Waiting on screen selections/ITM Design System.dc.html`
(prompt 01, "Master visual system"). Open it in a browser to see the original board.

The `_ds/nocturne-*` folder shipped alongside it is **not** the ITM system. The board
said so explicitly: Nocturne is a dark blurple interface, incompatible with the
gold-on-navy mark and the off-white page rule. The brand palette wins; what we inherited
from Nocturne is its *method* — Inter, tonal ramps, a compact spacing scale, outlined
secondary actions, themed focus rings, Phosphor icons.

## Where it lives

The site now supports Light, Dark and System appearance through Flux's existing
preference. A shared theme button is available on public, admin and workspace
layouts. Light mode keeps the source board's off-white ground. Dark mode uses a
navy-to-teal page gradient, translucent navy cards, light text and the same
restrained gold accent. Gradients and glass stay behind content, never behind
text without a solid-enough surface for contrast.

The public home hero shows the published flagship package and its current
first-year and renewal totals. Package cards have one featured state, and
dashboards start with a useful next action before summary counts. Cards and
public panels share `--radius-card`; controls use `--radius-control`. Hover
movement is brief and stops when reduced motion is requested. The home package
panel remains visible on mobile.

The packages page uses a compact hero and a distinct flagship panel. Its pricing
panel stays readable on a solid translucent surface in both themes. Smaller
offers use aligned cards with a clear billing period, price breakdown, scope
conditions and quotation action. The comparison table is built from published
price lines; a mark means the exact line is present and states whether it is
one-time or annual. On narrow screens the table scrolls inside its labelled
region. Keep authority charges and work outside the listed scope visible beside
the prices, and link uncertain customers to consultation booking. Do not add a
trial or monthly billing switch unless those offers exist in the package data.

Business quotations, invoices and receipts use the same A4 content structure
with three selectable layouts: Classic (navy and teal), Executive (navy banner
and gold accent), and Editorial (monochrome). Staff choose a saved layout when
creating a document and may switch the current print preview without changing
its amounts or terms. The Documents gallery uses marked sample data for full
page previews. All layouts keep ITM Business Solutions' real issuer details,
readable type, and a one-page A4 result for ordinary short documents.

| Layer | File |
| --- | --- |
| Tokens (`@theme`) and component classes | `resources/css/app.css` |
| Blade components | `resources/views/components/ui/*.blade.php` |
| Living reference board | `/design-system` (non-production only) |
| Tests | `tests/Feature/DesignSystemTest.php` |

Screens already on the system: the public homepage (`welcome.blade.php`), the
workspace shell and sidebar (`layouts/app/sidebar.blade.php`), the dashboard, and
the log-in, register and forgot-password screens.

The workspace sidebar keeps Flux for its behaviour (sticky, mobile collapse) and
takes ITM's navy through the `.sidebar-navy` class. Two dark-ground helpers exist
for that context: `.card-navy` and `.btn.on-navy`, since a teal outline loses
contrast on navy.

Inter is loaded through `vite.config.js` (Bunny fonts, weights 400/500/600).
Phosphor is the icon set, installed as `@phosphor-icons/web` and imported at the
top of `app.css`.

## Rules the board is explicit about

- **One primary action per view.** `<x-ui.button>` defaults to the filled teal
  primary; everything else is `secondary`, `quiet`, `ghost`, `whatsapp` or `icon`.
- **Status is colour *plus* icon *plus* text, never colour alone.** `<x-ui.badge>`
  ships a default glyph for every variant, and a test enforces it.
- **Gold is a highlight, never a fill.** It appears on `badge-featured`'s outline
  and nowhere else.
- **13px is the floor for body text.** `--text-meta` is the smallest scale step.
- **48px minimum touch target** on buttons, inputs and choice tiles.
- **Focus is themed, never the browser default** — a 2px teal ring at 2px offset.
- **No invented facts.** The board keeps fees, authority logos, seals and processing
  guarantees as visible placeholders. Keep it that way in real screens.

## Using it

```blade
<x-ui.button icon="paper-plane-tilt">Request a Quotation</x-ui.button>
<x-ui.button variant="secondary" href="/services">View Service</x-ui.button>

<x-ui.badge variant="attention">Client Action Required</x-ui.badge>

<x-ui.alert variant="problem" title="A document was rejected">
    Page 2 of your ID scan is unreadable.
</x-ui.alert>

<x-ui.field label="Organisation name" for="org" hint="Use your preferred name.">
    <x-ui.input id="org" aria-describedby="org-hint" />
</x-ui.field>

<x-ui.stepper :steps="['Request', 'Assessment', 'Quote approval']" :current="2" />
```

Prefer these classes and components over ad-hoc Tailwind colour utilities. If a
screen needs something the board does not cover, add it here first so the board and
the code stay in step.

## Booking calendar and dashboard activity

`<x-ui.consultation-calendar>` uses the existing card, control and type tokens. Day
cells keep a fixed height; dates with published times link to a list of individual
session links below the grid. The same component serves visitors and staff, with
Zimbabwe time shown explicitly. On narrow screens the grid scrolls horizontally.

The admin enquiry trend uses six actual weekly counts and a small CSS bar chart.
Numbers remain visible as text; only the bars animate briefly, and the animation
is omitted when the visitor requests reduced motion. Actionable figures link to
filtered work queues. Dense records remain on solid card and table surfaces in
both light and dark modes.

## A note on `teal-*`

Tailwind ships its own green-cyan `teal` palette. `app.css` clears it
(`--color-teal-*: initial`) before defining ITM's seven steps, so an unspecified
step such as `bg-teal-600` produces nothing rather than quietly rendering the
wrong hue.
