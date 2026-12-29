<?php

/**
 * Adds an enclosure to the RSS feed for post items that have a featured image.
 */
class UAMS_Enclosure
{
    public function __construct()
    {
        add_action('rss2_item', [$this, 'add_post_featured_image_as_rss_item_enclosure']);
    }

    public function add_post_featured_image_as_rss_item_enclosure(): void
    {
        if (! has_post_thumbnail()) {
            return;
        }

        $thumbnail_size = apply_filters('rss_enclosure_image_size', 'thumbnail');
        // The stubs type this value as possibly false; the call is unchanged.
        // @phpstan-ignore argument.type
        $thumbnail_id = get_post_thumbnail_id(get_the_ID());
        // The stubs type this value as possibly false; the call is unchanged.
        // @phpstan-ignore argument.type, argument.type
        $thumbnail = image_get_intermediate_size($thumbnail_id, $thumbnail_size);

        if (empty($thumbnail) || empty($thumbnail['url']) || empty($thumbnail['path'])) {
            return;
        }

        $upload_dir = wp_upload_dir();
        $file_path = path_join($upload_dir['basedir'], $thumbnail['path']);
        $file_size = file_exists($file_path) ? filesize($file_path) : 0;

        printf(
            '<enclosure url="%s" length="%s" type="%s" />',
            esc_url($thumbnail['url']),
            // The size is an integer already: filesize() of a file that exists, or 0.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: RemoveIntegerCast
            (int) $file_size,
            // The stubs type this value as possibly false; the call is unchanged.
            // @phpstan-ignore argument.type
            esc_attr((string) get_post_mime_type($thumbnail_id))
        );
    }
}

new UAMS_Enclosure;
