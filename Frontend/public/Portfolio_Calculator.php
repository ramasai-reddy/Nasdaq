<?php
require_once __DIR__ . "/lib.php";

$ids = read_csv_assoc(__DIR__ . "/../data/stock_identifiers.csv");
$prices = read_csv_assoc(__DIR__ . "/../data/stock_prices.csv");

// Build symbol list dynamically
$symbols = [];
$symbolById = [];
$idBySymbol = [];
foreach ($ids as $r) {
  if (!isset($r["id_stock"], $r["symbol"])) continue;
  $sym = trim($r["symbol"]);
  $id  = trim($r["id_stock"]);
  if ($sym === "" || $id === "") continue;

  $symbols[$sym] = true;
  $symbolById[$id] = $sym;
  $idBySymbol[$sym] = $id;
}
$symbols = array_keys($symbols);
sort($symbols);

// Build lookup: closeByIdDate[id_stock][date] = close, and collect all dates
$closeByIdDate = [];
$allDatesAssoc = [];
foreach ($prices as $p) {
  if (!isset($p["id_stock"], $p["date"], $p["close"])) continue;
  $id = trim($p["id_stock"]);
  $d  = trim($p["date"]);
  if ($id === "" || $d === "") continue;

  $closeByIdDate[$id][$d] = to_float($p["close"]);
  $allDatesAssoc[$d] = true;
}
$allDates = array_keys($allDatesAssoc);
sort($allDates);

// Read inputs
$start    = $_GET["start"] ?? "";
$end      = $_GET["end"] ?? "";
$amountStr = $_GET["amount"] ?? "10000";   // keep raw string for displaying
$selected = $_GET["symbols"] ?? [];        // array from checkboxes

$amount = (float)$amountStr;

$error = "";
$finalValue = null;
$chart = ["labels" => [], "values" => []];

function dates_in_range(array $dates, string $start, string $end): array {
  return array_values(array_filter($dates, fn($d) => $d >= $start && $d <= $end));
}

// Defaults: if user opened page first time
if ($start === "" && count($allDates) > 0) $start = $allDates[0];
if ($end === "" && count($allDates) > 0) $end = $allDates[count($allDates)-1];
if (!is_array($selected)) $selected = [];

if ($start && $end) {
  if ($start > $end) {
    $error = "Start date must be <= End date.";
  } elseif ($amount <= 0) {
    $error = "Investment amount must be > 0.";
  } elseif (count($selected) === 0) {
    $error = "Select at least one stock.";
  } else {
    // Convert selected symbols -> ids
    $idsSelected = [];
    foreach ($selected as $s) {
      $s = trim($s);
      if (isset($idBySymbol[$s])) $idsSelected[$s] = $idBySymbol[$s];
    }

    if (count($idsSelected) === 0) {
      $error = "No valid symbols selected.";
    } else {
      // Need start prices for all selected
      foreach ($idsSelected as $sym => $id) {
        if (!isset($closeByIdDate[$id][$start])) {
          $error = "Missing close price for $sym on start date ($start). Pick another start date.";
          break;
        }
      }

      if ($error === "") {
        $rangeDates = dates_in_range($allDates, $start, $end);

        // Equal allocation
        $n = count($idsSelected);
        $perStock = $amount / $n;

        // shares[symbol] = perStock / close(start)
        $shares = [];
        foreach ($idsSelected as $sym => $id) {
          $startClose = $closeByIdDate[$id][$start];
          $shares[$sym] = $perStock / $startClose;
        }

        // Portfolio value series
        foreach ($rangeDates as $d) {
          $total = 0.0;

          foreach ($idsSelected as $sym => $id) {
            // only include if close exists that day
            if (isset($closeByIdDate[$id][$d])) {
              $total += $shares[$sym] * $closeByIdDate[$id][$d];
            }
          }

          $chart["labels"][] = $d;
          $chart["values"][] = round($total, 2);

          if ($d === $end) $finalValue = round($total, 2);
        }

        if ($finalValue === null) {
          $error = "No portfolio value could be calculated on end date ($end). Pick another end date.";
        }
      }
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Portfolio Calculator</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="font-family: system-ui; padding: 20px;">
  <h2>Portfolio Calculator </h2>

  <form id="a2form" method="get" style="display:flex; gap:18px; flex-wrap:wrap; align-items:flex-start;">
    <div>
      <label>Start date<br/>
        <select name="start">
          <?php foreach ($allDates as $d) { ?>
            <option value="<?=htmlspecialchars($d)?>" <?=($d===$start ? "selected" : "")?>><?=htmlspecialchars($d)?></option>
          <?php } ?>
        </select>
      </label>
    </div>

    <div>
      <label>End date<br/>
        <select name="end">
          <?php foreach ($allDates as $d) { ?>
            <option value="<?=htmlspecialchars($d)?>" <?=($d===$end ? "selected" : "")?>><?=htmlspecialchars($d)?></option>
          <?php } ?>
        </select>
      </label>
    </div>

    <div>
      <label>Investment amount ($)<br/>
        <input
          type="number"
          step="0.01"
          min="0"
          name="amount"
          value="<?=htmlspecialchars($amountStr)?>"
          style="width:160px;"
        >
      </label>
    </div>

    <div>
      <div><b>Stocks</b></div>
      <?php foreach ($symbols as $s) { ?>
        <label style="display:block;">
          <input
            type="checkbox"
            name="symbols[]"
            value="<?=htmlspecialchars($s)?>"
            <?=in_array($s, (array)$selected, true) ? "checked" : ""?>
          >
          <?=htmlspecialchars($s)?>
        </label>
      <?php } ?>
    </div>

    <div style="display:flex; gap:10px; align-items:flex-start;">
      <button type="button" onclick="window.location.href='index.php'">Back</button>
      <button type="button" onclick="window.location.href='Portfolio_Calculator.php'">Reset</button>
    </div>

    <noscript style="margin-left:12px;color:#666;">(Enable JavaScript to auto-update)</noscript>
  </form>

  <script>
    (function () {
      const form = document.getElementById("a2form");

      // Submit when dropdowns/checkboxes change
      form.querySelectorAll("select, input[type=checkbox]").forEach(el => {
        el.addEventListener("change", () => form.submit());
      });

      // For amount: submit when user finishes editing (change/blur)
      const amt = form.querySelector('input[name="amount"]');
      if (amt) {
        amt.addEventListener("change", () => form.submit());
        amt.addEventListener("blur", () => form.submit());
      }
    })();
  </script>

  <?php if ($error !== "") { ?>
    <p style="margin-top:14px;color:red;"><?=htmlspecialchars($error)?></p>
  <?php } ?>

  <?php if ($finalValue !== null) { ?>
    <div style="margin-top:18px;">
      <p><b>Final portfolio value on <?=htmlspecialchars($end)?>:</b> $<?=number_format($finalValue, 2)?></p>
    </div>

    <div style="margin-top:18px; max-width: 1000px;">
      <canvas id="portfolioChart"></canvas>
    </div>

    <script>
      const labels = <?=json_encode($chart["labels"])?>;
      const values = <?=json_encode($chart["values"])?>;

      new Chart(document.getElementById("portfolioChart"), {
        type: "line",
        data: {
          labels,
          datasets: [
            { label: "Portfolio value ($)", data: values }
          ]
        }
      });
    </script>
  <?php } else { ?>
    <p style="margin-top:14px;color:#666;">Pick start/end dates, stocks, and amount to calculate.</p>
  <?php } ?>
</body>
</html>