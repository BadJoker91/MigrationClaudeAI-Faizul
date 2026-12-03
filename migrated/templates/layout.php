<?php
/**
 * @var string                              $title
 * @var string                              $content  already-rendered HTML of the page template
 * @var \MedCare\Security\CurrentUser|null  $currentUser
 */
use MedCare\Config\App;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title !== '' ? $title . ' - ' : '') ?><?= e(App::NAME) ?></title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 1.5rem; color: #222; }
        table { border-collapse: collapse; margin: 1rem 0; }
        th, td { border: 1px solid #bbb; padding: .35rem .6rem; text-align: left; }
        th { background: #f2f2f2; }
        nav a { margin-right: .75rem; }
        .notice { padding: .5rem .75rem; background: #eef6ee; border: 1px solid #9c9; }
        .notice.error { background: #fbeeee; border-color: #c99; }
        fieldset { margin: 1rem 0; max-width: 42rem; }
        label { display: inline-block; margin: .2rem .75rem .2rem 0; }
        .num { text-align: right; }
    </style>
</head>
<body>
<?php if ($currentUser !== null): ?>
    <nav>
        <strong><?= e(App::NAME) ?></strong> &middot; Tenant #<?= (int) $currentUser->tenantId ?> &middot;
        <a href="/dashboard">Home</a>
        <a href="/patients">Patients</a>
        <a href="/appointments">Appointments</a>
        <a href="/billing">Billing</a>
        <a href="/reports">Reports</a>
        <a href="/logout">Logout (<?= e($currentUser->fullName) ?>)</a>
    </nav>
    <hr>
<?php endif; ?>
<?= $content ?>
</body>
</html>
