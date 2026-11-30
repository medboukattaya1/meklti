<?php
/** Builds and sends the invitation email (register link) via Mailer. */

class InvitationMailer
{
  public static function sendInvitation(string $to, string $link, string $restaurantName = ''): array
  {
    $restaurant = $restaurantName !== ''
      ? $restaurantName
      : 'votre restaurant';

    $subject = 'Votre invitation Meklti — créez votre compte';

    $textAlt = "Bonjour,\n\n"
      . "Vous êtes invité à créer votre menu digital Meklti pour \"$restaurant\".\n"
      . "Créez votre compte via ce lien (valide " . INVITATION_DEFAULT_TTL_DAYS . " jours) :\n"
      . $link . "\n\n"
      . "— L'équipe Meklti";

    $html = self::template($restaurant, $link);

    return (new Mailer())->send($to, $subject, $html, $textAlt);
  }

  private static function template(string $restaurant, string $link): string
  {
    $days = INVITATION_DEFAULT_TTL_DAYS;
    $esc = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:0;background:#f4f3ef;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f3ef;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
             style="max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.06);">
        <tr>
          <td style="background:#284d43;padding:26px 32px;color:#ffffff;">
            <span style="font-size:20px;font-weight:bold;">Meklti</span>
            <span dir="rtl" style="float:right;font-size:16px;">ماكلتي</span>
          </td>
        </tr>
        <tr>
          <td style="padding:32px;">
            <h2 style="margin:0 0 12px;font-size:19px;color:#1f2d27;">
              Votre invitation à créer votre menu digital
            </h2>
            <p style="margin:0 0 18px;color:#55645d;font-size:14px;line-height:1.6;">
              Bonjour,<br><br>
              Vous avez été invité à créer le menu digital de
              <strong style="color:#1f2d27;">{$esc($restaurant)}</strong> sur Meklti.
              Cliquez sur le bouton ci-dessous pour créer votre compte :
            </p>
            <p style="margin:0 0 26px;text-align:center;">
              <a href="{$esc($link)}"
                 style="display:inline-block;background:#284d43;color:#ffffff;text-decoration:none;
                        padding:12px 30px;border-radius:8px;font-size:15px;font-weight:bold;">
                Créer mon compte
              </a>
            </p>
            <p style="margin:0 0 6px;color:#55645d;font-size:13px;">
              Si le bouton ne fonctionne pas, copiez-collez ce lien dans votre navigateur :
            </p>
            <p style="margin:0 0 20px;">
              <a href="{$esc($link)}" style="color:#284d43;font-size:13px;word-break:break-all;">{$esc($link)}</a>
            </p>
            <p style="margin:0;color:#98a39d;font-size:12px;">
              Ce lien d'invitation est valable {$days} jours. Si vous n'êtes pas à l'origine de cette
              invitation, ignorez simplement cet email.
            </p>
          </td>
        </tr>
        <tr>
          <td style="background:#f4f3ef;padding:16px 32px;text-align:center;color:#98a39d;font-size:12px;">
            © Meklti — Menu digital par QR code
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
  }
}
