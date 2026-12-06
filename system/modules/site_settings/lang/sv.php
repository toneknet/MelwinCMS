<?php
// AJAX loads the selected language directly, without the router's English fallback.
if (!isset($GLOBALS['LANG']['site_settings']['fields'])) {
    require __DIR__ . '/en.php';
}
$GLOBALS['LANG']['site_settings'] = array_replace($GLOBALS['LANG']['site_settings'], [
    'navigation' => 'Inställningsavsnitt',
    'save_all' => 'Sparar ändringar i alla avsnitt.',
    'group_general' => 'Allmänt',
    'group_appearance' => 'Utseende',
    'group_mail' => 'E-post',
    'group_files' => 'Filer och uppladdning',
    'group_security' => 'Konton och säkerhet',
    'group_database' => 'Databas',
    'group_updates' => 'Uppdateringar',
    'group_advanced' => 'Avancerat',
    'group_other' => 'Övriga inställningar',
    'title' => 'Installationsinställningar',
    'template_missing' => 'saknas',
    'choose_timezone' => 'Välj en giltig tidszon',
    'intro' => 'Inställningar från config.inc.php och localconfig.inc.php. Endast lokala värden sparas. Ändringar gäller från nästa sidladdning. Flaggor anges med 0 (av) eller 1 (på).',
    'denied' => 'Endast superanvändare får hantera installationsinställningar.',
    'saved' => 'Lokala inställningar sparade. Ladda om sidan för att använda dem.',
    'save' => 'Spara lokala inställningar',
    'reset' => 'Använd standardvärdet (ta bort lokal inställning)',
    'local' => 'Lokalt värde', 'inherited' => 'Standardvärde',
    'secret' => 'Lämna tomt för att behålla befintligt värde. Återställ för att använda standardvärdet.',
    'json' => 'Lista eller struktur: ange giltig JSON, exempelvis ["pdf", "jpg"].',
    'custom' => 'Lokal inställning. Läs modulens dokumentation innan du ändrar den.',
    'invalid' => 'Ogiltigt värde. Inget sparades. Kontrollera tal, tidszon och JSON-listor.',
    'csrf' => 'Säkerhetstoken är ogiltig. Ladda om sidan och försök igen.',
    'conflict' => 'Filen har ändrats sedan formuläret öppnades. Ladda om innan du sparar.',
    'write_error' => 'Kunde inte spara localconfig. Kontrollera filsystemets skrivrättigheter.',
]);
$siteSettingsFields = [
'www-root' => ['Webbplatsens adress', 'Basadress till installationen.'],
'title' => ['Webbplatsens titel', 'Namnet som visas på webbplatsen.'],
'language' => ['Språk', 'Språkkod, exempelvis sv eller en.'],
'timezone' => ['Tidszon', 'Välj en tidszon från serverns lista, exempelvis Europe/Stockholm för Sverige. Sommartid hanteras automatiskt.'],
'displayErrors' => ['Visa fel', 'Visa PHP-fel (0 eller 1). Kan visa känslig information.'],
'displayDebug' => ['Felsökningsinformation', 'Aktivera felsökningsinformation (0 eller 1).'],
'dbUser' => ['Databasanvändare', 'Användarnamn till databasen.'],
'dbPass' => ['Databaslösenord', 'Lösenord för databasanslutningen.'],
'dbName' => ['Databasnamn', 'Databasen som installationen använder.'],
'dbHost' => ['Databasserver', 'Databasserverns värdnamn.'],
'dbPrefix' => ['Tabellprefix', 'Prefix för befintliga tabeller. Ändring flyttar inte tabeller.'],
'public_tables' => ['Delade tabeller', 'Kommaseparerade tabeller som delas mellan företag.'],
'template' => ['Tema', 'Katalognamn under tpl/.'],
'salt' => ['Lösenordssalt', 'Ändring kan göra befintliga lösenord ogiltiga.'],
'noExecSql' => ['Stoppa SQL-körning', 'Stoppa SQL-körning (0 eller 1).'],
'TheCompanyPage' => ['Företagssida', 'Sid-ID för företagssidan.'],
'install_password' => ['Installationslösenordets hash', 'Lagrad lösenordshash, inte lösenord i klartext.'],
'uploadDir' => ['Uppladdningskatalog', 'Katalog för uppladdade filer.'],
'uploadType' => ['Tillåtna filändelser', 'JSON-lista över tillåtna filändelser.'],
'repoUrl' => ['Systemets kodförråd', 'Repo-adress för systemuppdateringar.'],
'repoUrlAddons' => ['Tilläggens kodförråd', 'Repo-adress för tillägg.'],
'repoUrlAuth' => ['Repo-autentisering', 'Autentisering för åtkomst till kodförråd.'],
'thumbnailsize' => ['Miniatyrstorlek', 'JSON-objekt med x och y i pixlar.'],
'smtp_host' => ['SMTP-server', 'E-postserverns värdnamn.'],
'smtp_encrypt' => ['E-postkryptering', 'Tomt, SSL eller STARTTLS.'],
'smtp_port' => ['SMTP-port', 'E-postserverns port, vanligen 465 eller 587.'],
'smtp_user' => ['SMTP-användare', 'Användarnamn för utgående e-post.'],
'smtp_pass' => ['SMTP-lösenord', 'Lösenord för utgående e-post.'],
'smtp_mail' => ['SMTP-avsändaradress', 'Avsändaradress för SMTP.'],
'smtp_from_name' => ['Avsändarnamn', 'Visningsnamn för utgående e-post.'],
'from_email' => ['Standardavsändare', 'Standardadress för avsändare.'],
'smtp_BCC' => ['Hemliga kopior', 'JSON-lista över adresser för hemliga kopior.'],
'ftp_host' => ['FTP-server', 'FTP-server för äldre filskrivning. Denna modul sparar direkt i det lokala filsystemet.'],
'ftp_port' => ['FTP-port', 'Port för FTP-anslutningar.'],
'ftp_user' => ['FTP-användare', 'Användarnamn för FTP.'],
'ftp_pass' => ['FTP-lösenord', 'Lösenord för FTP.'],
'ftp_remotepath' => ['FTP-fjärrkatalog', 'Installationens sökväg på FTP-servern.'],
'UpdateServer' => ['Uppdateringstjänst', 'Adress till versionstjänsten.'],
'allow_signup' => ['Tillåt registrering', 'Tillåt nya konton (0 eller 1).'],
'allow_lostpassword' => ['Lösenordsåterställning', 'Tillåt lösenordsåterställning (0 eller 1).'],
'allow_install' => ['Tillåt installation', 'Tillåt installationsläge (0 eller 1).'],
'allow_company' => ['Företagsstöd', 'Aktivera företagsstöd (0 eller 1).'],
'allow_log' => ['Loggning', 'Aktivera loggning (0 eller 1).'],
'tpl_domain' => ['Temats domän', 'Domän som visas i temat.'],
'tpl_email' => ['Temats e-post', 'Kontaktadress som visas i temat.'],
];
$GLOBALS['LANG']['site_settings']['fields'] = array_replace($GLOBALS['LANG']['site_settings']['fields'], $siteSettingsFields);
unset($siteSettingsFields);
$GLOBALS['LANG']['site_settings']['test_mail_title'] = 'Testa e-post';
$GLOBALS['LANG']['site_settings']['test_mail_intro'] = 'Spara e-postinställningarna först. Testet använder sparade inställningar, inte osparade ändringar. Din användares e-postadress är förifylld om den finns.';
$GLOBALS['LANG']['site_settings']['test_mail_recipient'] = 'Mottagare';
$GLOBALS['LANG']['site_settings']['test_mail_send'] = 'Skicka testmejl';
$GLOBALS['LANG']['site_settings']['test_mail_invalid'] = 'Ange en giltig e-postadress till mottagaren.';
$GLOBALS['LANG']['site_settings']['test_mail_sent'] = 'Mejlservern tog emot testmejlet. Kontrollera mottagarens inkorg och skräppost.';
$GLOBALS['LANG']['site_settings']['test_mail_failed'] = 'Kunde inte skicka testmejlet. Kontrollera sparade e-postinställningar och att PHPMailer är installerat.';
$GLOBALS['LANG']['site_settings']['test_mail_subject'] = 'Testmejl från MelwinCMS';
$GLOBALS['LANG']['site_settings']['test_mail_body'] = 'Detta testmejl skickades med de sparade e-postinställningarna i MelwinCMS.';
