<?php
/**
 * @var \MedCare\Security\CurrentUser $currentUser
 * @var string                     $notice
 * @var bool                       $isError
 * @var string                     $status
 * @var list<string>               $statuses
 * @var list<array<string, mixed>> $invoices
 * @var string                     $csrfToken
 */
?>
<h1>Billing &amp; Invoices (Clinic Tenant #<?= (int) $currentUser->tenantId ?>)</h1>

<?php if ($notice !== ''): ?>
    <p class="notice<?= $isError ? ' error' : '' ?>"><?= e($notice) ?></p>
<?php endif; ?>

<form method="get" action="/billing">
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<table>
    <tr>
        <th>Invoice #</th>
        <th>MRN</th>
        <th>Patient</th>
        <th>Subtotal</th>
        <th>Discount %</th>
        <th>Insurance</th>
        <th>Tax</th>
        <th>Total Due</th>
        <th>Paid</th>
        <th>Status</th>
    </tr>
    <?php foreach ($invoices as $inv): ?>
    <tr>
        <td><?= e($inv['invoice_no'] ?? '') ?></td>
        <td><?= e($inv['mrn'] ?? '') ?></td>
        <td><?= e(($inv['first_name'] ?? '') . ' ' . ($inv['last_name'] ?? '')) ?></td>
        <td class="num">$<?= money($inv['subtotal'] ?? 0) ?></td>
        <td class="num"><?= money($inv['discount_percent'] ?? 0) ?>%</td>
        <td class="num">$<?= money($inv['insurance_coverage'] ?? 0) ?></td>
        <td class="num">$<?= money($inv['tax_amount'] ?? 0) ?></td>
        <td class="num">$<?= money($inv['total_due'] ?? 0) ?></td>
        <td class="num">$<?= money($inv['amount_paid'] ?? 0) ?></td>
        <td><?= e($inv['status'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<form method="post" action="/billing">
    <fieldset>
        <legend>Record payment</legend>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="record_payment">
        <label>Invoice
            <select name="invoice_id" required>
                <?php foreach ($invoices as $inv): ?>
                    <?php if (in_array($inv['status'] ?? '', ['unpaid', 'partial'], true)): ?>
                        <option value="<?= (int) ($inv['id'] ?? 0) ?>">
                            <?= e($inv['invoice_no'] ?? '') ?> (outstanding $<?= money((float) ($inv['total_due'] ?? 0) - (float) ($inv['amount_paid'] ?? 0)) ?>)
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Amount <input type="number" name="amount" min="0.01" step="0.01" required></label>
        <label>Method
            <select name="payment_method">
                <option value="cash">cash</option>
                <option value="card">card</option>
            </select>
        </label>
        <label>Card number (only last 4 digits are kept)
            <input type="text" name="card_number" inputmode="numeric" autocomplete="off" maxlength="23">
        </label>
        <button type="submit">Record</button>
    </fieldset>
</form>

<form method="post" action="/billing">
    <fieldset>
        <legend>Preview invoice total</legend>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="preview_total">
        <label>Subtotal <input type="number" name="subtotal" min="0" step="0.01" required></label>
        <label>Discount % <input type="number" name="discount_percent" min="0" max="100" step="0.01" value="0"></label>
        <label>Insurance <input type="number" name="insurance_coverage" min="0" step="0.01" value="0"></label>
        <button type="submit">Preview</button>
    </fieldset>
</form>
