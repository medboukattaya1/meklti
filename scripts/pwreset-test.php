<?php
/** CLI smoke test for PasswordResetService. Run: ddev exec -d /var/www/html php scripts/pwreset-test.php */
require __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../app/Helpers/UrlHelper.php';
foreach (['Database.php', 'JsonStorage.php', 'AuthService.php', 'Mailer.php', 'PasswordResetService.php'] as $f) {
    require_once __DIR__ . '/../app/Services/' . $f;
}

$svc = new PasswordResetService();
$tok = $svc->issue('probe@meklti.test');
echo $tok ? "issue: ok\n" : "issue: FAILED\n";
$email = $svc->consume((string) $tok);
echo ($email === 'probe@meklti.test') ? "consume: ok\n" : "consume: FAILED (" . var_export($email, true) . ")\n";
echo ($svc->consume((string) $tok) === null) ? "single-use: ok\n" : "single-use: FAILED\n";
echo ($svc->consume('deadbeef') === null) ? "bad-token: ok\n" : "bad-token: FAILED\n";
Database::run('DELETE FROM password_resets WHERE email = ?', ['probe@meklti.test']);
echo "cleaned\n";
