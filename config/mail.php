<?php
$configuration = [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'username'   => '',
    'password'   => '',
    'from_email' => '',
    'from_name'  => 'AutoPrestige',
];

$variablesEnvironnement = [
    'host'       => 'AUTOPRESTIGE_SMTP_HOST',
    'port'       => 'AUTOPRESTIGE_SMTP_PORT',
    'username'   => 'AUTOPRESTIGE_SMTP_USERNAME',
    'password'   => 'AUTOPRESTIGE_SMTP_PASSWORD',
    'from_email' => 'AUTOPRESTIGE_SMTP_FROM_EMAIL',
    'from_name'  => 'AUTOPRESTIGE_SMTP_FROM_NAME',
];
foreach ($variablesEnvironnement as $cle => $variable) {
    $valeur = getenv($variable);
    if ($valeur !== false && $valeur !== '') {
        $configuration[$cle] = $cle === 'port' ? (int) $valeur : $valeur;
    }
}

$fichierLocal = __DIR__ . '/mail.local.php';
if (is_file($fichierLocal)) {
    $configurationLocale = require $fichierLocal;
    if (!is_array($configurationLocale)) {
        throw new UnexpectedValueException('The local mail configuration must return an array.');
    }
    $configuration = array_replace($configuration, $configurationLocale);
}

return $configuration;
