<?php

class menu_icon
{
    private const TABLER_DIRECTORY = 'resources/plugins/tabler-icons/icons/outline/';

    private static function directories(): array
    {
        $template = $GLOBALS['CONFIG']['template'] ?? 'default';
        $default = 'tpl/default/icons/';
        $directories = [$default, self::TABLER_DIRECTORY];
        if ($template !== 'default' && preg_match('/\A[a-zA-Z0-9_-]+\z/', $template)) {
            array_unshift($directories, 'tpl/' . $template . '/icons/');
        }
        return $directories;
    }

    public static function validName($name): bool
    {
        return is_string($name) && preg_match('/\A[a-z0-9][a-z0-9_-]{0,127}\z/', $name) === 1;
    }

    public static function tablerUrl($name): ?string
    {
        if (!self::validName($name)) {
            return null;
        }
        $file = self::TABLER_DIRECTORY . $name . '.svg';
        if (!is_file(ROOTPATH . $file)) {
            return null;
        }
        $base = defined('URLBASE') ? URLBASE : $GLOBALS['CONFIG']['www-root'];
        return rtrim($base, '/') . '/' . $file;
    }

    public static function url($name): ?string
    {
        if (!self::validName($name)) {
            return null;
        }
        static $urls = [];
        $directories = self::directories();
        $key = $directories[0] . $name;
        if (!array_key_exists($key, $urls)) {
            $urls[$key] = null;
            foreach ($directories as $directory) {
                $file = $directory . $name . '.svg';
                if (is_file(ROOTPATH . $file)) {
                    $urls[$key] = rtrim(URLBASE, '/') . '/' . $file;
                    break;
                }
            }
        }
        return $urls[$key];
    }

    public static function catalog(): array
    {
        $catalog = [];
        foreach (self::directories() as $directory) {
            $names = [];
            foreach (glob(ROOTPATH . $directory . '*.svg', GLOB_NOSORT) ?: [] as $file) {
                $name = basename($file, '.svg');
                if (self::validName($name) && is_file($file)) {
                    $names[] = $name;
                }
            }
            $catalog[rtrim(URLBASE, '/') . '/' . $directory] = $names;
        }
        return $catalog;
    }

    public static function image(?string $url): string
    {
        if ($url === null || $url === '') {
            return '';
        }
        $imageSrc = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $maskUrl = strtr($url, ["\\" => "\\\\", '"' => '\\"', "\r" => '\\d ', "\n" => '\\a ', "\f" => '\\c ']);
        $maskStyle = htmlspecialchars('--menu-icon-image:url("' . $maskUrl . '")', ENT_QUOTES, 'UTF-8');
        return '<span class="menu-icon" aria-hidden="true" style="' . $maskStyle . '"><img src="' . $imageSrc
            . '" alt="" width="16" height="16" style="vertical-align:middle"></span> ';
    }
}
