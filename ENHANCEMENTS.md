# Enhancements Backlog

This document captures proposed enhancements to revisit later. Items are grouped by area and reference relevant files/routes for easy implementation.

## Fuel Cards

- **Quick actions on Index**
  - Row-level actions for status changes (Reactivate, Suspend, Deactivate) with confirm modals, without leaving the list.
  - Files: `resources/js/Pages/TransportOfficer/FuelCards/Index.tsx`, `app/Http/Controllers/FuelCardController.php`

- **Create/Edit form UX improvements**
  - Client-side validation, inline field errors, and clearer SAP form sections.
  - Prefill assignment during creation.
  - Files: `resources/js/Pages/TransportOfficer/FuelCards/CreateFuelCardModal.tsx`, `EditFuelCardModal.tsx`

- **Server-side table upgrades**
  - Column-specific filters (e.g., expiry date range, min/max monthly limit), multi-select providers.
  - Persist user view preferences (per_page, defaults) to profile settings.
  - Files: `FuelCardController@index`, `FuelCards/Index.tsx`

- **Exports**
  - Saved export presets and an Exports page listing ready files (parse notifications or dedicated table).
  - Scheduled recurring exports (e.g., weekly/monthly) via cron + queued jobs.
  - Files: `app/Jobs/ExportFuelCardsJob.php`, `app/Notifications/ExportReadyNotification.php`, new `Exports` page (TBD).

- **Fuel transactions**
  - Live auto-sync job and on-demand "Sync Transactions" with progress feedback.
  - Transaction-level CSV/XLSX exports with filters (date range, vendor, fuel type).
  - Files: `FuelCardController@syncTransactions`, `resources/js/Pages/TransportOfficer/FuelCards/Show.tsx`

## Toasts/UX

- **Global toast refinements**
  - Provide a `useToast()` helper wrapper and typed helpers: `toast.success`, `toast.error`, etc.
  - Animate-out transitions and batching duplicate messages.
  - Files: `resources/js/components/sap/toast/ToastProvider.tsx`, `SAPToast.tsx`.

## Searchable selects

- **Reusable async select**
  - Add keyboard navigation, debounce customization, and min-characters to search.
  - Support remote pagination for very large datasets.
  - Files: `resources/js/components/sap/SAPAsyncSelect.tsx`.

## Background Jobs/Notifications

- **Exports list & notification center**
  - Page to list latest exports with download links and statuses; mark notifications as read.
  - Files: new page under `resources/js/Pages/TransportOfficer/Exports/Index.tsx`, integrate with `NotificationController` if available.

## General

- **Error handling/logging**
  - Standardize error flash messages and log contexts across controllers.
  - Introduce a small error boundary on key pages.

- **Accessibility & i18n**
  - Improve ARIA attributes for modals, buttons, toasts.
  - Extract UI strings for translation readiness.

---

If you want to prioritize any of these, we can promote them into the current sprint and create detailed tasks.
