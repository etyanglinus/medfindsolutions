<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

class FooterPageMarkup
{
    public static function clean(string $html): string
    {
        $html = preg_replace('/<summary\b[^>]*>(.*?)<\/summary>/is', '<h3>$1</h3>', $html);
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'p,br,div,h1,h2,h3,h4,h5,h6,b,strong,i,em,u,s,blockquote,ul,ol[start],li,hr,a[href],table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan]');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);

        return trim((new HTMLPurifier($config))->purify($html));
    }
}
