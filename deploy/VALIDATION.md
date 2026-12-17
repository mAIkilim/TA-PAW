# Deployment configuration validation

Base: `293ebe21c9afd925425e72c914ecb5a6ff0dc4f1`.

Passed locally:

- PHP 8.5 syntax check: `php -l deploy/initialize.php`.
- `composer validate --strict --no-check-publish`.
- `composer check-platform-reqs --lock --no-dev` on local PHP 8.5.4.
- `npm ci`, `npm run build`, and `npm test` in `react/` (10 tests).
- `git diff --check`.

Static review: root build contexts, lockfile installs, production Composer
dependencies, required CSS/image copies, public Vite build arguments, Apache
public document root/rewrite/forwarded HTTPS, port 80, Nginx SPA fallback,
secret/dependency/cache exclusions, and manual-only initialization. Reviewed
forward migration methods; initialization never invokes rollback, reset or fresh.

Not executed: container builds, Apache/Nginx runtime checks, Railway deployment,
initialization, migration or seeder. Docker CLI is installed, but the local Linux
Docker engine pipe is unavailable. Local PHP platform checks do not substitute
for an image build or container smoke test. Database guards and empty-database
behavior were reviewed statically only, without database access.
