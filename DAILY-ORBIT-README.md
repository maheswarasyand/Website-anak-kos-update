# SmartKos — Daily Orbit dashboard refresh

Base: SmartKos Brightwave 2.0. This is a dashboard-only visual/layout update plus subtle shared navigation styling. It preserves existing public landing, catalog/3D explorer, rentals, invoices, payments and Livewire logic. No migrations or dependency changes.

## Install patch
1. Backup your Brightwave 2.0 project. Stop the local server.
2. Extract the patch directly into the Laravel root (the folder containing artisan). Replace matching files.
3. `php artisan optimize:clear` then `php artisan serve`. The stylesheet and illustration are public assets, so no Vite rebuild is required specifically for this patch if the existing build already works.
4. Refresh the browser (Ctrl+Shift+R). For a fresh full-source installation, install composer/npm dependencies, set your own .env, migrate and build normally. Never overwrite existing database with migrate:fresh.

## Changed files
- resources/views/livewire/dashboard.blade.php: new editorial hero, real budget pass, dock, housing/agenda layout and KostBot artwork.
- resources/views/layouts/app.blade.php: loads the new stylesheet.
- public/css/smartkos-orbit.css: dashboard-specific styles and subtle shared navigation polish, responsive layout, hover/focus/reduced motion.
- public/images/orbit-pocket.svg: original decorative retro gadget illustration (not interactive).

## Checks and limitations
Dashboard Blade rendered with sample data and compiled/linted in an existing Laravel dependency environment. Chromium preview used rendered template HTML and existing compiled CSS, without Livewire runtime. Width checks at 320, 390, 768, 1024, 1280 and 1440 px for sample populated and empty-housing/budget states. Hover transform and reduced-motion checks on dock. Existing routes/actions preserved; database transactions, new Vite build, and end-to-end Livewire actions not tested in this update. No real user data or credentials included.
