<?php

require_once __DIR__ . '/src/SubscriberRotator.php';

// Set Cambodia timezone for date/time formatting
date_default_timezone_set('Asia/Phnom_Penh');

if (ob_get_level()) {
    ob_end_clean();
}

$batchSize = 5;
$rotator   = new SubscriberRotator($batchSize);


$rotator->loadAndBucket();

$providerCounts = $rotator->getProviderCounts();
$totalLoaded    = $rotator->getTotalLoaded();
$skipped        = $rotator->getSkippedCount();

$providerColours = [
    'hotmail'    => '#0078d4',
    'gmail'      => '#ea4335',
    'yahoo'      => '#6001d2',
    'apple'      => '#555555',
    'aol'        => '#ff0b00',
    'protonmail' => '#8a4af3',
    'tuta'       => '#c03d2f',
    'gmx'        => '#1e6fd9',
    'seznam'     => '#cc0000',
];

function providerColour(string $provider, array $map): string {
    $key = str_starts_with($provider, 'other_') ? 'other' : $provider;
    return $map[$key] ?? '#888888';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Subscribers Output</title>
    <link rel="stylesheet" href="styles.css"/>
</head>
<body>

<h1>SUBSCRIBERS OUTPUT</h1>
<p class="subtitle">Batch size: <?= $batchSize ?> &nbsp;|&nbsp; Total subscribers: <?= $totalLoaded ?> &nbsp;|&nbsp; Skipped (invalid): <?= $skipped ?></p>

<?php


$batchCount  = 0;
$sentCount   = 0;
$totalBatches = (int) ceil($totalLoaded / $batchSize);

foreach ($rotator->generateBatches() as $batchNumber => $batch) {
    $batchCount++;
    $sentCount  += count($batch);
    $isPartial   = count($batch) < $batchSize;
    $timestamp   = date('H:i:s') . ' &mdash; ' . date('d/m/Y');
    $progress    = $totalLoaded > 0 ? round(($sentCount / $totalLoaded) * 100) : 100;

    echo '<div class="batch">';

    // Batch header
    echo '<div class="batch-header">';
    echo   '<span class="batch-number">Batch #' . $batchNumber;
    if ($isPartial) {
        echo '<span class="partial-note">(partial — end of list)</span>';
    }
    echo   '</span>';
    echo   '<span class="batch-time">' . $timestamp . '</span>';
    echo '</div>';

    // Subscriber rows
    foreach ($batch as $sub) {
        $provider = $sub['provider'];
        $colour   = providerColour($provider, $providerColours);

        echo '<div class="subscriber">';
        echo   '<span class="sub-id">#' . (int)$sub['id'] . '</span>';
        echo   '<span class="sub-name">' . htmlspecialchars($sub['username'] ?? '—') . '</span>';
        echo   '<span class="sub-email">' . htmlspecialchars($sub['email']) . '</span>';
        echo   '<span class="provider-badge" style="background:' . $colour . '">'
                    . htmlspecialchars($provider) . '</span>';
        echo '</div>';
    }

    echo '</div>';


    // Flush to browser NOW so the user sees each batch appear live
    if (ob_get_level() > 0) {
        ob_flush();
    }
    flush();

    // 5-second pause between batches (as per task spec)
    sleep(5);
}

?>

<!-- Done -->
<div class="done-panel">
    ✅ &nbsp;Complete — <strong><?= $sentCount ?></strong> subscribers sent
    across <strong><?= $batchCount ?></strong> batches.
</div>

<script>
    document.getElementById("progressBar").style.width = "100%";
</script>

</body>
</html>
