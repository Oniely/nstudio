## Nechma Studio (NStudio) - Fashion Ecommerce Web App

Welcome to Nechma Nstudio (NStudio), a cutting-edge fashion ecommerce web application designed to offer a seamless shopping experience. Built using PHP and Java, NStudio combines robust functionality with elegant styling to cater to both shoppers and administrators.

### Features

- **User-Friendly Website**: Developed with PHP and styled with Tailwind CSS, ensuring a responsive and visually appealing interface.
- **Comprehensive Admin Panel**: Backend powered by Java, allowing administrators to efficiently manage products, categories, and other essential aspects of the website.
- **Integrated Database**: A single, unified database for both the front-end and back-end, ensuring consistent and reliable data management.

### Technologies Used

- **Frontend**: PHP, Tailwind CSS
- **Backend**: Java
- **Database**: Unified database for streamlined operations

### Highlights

- **Elegant Design**: Tailwind CSS provides a sleek and modern look to the website.
- **Efficient Management**: Java-based backend ensures smooth and effective administration of the ecommerce platform.
- **Integrated System**: Seamless integration between the PHP frontend and Java backend for a cohesive user experience.

Experience the best of fashion ecommerce with Nechma Nstudio, where functionality meets style.

---

## Running it locally

You need Docker. PHP and MySQL run in containers, nothing else to install.

```sh
docker compose up -d --build
```

Open http://localhost:8080. The first start creates the `ecommerce_db` database from `db/schema.sql` and `db/seed.sql` (14 products, 108 colour/size variants). To start over with a fresh database:

```sh
docker compose down -v && docker compose up -d --build
```

Demo account: `demo` / `demo1234`. You can also sign up a new account.

The code is mounted into the container, so edits show up on reload. Local runs use `APP_ENV=development`, which shows PHP errors in the page. To override settings or enable password-recovery emails, copy `.env.example` to `.env` and fill in the SMTP values.

Smoke test (signup, login, cart, checkout, cancel, search, SQL injection attempts, every local asset URL):

```sh
./scripts/smoke_test.sh            # defaults to http://localhost:8080
```

## Configuration

All settings come from environment variables, read in `includes/config.php`.

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `production` | `production` hides PHP errors from visitors (they go to the log), `development` shows them |
| `APP_BASE_PATH` | `/` | URL prefix the site lives under, e.g. `/nstudio/` for the old XAMPP layout |
| `DB_HOST` | `127.0.0.1` | MySQL host |
| `DB_PORT` | `3306` | MySQL port (TiDB Cloud uses `4000`) |
| `DB_USER` | `root` | MySQL user |
| `DB_PASSWORD` | empty | MySQL password |
| `DB_NAME` | `ecommerce_db` | Database name |
| `DB_SSL` | `off` | `on` to connect over TLS (needed for hosted MySQL) |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` | CA bundle used to verify the database certificate |
| `SMTP_HOST` | empty | SMTP server for password recovery emails |
| `SMTP_PORT` | `465` | `465` uses implicit TLS, other ports use STARTTLS |
| `SMTP_USER` | empty | SMTP login |
| `SMTP_PASSWORD` | empty | SMTP password (for Gmail, an app password) |
| `SMTP_FROM` | `SMTP_USER` | From address |
| `SMTP_FROM_NAME` | `Nechma Studio` | From name |

If the SMTP variables are not set, the password recovery page says recovery is unavailable instead of failing. `PORT` (set by Render) changes the port Apache listens on; it defaults to 80.

## Deploying to Render

1. **Database.** Create a MySQL-compatible database (e.g. TiDB Cloud Serverless or Aiven for MySQL). Create a database named `ecommerce_db`, then import the schema and seed with any MySQL client over TLS:

   ```sh
   mysql -h <host> -P <port> -u <user> -p --ssl-mode=VERIFY_IDENTITY ecommerce_db < db/schema.sql
   mysql -h <host> -P <port> -u <user> -p --ssl-mode=VERIFY_IDENTITY ecommerce_db < db/seed.sql
   ```

   In TiDB Cloud's SQL Editor, paste each file, select all (⌘A) and then Run; otherwise only the statement under the cursor runs.

   For a database created before a schema change, run the new files in `db/migrations/` in order (e.g. `001_login_attempts.sql`).

   TiDB Cloud's certificate is signed by a public CA, so the default `DB_SSL_CA` works. Aiven uses its own CA: download `ca.pem` from the Aiven console, add it in Render as a Secret File named `ca.pem`, and set `DB_SSL_CA=/etc/secrets/ca.pem`.

2. **Web service.** In Render, choose New > Blueprint and pick this repo. `render.yaml` creates one Docker web service (free plan, Singapore) with `/healthz.php` as the health check. It returns 200 when the database answers and 503 when it doesn't.

3. **Environment variables.** Fill in the ones marked `sync: false`: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, and the `SMTP_*` values if you want password recovery. `APP_ENV=production`, `APP_BASE_PATH=/` and `DB_SSL=on` are already set.

4. **Custom domain.** In the service settings add `nstudio.oniely.com`. In Cloudflare DNS add a `CNAME` record `nstudio` pointing to the `<service>.onrender.com` hostname Render shows, with the proxy turned **off** (grey cloud, DNS only) so Render can issue the TLS certificate. Render verifies the domain once DNS has propagated.

## Known limitations

- **Uploads don't persist on Render.** Profile pictures are saved to `img/profile/`, and Render's free disk is reset on every deploy or restart. Uploads are limited to JPEG/PNG/GIF/WebP up to 2 MB and get random file names.
- **Payment is fake.** "Pay Now" only records the order as `TO PAY`. No money moves.
- **No admin panel.** The Java admin panel mentioned above is not in this repo. Order statuses after `TO PAY` (`TO SHIP`, `SHIPPED`, `TO RECEIVE`, `DELIVERED`) have to be changed in the database by hand. Product images are now file names in `product_item.product_image1..3` (files in `img/product/`) instead of BLOBs, so the old admin panel would need the same change.
- **Free plan cold starts.** Render's free web services sleep when idle, so the first visit after a while takes some seconds.
- The database schema was reconstructed from the code because no dump survived; see `db/schema.sql`.
