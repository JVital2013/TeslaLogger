# Docker Setup
This TeslaLogger fork is designed for use with Fleet Telemetry. A decent write-up is here, although it needs modified for use with Docker: https://blog.enumc.com/setting-up-teslalogger-with-a-self-hosted-telemetry-server/

```
mkdir backup
mkdir mysql
mkdir invoices
chmod 777 backup
chmod 777 mysql
chmod 777 invoices
wget https://raw.githubusercontent.com/JVital2013/TeslaLogger/refs/heads/vitality/docker-compose.yml -O docker-compose.yml
```

Bring it up:
```
docker compose up -d
```

