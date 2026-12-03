<?php
/** @var \MedCare\Security\CurrentUser $currentUser */
use MedCare\Config\App;
?>
<h1><?= e(App::NAME) ?> Dashboard (Tenant #<?= (int) $currentUser->tenantId ?>)</h1>
<p>Logged in as <strong><?= e($currentUser->fullName) ?></strong> (Role: <?= e($currentUser->role) ?>)</p>
<ul>
    <li><a href="/patients">Patients Directory</a></li>
    <li><a href="/appointments">Appointments</a></li>
    <li><a href="/billing">Billing &amp; Invoices</a></li>
    <li><a href="/reports">Clinic Reports</a></li>
    <li><a href="/logout">Logout</a></li>
</ul>
