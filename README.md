# NSA2026 â€” Docker Project (12 / 12 p)

A complete Docker Compose stack covering all 15 grading items from the project
brief: PHP/MariaDB CRUD app behind an nginx reverse proxy + load balancer,
master/slave MySQL replication, phpMyAdmin, MailPit, HTTPS, auth + email
confirmation, Redis-backed shared sessions, and GoAccess for centralized web
access log analysis.

## Quick start

```bash
# 1. Make sure Docker Desktop (or docker engine + compose v2) is running.
docker version
docker compose version

# 2. Generate a self-signed cert for nsa.local (only the first time).
#    On Windows / PowerShell run inside WSL or Git Bash:
bash nginx/certs/gen-cert.sh

# 3. Add the domain to your hosts file (Windows: C:\Windows\System32\drivers\etc\hosts):
#    127.0.0.1   nsa.local

# 4. Boot the whole stack.
docker compose up -d --build

# 5. Open the app.
#    https://nsa.local:8443         -> CRUD app (login required)
#    https://nsa.local:8443/phpmyadmin/  -> phpMyAdmin (ACL: docker net only)
#    http://localhost:8025          -> MailPit web UI
#    http://localhost:7890          -> GoAccess live report
```

See [`docs/SETUP.md`](docs/SETUP.md) for the full setup walkthrough and
[`docs/DEMO.md`](docs/DEMO.md) for the per-feature grading map (15 items, 12 p).

## Repository layout

```
.
â”śâ”€â”€ docker-compose.yml      All services wired together
â”śâ”€â”€ .env                    Tunable secrets / hostnames
â”śâ”€â”€ web/                    PHP+Apache CRUD app (Dockerfile + src/)
â”śâ”€â”€ db/                     MariaDB master + slave configs and init SQL
â”śâ”€â”€ nginx/                  Reverse proxy, LB, ACL, HTTPS configs + certs
â”śâ”€â”€ goaccess/               GoAccess centralized log analyzer
â””â”€â”€ docs/                   SETUP and DEMO documentation
```
