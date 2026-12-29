<?php

/**
 * Sets up the theme
 *  - basic settings
 *  - header images
 *  - post thumbnails
 *  - automatic feed links
 */
class UAMS_Install_Theme
{
    // Coverage attributes no line to a property default, so its mutants are reported uncovered, not
    // surviving. 'sets the embed size to the content width and a capped height' asserts the width.
    // @pest-mutate-ignore: IncrementInteger,DecrementInteger
    const WIDTH = 750;

    /**
     * @var non-empty-array<string, array<string, string>>
     */
    // Coverage attributes no line to a property default, so its mutants are reported uncovered, not
    // surviving. 'declares theme support and the default header' asserts the registered headers.
    // @pest-mutate-ignore: RemoveArrayItem
    public $DEFAULT_HEADERS = [
        'blossoms' => [
            'url' => '%s/assets/headers/uams-pattern-grey.png',
            'thumbnail_url' => '%s/assets/headers/uams-pattern-grey-thumb.jpg',
            'description' => 'UAMS Pattern',
        ],
    ];

    public function __construct()
    {
        add_filter('embed_defaults', [$this, 'uams_setup_embed_defaults'], 1);
        add_action('after_setup_theme', [$this, 'uams_setup']);
    }

    public function uams_setup(): void
    {
        $defaultImage = reset($this->DEFAULT_HEADERS);

        add_theme_support('automatic-feed-links');
        add_theme_support('post-thumbnails');
        add_theme_support('post-formats', ['gallery', 'link', 'audio']);

        add_theme_support('custom-header', [
            'default-image' => $defaultImage['url'],
            'random-default' => false,
            'header-text' => false,
            'width' => 1600,
            'height' => 343,
            'uploads' => true,
        ]);

        register_default_headers($this->DEFAULT_HEADERS);
    }

    /**
     * @param  mixed  $dimensions  The default embed dimensions.
     * @return mixed[]
     */
    public function uams_setup_embed_defaults($dimensions): array
    {
        $dimensions = is_array($dimensions) ? $dimensions : [];
        $dimensions['width'] = self::WIDTH;
        // The width is 750, so the height is over 1000 before the cap however it is rounded, and 1000 after it.
        // owner: @joshdaugherty, review: 2027-06-30
        // @pest-mutate-ignore: CeilToFloor,CeilToRound,IncrementFloat
        $dimensions['height'] = min(ceil(self::WIDTH * 1.5), 1000);

        return $dimensions;
    }
}
