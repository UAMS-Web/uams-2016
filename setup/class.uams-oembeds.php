<?php

// WordPress oEmbed max-width
// This file declares a class, so a test process loads it once, and that load covers the default: 'sets
// the content width and registers the providers on init when the file loads'. A width set beforehand is not covered.
// owner: @joshdaugherty, review: 2027-06-30
// @pest-mutate-ignore: CoalesceEqualToEqual
$content_width ??= 750;

/**
 * Custom UAMS oEmbeds
 */
class UAMS_OEmbeds
{
    public function __construct()
    {
        add_action('init', [$this, 'campus_map']);
    }

    public function campus_map(): void
    {
        wp_oembed_add_provider('http://uw.edu/maps/*', '//www.washington.edu/maps/api/oembed/place/');
        wp_oembed_add_provider('http://www.washington.edu/maps/*', '//www.washington.edu/maps/api/oembed/place/');
        wp_oembed_add_provider('https://uw.edu/maps/*', '//www.washington.edu/maps/api/oembed/place/');
        wp_oembed_add_provider('https://www.washington.edu/maps/*', '//www.washington.edu/maps/api/oembed/place/');
    }
}

new UAMS_OEmbeds;
