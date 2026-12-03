<?php
/**
 * @var \MedCare\Security\CurrentUser $currentUser
 * @var string        $message
 * @var bool          $isError
 * @var string        $keyword
 * @var string        $status
 * @var list<string>  $statuses
 * @var array{patients: list<array<string, mixed>>, total: int, active_count: int, pending_count: int} $result
 * @var string        $csrfToken
 */
?>
<h1>Patients Directory (Clinic Tenant #<?= (int) $currentUser->tenantId ?>)</h1>

<?php if ($message !== ''): ?>
    <p class="notice<?= $isError ? ' error' : '' ?>"><?= e($message) ?></p>
<?php endif; ?>

<form method="get" action="/patients">
    <input type="text" name="q" value="<?= e($keyword) ?>" placeholder="Search name or MRN">
    <select name="status">
        <option value="">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
</form>

<p>Showing <?= (int) $result['total'] ?> patients
    (Active: <?= (int) $result['active_count'] ?>, Pending: <?= (int) $result['pending_count'] ?>)</p>

<table>
    <tr>
        <th>MRN</th>
        <th>Tenant</th>
        <th>Full Name</th>
        <th>DOB</th>
        <th>Phone</th>
        <th>Insurance</th>
        <th>Status</th>
    </tr>
    <?php foreach ($result['patients'] as $p): ?>
    <tr>
        <td><?= e($p['mrn'] ?? '') ?></td>
        <td><?= (int) ($p['tenant_id'] ?? 0) ?></td>
        <td><?= e($p['full_name'] ?? '') ?></td>
        <td><?= e($p['dob'] ?? '') ?></td>
        <td><?= e($p['phone'] ?? '') ?></td>
        <td><?= e($p['insurance_provider'] ?? '') ?></td>
        <td><?= e($p['status'] ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
</table>

<form method="post" action="/patients">
    <fieldset>
        <legend>Register patient</legend>
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="create_patient">
        <label>MRN <input type="text" name="mrn" required maxlength="32"></label>
        <label>First name <input type="text" name="first_name" required maxlength="80"></label>
        <label>Last name <input type="text" name="last_name" required maxlength="80"></label>
        <label>DOB <input type="date" name="dob"></label>
        <label>Gender
            <select name="gender">
                <option value="O">Other / not stated</option>
                <option value="F">F</option>
                <option value="M">M</option>
            </select>
        </label>
        <label>National ID <input type="text" name="national_id" maxlength="32" autocomplete="off"></label>
        <label>Phone <input type="text" name="phone" maxlength="32"></label>
        <label>Email <input type="email" name="email" maxlength="150"></label>
        <label>Address <input type="text" name="address"></label>
        <label>Insurance provider <input type="text" name="insurance_provider" maxlength="100"></label>
        <label>Policy no <input type="text" name="insurance_policy_no" maxlength="64"></label>
        <button type="submit">Create</button>
    </fieldset>
</form>
