<?php
require_once __DIR__ . "/lib.php";

$ids = read_csv_assoc(__DIR__ . "/../data/stock_identifiers.csv");
$prices = read_csv_assoc(__DIR__ . "/../data/stock_prices.csv");

$symbols = [];
$symbolById = [];
$idBySymbol = [];

foreach ($ids as $r) {
    if (!isset($r["id_stock"], $r["symbol"])) continue;
    $symbols[] = $r["symbol"];
    $symbolById[$r["id_stock"]] = $r["symbol"];
    $idBySymbol[$r["symbol"]] = $r["id_stock"];
}
sort($symbols);


// Unique dates in dataset
$dates = get_unique_dates($prices);

// Read inputs
$start = $_GET["start"] ?? "";
$end   = $_GET["end"] ?? "";
$a     = $_GET["a"] ?? ($symbols[0] ?? "");
$b     = $_GET["b"] ?? ($symbols[1] ?? "");

$error = "";
$result = null;

// Only compute if inputs are valid
if ($start !== "" && $end !== "") {
  if ($start > $end) {
    $error = "Start date must be <= End date.";
  } else {
    $idA = $idBySymbol[$a] ?? null;
    $idB = $idBySymbol[$b] ?? null;

    if (!$idA || !$idB) {
      $error = "Symbols not found in identifiers CSV.";
    } else {
      // Filter range once
      $range = array_filter($prices, function ($p) use ($start, $end) {
        return isset($p["date"]) && $p["date"] >= $start && $p["date"] <= $end;
      });

      // Build date->close series for each symbol
      $seriesA = [];
      $seriesB = [];
      foreach ($range as $p) {
        if (!isset($p["id_stock"], $p["date"], $p["close"])) continue;
        if ($p["id_stock"] == $idA) $seriesA[$p["date"]] = to_float($p["close"]);
        if ($p["id_stock"] == $idB) $seriesB[$p["date"]] = to_float($p["close"]);
      }

      ksort($seriesA);
      ksort($seriesB);

      if (count($seriesA) < 2 || count($seriesB) < 2) {
        $error = "Not enough data for the selected range (pick a wider range).";
      } else {
        $aVals = array_values($seriesA);
        $bVals = array_values($seriesB);

        $aStart = $aVals[0];
        $aEnd   = $aVals[count($aVals) - 1];
        $bStart = $bVals[0];
        $bEnd   = $bVals[count($bVals) - 1];

        // Return = (end - start) / start
        $retA = ($aEnd - $aStart) / $aStart;
        $retB = ($bEnd - $bStart) / $bStart;
        $diff = $retA - $retB;

        // Chart data: union of dates (outer join)
        $allDates = array_unique(array_merge(array_keys($seriesA), array_keys($seriesB)));
        sort($allDates);

        $chartLabels = $allDates;
        $chartA = [];
        $chartB = [];
        foreach ($allDates as $d) {
          $chartA[] = $seriesA[$d] ?? null;
          $chartB[] = $seriesB[$d] ?? null;
        }

        $result = [
          "retA" => $retA,
          "retB" => $retB,
          "diff" => $diff,
          "labels" => $chartLabels,
          "aSeries" => $chartA,
          "bSeries" => $chartB,
        ];
      }
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Stock Values</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="font-family: system-ui; padding: 20px;">
  <h2>Stock Values</h2>

  <form id="a1form" method="get" style="display:flex; gap:12px; flex-wrap:wrap; align-items:end;">
    <label>
      Start date<br/>
      <select name="start">
        <option value="">--select--</option>
        <?php foreach ($dates as $d) { ?>
          <option value="<?=htmlspecialchars($d)?>" <?=($d===$start ? "selected" : "")?>><?=htmlspecialchars($d)?></option>
        <?php } ?>
      </select>
    </label>

    <label>
      End date<br/>
      <select name="end">
        <option value="">--select--</option>
        <?php foreach ($dates as $d) { ?>
          <option value="<?=htmlspecialchars($d)?>" <?=($d===$end ? "selected" : "")?>><?=htmlspecialchars($d)?></option>
        <?php } ?>
      </select>
    </label>

    <label>
      Stock A<br/>
      <select name="a">
        <?php foreach ($symbols as $s) { ?>
          <option value="<?=htmlspecialchars($s)?>" <?=($s===$a?"selected":"")?>>
            <?=htmlspecialchars($s)?>
          </option>
        <?php } ?>
      </select>
    </label>

    <label>
      Stock B<br/>
      <select name="b">
        <?php foreach ($symbols as $s) { ?>
          <option value="<?=htmlspecialchars($s)?>" <?=($s===$b?"selected":"")?>>
            <?=htmlspecialchars($s)?>
          </option>
        <?php } ?>
      </select>
    </label>

    <div style="display:flex; gap:10px; align-items:end;">
      <button type="button" onclick="window.location.href='index.php'">Back</button>
      <button type="button" onclick="window.location.href='Stock_Values.php'">Reset</button>
    </div>

    <noscript style="margin-left:12px;color:#666;">(Enable JavaScript to auto-update)</noscript>
  </form>

  <script>
    (function () {
      const form = document.getElementById("a1form");
      form.querySelectorAll("select").forEach(el => {
        el.addEventListener("change", () => form.submit());
      });
    })();
  </script>

  <?php if ($error !== "") { ?>
    <p style="margin-top:14px;color:red;"><?=htmlspecialchars($error)?></p>
  <?php } ?>

  <?php if ($result !== null) { ?>
    <table border="1" cellpadding="8" style="margin-top:18px;border-collapse:collapse;">
      <tr><th>Stock</th><th>Return</th></tr>
      <tr><td><?=htmlspecialchars($a)?></td><td><?=number_format($result["retA"]*100, 3)?>%</td></tr>
      <tr><td><?=htmlspecialchars($b)?></td><td><?=number_format($result["retB"]*100, 3)?>%</td></tr>
      <tr><td><b>Difference (A - B)</b></td><td><b><?=number_format($result["diff"]*100, 3)?>%</b></td></tr>
    </table>

    <div style="margin-top:22px; max-width: 1000px;">
      <canvas id="chart"></canvas>
    </div>

    <script>
      const labels = <?=json_encode($result["labels"])?>;
      const dataA  = <?=json_encode($result["aSeries"])?>;
      const dataB  = <?=json_encode($result["bSeries"])?>;

      new Chart(document.getElementById("chart"), {
        type: "line",
        data: {
          labels,
          datasets: [
            { label: <?=json_encode($a)?>, data: dataA },
            { label: <?=json_encode($b)?>, data: dataB }
          ]
        }
      });
    </script>
  <?php } else { ?>
    <p style="margin-top:14px;color:#666;">Pick start/end dates and stocks to calculate.</p>
  <?php } ?>
</body>
</html>