<?php

class lang
{
    public function includeLang($SelLanguage, $filename, $ext = '.lng')
    {
        global $lang;

        if (!preg_match('/^[a-z]{2}$/', (string) $SelLanguage)) {
            $SelLanguage = 'de';
        }
        $file = site_path . 'lang' . DIRSEP . $SelLanguage . DIRSEP . $filename . $ext;
        if (is_file($file)) {
            include $file;
        }
    }
}
