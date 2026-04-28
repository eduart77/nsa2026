# NSA2026 â€” Per-Feature Demo Guide (15 items / 12 p)

Each item below maps a grading line directly to the file(s) that implement it
plus an exact command or URL that proves it works during the demo.

---

## 0.5p â€” One Linux machine (physical or virtual)

**Implementation:** Docker Desktop on Windows uses a WSL2 Linux VM.
**Proof:**
```powershell
wsl -l -v             # shows a Linux distro running on WSL2
docker info | findstr "OperatingSystem"   # "Docker Desktop"
```

---

## 0.5p â€” Install docker and docker-compose / `docker compose`

**Implementation:** Docker Desktop bundles both.
**Proof:**
```powershell
docker version
docker compose version
```

---

## 1p â€” One web server displaying its IP address and CRUD on a database

**Implementation:**
- [`web/Dockerfile`](../web/Dockerfile) â€” PHP 8.2 + Apache image.
- [`web/src/index.php`](../web/src/index.php) â€” full CRUD against the `notes` table.
- [`web/src/lib/layout.php`](../web/src/lib/layout.php) â€” header/footer print
  `gethostname()` and `gethostbyname()` so the IP is visible on every page.

**Proof:**
1. Log in at https://nsa.local:8443
2. The header shows `served by web1 (172.x.y.z)` (or `web2` â€” see next item).
3. Add a note, edit it, delete it â€” full CRUD round-trip.

---

## 1p â€” One database server

**Implementation:**
- `db-master` service in [`docker-compose.yml`](../docker-compose.yml) â€” MariaDB 11.
- [`db/init/01-schema.sql`](../db/init/01-schema.sql) â€” schema for `users`, `notes`, `email_tokens`.

**Proof:**
```powershell
docker compose exec db-master mariadb -unsa -pnsa_change_me nsa -e "SHOW TABLES;"
# +-------------------+
# | Tables_in_nsa     |
# +-------------------+
# | email_tokens      |
# | notes             |
# | users             |
# +-------------------+
```

---

## 1p â€” One phpMyAdmin container

**Implementation:** `phpmyadmin` service in [`docker-compose.yml`](../docker-compose.yml),
`PMA_HOSTS=db-master,db-slave` so you can switch between the two from the
phpMyAdmin login screen.

**Proof:** open https://nsa.local:8443/phpmyadmin/ and log in as `nsa` /
`nsa_change_me`.

---

## 1p â€” Install nginx (or traefik, or ...) as reverse proxy on port 8080

**Implementation:** [`nginx/conf.d/app.conf`](../nginx/conf.d/app.conf), the
`server { listen 80 ... }` block. Compose maps host `8080:80`.

**Proof:**
```powershell
curl.exe -i http://localhost:8080
# HTTP/1.1 301 Moved Permanently
# Location: https://localhost:8443/
```

The 301 to HTTPS is intentional (covers the HTTPS-on-8443 item below).

---

## 1p â€” Run 2 web servers as replicas

**Implementation:** `web1` and `web2` services in
[`docker-compose.yml`](../docker-compose.yml) sharing the same image and
codebase via the `x-web-common` anchor.

**Proof:**
```powershell
1..6 | ForEach-Object {
    curl.exe -k -s https://nsa.local:8443/health.php
}
# Output alternates between web1 and web2:
# ok host=web1 ip=172.x.y.z ts=...
# ok host=web2 ip=172.x.y.w ts=...
```

---

## 1p â€” Run 2 replicated master/slave database containers

**Implementation:**
- `db-master` (server-id=1, log-bin) + `db-slave` (server-id=2, read-only) in
  [`docker-compose.yml`](../docker-compose.yml).
- [`db/init/02-replication-user.sh`](../db/init/02-replication-user.sh) creates
  the `repl` user on the master with `REPLICATION SLAVE` privilege.
- [`db/slave/init-slave.sh`](../db/slave/init-slave.sh) dumps the master with
  GTID position, restores locally, then runs `CHANGE MASTER TO ...; START SLAVE;`.

**Proof:**
```powershell
docker compose exec db-slave mariadb -uroot -prootpw_change_me -e "SHOW SLAVE STATUS\G" | findstr "Running Behind Error"
# Slave_IO_Running: Yes
# Slave_SQL_Running: Yes
# Seconds_Behind_Master: 0

# Insert on the master, read from the slave:
docker compose exec db-master mariadb -unsa -pnsa_change_me nsa -e "INSERT INTO notes (user_id, title) VALUES (1,'replicated row');"
docker compose exec db-slave  mariadb -unsa -pnsa_change_me nsa -e "SELECT id,title FROM notes ORDER BY id DESC LIMIT 1;"
```

---

## 1p â€” Make nginx load balancer for web servers and use access lists

