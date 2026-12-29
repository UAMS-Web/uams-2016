<?php

//
// Adds a media caption to images in the media library
//

class UAMS_Media_Caption
{
    public function __construct()
    {
        add_filter('img_caption_shortcode', [$this, 'add_media_credit_to_caption_shortcode_filter'], 10, 3);
    }

    /**
     * Build the caption markup with the media credit appended.
     *
     * @param  string  $val  The filtered output; unused.
     * @param  array<string, mixed>  $attr  The caption shortcode attributes.
     * @param  string|null  $content  The caption shortcode content.
     * @return string|null
     */
    public function add_media_credit_to_caption_shortcode_filter($val, $attr, $content = null)
    {
        $atts = shortcode_atts([
            'id' => '',
            'align' => '',
            // The width is cast to an integer, and the cast of any text without a leading number is 0, as for ''.
            // owner: @joshdaugherty, review: 2027-06-30
            // @pest-mutate-ignore: EmptyStringToNotEmpty
            'width' => '',
            'caption' => '',
        ], $attr, 'caption');

        $width = (int) $atts['width'];
        $caption = $atts['caption'];
        $id = $atts['id'];
        $align = $atts['align'];

        if ($width < 1 || empty($caption)) {
            return $content;
        }

        $id_attr = '';
        $credit = '';

        if (! empty($id)) {
            $id_attr = 'id="'.esc_attr($id).'" ';
            if (preg_match('/\d+/', $id, $match)) {
                $meta_credit = get_post_meta((int) $match[0], '_media_credit', true);
                if (! empty($meta_credit)) {
                    // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
                    // @phpstan-ignore argument.type
                    $credit = '<span class="wp-media-credit">'.esc_html($meta_credit).'</span>';
                }
            }
        }

        return '<div '.$id_attr.'class="wp-caption '.esc_attr($align).'" style="width: '.(10 + $width).'px">'
            .do_shortcode((string) $content).'<p class="wp-caption-text">'.$caption.$credit.'</p></div>';
    }
}

new UAMS_Media_Caption;
