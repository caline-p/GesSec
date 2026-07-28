<?php
/**
 * includes/mail_helper.php — Fonctions d'envoi d'emails via PHPMailer
 * GestiSec IFP-3IA
 */

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/mail.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Envoie un email générique
 */
function sendMail(string $to, string $subject, string $body, string $altBody = ''): bool {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = MAIL_ENCRYPTION;
        $mail->Port       = MAIL_PORT;

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur PHPMailer: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Envoie un email de réinitialisation de mot de passe
 */
function sendPasswordResetEmail(string $to, string $token): bool {
    $resetLink = APP_URL . '/reset-password.php?token=' . urlencode($token);
    $subject   = 'Réinitialisation de mot de passe - ' . APP_NAME;

    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1B3A6B; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
            <h2 style='color: white; margin: 0;'>" . APP_NAME . "</h2>
        </div>
        <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef;'>
            <h3 style='color: #1B3A6B; margin-top: 0;'>Réinitialisation de mot de passe</h3>
            <p>Bonjour,</p>
            <p>Vous avez demandé la réinitialisation de votre mot de passe. Cliquez sur le lien ci-dessous :</p>
            <div style='text-align: center; margin: 30px 0;'>
                <a href='$resetLink'
                   style='background: #1B3A6B; color: white; padding: 14px 28px; text-decoration: none;
                          border-radius: 8px; font-weight: bold; display: inline-block;'>
                    Réinitialiser mon mot de passe
                </a>
            </div>
            <p style='color: #6c757d; font-size: 12px;'>Ce lien expirera dans 1 heure.</p>
            <p style='color: #6c757d; font-size: 12px;'>Si vous n'avez pas demandé cette réinitialisation, ignorez cet email.</p>
            <hr style='border: none; border-top: 1px solid #e9ecef; margin: 20px 0;'>
            <p style='color: #6c757d; font-size: 11px;'>" . APP_FULL_NAME . " - Dschang, Cameroun</p>
        </div>
    </div>";

    return sendMail($to, $subject, $body, strip_tags($body));
}

/**
 * Envoie une notification de création de compte
 */
function sendAccountCreatedEmail(string $to, string $prenom, string $email, string $password): bool {
    $loginLink = APP_URL . '/index.php';
    $subject   = 'Votre compte ' . APP_NAME . ' a été créé';

    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1B3A6B; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
            <h2 style='color: white; margin: 0;'>" . APP_NAME . "</h2>
        </div>
        <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef;'>
            <h3 style='color: #1B3A6B; margin-top: 0;'>Bienvenue $prenom !</h3>
            <p>Votre compte a été créé avec succès. Voici vos identifiants :</p>
            <div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef; margin: 20px 0;'>
                <p><strong>Email :</strong> $email</p>
                <p><strong>Mot de passe temporaire :</strong> $password</p>
            </div>
            <div style='text-align: center; margin: 20px 0;'>
                <a href='$loginLink'
                   style='background: #1B3A6B; color: white; padding: 14px 28px; text-decoration: none;
                          border-radius: 8px; font-weight: bold; display: inline-block;'>
                    Se connecter
                </a>
            </div>
            <p style='color: #6c757d; font-size: 12px;'>Nous vous recommandons de changer votre mot de passe dès la première connexion.</p>
            <hr style='border: none; border-top: 1px solid #e9ecef; margin: 20px 0;'>
            <p style='color: #6c757d; font-size: 11px;'>" . APP_FULL_NAME . " - Dschang, Cameroun</p>
        </div>
    </div>";

    return sendMail($to, $subject, $body, strip_tags($body));
}

/**
 * Envoie une notification de paiement reçu
 */
function sendPaiementNotification(string $to, string $apprenantNom, float $montant, string $motif): bool {
    $subject = 'Confirmation de paiement - ' . APP_NAME;

    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1B3A6B; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
            <h2 style='color: white; margin: 0;'>" . APP_NAME . "</h2>
        </div>
        <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef;'>
            <h3 style='color: #1B3A6B; margin-top: 0;'>Paiement enregistré</h3>
            <p>Un paiement a été enregistré pour <strong>$apprenantNom</strong>.</p>
            <div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef; margin: 20px 0;'>
                <p><strong>Montant :</strong> " . number_format($montant, 0, ',', ' ') . " FCFA</p>
                <p><strong>Motif :</strong> $motif</p>
            </div>
            <hr style='border: none; border-top: 1px solid #e9ecef; margin: 20px 0;'>
            <p style='color: #6c757d; font-size: 11px;'>" . APP_FULL_NAME . " - Dschang, Cameroun</p>
        </div>
    </div>";

    return sendMail($to, $subject, $body);
}

/**
 * Envoie une notification d'ajout de personnel
 */
function sendPersonnelAddedEmail(string $to, string $prenom, string $nom, string $poste): bool {
    $subject = 'Bienvenue dans votre équipe - ' . APP_NAME;

    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1B3A6B; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
            <h2 style='color: white; margin: 0;'>" . APP_NAME . "</h2>
        </div>
        <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef;'>
            <h3 style='color: #1B3A6B; margin-top: 0;'>Bienvenue $prenom !</h3>
            <p><strong>$prenom $nom</strong> a rejoint notre équipe en tant que <strong>$poste</strong>.</p>
            <p>Merci de lui réserver un accueil chaleureux.</p>
            <hr style='border: none; border-top: 1px solid #e9ecef; margin: 20px 0;'>
            <p style='color: #6c757d; font-size: 11px;'>" . APP_FULL_NAME . " - Dschang, Cameroun</p>
        </div>
    </div>";

    return sendMail($to, $subject, $body);
}

/**
 * Envoie une notification de réunion planifiée
 */
function sendReunionNotificationEmail(string $to, string $prenom, string $titre, string $date, string $heure, string $objectif, string $lieu = ''): bool {
    $subject  = 'Réunion planifiée : ' . $titre . ' - ' . APP_NAME;
    $lieuInfo = $lieu ? "<p><strong>Lieu :</strong> $lieu</p>" : '';

    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='background: #1B3A6B; padding: 20px; border-radius: 10px 10px 0 0; text-align: center;'>
            <h2 style='color: white; margin: 0;'>" . APP_NAME . "</h2>
        </div>
        <div style='background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e9ecef;'>
            <h3 style='color: #1B3A6B; margin-top: 0;'>Bonjour $prenom,</h3>
            <p>Une réunion a été planifiée :</p>
            <div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #e9ecef; margin: 20px 0;'>
                <p><strong>Titre :</strong> $titre</p>
                <p><strong>Date :</strong> $date</p>
                <p><strong>Heure :</strong> $heure</p>
                $lieuInfo
                <p><strong>Objectif :</strong> $objectif</p>
            </div>
            <p style='color: #6c757d; font-size: 12px;'>Merci de confirmer votre présence.</p>
            <hr style='border: none; border-top: 1px solid #e9ecef; margin: 20px 0;'>
            <p style='color: #6c757d; font-size: 11px;'>" . APP_FULL_NAME . " - Dschang, Cameroun</p>
        </div>
    </div>";

    return sendMail($to, $subject, $body);
}