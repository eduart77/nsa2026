# NSA2026 â€” Setup Guide

End-to-end instructions to go from a clean Windows box to a running stack.

## 1. Prerequisites

- Windows 10/11 with **WSL2** enabled (this is your "Linux machine" â€” 0.5p).
  Verify: `wsl -l -v` should list at least one Ubuntu distribution `Running` on
  `Version 2`.
- **Docker Desktop** with the WSL2 backend enabled (this gives you `docker` and
  `docker compose v2` â€” 0.5p).
  Verify: `docker version` and `docker compose version` should both return
  successfully *while Docker Desktop is running*.

> If you'd rather run on a real VM (e.g. an Ubuntu Server VirtualBox guest),
> just `apt install docker.io docker-compose-v2` there, copy the project, and
> follow the rest of the steps unchanged.

## 2. Clone / extract the project

```bash
cd C:\Users\<you>\Desktop\nsa2026\nsa2026
ls   # you should see docker-compose.yml, .env, web/, db/, nginx/, ...
```

## 3. Generate a self-signed TLS cert for `nsa.local`

Pick whichever you have available â€” both are equivalent.

```powershell
# PowerShell
powershell -ExecutionPolicy Bypass -File nginx\certs\gen-cert.ps1
```

```bash
# WSL / Git Bash
bash nginx/certs/gen-cert.sh
```

This produces `nginx/certs/server.crt` and `nginx/certs/server.key`.

## 4. Add `nsa.local` to your hosts file

Edit `C:\Windows\System32\drivers\etc\hosts` **as Administrator** and append:

```
127.0.0.1   nsa.local
```

Verify: `ping nsa.local` should now reply from `127.0.0.1`.

## 5. Boot the stack

```powershell
docker compose up -d --build
docker compose ps
```

The first run takes ~2 minutes (image pulls + db init + slave bootstrap).
Wait until every service is `running` / `healthy`. Useful follow-up commands:

```powershell
docker compose logs -f db-master db-slave    # watch replication bootstrap
docker compose logs -f nginx                 # watch incoming requests
docker compose logs -f web1                  # watch PHP errors
```

## 6. Open the apps

| URL                                          | What                                 |
| -------------------------------------------- | ------------------------------------ |
| https://nsa.local:8443                       | Main CRUD app (login required)       |
| http://localhost:8080                        | Same app, but immediately redirected to HTTPS |
| https://nsa.local:8443/phpmyadmin/           | phpMyAdmin (ACL: only docker net + localhost) |
| http://localhost:8025                        | MailPit web UI (read confirmation emails) |
| http://localhost:7891                        | GoAccess centralized log report       |

> The browser will warn about the self-signed certificate. That's expected â€”
> click "Advanced" / "Continue to nsa.local (unsafe)".

## 7. First user

1. Go to https://nsa.local:8443 â†’ click *Register*.
2. Fill in username, email, password.
3. Open http://localhost:8025 (MailPit) â†’ click the new email â†’
   click the confirmation link â†’ you'll land on the login page with a green
   "Account confirmed" banner.
4. Log in. You're now in the CRUD app.

## 8. Common operations

```powershell
# Stop everything
docker compose down

# Stop and wipe ALL data (incl. databases)
docker compose down -v

# Tail every container at once
docker compose logs -f --tail=50

# Re-build only the web image after editing the Dockerfile
docker compose build web1 web2

# Open a shell in a container
docker compose exec web1 bash
docker compose exec db-master mariadb -unsa -p$env:MYSQL_PASSWORD nsa
```

## 9. Troubleshooting

- **Browser keeps showing "this site can't be reached"** â€” Docker Desktop is
  probably not running. Start it and wait until the whale icon is steady.
- **`Slave_IO_Running: No`** â€” likely a credentials or network issue. Run
  `docker compose logs db-slave` to see the bootstrap output, fix the env vars,
  and re-create the slave with `docker compose up -d --force-recreate db-slave`
  (you'll also need `docker volume rm nsa2026_db_slave_data` first if the dump
  already partially applied).
- **403 Forbidden on `/phpmyadmin/`** â€” That's the ACL working. The allowed
  ranges are configured in `nginx/conf.d/app.conf` (`allow 172.16.0.0/12;`).
  Reach phpMyAdmin via `https://nsa.local:8443/phpmyadmin/` from the host
  (which appears as `127.0.0.1` to nginx and is also allowed) â€” or, to *prove*
  the ACL works, hit it from a network outside the allowed ranges.
- **Mail not arriving in MailPit** â€” check `docker compose logs web1` for an
  SMTP error and that the `mailpit` container is running.
- **Sessions get lost between page loads** â€” Redis isn't reachable. Check
  `docker compose logs redis` and make sure the `REDIS_HOST` env var matches
  the service name.
