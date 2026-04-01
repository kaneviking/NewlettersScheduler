# Newsletter Scheduler

## � Run with Docker (First Time)

1. Ensure `.env` exists with database credentials:

```dotenv
DB_HOST=db
DB_PORT=3306
DB_NAME=om3g4t3c_devtest
DB_USER=om3g4t3c_user0ne
DB_PASS=z4F4fyTz4F4rUT8Lmu
DB_ROOT_PASS=z4F4fyTz4F4rUT8Lmu
```

2. Start containers:

```bash
docker compose up -d --build
```

3. Wait for MySQL to be healthy:

```bash
docker-compose ps
```

(Look for `db` service status: `healthy`)

4. Open browser and visit:

```
http://localhost:8080/index.php
```
