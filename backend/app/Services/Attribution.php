<?php

namespace App\Services;

/** Turns what the website recorded about a visit (UTM tags, ad click ids, referrer) into a readable channel. */
class Attribution
{
    public const CLICK_IDS = ['gclid' => 'Google Ads', 'gbraid' => 'Google Ads', 'wbraid' => 'Google Ads', 'msclkid' => 'Microsoft Ads', 'ttclid' => 'TikTok Ads', 'fbclid' => 'Facebook / Instagram'];

    /** Enquiry columns from the "attribution" object the website sends. */
    public static function fromRequest(?array $a): array
    {
        if (! $a) return [];
        $s = fn ($k, $len = 255) => isset($a[$k]) && is_scalar($a[$k]) && trim((string) $a[$k]) !== '' ? mb_substr(trim((string) $a[$k]), 0, $len) : null;
        $click = null;
        foreach (array_keys(self::CLICK_IDS) as $k) if ($v = $s($k, 230)) { $click = "{$k}:{$v}"; break; }
        $row = [
            'source_page' => $s('page'), 'landing_page' => $s('landing'), 'referrer' => $s('referrer'),
            'utm_source' => $s('utm_source', 120), 'utm_medium' => $s('utm_medium', 120), 'utm_campaign' => $s('utm_campaign', 150), 'utm_term' => $s('utm_term', 150),
            'ad_click_id' => $click,
        ];
        $row['channel'] = self::channel($row);
        return $row;
    }

    public static function channel(array $r): string
    {
        $src = strtolower((string) ($r['utm_source'] ?? '')); $med = strtolower((string) ($r['utm_medium'] ?? ''));
        $clickType = $r['ad_click_id'] ? strstr($r['ad_click_id'], ':', true) : null;
        $paid = in_array($med, ['cpc', 'ppc', 'paid', 'paidsearch', 'paid_search', 'paidsocial', 'paid_social', 'paid-social', 'display', 'cpm', 'ads', 'ad'], true);
        $meta = (bool) preg_match('/facebook|instagram|^fb$|^ig$|meta/', $src);

        if (in_array($clickType, ['gclid', 'gbraid', 'wbraid'], true) || ($paid && str_contains($src, 'google'))) return 'Google Ads';
        if ($paid && $meta) return 'Meta Ads (Facebook / Instagram)';
        if ($clickType === 'msclkid' || ($paid && str_contains($src, 'bing'))) return 'Microsoft Ads';
        if ($clickType === 'ttclid' || ($paid && str_contains($src, 'tiktok'))) return 'TikTok Ads';
        if ($paid) return 'Paid: ' . ($r['utm_source'] ?: 'other');
        if ($med === 'email' || $src === 'newsletter') return 'Email';
        if (str_contains($src, 'whatsapp')) return 'WhatsApp';
        if ($src === 'gbp' || str_contains($med, 'business_profile') || str_contains($src, 'google_business')) return 'Google Business Profile';
        if ($src) return 'Campaign: ' . $r['utm_source'];
        if ($clickType === 'fbclid') return 'Social: Facebook / Instagram';

        $host = strtolower((string) parse_url((string) ($r['referrer'] ?? ''), PHP_URL_HOST));
        $host = preg_replace('/^(www|m|l|lm)\./', '', $host);
        if (! $host) return 'Direct';
        if (preg_match('/(^|\.)google\.|bing\.com|yahoo\.|duckduckgo\.com|yandex\.|ecosia\.org|baidu\.com/', $host)) return 'Organic search';
        if (preg_match('/chatgpt\.com|openai\.com|perplexity\.ai|gemini\.google|copilot\.microsoft|claude\.ai/', $host)) return 'AI assistants';
        if (str_contains($host, 'tripadvisor')) return 'Tripadvisor';
        if (preg_match('/facebook\.com|instagram\.com|fb\.me/', $host)) return 'Social: Facebook / Instagram';
        if (preg_match('/^t\.co$|twitter\.com|x\.com|linkedin\.com|youtube\.com|tiktok\.com|pinterest\.|snapchat\.com|reddit\.com/', $host)) return 'Social: other';
        if (preg_match('/whatsapp\.com|wa\.me/', $host)) return 'WhatsApp';
        if (str_contains($host, 'desertvoyagerstourism') || $host === 'localhost' || $host === '127.0.0.1') return 'Direct';
        return 'Referral: ' . $host;
    }
}
