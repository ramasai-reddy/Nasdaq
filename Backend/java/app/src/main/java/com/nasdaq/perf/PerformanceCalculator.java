package com.nasdaq.perf;

import org.apache.commons.csv.CSVFormat;
import org.apache.commons.csv.CSVParser;
import org.apache.commons.csv.CSVPrinter;
import org.apache.commons.csv.CSVRecord;

import java.io.BufferedWriter;
import java.io.IOException;
import java.io.Reader;
import java.nio.file.Files;
import java.nio.file.Path;
import java.time.LocalDate;
import java.time.format.DateTimeFormatter;
import java.util.*;
import java.util.stream.Collectors;

/**
 * Reads stock_prices.csv and stock_identifiers.csv, then computes N-trading-day performance:
 * performance = (close_today / close_N_days_ago) - 1
 *
 * Trading days are inferred from the dataset ordering itself:
 * - We only step back across available rows per symbol (so weekends/holidays are naturally excluded).
 *
 * Usage:
 *   java -jar performance-calculator.jar --prices /data/stock_prices.csv --identifiers /data/stock_identifiers.csv --days 7 --out /output/7day.csv
 *
 * You can run it multiple times for 7/14/30 days.
 */
public class PerformanceCalculator {

    private static final DateTimeFormatter DATE_FMT = DateTimeFormatter.ofPattern("yyyy-MM-dd");

    static class PriceRow {
        String idStock;
        double close;
        LocalDate date;
        PriceRow(String idStock, double close, LocalDate date) {
            this.idStock = idStock;
            this.close = close;
            this.date = date;
        }
    }

    public static void main(String[] args) throws Exception {
        Map<String, String> argMap = parseArgs(args);

        String pricesPath = must(argMap, "prices");
        String identifiersPath = must(argMap, "identifiers");
        int days = Integer.parseInt(must(argMap, "days"));
        String outPath = must(argMap, "out");

        Map<String, String> idToSymbol = loadIdentifiers(Path.of(identifiersPath));
        Map<String, List<PriceRow>> pricesById = loadPrices(Path.of(pricesPath));

        // Compute and write
        writePerformanceCsv(Path.of(outPath), days, idToSymbol, pricesById);
        System.out.println("Wrote " + outPath);
    }

    private static Map<String, String> parseArgs(String[] args) {
        Map<String, String> m = new HashMap<>();
        for (int i = 0; i < args.length; i++) {
            String a = args[i];
            if (a.startsWith("--") && i + 1 < args.length) {
                m.put(a.substring(2), args[i + 1]);
                i++;
            }
        }
        return m;
    }

    private static String must(Map<String, String> m, String k) {
        if (!m.containsKey(k) || m.get(k) == null || m.get(k).isBlank()) {
            throw new IllegalArgumentException("Missing required argument: --" + k);
        }
        return m.get(k);
    }

    private static Map<String, String> loadIdentifiers(Path identifiersCsv) throws IOException {
        try (Reader reader = Files.newBufferedReader(identifiersCsv);
             CSVParser parser = CSVFormat.DEFAULT
                     .builder()
                     .setHeader()
                     .setSkipHeaderRecord(true)
                     .build()
                     .parse(reader)) {

            Map<String, String> idToSymbol = new HashMap<>();
            for (CSVRecord r : parser) {
                String id = r.get("id_stock");
                String symbol = r.get("symbol");
                idToSymbol.put(id, symbol);
            }
            return idToSymbol;
        }
    }

    private static Map<String, List<PriceRow>> loadPrices(Path pricesCsv) throws IOException {
        try (Reader reader = Files.newBufferedReader(pricesCsv);
             CSVParser parser = CSVFormat.DEFAULT
                     .builder()
                     .setHeader()
                     .setSkipHeaderRecord(true)
                     .build()
                     .parse(reader)) {

            Map<String, List<PriceRow>> map = new HashMap<>();
            for (CSVRecord r : parser) {
                String id = r.get("id_stock");
                double close = Double.parseDouble(r.get("close"));
                LocalDate date = LocalDate.parse(r.get("date"), DATE_FMT);
                map.computeIfAbsent(id, k -> new ArrayList<>()).add(new PriceRow(id, close, date));
            }

            // Ensure sorted by date ascending
            for (List<PriceRow> rows : map.values()) {
                rows.sort(Comparator.comparing(pr -> pr.date));
            }
            return map;
        }
    }

    private static void writePerformanceCsv(Path out, int days,
                                            Map<String, String> idToSymbol,
                                            Map<String, List<PriceRow>> pricesById) throws IOException {

        Files.createDirectories(out.toAbsolutePath().getParent());

        try (BufferedWriter writer = Files.newBufferedWriter(out);
             CSVPrinter printer = new CSVPrinter(writer, CSVFormat.DEFAULT
                     .builder()
                     .setHeader("date", "symbol", "close", "close_" + days + "d_ago", "performance")
                     .build())) {

            // Deterministic output order by symbol then date
            List<String> idsSorted = pricesById.keySet().stream()
                    .sorted(Comparator.comparing(id -> idToSymbol.getOrDefault(id, id)))
                    .collect(Collectors.toList());

            for (String id : idsSorted) {
                String symbol = idToSymbol.getOrDefault(id, id);
                List<PriceRow> rows = pricesById.get(id);
                for (int i = 0; i < rows.size(); i++) {
                    PriceRow today = rows.get(i);
                    if (i - days < 0) {
                        continue; // not enough history yet
                    }
                    PriceRow past = rows.get(i - days);
                    double perf = (today.close / past.close) - 1.0;

                    printer.printRecord(
                            today.date.format(DATE_FMT),
                            symbol,
                            String.format(Locale.US, "%.6f", today.close),
                            String.format(Locale.US, "%.6f", past.close),
                            String.format(Locale.US, "%.10f", perf)
                    );
                }
            }
        }
    }
}
