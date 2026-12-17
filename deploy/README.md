# Railway containers

Use the repository root as build context for both services. Select
`deploy/Dockerfile.admin` and `deploy/Dockerfile.customer` respectively through
Railway's Dockerfile path setting. Set the target port to **80** for each service.
The admin health endpoint is `/up`; the customer endpoint is `/`.

Customer build arguments `VITE_API_BASE` and `VITE_LARAVEL_URL` must contain the
configured public HTTPS API base (including `/api`) and Laravel origin.
Vite embeds these public values in the bundle; never pass secrets as build args.
Existing Railway runtime variables provide the production configuration.
The Apache HTTPS mapping assumes traffic enters through Railway's TLS proxy.

No migration or seeder runs during image build or container startup.
After separate authorization, initialization can be invoked manually inside the
admin container using `php deploy/initialize.php`. It requires production, MySQL,
a single `*.railway.internal` host and the exact database name `tiketwar`.
It runs forward migrations only and serializes initialization with a MySQL lock.
Only a database with zero tables/views before migration is eligible for seeding;
all application tables must also be empty afterward. Existing or partially
initialized databases skip seeding, including retries after failed initialization.
The existing DatabaseSeeder includes sample concerts/orders and the configured
admin. Seed writes use a transaction. Run initialization with application writes
stopped; the advisory lock coordinates this script, not other database clients.

These files do not trigger a deployment or configure an automatic pre-deploy step.
