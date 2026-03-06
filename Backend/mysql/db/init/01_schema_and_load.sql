DROP TABLE IF EXISTS stock_prices;
DROP TABLE IF EXISTS stock_prices_staging;
DROP TABLE IF EXISTS stock_identifiers;

CREATE TABLE stock_identifiers (
  id_stock VARCHAR(32) NOT NULL,
  name     VARCHAR(255) NULL,
  symbol   VARCHAR(100) NULL,
  PRIMARY KEY (id_stock)
);

-- Stage prices as TEXT so MySQL doesn't choke on "5,996.66"
CREATE TABLE stock_prices_staging (
  id_stock  VARCHAR(32) NOT NULL,
  high_str  VARCHAR(64) NULL,
  low_str   VARCHAR(64) NULL,
  close_str VARCHAR(64) NULL,
  date_str  VARCHAR(32) NULL
);

CREATE TABLE stock_prices (
  id_stock VARCHAR(32) NOT NULL,
  high     DECIMAL(18,6) NULL,
  low      DECIMAL(18,6) NULL,
  close    DECIMAL(18,6) NULL,
  date     DATE NULL,
  INDEX idx_prices_stock_date (id_stock, date)
);

-- Staging 
LOAD DATA INFILE '/var/lib/mysql-files/stock_identifiers.csv'
  INTO TABLE stock_identifiers
  FIELDS TERMINATED BY ',' ENCLOSED BY '"' ESCAPED BY '\\'
  LINES TERMINATED BY '\r\n'
  IGNORE 1 LINES
  (id_stock, name, symbol);

LOAD DATA INFILE '/var/lib/mysql-files/stock_prices.csv'
  INTO TABLE stock_prices_staging
  FIELDS TERMINATED BY ',' ENCLOSED BY '"' ESCAPED BY '\\'
  LINES TERMINATED BY '\r\n'
  IGNORE 1 LINES
  (id_stock, high_str, low_str, close_str, date_str);

-- Insert only valid rows; strip thousand separators before casting
INSERT INTO stock_prices (id_stock, high, low, close, date)
SELECT
  id_stock,
  CAST(REPLACE(high_str,  ',', '') AS DECIMAL(18,6))  AS high,
  CAST(REPLACE(low_str,   ',', '') AS DECIMAL(18,6))  AS low,
  CAST(REPLACE(close_str, ',', '') AS DECIMAL(18,6))  AS close,
  STR_TO_DATE(date_str, '%Y-%m-%d')                   AS date
FROM stock_prices_staging
WHERE date_str IS NOT NULL
  AND date_str <> ''
  AND STR_TO_DATE(date_str, '%Y-%m-%d') IS NOT NULL;

DROP VIEW IF EXISTS monthly_avg_close;

CREATE VIEW monthly_avg_close AS
SELECT
  si.symbol AS symbol,
  DATE_FORMAT(sp.date, '%Y-%m') AS `year_month`,
  AVG(sp.close) AS avg_close
FROM stock_prices sp
JOIN stock_identifiers si ON si.id_stock = sp.id_stock
GROUP BY si.symbol, DATE_FORMAT(sp.date, '%Y-%m')
ORDER BY si.symbol, `year_month`;
