<?php
// config/mailer.php — Version production
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

// ══════════════════════════════════════════════════════════
//  ⚙️  À MODIFIER — Tes infos Gmail + URL de production
// ══════════════════════════════════════════════════════════
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      587);
define('MAIL_USERNAME',  'vivienagbo56@gmail.com');
define('MAIL_PASSWORD',  'gkib hdei tdhe rvxq');    // mot de passe d'application
define('MAIL_FROM',      'vivienagbo56@gmail.com');
define('MAIL_FROM_NAME', 'Bibliothèque en Ligne');
define('SITE_URL',       'http://bibliotheque.gamer.gd.infinityfreeapp.com'); // ← ton vrai domaine
// ══════════════════════════════════════════════════════════

function creerMailer(): PHPMailer {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->CharSet    = 'UTF-8';
    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    return $mail;
}

function envoyerEmailBienvenue(string $prenom, string $nom, string $email): bool {
    try {
        $mail = creerMailer();
        $mail->addAddress($email, "$prenom $nom");
        $mail->isHTML(true);
        $mail->Subject = "🎉 Bienvenue sur la Bibliothèque en Ligne, $prenom !";
        $urlSite = SITE_URL;
        $annee   = date('Y');
        $initiales = strtoupper(substr($prenom,0,1).substr($nom,0,1));

        $mail->Body = <<<HTML
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#0e0d0b;font-family:Arial,sans-serif;">
<div style="max-width:580px;margin:0 auto;padding:32px 16px;">
  <div style="text-align:center;padding:32px 0 24px;">
    <span style="color:#c9a84c;font-size:26px;font-weight:700;">📚 Bibliothèque en Ligne</span>
  </div>
  <div style="background:#1a1814;border:1px solid rgba(201,168,76,.25);border-radius:16px;overflow:hidden;">
    <div style="background:linear-gradient(135deg,#c9a84c,#e8c96e);padding:32px;text-align:center;">
      <div style="width:64px;height:64px;border-radius:50%;background:rgba(14,13,11,.3);
        display:inline-flex;align-items:center;justify-content:center;
        font-size:22px;font-weight:700;color:#0e0d0b;margin-bottom:14px;">$initiales</div>
      <h1 style="margin:0;font-size:22px;color:#0e0d0b;">Bienvenue, $prenom !</h1>
      <p style="margin:6px 0 0;color:rgba(14,13,11,.7);">Votre compte lecteur est activé</p>
    </div>
    <div style="padding:32px;">
      <p style="color:#f5e9c5;font-size:15px;line-height:1.8;margin:0 0 20px;">
        Bonjour <strong style="color:#e8c96e;">$prenom $nom</strong>,<br>
        votre inscription est confirmée. Vous pouvez dès maintenant accéder à la bibliothèque.
      </p>
      <div style="text-align:center;margin:24px 0;">
        <a href="{$urlSite}/auth/login.php"
          style="display:inline-block;background:linear-gradient(135deg,#c9a84c,#e8c96e);
            color:#0e0d0b;text-decoration:none;font-weight:700;
            padding:13px 36px;border-radius:8px;font-size:14px;">
          Accéder à ma bibliothèque →
        </a>
      </div>
      <p style="color:#8a8070;font-size:12px;text-align:center;margin:0;">
        © $annee Bibliothèque en Ligne
      </p>
    </div>
  </div>
</div></body></html>
HTML;
        $mail->AltBody = "Bienvenue $prenom ! Connectez-vous : {$urlSite}/auth/login.php";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email bienvenue : " . $e->getMessage());
        return false;
    }
}

function envoyerEmailResetMdp(string $prenom, string $email, string $token): bool {
    try {
        $mail = creerMailer();
        $mail->addAddress($email, $prenom);
        $mail->isHTML(true);
        $mail->Subject = "🔐 Réinitialisation de votre mot de passe";
        $urlReset = SITE_URL . "/auth/reset-mdp.php?token=$token";
        $annee    = date('Y');

        $mail->Body = <<<HTML
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#0e0d0b;font-family:Arial,sans-serif;">
<div style="max-width:540px;margin:0 auto;padding:32px 16px;">
  <div style="text-align:center;padding:28px 0 20px;">
    <span style="color:#c9a84c;font-size:24px;font-weight:700;">📚 Bibliothèque en Ligne</span>
  </div>
  <div style="background:#1a1814;border:1px solid rgba(201,168,76,.25);border-radius:16px;padding:32px;">
    <div style="text-align:center;font-size:44px;margin-bottom:18px;">🔐</div>
    <h2 style="color:#f5e9c5;text-align:center;margin:0 0 14px;">Réinitialisation du mot de passe</h2>
    <p style="color:#8a8070;font-size:14px;line-height:1.7;margin:0 0 24px;">
      Bonjour <strong style="color:#f5e9c5;">$prenom</strong>, cliquez sur le bouton
      ci-dessous pour choisir un nouveau mot de passe.
    </p>
    <div style="text-align:center;margin:24px 0;">
      <a href="$urlReset"
        style="display:inline-block;background:linear-gradient(135deg,#c9a84c,#e8c96e);
          color:#0e0d0b;text-decoration:none;font-weight:700;
          padding:13px 32px;border-radius:8px;font-size:14px;">
        Réinitialiser mon mot de passe
      </a>
    </div>
    <p style="color:#8a8070;font-size:12px;text-align:center;margin:0;">
      Lien valable 1 heure · Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.<br>
      © $annee Bibliothèque en Ligne
    </p>
  </div>
</div></body></html>
HTML;
        $mail->AltBody = "Réinitialisez votre mot de passe : $urlReset (valable 1h)";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email reset : " . $e->getMessage());
        return false;
    }
}