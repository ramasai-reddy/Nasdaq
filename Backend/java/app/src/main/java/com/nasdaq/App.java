package com.nasdaq;

import org.apache.commons.csv.CSVFormat;
import org.apache.commons.csv.CSVParser;
import org.apache.commons.csv.CSVRecord;

import java.io.*;
import java.nio.file.*;
import java.time.LocalDate;
import java.util.*;

public class App {

    static class PricePoint {
        LocalDate date;
        double close;
        PricePoint(LocalDate d, double c) { date = d; close = c; }
    }

    public static void main(String[] args) throws Exception {
        Map<String, String> params = parseArgs(args);

        String inputPath = params.getOrDefault("--input", "");
        String daysStr = params.getOrDefault("--days", "7,14,30");
        String outDir = params.getOrDefault("--out", "./output");

        if (inputPath.isBlank()) {
            System.out.println("Usage: java -jar app.jar --input <path-to-stock_prices.csv> --days 7,14,30 --out <output-dir>");
            System.exit(1);
        }

        List<Integer> intervals = new ArrayList<>();
        for (String s : daysStr.split(",")) intervals.add(Integer.parseInt(s.trim()));

        Map<String, List<PricePoint>> pricesBySymbol = loadPrices(inputPath);

        Files.createDirectories(Paths.get(outDir));

        for (int n : intervals) {
            String outFile = Paths.get(outDir, n + "day.csv").toString();
            writePerformanceCsv(pricesBySymbol, n, outFile);
            System.out.println("Wrote: " + outFile);
        }
    }

    // --input X --days 7,14,30 --out Y
    static Map<String, String> parseArgs(String[] args) {
        Map<String, String> map = new HashMap<>();
        for (int i = 0; i < args.length - 1; i += 2) {
            map.put(args[i], args[i + 1]);
        }
        return map;
    }

    static Map<String, List<PricePoint>> loadPrices(String inputPath) throws Exception {
        Map<String, List<PricePoint>> map = new HashMap<>();

        try (Reader reader = Files.newBufferedReader(Paths.get(inputPath));
             CSVParser parser = CSVFormat.DEFAULT
                     .builder()
                     .setHeader()
                     .setSkipHeaderRecord(true)
                     .build()
                     .parse(reader)) {

            for (CSVRecord r : parser) {
                // Expected headers: id_stock, high, low, close, date
                String id = r.get("id_stock").trim().replace(",","");
                String closeStr = r.get("close").trim();
                String dateStr = r.get("date").trim();

                if (id.isEmpty() || closeStr.isEmpty() || dateStr.isEmpty()) continue;

                // Remove thousand separators if present
                double close = Double.parseDouble(closeStr.replace(",", ""));
                LocalDate date = LocalDate.parse(dateStr);

                // id_stock in this dataset maps 1:1 to symbol via identifiers file,
                // but assessment #1 only says pass stock_prices.csv.
                // Many datasets put symbol directly. If yours uses id_stock only,
                // we’ll keep id_stock as the key and you can join later if needed.
                map.computeIfAbsent(id, k -> new ArrayList<>()).add(new PricePoint(date, close));
            }
        }

        // Sort by date per security
        for (var e : map.entrySet()) {
            e.getValue().sort(Comparator.comparing(pp -> pp.date));
        }

        return map;
    }

    static void writePerformanceCsv(Map<String, List<PricePoint>> pricesBySymbol, int n, String outFile) throws Exception {
        try (PrintWriter pw = new PrintWriter(new FileWriter(outFile))) {
            pw.println("security,date,interval_days,close,base_close,performance");

            for (var entry : pricesBySymbol.entrySet()) {
                String security = entry.getKey();
                List<PricePoint> list = entry.getValue();

                for (int i = 0; i < list.size(); i++) {
                    if (i - n < 0) continue; // not enough prior trading days

                    PricePoint today = list.get(i);
                    PricePoint base = list.get(i - n);

                    double perf = (today.close - base.close) / base.close; // fraction (e.g., 0.023)
                    pw.printf(Locale.US,
                            "%s,%s,%d,%.6f,%.6f,%.8f%n",
                            security, today.date, n, today.close, base.close, perf
                    );
                }
            }
        }
    }
}