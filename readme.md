# Laravel on Docker and Kubernetes

A sample Laravel application with user authentication, packaged as a Docker image and deployed to Kubernetes with Minikube.

Use it to learn the full path from source code to a running cluster: **build → test → push to Docker Hub → deploy**.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
![Kubernetes](https://img.shields.io/badge/Kubernetes-Minikube-326CE5?logo=kubernetes&logoColor=white)

## Contents

- [Features](#features)
- [Architecture](#architecture)
- [Prerequisites](#prerequisites)
- [Quick start with Docker Compose](#quick-start-with-docker-compose)
- [Deploy to Kubernetes](#deploy-to-kubernetes)
- [Publish your own image](#publish-your-own-image)
- [Running the tests](#running-the-tests)
- [Load testing and autoscaling](#load-testing-and-autoscaling)
- [Configuration](#configuration)
- [Project structure](#project-structure)
- [Troubleshooting](#troubleshooting)
- [Before using this in production](#before-using-this-in-production)

## Features

- User registration, login and logout
- "Remember me" and login rate limiting (5 failed attempts)
- Password reset (emails are written to the log by default)
- Dashboard with account details and the number of registered users
- Database migrations that run automatically on startup
- Automatic scaling on Kubernetes from 2 to 5 replicas, with a k6 load test to prove it
- Automated feature tests

## Architecture

The application image runs Nginx and PHP-FPM together. MySQL runs separately.

```mermaid
flowchart LR
    Browser -->|HTTP| Service

    subgraph app [App container]
        Service[Nginx :80] --> PHP[PHP-FPM / Laravel]
    end

    PHP -->|3306| MySQL[(MySQL 8.4)]
    Migrate[Migration step] -->|runs before the app| MySQL
```

| | Docker Compose | Kubernetes |
|---|---|---|
| App | `app` service | `laravel` Deployment |
| Database | `database` service | `laravel-mysql` Deployment |
| Migrations | `migrate` service | `migrate` init container |
| Settings | `deploy/compose.env` | `deploy/app/secret.yml` |
| Database storage | `mysql84-data` volume | `mysql84-pv-claim` volume claim |

## Prerequisites

| Tool | Needed for |
|---|---|
| [Docker](https://docs.docker.com/get-docker/) with Compose v2 | Everything |
| [Minikube](https://minikube.sigs.k8s.io/docs/start/) | Kubernetes deployment |
| [Docker Hub](https://hub.docker.com/) account | Publishing your own image |

You don't need PHP, Composer or MySQL installed on your machine.

## Quick start with Docker Compose

```sh
git clone https://github.com/nahidulhasan/laravel-docker-k8s.git
cd laravel-docker-k8s
docker compose up -d --build
```

Open **http://localhost:8083**, click **Register**, and you'll land on your dashboard.

The first start takes a few minutes while images download and MySQL initialises.

### Everyday commands

| Task | Command |
|---|---|
| Apply code changes | `docker compose up -d --build` |
| View application logs | `docker compose logs -f app` |
| Run an Artisan command | `docker compose exec app php artisan route:list` |
| Open a MySQL shell | `docker compose exec database mysql -uroot -p laravel` |
| Stop (keeps your data) | `docker compose down` |
| Stop and delete the database | `docker compose down -v` |

The code is copied into the image, so rebuild after every change.

MySQL is also reachable from your machine on port `33065`.

## Deploy to Kubernetes

These steps use the prebuilt image [`nahid35/laravel:v6`](https://hub.docker.com/r/nahid35/laravel). Run them from the project folder.

**1. Start Minikube**

```sh
minikube start
minikube addons enable metrics-server   # needed for autoscaling
alias kubectl="minikube kubectl --"   # skip if you already have kubectl
```

**2. Deploy the database**

```sh
kubectl apply -f mysql-deployment.yaml
```

**3. Deploy the application**

```sh
kubectl apply -f deploy/app/secret.yml
kubectl apply -f deploy/app/deploy.yml
kubectl apply -f deploy/app/service.yml
kubectl apply -f deploy/app/hpa.yml
```

**4. Wait until it's ready**

```sh
kubectl rollout status deploy/laravel-mysql
kubectl rollout status deploy/laravel
```

**5. Open the app**

```sh
minikube service laravel-api
```

This opens the app in your browser. Add `--url` to print the address instead.

> The service type is `LoadBalancer`, so `kubectl get svc` shows `EXTERNAL-IP` as `<pending>` on Minikube. This is expected.

### Useful commands

| Task | Command |
|---|---|
| List pods | `kubectl get pods` |
| View application logs | `kubectl logs -f deploy/laravel` |
| View migration logs | `kubectl logs deploy/laravel -c migrate` |
| Restart the app | `kubectl rollout restart deploy/laravel` |
| Watch autoscaling | `kubectl get hpa laravel --watch` |
| Roll back the last release | `kubectl rollout undo deploy/laravel` |
| Open the Kubernetes dashboard | `minikube dashboard` |

### Remove everything

This also deletes the database.

```sh
kubectl delete -f deploy/app/hpa.yml -f deploy/app/service.yml -f deploy/app/deploy.yml -f deploy/app/secret.yml -f mysql-deployment.yaml
```

## Publish your own image

Replace `YOUR_ID` with your Docker Hub username and `v7` with your new version.

**1. Build and push**

```sh
docker login
docker build . -f deploy/dockerfile -t YOUR_ID/laravel:v7
docker push YOUR_ID/laravel:v7
```

**2. Point Kubernetes at it**

In `deploy/app/deploy.yml`, update **both** `image:` lines (the `migrate` init container and the app):

```yaml
image: docker.io/YOUR_ID/laravel:v7
```

**3. Release**

```sh
kubectl apply -f deploy/app/deploy.yml
kubectl rollout status deploy/laravel
```

> Always use a new tag for a new version. Kubernetes may keep using its cached copy if you reuse one.

**Testing without pushing:** load the image straight into Minikube, then do steps 2 and 3.

```sh
minikube image load YOUR_ID/laravel:v7
```

## Running the tests

```sh
docker build . -f deploy/dockerfile --target test -t laravel:test
docker run --rm laravel:test
```

The tests use an in-memory SQLite database, so MySQL doesn't need to be running.

## Load testing and autoscaling

The app starts with 2 replicas. A [HorizontalPodAutoscaler](deploy/app/hpa.yml) adds replicas when their average CPU use passes 50% of the requested CPU, up to **5**, and removes them again when the load drops. The load test uses [k6](https://k6.io), which runs from Docker, so there is nothing to install.

The test ([loadtest/login.js](loadtest/login.js)) registers one user, then simulated visitors repeatedly log in, open the dashboard and log out. Logging in is CPU-heavy because of password hashing, which is what triggers scaling.

**1. Start watching the replicas** (terminal 1)

```sh
kubectl get hpa laravel --watch
```

**2. Run the test** (terminal 2, takes about 5 minutes)

```sh
docker run --rm -i --network host \
  -e BASE_URL=$(minikube service laravel-api --url) \
  -e MAX_VUS=40 \
  -v "$PWD/loadtest:/scripts:ro" \
  grafana/k6 run /scripts/login.js
```

`MAX_VUS` is the peak number of simulated visitors. Raise it for more load.

**3. What you should see**

- `REPLICAS` goes from `2` to `5` within about a minute or two of the load building up.
- k6 ends with `✓` on every check and threshold.
- About 2 minutes after the test ends, `REPLICAS` returns to `2`.

You can also watch the pods themselves:

```sh
kubectl get pods --watch
kubectl top pods
```

**Good to know**

- Sessions and cache are stored in MySQL, not in files. With several replicas, a user who logs in on one pod must still be recognised by the others.
- k6 opens a new connection for every request (`noConnectionReuse`). Kubernetes balances new connections only, so reused connections would keep all the traffic on the original pods.
- `--network host` only works on Linux. On macOS or Windows, [install k6](https://grafana.com/docs/k6/latest/set-up/install-k6/) and run `k6 run -e BASE_URL=$(minikube service laravel-api --url) loadtest/login.js` instead.
- Every test run creates a user. The test is meant for this sample database, not for anything real.
- The CPU limits (`deploy/app/deploy.yml`) and the autoscaler settings (`deploy/app/hpa.yml`) are small on purpose so scaling is easy to see on a laptop.

## Configuration

Settings are ordinary Laravel environment variables, mounted into the container as a `.env` file.

- **Docker Compose:** edit `deploy/compose.env`, then run `docker compose restart app`.
- **Kubernetes:** edit `deploy/app/secret.yml`, then run:

  ```sh
  kubectl apply -f deploy/app/secret.yml
  kubectl rollout restart deploy/laravel
  ```

| Variable | Purpose |
|---|---|
| `APP_NAME` | Name shown in the navigation bar |
| `APP_KEY` | Encryption key |
| `APP_DEBUG` | Set to `true` to see detailed errors |
| `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection |
| `MAIL_MAILER` | `log` by default; set to `smtp` and add `MAIL_*` settings to send real email |

If you change the database password, change it in the database definition too: `docker-compose.yml`, or `mysql-deployment.yaml` for Kubernetes. MySQL only reads it when the database is first created.

## Project structure

```
.
├── app/                    # Controllers and models
├── database/migrations/    # Database tables
├── resources/views/        # Blade templates
├── routes/web.php          # Routes
├── tests/Feature/          # Feature tests
├── deploy/
│   ├── dockerfile          # Application image (test and production stages)
│   ├── deploy.conf         # Nginx configuration
│   ├── run                 # Container startup script
│   ├── compose.env         # Settings for Docker Compose
│   └── app/                # Kubernetes Deployment, Service, Secret and autoscaler
├── loadtest/login.js       # k6 load test
├── docker-compose.yml      # Local environment
└── mysql-deployment.yaml   # MySQL on Kubernetes
```

## Troubleshooting

| Problem | What to do |
|---|---|
| Port `8083` or `33065` is already in use | Change the left-hand number under `ports:` in `docker-compose.yml` |
| Pod shows `ImagePullBackOff` | Check the image name and tag in `deploy/app/deploy.yml`, and that you pushed it. For a private repository, create a pull secret named `regsecret` |
| `kubectl get hpa` shows `<unknown>` for CPU | Run `minikube addons enable metrics-server` and wait a minute |
| Pod stays in `Init:0/1` | It's waiting for the database. Check `kubectl get pods` and `kubectl logs deploy/laravel -c migrate` |
| Error 500 | Check the logs. Set `APP_DEBUG=true` temporarily for details |
| Password reset email never arrives | Expected with `MAIL_MAILER=log`. Find the reset link in the application logs |

## Before using this in production

This is a learning project. At a minimum:

- Replace the database password and `APP_KEY`. The values in this repository are public.
- Keep real secrets out of Git.
- Don't connect the application to MySQL as `root`.
- Put HTTPS in front of the app.
- Keep `APP_DEBUG=false`.
- Configure a real mail service.
