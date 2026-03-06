# Frontend  — PHP + CSV + Docker

This project implements **Front End ** using **plain PHP**, **HTML**, and **Chart.js**, served via **Apache in Docker**.

The frontend reads directly from the provided CSV files (`stock_identifiers.csv`, `stock_prices.csv`) and performs all calculations server-side.  
All pages **auto-refresh dynamically** when the user changes dates, stocks, or investment amount — there are **no submit/update buttons**, matching the assessment requirements.

---

## Tech Stack

- PHP 8.3 (Apache)
- HTML + minimal JavaScript
- Chart.js (via CDN)
- Docker & Docker Compose
- CSV files as the data source (no database, no backend API)

---

### ✅ Front End  #1 — Stock Performance Comparison

**What it does:**
- Allows the user to:
  - Pick a **start date** and **end date**
  - Select **two stocks** dynamically loaded from `stock_identifiers.csv`
- Computes:
  - Total return for each stock:
    ```
    return = (end_close - start_close) / start_close
    ```
  - Difference between the two returns
- Displays:
  - A comparison table
  - A **line chart** showing closing prices for both stocks across the selected date range
- Updates automatically when any input changes

---

### ✅ Front End  #2 — Portfolio Value Calculator

**What it does:**
- Allows the user to:
  - Pick a **start date** and **end date**
  - Select **any combination of stocks** (checkboxes)
  - Enter an **investment amount** (USD)
- Logic:
  - Investment amount is split **equally across selected stocks** on the start date
  - Shares purchased per stock:
    ```
    shares = (investment / number_of_stocks) / start_date_close
    ```
  - Portfolio value is calculated for every trading day in the range
- Displays:
  - Final portfolio value on the end date
  - A **line chart** showing total portfolio value over time
- Updates automatically when dates, stocks, or amount change

---


---

## How to Run (Docker)

From the frontend project directory:

```bash
docker compose up --build  

```


Then open your browser:

http://localhost:8000