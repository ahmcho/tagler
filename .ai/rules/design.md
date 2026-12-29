---
paths:
    - 'resources/js/**'
    - 'resources/css/**'
---

# Design

Visual rules for the admin UI. Code rules live in `.ai/rules/js.md`.

## Scale

Use only these values. The core components set most of them, so a page does not repeat them.

- Space: 4, 8, 12, 16 and 24px. The card padding and the gap between cards are 24px. Label to field is 6px. Field to field is 24px.
- Radius: 16px (`rounded-2xl`) for cards and dialogs, 8px (`rounded-lg`) for controls, inner boxes and popovers, 6px (`rounded-md`) for menu items. Pills are full.
- Type: the font is Onest. It has the az, en and ru letters. Check `ə` and Cyrillic before you change the font. Page title 24px, card and dialog title 18px, body and fields 14px, table header 12px. Use weights 400, 500 and 600. Only the large error code uses 700.
- Borders: `border-base-200` for cards, boxes, tables and lines. `border-base-300` only for the edge of a field (3:1 contrast). `border-base-100` is almost invisible, so do not use it for an edge.
- Focus: the base rule in `app.css` gives each control a 2px `primary-500` outline with a 2px offset. Do not add another ring to a button. Fields use `outline-none` and show the primary border and a soft ring.

## Page title

- Each page shows one `h1`: the `ResourcePage` title. The settings layout has its own `h1`, so settings pages pass `heading={false}`.
- The main action (New, Upload, Import) is in `ResourcePage actions`, at the right of the title. If there is more than one action, the main one is last.
- Breadcrumbs show only when there is more than one item.

## Buttons and fields

- Every button is the TailGrids `Button` from `@/components/tailgrids/core/button`, in size `sm`. This is the default in the core copy.
- Buttons, inputs, selects, date and time fields and the account menu are 40px high.
- Icon-only buttons take `iconOnly` and an `aria-label`. They become square, 40px.
- Do not set `size` on a button in a page unless the user asks. Do not set button height or width in px.
- Row action triggers: `<Button variant="ghost" iconOnly aria-label="Actions for row …">`.
- Use `TextArea` from `core/text-area.tsx` for long text. Do not write a raw `<textarea>`.
- Dual-list move buttons (`.rdl-btn` in `resources/css/app.css`): 2.5rem (40px).
- Smaller by design: table sort headers, sidebar items (32px), inline text links and the small buttons in a field, for example the password eye.

## Icons

- Use `lucide-react` only. Do not import `@tailgrids/icons`.
- `Button` sets its icon to 20px. Do not put a size class on the icon. Menus and tables use 16px.
- One meaning has one icon in all places: Posts `Newspaper`, Pages `FileText`, Back `ArrowLeft`, Close `X`, New `Plus`, Save `Save`, Import and Upload `Upload`, Export and Download `Download`.
- Color shows a result or a danger. Edit is neutral. Delete is `danger`.

## Cards and layout

- `Card` sets the border, the 24px padding, the radius and the gap. Do not set them again in a page. Use `CardHeader` with `CardTitle` and `CardDescription`, `CardContent` for the body, and `CardFooter` for actions.
- A card that holds a table edge to edge uses `gap-0 overflow-hidden p-0`, and `fullBleed` on `DataTable`.
- Do not nest bordered containers. `TabRoot` has a border and padding by default. The settings layout removes them with `border-0 p-0`.
- Do not cap the width of content that fills a panel. Remove `max-w-*`.
- Use `FieldGroup` to stack fields. Put helper text in `FieldDescription` and validation text in `FieldError`. Do not write raw `<label>` or `<p>` for these.

## Dialogs

- The modal card is 400px wide with a centered header.
- It can show a `DialogIcon` badge with `tone` `success` or `danger`.
- Footer buttons share the width.

## Pagination

- Up to 10 pages: show all pages.
- From page 1 to 10: pages 1–10, then the last 2 pages.
- In the middle: 1, 2, a window of 5 around the current page, then the last 2 pages.
- In the last 10 pages: 1, 2, then the last 10 pages.
- Gaps show an ellipsis. The logic is in `getPaginationItems`.
- With more than 10 pages, a "Go to page" input and Go button sit in the bar. Out-of-range input is ignored.
- Below `xl`, the page list and "Go to page" wrap onto a second row under Previous and Next. From `xl`, they sit between the arrows.
- The `summary` line is centered above the bar, for example "Showing 1627 entries".

## Data table toolbar

- Toolbar shows `title` and `subtitle`. The toolbar wraps them on narrow screens.
- Search is full width. Its buttons sit on the row below until `lg`.
- Filter is a button that opens a dialog.
- Bulk actions: a vertical 3-dot menu for the checked rows. It appears only with selection.
- Row actions: a horizontal 3-dot menu.
- The New button is not in the toolbar. See "Page title".

## Dual list box

- Used for many-to-many picks, for example role permissions.
- Icons are lucide.
- Styles are the `.react-dual-listbox` and `.rdl-*` rules in `resources/css/app.css`. Their tokens must exist in the `.dark` block.

## Dark mode and color

- Token names come from `resources/css/app.css`. Some core copies are missing theme tokens. The CLI gives light values only. Add dark values by hand in `resources/css/app.css`.
- Tailwind drops a class silently when its token is missing. Check the rendered result.
- Use the theme tokens in `app.css`. Do not use raw palette classes such as `gray-*`, `red-*` or `amber-*`.

## Labels

- Existing pages write English labels in the component. Follow that style for module pages unless the user asks for translated UI labels.

## Review checklist for UI changes

- Check light mode and dark mode, with a screenshot of each.
- Check 390px and 1280px widths.
- Check the keyboard focus ring.
- Measure button heights in the browser. They must match the sizes above.
- Save screenshots only under the project root or `.playwright-mcp/`.

## TailGrids blocks

Source: https://tailgrids.com/blocks. Use blocks as visual reference only. Build the page from the core copies in `resources/js/components/tailgrids/core/`. Do not copy block code. Do not add block files or dependencies.

Blocks that fit this CMS:

- Setting Pages: profile header, then sections with an Edit action. Use for settings and profile pages.
- Forms Layout: field spacing and footer button placement.
- Sidebar, Horizontal Navbar, Mega Menu: app shell and navigation.
- Page Titles: reference for the `ResourcePage` title.
- Tables: style reference for `ResourceIndexContent`. Use the `components/resource/` parts, not block markup.
- Data Stats, Widget, Charts: dashboard cards and charts.
- Modals, Drawers, Notification, Steps: dialogs, side panels, toasts and wizards.
- Profiles, Select Box, File Upload: profile cards and form widgets.
- Login Signup, Auth: visual reference only. Fortify owns the auth flow.

Not relevant: Marketing, eCommerce, AI, Blog, Cookies and Paywall.

## Adding a core component

- Run `npx @tailgrids/cli@latest add <id> < /dev/null` in a scratch directory outside the project. Then copy the files from `components/tailgrids/core/` into the project.
- Do not run `npx @tailgrids/cli init` in the project. It is interactive and writes config files.
- The `get_component_code` MCP tool fails outside the TailGrids monorepo. Read the docs page with Firecrawl instead, for example `https://tailgrids.com/docs/components/field`.
- `class-variance-authority` and `tailwind-merge` are already in `package.json`. Do not add them again.
