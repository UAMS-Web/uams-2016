<?php

class UAMS_GoogleApps
{
    public function __construct()
    {
        // Turns an iframe into a shortcode for parsing
        add_filter('pre_kses', [$this, 'uams_google_calendar_embed_to_shortcode']);
        // GoogleApps shortcode
        add_shortcode('googleapps', [$this, 'uams_google_calendar_shortcode']);
    }

    /**
     * Render the Google Apps embed shortcode.
     *
     * @param  array<string, mixed>|string  $atts  The shortcode attributes.
     * @return string The embed markup.
     */
    public function uams_google_calendar_shortcode($atts): string
    {
        $params = shortcode_atts([
            'query' => '',
            // Any value but 'calendar/embed' renders nothing, so another default acts like an empty one.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            'dir' => '',
            'width' => 620,
            'height' => 500,
            'app' => 'calendar',
            // WordPress passes an empty string for a shortcode with no attributes, and shortcode_atts() casts it to an array.
            // @phpstan-ignore argument.type
        ], $atts, 'googleapps');

        if ($params['dir'] === 'calendar/embed') {
            return sprintf(
                '<div class="googleapps-%s"><iframe width="%s" height="%s" style="border:0" scrolling="no" marginheight="0" marginwidth="0" src="https://www.google.com/calendar/embed?%s"></iframe></div>',
                esc_attr($params['app']),
                // The stubs type this value as possibly false; the call is unchanged.
                // @phpstan-ignore argument.type
                esc_attr($params['width']),
                // The stubs type this value as possibly false; the call is unchanged.
                // @phpstan-ignore argument.type
                esc_attr($params['height']),
                esc_attr($params['query'])
            );
        }

        return '';
    }

    /**
     * Convert Google calendar iframes in the content to shortcodes.
     *
     * Only an iframe whose path is `calendar/embed` is converted; any other embed is left as it is.
     *
     * @param  mixed  $content  The content to filter.
     * @return mixed The filtered content, or the input when it is empty or not a string.
     */
    public function uams_google_calendar_embed_to_shortcode($content)
    {
        if (empty($content) || ! is_string($content)) {
            return $content;
        }

        // The address is matched inside its own quotes, so a match cannot run on into a later iframe.
        // A match returns null when it reaches a PCRE limit, on very long text: the content is then kept as it is.
        // The callback documents the matches as a list of strings; these patterns name no group, so they are one.
        // @phpstan-ignore argument.type
        $content = preg_replace_callback('#&lt;iframe\s[^&]*?(?:&(?!gt;)[^&]*?)*?src="https?://[^"/]*\.google\.[^"/]*/calendar/embed\?([^"]+)"[^&]*?(?:&(?!gt;)[^&]*?)*?&gt;\s*&lt;/iframe&gt;\s*(?:&lt;br\s*/?&gt;)?\s*#i', [$this, 'uams_google_calendar_embed_to_shortcode_callback'], $content) ?? $content;

        // @phpstan-ignore argument.type
        return preg_replace_callback('!\<iframe\s[^>]*?src="https?://[^"/]*\.google\.[^"/]*/calendar/embed\?([^"]+)"[^>]*?\>\s*\</iframe\>\s*!i', [$this, 'uams_google_calendar_embed_to_shortcode_callback'], $content) ?? $content;
    }

    /**
     * Build the shortcode for one matched iframe.
     *
     * @param  array<int, string>  $match  The regular expression matches.
     * @return string The shortcode.
     */
    public function uams_google_calendar_embed_to_shortcode_callback($match): string
    {
        if (preg_match('/\bwidth=[\'"](\d+)/', $match[0], $width)) {
            $width = min([
                // The match is all digits: min() compares it as a number, and the cast below makes it an integer.
                // owner: @joshdaugherty, review: 2027-06-30
                // @pest-mutate-ignore: RemoveIntegerCast
                (int) $width[1],
                630,
            ]);
        } else {
            $width = 630;
        }

        if (preg_match('/\bheight=[\'"](\d+)/', $match[0], $height)) {
            // The match is all digits, and `%d` prints it as the same integer.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: RemoveIntegerCast
            $height = (int) $height[1];
        } else {
            $height = 500;
        }

        $url = $match[1] ?? '';

        return sprintf(
            '[googleapps dir="calendar/embed" query="%s" width="%d" height="%d"]',
            esc_attr($url),
            // `%d` prints the width as the same integer without the cast.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: RemoveIntegerCast
            (int) $width,
            $height
        );
    }
}

new UAMS_GoogleApps;
