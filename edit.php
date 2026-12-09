<?php
require_once 'config.php';

function isValidCalendarDate(string $value): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) { return false; }
    $parts = explode('-', $value);
    return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
}

$errors = [];
$record = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id !== false && $id !== null && $id > 0) {
        $check = $pdo->prepare('SELECT id FROM rentals WHERE id = :id');
        $check->execute([':id' => $id]);
        if ($check->fetch() !== false) {
            $customer_name = trim((string)($_POST['customer_name'] ?? ''));
            $vehicle_plate = trim((string)($_POST['vehicle_plate'] ?? ''));
            $rental_start = trim((string)($_POST['rental_start'] ?? ''));
            $return_date = trim((string)($_POST['return_date'] ?? ''));

            if ($customer_name === '') { $errors[] = 'Customer name is required.'; }
            elseif (mb_strlen($customer_name) > 100) { $errors[] = 'Customer name must not exceed 100 characters.'; }
            if ($vehicle_plate === '') { $errors[] = 'Vehicle plate is required.'; }
            elseif (mb_strlen($vehicle_plate) > 20) { $errors[] = 'Vehicle plate must not exceed 20 characters.'; }

            $startValid = isValidCalendarDate($rental_start);
            $returnValid = isValidCalendarDate($return_date);
            if (!$startValid) { $errors[] = 'Rental start must be a valid YYYY-MM-DD date.'; }
            if (!$returnValid) { $errors[] = 'Return date must be a valid YYYY-MM-DD date.'; }
            if ($startValid && $returnValid && $return_date <= $rental_start) {
                $errors[] = 'Return date must be strictly later than rental start.';
            }

            $record = ['id' => $id, 'customer_name' => $customer_name, 'vehicle_plate' => $vehicle_plate, 'rental_start' => $rental_start, 'return_date' => $return_date];
            if (empty($errors)) {
                $update = $pdo->prepare('UPDATE rentals SET customer_name = :customer_name, vehicle_plate = :vehicle_plate, rental_start = :rental_start, return_date = :return_date WHERE id = :id');
                $update->execute([
                    ':customer_name' => $customer_name,
                    ':vehicle_plate' => $vehicle_plate,
                    ':rental_start' => $rental_start,
                    ':return_date' => $return_date,
                    ':id' => $id,
                ]);
                header('Location: index.php');
                exit;
            }
        }
    }
} else {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id !== false && $id !== null && $id > 0) {
        $stmt = $pdo->prepare('SELECT id, customer_name, vehicle_plate, rental_start, return_date FROM rentals WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $found = $stmt->fetch();
        if ($found !== false) { $record = $found; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Rental</title>
    <link rel="icon" type="image/svg+xml" href="../../assets/images/amerilFavicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Figtree:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* Courtside Sky Blueprint Theme (Embedded for strict 8-file layout) */
        :root {
            --skyCanvas: #E8F4FE;
            --iceSurface: #F7FBFF;
            --frostTint: #D7ECFD;
            --borderSky: #BCDCF7;
            --midnightDeep: #091A2F;
            --skyPrimary: #0284C7;
            --skyDeep: #0369A1;
            --indigoAccent: #4F46E5;
            --slateNavy: #091A2F;
            --slateMuted: #496686;
            --dangerRed: #B91C1C;
            --dangerSoft: #FEE2E2;
            --okGreen: #0F6B43;
            --okSoft: #DCFCE7;
            --easeSmooth: cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--skyCanvas);
            color: var(--slateNavy);
            font-family: 'Figtree', system-ui, -apple-system, sans-serif;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        .appShell {
            max-width: 1040px;
            margin: 0 auto;
            padding: 28px 20px 56px;
        }
        .topBar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: var(--midnightDeep);
            color: #FFFFFF;
            border-bottom: 3px solid #38BDF8;
            padding: 18px 22px;
            margin-bottom: 22px;
        }
        .brandTitle {
            margin: 0;
            font-family: 'Barlow Condensed', system-ui, sans-serif;
            font-size: 1.75rem;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #FFFFFF;
        }
        .dbBadge {
            display: inline-block;
            margin-top: 3px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.78rem;
            color: #7DD3FC;
        }
        .actionRow {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .btnPrimary, .btnSecondary, .btnDanger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 150ms var(--easeSmooth), border-color 150ms var(--easeSmooth), transform 120ms var(--easeSmooth);
        }
        .btnPrimary { background: #38BDF8; color: var(--midnightDeep); }
        .btnPrimary:hover { background: #7DD3FC; }
        .topBar .btnSecondary { background: transparent; color: #EDF6FF; border-color: rgba(125, 211, 252, 0.45); }
        .topBar .btnSecondary:hover { background: rgba(56, 189, 248, 0.16); }
        .panelCard .btnPrimary { background: var(--midnightDeep); color: #FFFFFF; }
        .panelCard .btnPrimary:hover { background: var(--indigoAccent); }
        .panelCard .btnSecondary { background: var(--iceSurface); color: var(--slateNavy); border-color: var(--borderSky); }
        .panelCard .btnSecondary:hover { background: var(--frostTint); border-color: var(--skyPrimary); }
        .btnDanger { background: var(--dangerRed); color: #FFFFFF; }
        .btnDanger:hover { background: #991B1B; }
        .btnPrimary:active, .btnSecondary:active, .btnDanger:active { transform: scale(0.97); }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 3px solid #38BDF8;
            outline-offset: 2px;
        }
        .panelCard {
            background: var(--iceSurface);
            border: 1px solid var(--borderSky);
            border-left: 4px solid var(--skyPrimary);
            padding: 24px;
        }
        .tableWrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
            font-variant-numeric: tabular-nums;
        }
        th, td {
            text-align: left;
            padding: 12px 14px;
            border-bottom: 1px solid var(--borderSky);
        }
        thead th {
            background: var(--frostTint);
            color: var(--slateNavy);
            font-weight: 700;
            font-size: 0.85rem;
        }
        tbody tr:hover { background: #FFFFFF; }
        .rowLinks { display: flex; flex-wrap: wrap; gap: 8px; }
        .rowLink {
            color: var(--skyDeep);
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 4px;
            background: var(--frostTint);
        }
        .rowLink:hover { background: var(--midnightDeep); color: #FFFFFF; }
        .rowLinkDelete { color: var(--dangerRed); background: var(--dangerSoft); }
        .rowLinkDelete:hover { background: #FECACA; color: #991B1B; }
        .statusTag {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .statusActive { background: var(--okSoft); color: var(--okGreen); }
        .statusMuted { background: var(--frostTint); color: var(--slateMuted); }
        .formGrid { display: grid; gap: 16px; max-width: 620px; }
        .fieldGroup label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: var(--slateNavy);
        }
        .fieldGroup input, .fieldGroup select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--borderSky);
            border-radius: 4px;
            font: inherit;
            color: var(--slateNavy);
            background: #FFFFFF;
        }
        .fieldHint { margin: 5px 0 0; font-size: 0.82rem; color: var(--slateMuted); }
        .errorBox {
            background: var(--dangerSoft);
            border: 1px solid #FCA5A5;
            color: var(--dangerRed);
            padding: 14px 18px;
            margin-bottom: 18px;
        }
        .errorBox ul { margin: 6px 0 0; padding-left: 20px; }
        .detailList {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin: 0 0 22px;
        }
        .detailItem {
            background: var(--skyCanvas);
            border: 1px solid var(--borderSky);
            padding: 12px 14px;
        }
        .detailLabel { display: block; font-size: 0.8rem; color: var(--slateMuted); margin-bottom: 4px; }
        .detailValue { font-weight: 600; color: var(--slateNavy); word-break: break-word; }
        .emptyState { margin: 8px 0; color: var(--slateMuted); font-weight: 500; }
        .confirmNotice {
            background: var(--dangerSoft);
            border: 1px solid #FCA5A5;
            color: var(--dangerRed);
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>
    <main class="appShell">
        <header class="topBar">
            <div>
                <h1 class="brandTitle">Edit Vehicle Rental</h1>
                <span class="dbBadge">vehicle_rental_db.rentals</span>
            </div>
            <div class="actionRow">
                <a class="btnSecondary" href="index.php">Back to List</a>
            </div>
        </header>
        <section class="panelCard">
            <?php if ($record === null): ?>
                <p class="emptyState">Record not found.</p><a class="btnSecondary" href="index.php">Back to List</a>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="errorBox" role="alert"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" action="edit.php" class="formGrid" novalidate>
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$record['id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="fieldGroup"><label for="customer_name">Customer Name</label><input type="text" id="customer_name" name="customer_name" maxlength="100" required value="<?php echo htmlspecialchars((string)$record['customer_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="fieldGroup"><label for="vehicle_plate">Vehicle Plate</label><input type="text" id="vehicle_plate" name="vehicle_plate" maxlength="20" required value="<?php echo htmlspecialchars((string)$record['vehicle_plate'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="fieldGroup"><label for="rental_start">Rental Start</label><input type="date" id="rental_start" name="rental_start" required value="<?php echo htmlspecialchars((string)$record['rental_start'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="fieldGroup"><label for="return_date">Return Date</label><input type="date" id="return_date" name="return_date" required value="<?php echo htmlspecialchars((string)$record['return_date'], ENT_QUOTES, 'UTF-8'); ?>"><p class="fieldHint">Must be later than rental start.</p></div>
                    <div class="actionRow"><button type="submit" class="btnPrimary">Update Rental</button><a class="btnSecondary" href="index.php">Cancel</a></div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
