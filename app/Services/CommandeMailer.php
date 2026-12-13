<?php
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

class CommandeMailer
{
    private array $configuration;

    public function __construct()
    {
        try {
            $this->configuration = require dirname(__DIR__, 2) . '/config/mail.php';
        } catch (UnexpectedValueException $erreur) {
            throw new CommandeMailerException('The local Gmail SMTP configuration is invalid.', 0, $erreur);
        }
    }

    public function envoyerConfirmation(array $commande, array $lignes): void
    {
        $required = ['host', 'port', 'username', 'password', 'from_email', 'from_name'];
        foreach ($required as $key) {
            if (!isset($this->configuration[$key]) || $this->configuration[$key] === '') {
                throw new CommandeMailerException('Gmail SMTP is not fully configured.');
            }
        }
        if (!is_string($this->configuration['host'])
            || trim($this->configuration['host']) === ''
            || !is_numeric($this->configuration['port'])
            || (int) $this->configuration['port'] < 1
            || (int) $this->configuration['port'] > 65535
            || !is_string($this->configuration['username'])
            || !is_string($this->configuration['password'])
            || !is_string($this->configuration['from_email'])
            || !is_string($this->configuration['from_name'])) {
            throw new CommandeMailerException('Gmail SMTP configuration values are invalid.');
        }
        if (!filter_var($this->configuration['from_email'], FILTER_VALIDATE_EMAIL)
            || !filter_var($commande['client_email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            throw new CommandeMailerException('A valid sender and recipient email address are required.');
        }

        try {
            $mailer = new PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = (string) $this->configuration['host'];
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) $this->configuration['username'];
            $mailer->Password = (string) $this->configuration['password'];
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->Port = (int) $this->configuration['port'];
            $mailer->Timeout = 15;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->setFrom(
                (string) $this->configuration['from_email'],
                (string) $this->configuration['from_name']
            );
            $mailer->addAddress((string) $commande['client_email'], (string) ($commande['client_nom'] ?? ''));
            $mailer->isHTML(true);
            $mailer->Subject = 'Votre commande #' . str_pad((string) (int) $commande['code'], 4, '0', STR_PAD_LEFT)
                . ' est confirmée — AutoPrestige';
            $mailer->Body = $this->creerMessageHtml($commande, $lignes);
            $mailer->AltBody = $this->creerMessageTexte($commande, $lignes);
            $mailer->send();
        } catch (PHPMailerException $erreur) {
            throw new CommandeMailerException('Gmail SMTP could not send the confirmation email.', 0, $erreur);
        }
    }

    private function creerMessageHtml(array $commande, array $lignes): string
    {
        $echapper = static function ($valeur): string {
            return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $articles = '';
        foreach ($lignes as $index => $ligne) {
            $nom = $echapper($ligne['designation_complete'] ?? $ligne['designation']);
            $articles .= '<tr>'
                . '<td style="padding:16px 14px;border-bottom:1px solid #edf0f5;color:#0b1220;font-size:14px;">'
                . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%">'
                . '<tr><td width="36" valign="middle">'
                . '<span style="display:inline-block;width:28px;height:28px;border-radius:8px;background:#fff0f1;color:#e63946;text-align:center;font-weight:bold;font-size:12px;line-height:28px;">'
                . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . '</span>'
                . '</td><td valign="middle" style="font-weight:700;">' . $nom . '</td></tr>'
                . '</table></td>'
                . '<td style="padding:16px 14px;border-bottom:1px solid #edf0f5;text-align:right;white-space:nowrap;color:#0b1220;font-size:14px;font-weight:800;">'
                . number_format((int) $ligne['prix'], 0, ',', ' ') . ' DT</td>'
                . '</tr>';
        }

        $dateConfirmation = !empty($commande['confirmed_at'])
            ? date('d/m/Y à H:i', strtotime((string) $commande['confirmed_at']))
            : 'Date non renseignée';
        $emailContact = (string) $this->configuration['from_email'];
        $nomClient = $echapper($commande['client_nom'] ?? 'Cher client');
        $codeCommande = str_pad((string) (int) $commande['code'], 4, '0', STR_PAD_LEFT);
        $total = number_format((int) $commande['total'], 0, ',', ' ') . ' DT';

        return '<!doctype html>'
            . '<html lang="fr">'
            . '<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Votre commande est confirmée — AutoPrestige</title></head>'
            . '<body style="margin:0;padding:0;background:#eef1f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
            . '<div style="display:none;max-height:0;overflow:hidden;">Confirmation de la commande #' . $echapper($codeCommande) . ' chez AutoPrestige.</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f6;">'
            . '<tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="620" cellpadding="0" cellspacing="0" style="width:100%;max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 12px 34px rgba(11,18,32,.12);">'

            . '<tr><td style="background:#0b1220;padding:22px 32px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">'
            . '<tr><td>'
            . '<span style="display:inline-block;width:38px;height:38px;border-radius:12px;background:#e63946;color:#ffffff;text-align:center;font-size:22px;font-weight:bold;line-height:38px;vertical-align:middle;">A</span>'
            . '<span style="margin-left:10px;color:#ffffff;font-size:20px;font-weight:800;letter-spacing:.2px;vertical-align:middle;">Auto<span style="color:#ff5a67;">Prestige</span></span>'
            . '</td><td align="right" style="color:#9aa9bf;font-size:11px;text-transform:uppercase;letter-spacing:1.2px;">Concession automobile</td></tr>'
            . '</table></td></tr>'

            . '<tr><td style="background:#0b1220;padding:34px 32px 38px;">'
            . '<span style="display:inline-block;margin-bottom:14px;padding:7px 12px;border:1px solid rgba(74,222,128,.35);border-radius:30px;background:rgba(74,222,128,.10);color:#86efac;font-size:12px;font-weight:700;letter-spacing:.4px;">✓ COMMANDE CONFIRMÉE</span>'
            . '<h1 style="margin:0;color:#ffffff;font-size:30px;line-height:1.2;">Une nouvelle route<br><span style="color:#ff5a67;">commence chez vous.</span></h1>'
            . '</td></tr>'

            . '<tr><td style="padding:34px 32px 14px;">'
            . '<p style="margin:0 0 8px;color:#64748b;font-size:13px;">Bonjour</p>'
            . '<h2 style="margin:0 0 16px;color:#0b1220;font-size:20px;">' . $nomClient . '</h2>'
            . '<p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">Nous avons le plaisir de vous confirmer la validation de votre commande par notre équipe AutoPrestige. Votre véhicule retenu a été enregistré avec succès.</p>'
            . '</td></tr>'

            . '<tr><td style="padding:18px 32px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #edf0f5;border-radius:14px;">'
            . '<tr><td style="padding:16px 18px;border-right:1px solid #edf0f5;">'
            . '<p style="margin:0 0 5px;color:#94a3b8;font-size:11px;text-transform:uppercase;letter-spacing:.7px;">Commande</p>'
            . '<strong style="color:#0b1220;font-size:16px;">#' . $echapper($codeCommande) . '</strong></td>'
            . '<td align="right" style="padding:16px 18px;">'
            . '<p style="margin:0 0 5px;color:#94a3b8;font-size:11px;text-transform:uppercase;letter-spacing:.7px;">Confirmation</p>'
            . '<strong style="color:#0b1220;font-size:13px;">' . $echapper($dateConfirmation) . '</strong></td></tr>'
            . '</table></td></tr>'

            . '<tr><td style="padding:6px 32px 0;">'
            . '<h3 style="margin:0 0 10px;color:#0b1220;font-size:15px;">Récapitulatif de votre sélection</h3>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #edf0f5;border-radius:14px;overflow:hidden;">'
            . $articles
            . '<tr><td style="padding:18px 14px;color:#0b1220;font-size:15px;font-weight:800;">Total confirmé</td>'
            . '<td style="padding:18px 14px;text-align:right;color:#e63946;font-size:20px;font-weight:900;white-space:nowrap;">' . $echapper($total) . '</td></tr>'
            . '</table></td></tr>'

            . '<tr><td style="padding:24px 32px 30px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fff7f8;border-left:4px solid #e63946;border-radius:8px;">'
            . '<tr><td style="padding:16px 18px;color:#475569;font-size:13px;line-height:1.65;">'
            . '<strong style="color:#0b1220;">Prochaine étape</strong><br>'
            . 'Notre équipe vous contactera prochainement pour organiser la remise du véhicule, le paiement et, si vous le souhaitez, un essai.'
            . '</td></tr></table></td></tr>'

            . '<tr><td style="background:#0b1220;padding:26px 32px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">'
            . '<tr><td style="color:#cbd5e1;font-size:13px;line-height:1.7;">'
            . '<strong style="display:block;color:#ffffff;font-size:15px;margin-bottom:5px;">L’équipe AutoPrestige</strong>'
            . 'Une question ? Nous sommes à votre écoute.'
            . '</td><td align="right" style="color:#cbd5e1;font-size:12px;line-height:1.8;white-space:nowrap;">'
            . '<a href="tel:+21674000000" style="color:#ffffff;text-decoration:none;font-weight:700;">+216 74 000 000</a><br>'
            . '<a href="mailto:' . $echapper($emailContact) . '" style="color:#ff7d86;text-decoration:none;">' . $echapper($emailContact) . '</a>'
            . '</td></tr></table>'
            . '</td></tr>'

            . '</table>'
            . '<p style="margin:14px 0 0;color:#94a3b8;font-size:11px;">© ' . date('Y') . ' AutoPrestige · Concession automobile</p>'
            . '</td></tr></table>'
            . '</body></html>';
    }

    private function creerMessageTexte(array $commande, array $lignes): string
    {
        $articles = [];
        foreach ($lignes as $ligne) {
            $articles[] = '- ' . ($ligne['designation_complete'] ?? $ligne['designation']) . ' : '
                . number_format((int) $ligne['prix'], 0, ',', ' ') . ' DT';
        }
        $dateConfirmation = !empty($commande['confirmed_at'])
            ? date('d/m/Y à H:i', strtotime((string) $commande['confirmed_at']))
            : 'Date non renseignée';
        $emailContact = (string) $this->configuration['from_email'];
        $codeCommande = str_pad((string) (int) $commande['code'], 4, '0', STR_PAD_LEFT);

        return 'Bonjour ' . ($commande['client_nom'] ?? '') . ",\n\n"
            . "Nous avons le plaisir de vous informer que votre commande a été confirmée par notre équipe AutoPrestige.\n\n"
            . 'Commande : #' . $codeCommande . "\n"
            . 'Date de confirmation : ' . $dateConfirmation . "\n\n"
            . "RÉCAPITULATIF\n" . implode("\n", $articles) . "\n"
            . 'TOTAL CONFIRMÉ : ' . number_format((int) $commande['total'], 0, ',', ' ') . " DT\n\n"
            . "PROCHAINE ÉTAPE\n"
            . "Notre équipe vous contactera prochainement pour organiser la remise du véhicule, le paiement et, si vous le souhaitez, un essai.\n\n"
            . "Merci pour votre confiance.\n"
            . 'Contact : ' . $emailContact . ' · Tél. : +216 74 000 000' . "\n"
            . "L’équipe AutoPrestige";
    }
}