**Implementation:**
- `upstream app { server web1:80; server web2:80; }` with `least_conn` in
  [`nginx/conf.d/app.conf`](../nginx/conf.d/app.conf).
- ACL on the `/phpmyadmin/` location: only `172.16.0.0/12` (docker net) and
  `127.0.0.1` are allowed; everyone else gets 403.

**Proof:**
```powershell
# 1. Load balancing â€” refresh https://nsa.local:8443 and watch the badge alternate web1 <-> web2.

# 2. ACL â€” fake a non-allowed origin and confirm 403:
docker run --rm --network=host curlimages/curl `
    -k -H "Host: nsa.local" -H "X-Forwarded-For: 8.8.8.8" `
    https://localhost:8443/phpmyadmin/ -o NUL -w "HTTP %{http_code}`n"
# (Easier to demo: temporarily change the allow line in app.conf to a different
#  CIDR, `docker compose exec nginx nginx -s reload`, and watch /phpmyadmin/
#  return 403 in the browser.)
```

---

## 1p â€” Use HTTPS on port 8443

**Implementation:** `server { listen 443 ssl; ... }` in
[`nginx/conf.d/app.conf`](../nginx/conf.d/app.conf), self-signed cert in
[`nginx/certs/`](../nginx/certs/), compose maps `8443:443`.

**Proof:**
```powershell
curl.exe -k -I https://nsa.local:8443/
# HTTP/2 302
# server: nginx/...
# strict-transport-security: max-age=300
```

---

## 0.5p â€” One mail server

**Implementation:** `mailpit` service (axllent/mailpit). SMTP on `1025` inside
the docker net, web UI exposed on host `:8025`.

**Proof:** open http://localhost:8025/ â€” empty inbox screen confirms the
server is up. (Will fill up after the next item.)

---

## 0.5p â€” Use domain name instead of localhost

**Implementation:**
- `server_name nsa.local;` in [`nginx/conf.d/app.conf`](../nginx/conf.d/app.conf).
- Self-signed cert CN/SAN includes `nsa.local`.
- `127.0.0.1 nsa.local` line added to Windows hosts file (see
  [`docs/SETUP.md`](SETUP.md) step 4).

**Proof:** the browser bar shows `https://nsa.local:8443` and `nslookup nsa.local`
returns `127.0.0.1`.

---

## 0.5p â€” Web app requires authentication

**Implementation:**
- [`web/src/login.php`](../web/src/login.php) + [`web/src/lib/session.php`](../web/src/lib/session.php).
- `require_login()` at the top of [`web/src/index.php`](../web/src/index.php)
  redirects unauthenticated users to `/login.php`.
- Passwords stored as bcrypt hashes (`password_hash` / `password_verify`).

**Proof:**
```powershell
curl.exe -k -I https://nsa.local:8443/
# HTTP/2 302
# location: /login.php
```

---

## 0.5p â€” Web app registration confirmation via email server

**Implementation:**
- [`web/src/register.php`](../web/src/register.php) inserts user with `confirmed=0`,
  generates a random token, sends an email through MailPit.
- [`web/src/lib/mail.php`](../web/src/lib/mail.php) â€” minimal SMTP client.
- [`web/src/confirm.php`](../web/src/confirm.php) flips `confirmed=1` when the
  link is opened.

**Proof:**
1. Register at https://nsa.local:8443/register.php.
2. Open http://localhost:8025/ â€” you'll see the email.
3. Click the confirmation link â€” you're redirected to the login page with
   "Account confirmed" banner.
4. Try to log in *before* confirming â†’ "Please confirm your email first."

---

## 0.5p â€” Preserve sessions between web app replicas

**Implementation:** Redis is the PHP session backend, configured in
[`web/src/lib/session.php`](../web/src/lib/session.php):
```php
ini_set('session.save_handler', 'redis');
ini_set('session.save_path', 'tcp://redis:6379');
```
Both `web1` and `web2` use the same Redis service.

**Proof:**
```powershell
# Log in via the browser. Then force the LB to send the next request to the
# OTHER replica by stopping the current one:
docker compose stop web1
# Refresh the page â€” still logged in, now badge shows "served by web2".
docker compose start web1

# Or check what's in Redis directly:
docker compose exec redis redis-cli KEYS 'PHPREDIS_SESSION:*'
```

---

## 0.5p â€” Centralized logging analyzer for web access

**Implementation:**
- nginx writes to a shared named volume `nginx_logs`.
- `goaccess` service tails the access log and writes a real-time HTML report.
- `goaccess-web` (a tiny nginx) serves that HTML on http://localhost:7891.

**Proof:** open http://localhost:7891 and refresh https://nsa.local:8443 a
couple of times â€” the report's request counters update live.

---

## Total: 12 / 12 p
