import os, time, csv, smtplib
from email.message import EmailMessage
import mysql.connector

# connection details to MySQL
DB_HOST = os.getenv("DB_HOST", "mysql")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_USER = os.getenv("DB_USER", "root")
DB_PASSWORD = os.getenv("DB_PASSWORD", "rootpass")
DB_NAME = os.getenv("DB_NAME", "stocks")

OUTPUT_PATH = os.getenv("OUTPUT_PATH", "/app/output/monthly_avg_close.csv")

SMTP_HOST = os.getenv("SMTP_HOST", "mailhog")
SMTP_PORT = int(os.getenv("SMTP_PORT", "1025"))
FROM_EMAIL = os.getenv("FROM_EMAIL", "no-reply@example.com")
TO_EMAIL = os.getenv("TO_EMAIL", "test@example.com")
SUBJECT = os.getenv("SUBJECT", "Monthly average close prices")

QUERY = "SELECT symbol, `year_month`, avg_close FROM monthly_avg_close ORDER BY symbol, `year_month`"

def wait_for_mysql(timeout=120):
    end = time.time() + timeout
    while time.time() < end:
        try:
            c = mysql.connector.connect(
                host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASSWORD, database=DB_NAME
            )
            c.close()
            return
        except Exception:
            time.sleep(2)
    raise RuntimeError("MySQL not ready")

def export_csv():
    conn = mysql.connector.connect(
        host=DB_HOST, port=DB_PORT, user=DB_USER, password=DB_PASSWORD, database=DB_NAME
    )
    cur = conn.cursor()
    cur.execute(QUERY)
    rows = cur.fetchall()
    cur.close()
    conn.close()

    os.makedirs(os.path.dirname(OUTPUT_PATH), exist_ok=True)
    with open(OUTPUT_PATH, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["symbol", "year_month", "avg_close"])
        for r in rows:
            w.writerow(r)

    print(f"CSV written to {OUTPUT_PATH}")
    return len(rows)


def send_email(csv_path):
    if not os.path.exists(csv_path):
        raise FileNotFoundError(f"CSV file not found: {csv_path}")

    msg = EmailMessage()
    msg["From"] = FROM_EMAIL
    msg["To"] = TO_EMAIL
    msg["Subject"] = SUBJECT
    msg.set_content("Attached is the monthly average close CSV.")

    with open(csv_path, "rb") as f:
        data = f.read()

    msg.add_attachment(
        data,
        maintype="text",
        subtype="csv",
        filename="monthly_avg_close.csv"
    )

    with smtplib.SMTP(SMTP_HOST, SMTP_PORT) as smtp:
        smtp.send_message(msg)

def main():
    wait_for_mysql()
    n = export_csv()
    send_email(OUTPUT_PATH)
    print(f"Done: wrote {n} rows and emailed CSV")

if __name__ == "__main__":
    main()