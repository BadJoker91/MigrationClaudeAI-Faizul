<?php
/**
 * @var string                              $error
 * @var string                              $username
 * @var string                              $csrfToken
 * @var \MedCare\Security\CurrentUser|null  $currentUser
 */
use MedCare\Config\App;
?>
<h1><?= e(App::NAME) ?> (v<?= e(App::VERSION) ?> &mdash; PHP <?= e(PHP_VERSION) ?>)</h1>

<?php if ($error !== ''): ?>
    <p class="notice error"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($currentUser !== null): ?>
    <p>Logged in as <strong><?= e($currentUser->fullName) ?></strong> (Tenant #<?= (int) $currentUser->tenantId ?>)</p>
    <ul>
        <li><a href="/patients">Patients Directory</a></li>
        <li><a href="/appointments">Appointments</a></li>
        <li><a href="/billing">Billing &amp; Invoices</a></li>
        <li><a href="/reports">Clinic Reports</a></li>
        <li><a href="/logout">Logout</a></li>
    </ul>
<?php else: ?>
    <form method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label>Username: <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" required></label><br>
        <label>Password: <input type="password" name="password" autocomplete="current-password" required></label><br>
        <button type="submit">Sign In</button>
    </form>
<?php endif; ?>
