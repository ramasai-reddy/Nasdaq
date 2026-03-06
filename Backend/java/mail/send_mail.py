import os
import smtplib
from email.message import EmailMessage

SMTP_HOST = os.getenv("SMTP_HOST", "mailhog")
SMTP_PORT = int(os.getenv("SMTP_PORT", "1025"))
FROM_EMAIL = os.getenv("FROM_EMAIL", "no-reply@example.com")
TO_EMAIL = os.getenv("TO_EMAIL", "test@example.com")

FILES = [
    "/out/7day.csv",
    "/out/14day.csv",
    "/out/30day.csv",
]

msg = EmailMessage()
msg["From"] = FROM_EMAIL
msg["To"] = TO_EMAIL
msg["Subject"] = "Stock Performance Report — 7 / 14 / 30 Trading Days"
msg.set_content(" Attached are stock performance reports generated from stock_prices.csv , Trading days are inferred from the dataset.")

for path in FILES:
    if not os.path.exists(path):
        raise FileNotFoundError(f"Missing file: {path}")
    with open(path, "rb") as f:
        msg.add_attachment(f.read(), maintype="text", subtype="csv", filename=os.path.basename(path))

with smtplib.SMTP(SMTP_HOST, SMTP_PORT) as s:
    s.send_message(msg)

print("Email sent (check MailHog at http://localhost:8025)")