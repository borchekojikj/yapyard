<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class Text
{
    /**
     * What a member wrote, safe to print, with web addresses turned into links.
     */
    public static function html(string $text): HtmlString
    {
        $html = '';

        // Every second part is a web address.
        foreach (preg_split('~(\bhttps?://[^\s<>"]*[^\s<>"\'.,;:!?)\]])~i', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
            $html .= $i % 2
                ? '<a href="' . e($part) . '" rel="nofollow ugc noopener" target="_blank">' . e($part) . '</a>'
                : e($part);
        }

        return new HtmlString($html);
    }
}
