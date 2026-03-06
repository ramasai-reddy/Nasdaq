-- Monthly average close by symbol (year-month and month abbreviation).
SELECT
  si.symbol                           AS symbol,
  DATE_FORMAT(sp.date, '%Y-%m')       AS year_month,
  UPPER(DATE_FORMAT(sp.date, '%b'))   AS month,
  ROUND(AVG(sp.close), 6)             AS avg_close
FROM stock_prices sp
JOIN stock_identifiers si
  ON si.id_stock = sp.id_stock
GROUP BY si.symbol, DATE_FORMAT(sp.date, '%Y-%m'), DATE_FORMAT(sp.date, '%b')
ORDER BY si.symbol, year_month;
