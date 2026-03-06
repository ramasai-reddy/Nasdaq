<?php

function read_csv_assoc(string $path): array {
    $rows = [];
    if (!file_exists($path)) return $rows;

    $fh = fopen($path, "r");

    // Explicit escape param for PHP 8.4+ (prevents Deprecated warnings)
    $header = fgetcsv($fh, 0, ",", '"', "\\");

    while (($line = fgetcsv($fh, 0, ",", '"', "\\")) !== false) {
        // Skip empty lines
        if (count($line) === 1 && trim($line[0]) === "") continue;
        $rows[] = array_combine($header, $line);
    }

    fclose($fh);
    return $rows;
}

function to_float(string $v): float {
    return (float) str_replace(",", "", $v);
}

function get_unique_dates(array $prices): array {
    $dates = array_unique(array_column($prices, "date"));
    sort($dates);
    return $dates;
}