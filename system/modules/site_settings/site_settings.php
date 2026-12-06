<?php
/*
Name: Site settings
Description: Local installation settings with translated field descriptions.
Version: 1.0.0
Type: Module
*/
class site_settings
{
    private static function esc($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
    private function text($key) { return $GLOBALS['LANG']['site_settings'][$key] ?? $key; }

    private static function groups(array $values)
    {
        $definitions = [
            'general' => ['www-root', 'title', 'language', 'timezone'],
            'appearance' => ['template', 'tpl_domain', 'tpl_email'],
            'mail' => ['smtp_host', 'smtp_encrypt', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_mail', 'smtp_from_name', 'from_email', 'smtp_BCC'],
            'files' => ['uploadDir', 'uploadType', 'thumbnailsize'],
            'security' => ['allow_signup', 'allow_lostpassword', 'allow_install', 'salt', 'install_password'],
            'database' => ['dbHost', 'dbName', 'dbUser', 'dbPass', 'dbPrefix', 'public_tables', 'noExecSql'],
            'updates' => ['repoUrl', 'repoUrlAddons', 'repoUrlAuth', 'UpdateServer'],
            'advanced' => ['displayErrors', 'displayDebug', 'allow_log', 'allow_company', 'TheCompanyPage', 'ftp_host', 'ftp_port', 'ftp_user', 'ftp_pass', 'ftp_remotepath'],
        ];
        $groups = [];
        foreach ($definitions as $group => $keys) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $values)) {
                    $groups[$group][$key] = $values[$key];
                    unset($values[$key]);
                }
            }
        }
        if ($values) $groups['other'] = $values;
        return $groups;
    }

    private static function templates()
    {
        $path = defined('TPLPATH') ? TPLPATH : dirname(rtrim(SYSPATH, '/\\')) . '/tpl/';
        $names = [];
        foreach (is_dir($path) ? scandir($path) : [] as $name) {
            if ($name[0] !== '.' && is_dir($path . '/' . $name) && is_file($path . '/' . $name . '/index.tpl')) $names[] = $name;
        }
        natcasesort($names);
        return array_values($names);
    }

    // Read files separately: runtime CONFIG may also contain module and company settings.
    public static function readFile($path)
    {
        $previous = $GLOBALS['CONFIG'] ?? [];
        $GLOBALS['CONFIG'] = [];
        try {
            if (is_file($path)) include $path;
            return $GLOBALS['CONFIG'];
        } finally {
            $GLOBALS['CONFIG'] = $previous;
        }
    }

    public static function convert($value, $sample)
    {
        if (!is_string($value)) throw new InvalidArgumentException('value');
        if (is_array($sample)) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) throw new InvalidArgumentException('JSON');
            return $decoded;
        }
        if (is_bool($sample)) {
            if ($value !== '0' && $value !== '1') throw new InvalidArgumentException('boolean');
            return $value === '1';
        }
        if (is_int($sample)) {
            if (filter_var($value, FILTER_VALIDATE_INT) === false) throw new InvalidArgumentException('integer');
            return (int)$value;
        }
        if (is_float($sample)) {
            if (!is_numeric($value) || !is_finite((float)$value)) throw new InvalidArgumentException('number');
            return (float)$value;
        }
        return $value;
    }

    public static function writeFile($path, array $values, $revision)
    {
        // A dedicated lock also works when replacing the config file atomically.
        $lock = @fopen($path . '.lock', 'c');
        if (!$lock) throw new RuntimeException('write_error');
        $temp = false;
        try {
            if (!flock($lock, LOCK_EX)) throw new RuntimeException('write_error');
            $current = is_file($path) ? hash_file('sha256', $path) : '';
            if (!hash_equals($current, $revision)) throw new RuntimeException('conflict');
            $output = "<?php\n// Local installation overrides, saved by Site settings.\n";
            foreach ($values as $key => $value) {
                $output .= '$GLOBALS[\'CONFIG\'][' . var_export($key, true) . '] = ' . var_export($value, true) . ";\n";
            }
            $temp = tempnam(dirname($path), '.site-settings-');
            if (!$temp || file_put_contents($temp, $output) !== strlen($output)) throw new RuntimeException('write_error');
            $mode = is_file($path) ? (fileperms($path) & 0777) : 0600;
            if (!@chmod($temp, $mode) || !@rename($temp, $path)) throw new RuntimeException('write_error');
            if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
        } finally {
            if ($temp && is_file($temp)) @unlink($temp);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function __construct($settings = [])
    {
        require __DIR__ . '/lang/en.php';
        if (($GLOBALS['CONFIG']['language'] ?? 'en') === 'sv') require __DIR__ . '/lang/sv.php';
        if (!isSuperUser()) {
            print '<p role="alert">' . self::esc($this->text('denied')) . '</p>';
            return;
        }
        $path = SYSPATH . 'configs/localconfig.inc.php';
        $revision = is_file($path) ? hash_file('sha256', $path) : '';
        $defaults = self::readFile(SYSPATH . 'configs/config.inc.php');
        $local = self::readFile($path);
        $effective = array_replace($defaults, $local);
        $templates = self::templates();
        $timezones = timezone_identifiers_list();
        if (empty($_SESSION['site_settings_token'])) $_SESSION['site_settings_token'] = bin2hex(random_bytes(32));
        $message = '';
        $recipient = '';
        if (function_exists('getUserID')) {
            $user = db::getInstance()->o_get_row('user', 'SELECT email FROM [table] WHERE id=' . (int)getUserID());
            $recipient = $user['email'] ?? '';
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['site_settings_test_mail'])) {
            if (!is_string($_POST['site_settings_token'] ?? null) || !hash_equals($_SESSION['site_settings_token'], $_POST['site_settings_token'])) {
                $message = 'csrf';
            } elseif (!is_string($_POST['test_mail_recipient'] ?? null) || !filter_var(trim($_POST['test_mail_recipient']), FILTER_VALIDATE_EMAIL)) {
                $message = 'test_mail_invalid';
            } else {
                $recipient = trim($_POST['test_mail_recipient']);
                $previous = $GLOBALS['CONFIG'];
                try {
                    // Use saved installation settings, including immediately after saving.
                    $GLOBALS['CONFIG'] = array_replace($previous, $effective);
                    $mail = new mail();
                    $mail->module = 'site_settings';
                    $mail->Timeout = 15;
                    $mail->addAddresses($recipient);
                    $mail->Subject = $this->text('test_mail_subject');
                    $mail->msgHTML('<p>' . self::esc($this->text('test_mail_body')) . '</p>');
                    $message = $mail->GO() ? 'test_mail_sent' : 'test_mail_failed';
                } catch (\Throwable $e) {
                    $message = 'test_mail_failed';
                } finally {
                    $GLOBALS['CONFIG'] = $previous;
                }
            }
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['site_settings_save'])) {
            try {
                if (!is_string($_POST['site_settings_token'] ?? null) || !hash_equals($_SESSION['site_settings_token'], $_POST['site_settings_token'])) throw new RuntimeException('csrf');
                $posted = $_POST['values'] ?? null;
                $reset = $_POST['reset'] ?? [];
                if (!is_array($posted) || !is_array($reset) || !is_string($_POST['revision'] ?? null)) throw new RuntimeException('invalid');
                $next = $local;
                foreach ($effective as $key => $sample) {
                    if (isset($reset[$key]) && array_key_exists($key, $defaults)) { unset($next[$key]); continue; }
                    if (!array_key_exists($key, $posted)) throw new RuntimeException('invalid');
                    if (self::secret($key) && $posted[$key] === '') continue;
                    try { $value = self::convert($posted[$key], $sample); }
                    catch (InvalidArgumentException $e) { throw new RuntimeException('invalid'); }
                    if ($key === 'template' && $value !== $sample && !in_array($value, $templates, true)) throw new RuntimeException('invalid');
                    if ((strpos($key, 'allow_') === 0 || in_array($key, ['displayErrors', 'displayDebug', 'noExecSql'], true)) && !in_array($value, [0, 1, '0', '1', false, true], true)) throw new RuntimeException('invalid');
                    if ($key === 'timezone' && !in_array($value, $timezones, true)) throw new RuntimeException('invalid');
                    // Do not freeze inherited defaults into the local file.
                    if ($value !== $sample) $next[$key] = $value;
                }
                self::writeFile($path, $next, $_POST['revision']);
                $local = $next;
                $effective = array_replace($defaults, $local);
                $revision = hash_file('sha256', $path);
                $message = 'saved';
            } catch (RuntimeException $e) { $message = $e->getMessage(); }
        }
        print <<<'CSS'
<style>
.site-settings{max-width:960px}
.site-settings-nav{display:flex;flex-wrap:wrap;gap:.5rem;margin:1.5rem 0}
.site-settings-nav a{border:1px solid #cbd5e1;border-radius:6px;padding:.5rem .8rem;text-decoration:none}
.site-settings-nav a:hover,.site-settings-nav a:focus-visible{background:#eef2f6;color:#172033}
.site-settings-group{border:1px solid #cbd5e1;border-radius:8px;margin-bottom:1rem;scroll-margin-top:1rem}
.site-settings-group>summary{cursor:pointer;padding:1rem;font-weight:600;font-size:1.1em}
.site-settings-group[open]>summary{border-bottom:1px solid #e2e8f0}
.site-settings-count{font-size:.85em;font-weight:normal;margin-left:.5rem;color:#64748b}
.site-settings-fields{padding:1rem}
.site-settings .site-settings-field{margin:0 0 1.5rem;padding:1rem;min-width:0;border:1px solid #e2e8f0;border-radius:6px}
.site-settings-field:last-child{margin-bottom:0}
.site-settings-field legend{font-weight:600}
.site-settings-field p{margin:.5rem 0}
.site-settings-field code{overflow-wrap:anywhere}
.site-settings .site-settings-actions{position:sticky;bottom:0;padding:1rem;background:#fff;border-top:1px solid #cbd5e1;z-index:2;display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
.site-settings-actions button{margin:0}
.site-settings-actions span{color:#475569}
.site-settings-test-mail{scroll-margin-top:1rem}
@media(max-width:600px){.site-settings-fields{padding:.5rem}.site-settings-nav a{flex:1 1 auto;text-align:center}}
</style>
CSS;
        print '<section class="site-settings"><h2>' . self::esc($this->text('title')) . '</h2><p>' . self::esc($this->text('intro')) . '</p>';
        if ($message) print '<p role="status">' . self::esc($this->text($message)) . '</p>';
        $groups = self::groups($effective);
        print '<nav class="site-settings-nav" aria-label="' . self::esc($this->text('navigation')) . '">';
        foreach ($groups as $group => $fields) {
            print '<a href="#site-settings-' . $group . '">' . self::esc($this->text('group_' . $group)) . '</a>';
        }
        print '<a href="#site-settings-test-mail">' . self::esc($this->text('test_mail_title')) . '</a></nav>';
        print '<form method="post"><input type="hidden" name="site_settings_save" value="1"><input type="hidden" name="site_settings_token" value="' . self::esc($_SESSION['site_settings_token']) . '"><input type="hidden" name="revision" value="' . self::esc($revision) . '">';
        $firstGroup = true;
        foreach ($groups as $group => $fields) {
            print '<details class="site-settings-group" id="site-settings-' . $group . '"' . ($firstGroup ? ' open' : '') . '><summary>' . self::esc($this->text('group_' . $group)) . '<span class="site-settings-count">(' . count($fields) . ')</span></summary><div class="site-settings-fields">';
            $firstGroup = false;
            foreach ($fields as $key => $value) {
                $label = $GLOBALS['LANG']['site_settings']['fields'][$key] ?? [$key, $this->text('custom')];
                $id = 'site-setting-' . bin2hex($key);
                $name = 'values[' . $key . ']';
                print '<fieldset class="site-settings-field"><legend>' . self::esc($label[0]) . '</legend><label for="' . $id . '">' . self::esc($label[1]) . '</label><p><code>' . self::esc($key) . '</code> · ' . self::esc($this->text(array_key_exists($key, $local) ? 'local' : 'inherited')) . '</p>';
                if ($key === 'timezone') {
                    print '<select style="width:100%" id="' . $id . '" name="' . self::esc($name) . '" required>';
                    if (!in_array($value, $timezones, true)) print '<option value="" selected disabled>' . self::esc($this->text('choose_timezone')) . '</option>';
                    foreach ($timezones as $timezone) {
                        print '<option value="' . self::esc($timezone) . '"' . ($timezone === $value ? ' selected' : '') . '>' . self::esc($timezone) . '</option>';
                    }
                    print '</select>';
                } elseif ($key === 'template') {
                    print '<select style="width:100%" id="' . $id . '" name="' . self::esc($name) . '">';
                    // Keep an unavailable current value visible without silently changing it.
                    if (!in_array($value, $templates, true)) print '<option selected value="' . self::esc($value) . '">' . self::esc($value . ' (' . $this->text('template_missing') . ')') . '</option>';
                    foreach ($templates as $template) {
                        print '<option value="' . self::esc($template) . '"' . ($template === $value ? ' selected' : '') . '>' . self::esc($template) . '</option>';
                    }
                    print '</select>';
                } elseif (is_array($value)) {
                    print '<textarea style="width:100%;box-sizing:border-box" rows="4" id="' . $id . '" name="' . self::esc($name) . '">' . self::esc(json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</textarea><p>' . self::esc($this->text('json')) . '</p>';
                } else {
                    $secret = self::secret($key);
                    print '<input style="width:100%;box-sizing:border-box" id="' . $id . '" name="' . self::esc($name) . '" type="' . ($secret ? 'password' : (is_int($value) || is_float($value) ? 'number' : 'text')) . '" step="any" autocomplete="' . ($secret ? 'new-password' : 'off') . '" value="' . self::esc($secret ? '' : (is_bool($value) ? (int)$value : $value)) . '">';
                    if ($secret) print '<p>' . self::esc($this->text('secret')) . '</p>';
                }
                if (array_key_exists($key, $defaults)) print '<p><label><input type="checkbox" name="reset[' . self::esc($key) . ']" value="1"> ' . self::esc($this->text('reset')) . '</label></p>';
                print '</fieldset>';
            }
            print '</div></details>';
        }
        print '<div class="site-settings-actions"><button type="submit">' . self::esc($this->text('save')) . '</button><span>' . self::esc($this->text('save_all')) . '</span></div></form>';
        $mailOpen = isset($_POST['site_settings_test_mail']) ? ' open' : '';
        print '<details class="site-settings-group site-settings-test-mail" id="site-settings-test-mail"' . $mailOpen . '><summary>' . self::esc($this->text('test_mail_title')) . '</summary><div class="site-settings-fields"><form method="post"><fieldset class="site-settings-field"><legend>' . self::esc($this->text('test_mail_title')) . '</legend><p>' . self::esc($this->text('test_mail_intro')) . '</p>';
        print '<input type="hidden" name="site_settings_token" value="' . self::esc($_SESSION['site_settings_token']) . '"><label for="test-mail-recipient">' . self::esc($this->text('test_mail_recipient')) . '</label> <input type="email" id="test-mail-recipient" name="test_mail_recipient" required value="' . self::esc($recipient) . '"> <button type="submit" name="site_settings_test_mail" value="1">' . self::esc($this->text('test_mail_send')) . '</button></fieldset></form></div></details></section>';
        print <<<'JS'
<script>
(function () {
    document.querySelectorAll('.site-settings').forEach(function (root) {
        function reveal(hash) {
            var group = Array.from(root.querySelectorAll('.site-settings-group')).find(function (item) {
                return '#' + item.id === hash;
            });
            if (group) group.open = true;
        }
        root.querySelectorAll('.site-settings-nav a').forEach(function (link) {
            link.addEventListener('click', function () { reveal(link.getAttribute('href')); });
        });
        // Required fields inside a closed section must be visible before the browser focuses them.
        root.addEventListener('invalid', function (event) {
            var group = event.target.closest('.site-settings-group');
            if (group) group.open = true;
        }, true);
        reveal(window.location.hash);
        window.addEventListener('hashchange', function () { reveal(window.location.hash); });
    });
})();
</script>
JS;
    }

    private static function secret($key) { return in_array($key, ['dbPass', 'smtp_pass', 'ftp_pass', 'salt', 'install_password', 'repoUrlAuth'], true) || (bool)preg_match('/(?:password|secret|token)$|_pass$/i', $key) && strpos($key, 'allow_') !== 0; }
}
