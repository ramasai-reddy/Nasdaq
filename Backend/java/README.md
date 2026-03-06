# Backend  — Java Performance Calculator + Email


## Overview

This project implements **Backend ** using **Java 17**, **Docker**, and **Docker Compose**.

It calculates **N-trading-day performance** for each stock symbol based on historical price data and automatically **emails the generated CSV reports using MailHog**.

 MailHog is part of the Docker stack and is always used for email delivery during execution.



## What this does
- Builds a Java 17 app in Docker (Maven inside container)
- Computes N-trading-day performance per symbol:
  - performance = (close_today / close_N_trading_days_ago) - 1
  - Trading days are inferred directly from the dataset  
(missing calendar days are naturally skipped)
- Generates CSV outputs:
- `output/7day.csv`
- `output/14day.csv`
- `output/30day.csv`
- Sends all generated CSV files via **MailHog SMTP**
- Provides a web UI to view sent emails


## Run
```bash
cd java
docker compose up --build
```

Outputs will be in:
- `./output/`

## Run the Java program manually (outside Docker)
```bash
mvn -q -f app/pom.xml -DskipTests package
java -jar app/target/performance-calculator.jar \
  --prices data/stock_prices.csv \
  --identifiers data/stock_identifiers.csv \
  --days 7 \
  --out output/7day.csv
```

##  Email Configuration (MailHog)

- MailHog does not require authentication.
- URL : http://localhost:8025/
