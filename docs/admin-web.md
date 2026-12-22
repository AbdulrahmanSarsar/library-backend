# Library web admin

Open the admin login at `/admin/login` and use an existing administrator account (local Syrian phone number and password). All dashboard routes and writes require a web session and the administrator role; write forms use CSRF protection.

- Overview: real preparing orders, active and overdue copies, low/out-of-stock books, recent orders and seven-day activity.
- Books: search, category/stock filters, create/edit/show, uploaded cover image, optional ISBN and year, live preview, and soft deletion only if no outstanding order items exist. Edits reject a stale stock quantity.
- Orders: filters and search, real line items, stock-safe dispatch, receipt and payment updates using the existing order service. Returning all copies of an item restores stock once in a transaction; partial item returns are not implemented.
- Catalog: categories and authors can be created/edited, and deleted only if not referenced by a book (including archived books).
- Borrowers: existing customer records and their order links.
- Reports: day/week/30-day totals by order creation date, paid order value, dispatched/received copies, six-month chart, and print/save PDF. No invented cash receipts or data.
- Reminders: a copyable draft only; no message is sent because the backend has no delivery integration.

Original Arabic dashboard styling, typography, sidebar, cards, tables and login artwork are integrated as Blade views. Vite builds the Tailwind assets locally rather than executing the Tailwind CDN script.

Run `php artisan test`, `php vendor/bin/pint --test`, and `npm run build` before deployment. AdminWebTest exercises authentication, pages, CRUD, upload, API visibility, stale stock protection, dispatch, payment and idempotent return in isolated SQLite tests.
