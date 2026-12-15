# Running Workout Tracker on the mini PC

This guide takes the mini PC from a fresh Linux install to the app on your phone at
`https://workout.<your-domain>`. Commands assume Ubuntu or Debian; run them as your normal user.

Nothing is opened on your router. The phone reaches the app through a Cloudflare Tunnel: a small
container on the mini PC (`cloudflared`) keeps an outgoing connection to Cloudflare, and Cloudflare
sends visitors for your subdomain down it. Home Assistant runs on another PC with its own setup;
nothing here touches it.

Layout on the mini PC:

```
/srv/tunnel/    the shared tunnel (one for every project)
/srv/workout/   this project
/srv/<next>/    later projects, each with its own folder
```

## 1. Docker

```sh
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"        # then log out and back in
sudo systemctl enable --now docker     # start Docker at boot
docker network create web              # the shared network the tunnel and the apps use
sudo mkdir -p /srv && sudo chown "$USER" /srv
```

Containers with `restart: unless-stopped` come back by themselves after a reboot.

## 2. The tunnel

In the Cloudflare dashboard (your domain must already be on Cloudflare, which it is for Home Assistant):

1. Go to **Networking › Tunnels** and select **Create a tunnel**. Name it `mini-pc`.
2. When it shows install commands, pick Docker. Copy only the long token after `--token`;
   you don't run that command.

On the mini PC, copy the `deploy/tunnel` folder from this repository to `/srv/tunnel`
(after step 3 it is at `/srv/workout/deploy/tunnel`):

```sh
cp -r /srv/workout/deploy/tunnel /srv/tunnel
cd /srv/tunnel
cp .env.example .env
nano .env                              # paste the token after TUNNEL_TOKEN=
chmod 600 .env
docker compose up -d
docker compose logs -f                 # wait for "Registered tunnel connection", then Ctrl+C
```

The tunnel shows as **Healthy** in the dashboard.

## 3. The app

**Getting the code there.** Easiest is a private GitHub repository: push this project to it, then on the mini PC:

```sh
git clone git@github.com:<you>/workout-tracker.git /srv/workout
```

Without a repository, copy it from your PC instead (from the project folder):

```sh
rsync -av --exclude node_modules --exclude vendor --exclude .env --exclude .git ./ <user>@<mini-pc>:/srv/workout/
```

**Settings and first start:**

```sh
cd /srv/workout
cp .env.production.example .env
nano .env                              # set APP_URL=https://workout.<your-domain>
chmod 600 .env
docker compose build                   # takes a few minutes the first time
echo "APP_KEY=$(docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show)" >> .env
docker compose up -d
docker compose ps                      # wait until it says (healthy)
docker compose exec app php artisan account:set you@example.com
```

`account:set` asks for a password (at least 12 characters). Run it again any time to change the
email or password; it logs out every device.

Keep `.env` safe: the `APP_KEY` in it is needed to read existing logins.

## 4. The subdomain

In **Networking › Tunnels**, open `mini-pc`, go to the **Routes** tab, select **Add route** and
**Published application**:

- **Subdomain:** `workout`
- **Domain:** your domain
- **Service URL:** `http://workout:80`

Select **Add route**. Cloudflare adds the DNS record. If a record called `workout` already exists,
delete it first under your domain's **DNS › Records**.

Open `https://workout.<your-domain>` and log in.

## 5. On your phone

- **iPhone:** open the address in **Safari**, tap Share, then **Add to Home Screen**.
- **Android:** open it in **Chrome**, tap ⋮, then **Install app** (or **Add to Home screen**).

It opens full screen like an app, and stays logged in.

## 6. Nightly backups

The app writes a snapshot of its database every time it starts, and the script below does it every
night and copies it off the machine. Snapshots are kept for 14 days.

1. Install rclone and connect it to a cloud drive (Google Drive, OneDrive, Dropbox…). The name you
   give the remote (here `drive`) is used below:

   ```sh
   sudo apt install rclone
   rclone config                       # n (new remote), name it "drive", follow the prompts
   ```

2. Run it once by hand:

   ```sh
   cd /srv/workout
   BACKUP_REMOTE=drive:workout-backups bin/backup.sh
   rclone ls drive:workout-backups     # the snapshot should be listed
   ```

3. Schedule it at 03:15 every night with `crontab -e`:

   ```
   15 3 * * * cd /srv/workout && BACKUP_REMOTE=drive:workout-backups bin/backup.sh >> backups/backup.log 2>&1
   ```

Check `backups/backup.log` now and then; a failed night says `backup FAILED` and why.

## 7. Day to day

**Update** after changes (a snapshot is taken automatically before migrations run):

```sh
cd /srv/workout
git pull                               # or rsync again
docker compose up -d --build
```

**Restore** a snapshot (from `backups/` or downloaded from the cloud drive):

```sh
cd /srv/workout
docker compose stop app
docker compose run --rm --no-deps --entrypoint sh \
  -v "$PWD/backups:/restore:ro" app -c \
  'cp /restore/workout-YYYYMMDD-HHMMSS.sqlite /data/database.sqlite && rm -f /data/database.sqlite-wal /data/database.sqlite-shm'
docker compose up -d
```

Replace `workout-YYYYMMDD-HHMMSS.sqlite` with the file you want. Anything logged after that snapshot is gone.

**When the app doesn't open:**

| Symptom | Check |
|---|---|
| Cloudflare error page "1033" or "tunnel" | `cd /srv/tunnel && docker compose ps` and `docker compose logs --tail 50`. The tunnel is down or the token is wrong. |
| Cloudflare error "502" / "Bad gateway" | The app isn't running or isn't on the `web` network: `cd /srv/workout && docker compose ps`, `docker compose logs --tail 100 app`. |
| App says "Server Error" | `docker compose logs --tail 100 app` shows the reason. |
| Login says "419" or keeps logging out | `APP_URL` in `.env` must be the `https://` address; restart with `docker compose up -d`. |
| Disk full | `docker system df`; `docker image prune` removes old images after updates. |

## 8. Adding another project

Each project gets its own folder under `/srv`, its own Compose file and data volume, and joins the
`web` network with a unique alias:

```yaml
services:
  app:
    # ...
    networks:
      web:
        aliases: [calories]
networks:
  web:
    external: true
```

Start it with `docker compose up -d`, then add another **Published application** route on the same
tunnel: subdomain `calories`, service `http://calories:80` (or whatever port it listens on). No new
tunnel and no router changes are needed.
