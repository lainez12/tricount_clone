<?php

namespace App\VeryBadSplit\Lib;

use App\VeryBadSplit\Configuration\ConfigurationSite;

class EmailAPI
{
    private static string $apiKey = "REMOVED_FOR_SECURITY";
    private static string $senderEmail = 'xerix29072004@gmail.com';
    private static string $senderName = 'VeryBadSplit';

    private static function sendMail($email, $name, $subject, $bodyContent)
    {
        // Encapsulation du HTML global avec styles
        $htmlContent = "
        <html>
            <head>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        background-color: #f4f4f4;
                        padding: 20px;
                        color: #333;
                    }
                    .container {
                        background-color: #ffffff;
                        padding: 30px;
                        border-radius: 8px;
                        box-shadow: 0 0 10px rgba(0,0,0,0.1);
                        max-width: 600px;
                        margin: auto;
                    }
                    h2 {
                        color: #0066cc;
                    }
                    .button {
                        display: inline-block;
                        padding: 12px 20px;
                        margin-top: 20px;
                        font-size: 16px;
                        color: white;
                        background-color: #28a745;
                        border-radius: 5px;
                        text-decoration: none;
                    }
                    .code {
                        font-weight: bold;
                        color: #d9534f;
                        font-size: 20px;
                    }
                </style>
            </head>
            <body>
                <div class='container'>
                    $bodyContent
                </div>
            </body>
        </html>";

        $data = [
            'sender' => [
                'name' => self::$senderName,
                'email' => self::$senderEmail
            ],
            'to' => [[
                'email' => $email,
                'name' => $name
            ]],
            'subject' => $subject,
            'htmlContent' => $htmlContent
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'accept: application/json',
            'api-key: ' . self::$apiKey,
            'content-type: application/json',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            MessageFlash::ajouter("warning", "Erreur cURL : $error");
            return false;
        }

        if ($httpCode === 201) {
            return true;
        } else {
            MessageFlash::ajouter("warning", "Échec envoi mail (code HTTP $httpCode). Réponse : $response");
            return false;
        }
    }

    public static function sendVerifCode($mail, $nom, $prenom, $code)
    {
        $subject = "Code de vérification - VeryBadSplit";
        $bodyContent = "
            <h2>Bonjour $prenom $nom,</h2>
            <p>Bienvenue sur <strong>Very Bad Split</strong> !</p>
            <p>Voici votre code de vérification :</p>
            <p class='code'>$code</p>
        ";

        return self::sendMail($mail, "$prenom $nom", $subject, $bodyContent);
    }

    public static function sendResetLink($mail, $nom, $prenom, $link)
    {
        $subject = "Réinitialisation de mot de passe - VeryBadSplit";
        $bodyContent = "
            <h2>Bonjour $prenom $nom,</h2>
            <p>Vous avez demandé à réinitialiser votre mot de passe ?</p>
            <p>Si oui, cliquez sur le bouton ci-dessous :</p>
            <a href='$link' class='button'>Réinitialiser le mot de passe</a>
            <p style='margin-top: 20px;'>Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer ce message.</p>
        ";

        return self::sendMail($mail, "$prenom $nom", $subject, $bodyContent);
    }
}
