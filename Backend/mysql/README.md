# Backend  — MySQL + Monthly Averages + MailHog Email

## Overview

This project demonstrates a containerized backend pipeline that:

- Runs **MySQL in Docker**
- Loads CSV market data into MySQL tables
- Calculates **monthly average closing prices per stock**
- Exports the results as a CSV file
- **Emails the CSV using MailHog (local SMTP)**

Email delivery is **mandatory** and handled via **MailHog**, which is included in the Docker Compose setup.

---

## What This Project Does

### 1. MySQL Container
- Starts a MySQL database
- Creates the database `stocks`
- Creates tables:
  - `stock_identifiers`
  - `stock_prices`
- Loads data from:
  - `stock_identifiers.csv`
  - `stock_prices.csv`

### 2. Processing / Job Container
- Queries MySQL to compute:
  - **Average monthly closing price per stock symbol**
- Writes output to:
  ```text
  ./output/monthly_average_prices.csv

### 3. Email Configuration (MailHog)

- MailHog does not require authentication.
- URL : http://localhost:8025/

### Docker commands to run:

```bash

docker compose down -v
docker compose up --build

```
