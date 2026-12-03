<?php
/**
 * @var \MedCare\Security\CurrentUser $currentUser
 * @var string                     $notice
 * @var bool                       $isError
 * @var string                     $filterStatus
 * @var list<string>               $statuses
 * @var list<string>               $visitTypes
 * @var list<array<string, mixed>> $appointments
 * @var list<array<string, mixed>> $patients
 * @var list<array<string, mixed>> $doctors
 * @var string                     $csrfToken
 */
?>
<h1>Appointments (Clinic Tenant #<?= (int) $currentUser->tenantId ?>)</h1>

<?php if ($notice !== ''): ?>
    <p class="notice<?= $isError ? ' error' : '' ?>"><?= e($notice) ?></p>
<?php endif; ?>

<form method="get" action="/appointments">
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $filterStatus === $s ? ' selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<table>
    <tr>
        <th>Date</th>
        <th>MRN</th>
        <th>Patient</th>
        <th>Doctor</th>
        <th>Type</th>
        <th>Fee</th>
        <th>Status</th>
    </tr>
    <?php foreach ($appointments as $a): ?>
    <tr>
        <td><?= e($a['appointment_date'] ?? '') ?></td>
        <td><?= e($a['mrn'] ?? '') ?></td>
        <td><?= e(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?></td>
        <td><?= e($a['doctor_name'] ?? '') ?></td>
        <td><?= e($a['visit_type'] ?? '') ?></td>
        <td class="num">$<?= money($a['consultation_fee'] ?? 0) ?></td>
        <td><?= e($a['status'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<form method="post" action="/appointments">
    <fieldset>
        <legend>Schedule appointment</legend>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="schedule">
        <label>Patient
            <select name="patient_id" required>
                <?php foreach ($patients as $p): ?>
                    <option value="<?= (int) ($p['id'] ?? 0) ?>"><?= e(($p['mrn'] ?? '') . ' - ' . ($p['full_name'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Doctor
            <select name="doctor_id" required>
                <?php foreach ($doctors as $d): ?>
                    <option value="<?= (int) ($d['id'] ?? 0) ?>"><?= e($d['full_name'] ?? '') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Date/time <input type="datetime-local" name="appointment_date" required></label>
        <label>Visit type
            <select name="visit_type">
                <?php foreach ($visitTypes as $t): ?>
                    <option value="<?= e($t) ?>"><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Chief complaint <input type="text" name="chief_complaint" maxlength="255"></label>
        <label>Fee <input type="number" name="consultation_fee" min="0" step="0.01" value="0.00"></label>
        <button type="submit">Schedule</button>
    </fieldset>
</form>
