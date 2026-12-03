<?php
/**
 * @var \MedCare\Security\CurrentUser $currentUser
 * @var string $from
 * @var string $to
 * @var string $error
 * @var array{doctors: list<array{doctor: string, billed: float, collected: float, invoices: list<string>}>,
 *            grand_total: float, collected_total: float, outstanding_total: float} $report
 */
$csvQuery = http_build_query(['from' => $from, 'to' => $to, 'export' => 'csv']);
?>
<h1>Clinic Revenue Report (Tenant #<?= (int) $currentUser->tenantId ?>)</h1>

<?php if ($error !== ''): ?>
    <p class="notice error"><?= e($error) ?></p>
<?php endif; ?>

<form method="get" action="/reports">
    From: <input type="date" name="from" value="<?= e($from) ?>">
    To: <input type="date" name="to" value="<?= e($to) ?>">
    <button type="submit">Filter</button>
    <a href="/reports?<?= e($csvQuery) ?>">Export CSV</a>
</form>

<p>Total Billed: <strong>$<?= money($report['grand_total']) ?></strong> |
   Total Collected: <strong>$<?= money($report['collected_total']) ?></strong> |
   Outstanding: <strong>$<?= money($report['outstanding_total']) ?></strong></p>

<table>
    <tr>
        <th>Doctor</th>
        <th>Invoices</th>
        <th>Total Billed</th>
        <th>Total Collected</th>
    </tr>
    <?php foreach ($report['doctors'] as $doc): ?>
    <tr>
        <td><?= e($doc['doctor']) ?></td>
        <td><?= e(implode(', ', $doc['invoices'])) ?></td>
        <td class="num">$<?= money($doc['billed']) ?></td>
        <td class="num">$<?= money($doc['collected']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
