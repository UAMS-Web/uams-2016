<?php

/**
 * This shortcode allows iFrames for editors.
 */
class UAMS_Iframes
{
    /**
     * @var mixed[]
     */
    public $ALLOWED_IFRAMES = [];

    public function __construct()
    {
        $this->ALLOWED_IFRAMES = $this->get_iframe_domains();
        add_shortcode('iframe', [$this, 'add_iframe']);
    }

    /**
     * Render the [iframe] shortcode when its source is on the allowed domain list.
     *
     * @param  array<string, mixed>|string  $atts
     */
    public function add_iframe($atts): string
    {
        $params = shortcode_atts([
            // A default that names no allowed host is refused below, like an empty one.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            'src' => '',
            'height' => get_option('embed_size_h'),
            'width' => get_option('embed_size_w'),
            // WordPress passes an empty string for a shortcode with no attributes, and shortcode_atts() casts it to an array.
            // @phpstan-ignore argument.type
        ], $atts, 'iframe');

        $params['src'] = esc_url($params['src'], ['http', 'https']);
        if (empty($params['src'])) {
            // An empty source has no host, so the host check below returns the same empty string.
            // owner: @joshdaugherty, review: 2027-06-30
            return ''; // @pest-mutate-ignore: RemoveEarlyReturn
        }

        $parsed = parse_url($params['src']);
        // A source with no host (a path or a query on the same site) is refused like an unlisted host.
        if (! isset($parsed['host']) || ! in_array($parsed['host'], $this->ALLOWED_IFRAMES, true)) {
            return '';
        }

        $iframeSrc = html_entity_decode($params['src']);
        $iframeQueryString = parse_url($iframeSrc, PHP_URL_QUERY);
        $parentQueryString = ! empty($_GET) ? http_build_query($_GET) : '';

        if (! empty($iframeQueryString) && ! empty($parentQueryString)) {
            // parse_url() returns text here: the condition above rules out null and false.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: RemoveStringCast
            parse_str((string) $iframeQueryString, $iframeQueryParams);
            parse_str($parentQueryString, $parentQueryParams);
            $query_merged = array_merge($iframeQueryParams, $parentQueryParams);
            $iframeSrc = str_replace($iframeQueryString, http_build_query($query_merged), $iframeSrc);
        } elseif (! empty($parentQueryString)) {
            $iframeSrc .= '?'.$parentQueryString;
        }

        $iframeSrc = esc_url($iframeSrc, ['http', 'https']);

        return sprintf(
            '<iframe src="%s" width="%s" height="%s" style="border:0"></iframe>',
            $iframeSrc,
            // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
            // @phpstan-ignore argument.type
            esc_attr($params['width']),
            // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
            // @phpstan-ignore argument.type
            esc_attr($params['height'])
        );
    }

    /**
     * List the domains an iframe source may use.
     *
     * @return list<string>
     */
    public function get_iframe_domains(): array
    {
        return [
            'uams.edu',
            'www.uams.edu',
            'uamshealth.com',
            'uamsonlinedev.com',
            'google.com',
            'docs.google.com',
            'youtube.com',
            'www.googletagmanager.com',
            'www.google.com',
            'www.youtube.com',
            'pgcalc.com',
            'www.pgcalc.com',
            'storify.com',
            'api.soundcloud.com',
            'flickr.com',
            'vimeo.com',
            'player.vimeo.com',
            'www.facebook.com',
            'facebook.com',
            'monday.com',
            'forms.monday.com',
        ];
    }
}

new UAMS_Iframes;
