---
paths:
    - 'resources/js/**'
---

# Frontend

Visual rules (sizes, spacing, layout, colors, copy style) live in `.ai/rules/design.md`.

## Use the TailGrids components

The UI comes from TailGrids (https://tailgrids.com). Its source is copied into `resources/js/components/tailgrids/core/`. It is not an npm component package. Import components from `@/components/tailgrids/core/...` and use them directly. Do not add wrappers that copy an older API. Do not edit those copies unless the user asks. Local changes to the copies, all documented here:

- All copies: the icons come from `lucide-react`, and the sizes follow the scale in `.ai/rules/design.md`. If you add or update a copy, do these two changes again.
- `dialog.tsx`: the modal is wrapped in `ModalOverlay` to draw the dimmed backdrop.
- `button.tsx`: the defaults are `variant="primary"`, `appearance="fill"`, `size="sm"`. `min-h-*` sets the height, so outline and fill buttons are equal.
- `input.tsx`: `ref` is added to the props type. `inputStyles` is exported, and `text-area.tsx` (a local file) uses it.
- `card.tsx`: `Card` sets the border, padding, radius and gap. An empty `CardContent` is hidden.
- `table.tsx`: `fullBleed` gives the first and last cell the 24px card padding. `DataTable` passes it.
- `sidebar.tsx`: `useIsMobile` uses `useSyncExternalStore`.
- `tabs.tsx`: `TabTrigger` is `type="button"`, so a tab click inside a `<form>` does not submit it. `TabRoot` takes optional `value` and `onValueChange` to control the active tab. Settings uses them to ask before it leaves a tab with unsaved changes.
- `tooltip.tsx`: the `react-hooks/refs` lint rule is disabled for the file.
- `toast.tsx`: `AvatarToast` and its avatar import are removed, because `avatar.tsx` is not installed. `Toast` uses the project `Button`.
- `overlay.tsx`, `separator.tsx`: the empty `interface ... extends` declarations are `type` aliases, to pass lint.
- `text-field.tsx`: `validationBehavior` defaults to `'aria'`. React Aria's default is `'native'`, which sets a custom validity message from the `invalid` prop. The browser then blocks submit, and the server error is never cleared. With `'aria'`, server errors show on the field without blocking the next submit. Server validation is the only validation, so `required` does not block submit either.
- `time-picker.tsx`: the popover keeps the TailGrids docs look. The `hourCycle` prop (`12`, the default, or `24`) sets the hour columns. `12` shows an AM/PM column, and `24` shows hours 00 to 23 with no AM/PM column. It is rebuilt on react-aria-components `DialogTrigger`, `Popover` and `Dialog`, so it no longer imports `react-stately`. Its value is `HH:mm` (24-hour) through `value` and `onChange`. The trigger is `TimePickerTrigger`, the outline button. The upstream column buttons had no `type="button"`, so clicks submitted the form.
- `pagination.tsx`: the page list logic is in `getPaginationItems`. The optional `summary` prop renders a line above the bar. `DataTable` passes it through `pagination.summary` and shows the bar when there is more than one page or a summary.

- `chart.tsx` (v3.0, on `recharts`): the tooltip and the legend take the color from each series, not a fixed color for each index. The tooltip shows the series name and value, and `labelFormatter` changes only the label. It does not pass the Recharts props to the DOM. The colors are the `--color-chart-*` tokens in `app.css`.

TailGrids uses react-aria. Check the source before you use a prop. For example, `Button` takes `onPress`, not `onClick`, and `isDisabled` is `disabled`. `TextField` passes its value to `onChange` as a string. Use `NativeSelect` for native selects. `PasswordField` in `components/password-field.tsx` is a local composition of TailGrids pieces, because TailGrids has no password input.

`SelectField` in `components/select-field.tsx` is the default for a single select with a list of string options. Pass `label`, `value`, `onChange`, `options` and optionally `allOptionLabel`, where `''` means "all". Use the TailGrids `Select` parts from `core/select.tsx` directly only when you need sections, custom items or multiple selection.

`DualListBox` (`components/dual-list-box.tsx`) wraps `react-dual-listbox` for picking many items from one list. Pass `options`, `value` (ids), `onChange` and `hasError`. The package ships no types, so `resources/js/types/react-dual-listbox.d.ts` declares them.

`DataTable` (`components/data-table.tsx`) has optional props: `title` and `subtitle` (string or React node), `search` (controlled, submits on Enter), `filter` (opens a `Dialog` with the children as the body), and `bulkActions` (needs `selection`). Use `downloadCsv` from `utils/download-csv.ts` for CSV exports.

## Resource pages

`components/resource/` holds the shared parts of the resource pages. List pages use three parts:

- `ResourcePage` is the shell. It sets the `Head` title, the visible `h1`, the status alert and the `actions` at the right of the title. Pass `heading={false}` when the layout already shows an `h1`. Breadcrumbs stay on the page as `Page.layout`.
- `ResourceIndexContent` is the list. Pass `rows`, `columns`, `getRowId`, `query` (the server `filters` prop), `pagination`, and optionally `search`, `filters`, `rowActions` and `bulkActions`. It uses `DataTable` and shows the row count in the pagination bar.
- `useResourceIndex` (in `use-resource-index.ts`) holds the Inertia requests: sort, page, apply, reset and selection. Reloads use `only: [dataKey, 'filters', 'status']`.

Filters are declared as fields: `select`, `text`, or `searchable` (async, with a `loadOptions` from `useSearch`). Row and bulk actions take `onAction(target, { onSuccess })`. Set `confirm` to show the shared confirm dialog. The dialog closes only when `onSuccess` runs, so a failed request keeps it open. Selection is on only when `bulkActions` is set.

On list pages, put the New button in `ResourcePage actions`, guarded by the permission: `actions={ability('x.store') ? <Button …/> : undefined}`. `subtitle` is only for help text.

Create and edit pages use the shared form in `components/resource/`:

- `ResourceForm` (`resource-form.tsx`) is the one form. It renders the card, the fields and the Back and submit buttons. The model id decides the mode: `!model.id` means create (POST to `storeUrl`), an id means update (PUT to `updateUrl`). `ResourcePage` shows the title. Pass `cardTitle` only on settings pages, where the page has no title of its own. The submit label and any field that differs between the two come from that check. Use the render function `({ isCreating }) => …` for those fields. Do not pass an `isEdit` prop.
- `ResourceCreateContent` and `ResourceEditContent` wrap `ResourceForm` in `ResourcePage`. Use the one that matches the route. Both take the same props.
- Pages pass the model from the controller as the `model` prop. Create sends an empty model (`new Model` with an empty relation, serialized through its Resource). Edit sends the route-bound model. Use `storeUrl` on create pages and `updateUrl` on edit pages. Pass `null` for the other.
- Fields live in the page's feature folder (for example `modules/auth/components/role-form.tsx`). They render fields only. They do not render the `<form>` or the buttons.

Show pages use `ResourcePage` with `ResourceActionButtons` in `actions`, and `ResourceDetails` for the values.

## Forms

Use Inertia's `useForm` (or `<Form>`), as `resources/js/modules/auth/pages/settings/security.tsx` does. Every `<form>` and `<Form>` gets `noValidate`. The browser then shows no default bubbles, and the server's validation errors appear in the theme through `FieldError`. Do not add zod or react-hook-form. Keep server validation keys aligned with the form state. For example, nested `translations.{code}` errors match `form.data.translations`.

## Flash messages are toasts

Flash messages show as Sonner toasts. `FlashToaster` (`components/flash-toaster.tsx`) is mounted in `AppLayout` and `AuthLayout`. It draws the TailGrids `Alert`. Do not add inline status alerts to pages.

- A controller `->with('status', …)` shows as a success toast.
- `Inertia::flash('toast', ['type' => …, 'message' => …])` shows a typed toast. `type` is `success`, `error`, `warning` or `info`.
- A Fortify status key (for example `verification-link-sent`) needs a sentence in `utils/flash-message.ts`, because the toast must not show the raw key.

## Progress of a background run

Show the steps, the result and the numbers of a queued run with `RunSteps`, `RunAlert` and `SummaryList` from `@/components/run-parts`. On a page, show a completed run as a toast (`showToast`), and keep a failed run inline with its reason.

## Do not add dependencies without approval

Do not add a package to `package.json` without the user's approval.

## Pages live in their module

Module pages go in `resources/js/modules/{module}/pages/...`. The page resolver in `resources/js/app.tsx` finds them. `Inertia::render('translations/index')` renders `resources/js/modules/translation/pages/translations/index.tsx`.

## Layouts and breadcrumbs

Set `Page.layout = { breadcrumbs: [...] }` as `security.tsx` does.

## Navigation

Add new admin pages to `resources/js/components/app-sidebar.tsx`.

## Verify

Run `npx tsc --noEmit`, `npx eslint <paths>` and `npx prettier --check <paths>` on the files you touched. Build with `docker exec tagler-cms-app npm run build` when you change UI, because `public/build` is root-owned on the host. Then open the page in a browser before you report it as done. Design checks: see `.ai/rules/design.md`.

## Types

Type-only imports use `import type`.

## Use DatePickerField for dates, not `<input type="date">`

Use `DatePickerField` from `resources/js/components/date-picker-field.tsx` for every date input. Read its props in that file before you use it. Do not add a native `type="date"` input.

## Enums come from `@/types/generated`

`resources/js/types/generated/index.ts` is generated from the PHP enums by `spatie/laravel-typescript-transformer`. After you change an enum, run `composer types:generate` and commit the result. Do not edit the generated file by hand.

Import with `import { X } from '@/types/generated'`. Compare enum values by member (`Status.Active`), not by raw value (`'active'`).
