<?php

// UAMS Filters
//
// These are filters the UAMS 2016 theme adds and globally uses.

class UAMS_Filters
{
    /**
     * @var array<int, string>
     */
    // Coverage attributes no line to a property default, so its mutants are reported uncovered, not
    // surviving. 'strips the template prefix and suffix from page template body classes' fails if either item is removed.
    // @pest-mutate-ignore: RemoveArrayItem
    private array $REPLACE_TEMPLATE_CLASS = ['templatestemplate-', '-php'];

    public function __construct()
    {
        // Custom UAMS Filters
        add_filter('italics', [$this, 'italicize']);
        add_filter('abbreviation', [$this, 'abbreviate']);

        // Keep the classic widget screen: the Visibility control is added only there, because the block
        // widget editor renders a widget form through a REST request, where no hook for it is registered.
        add_filter('use_widgets_block_editor', '__return_false');

        // Global filters
        add_filter('widget_text', 'do_shortcode');
        add_filter('the_excerpt', 'do_shortcode');

        // Add template body classes
        add_filter('body_class', [$this, 'better_template_name_body_class']);

        // Category dropdown widget classes
        add_filter('widget_categories_dropdown_args', [$this, 'custom_widget_classes']);

        // Excerpt modifiers
        add_filter('excerpt_more', '__return_false');
        add_filter('the_excerpt', [$this, 'excerpt_more_override']);

        // Add PDF filter to media library
        add_filter('post_mime_types', [$this, 'modify_post_mime_types']);

        // Multisite filters
        if (is_multisite()) {
            add_filter('body_class', [$this, 'add_site_title_body_class']);
        }

        // Custom excerpt ending
        add_filter('excerpt_more', [$this, 'custom_excerpt_more']);

        add_filter('next_posts_link_attributes', [$this, 'posts_link_attributes_right']);
        add_filter('previous_posts_link_attributes', [$this, 'posts_link_attributes_left']);

        // Allow username less than 4 characters
        add_filter('wpmu_validate_user_signup', [$this, 'short_user_names']);
    }

    public function posts_link_attributes_right(): string
    {
        return 'class="uams-btn btn-sm"';
    }

    public function posts_link_attributes_left(): string
    {
        return 'class="uams-btn btn-sm btn-left"';
    }

    /**
     * Replace the excerpt more string.
     *
     * @param  string  $more  The default more string.
     * @return string The replacement string.
     */
    public function custom_excerpt_more($more): string
    {
        return '...';
    }

    /**
     * Add PDFs to the media library mime type filters.
     *
     * @param  array<string, array<int|string, mixed>>  $post_mime_types  The mime type filters.
     * @return array<string, array<int|string, mixed>> The filters with PDFs added.
     */
    public function modify_post_mime_types($post_mime_types)
    {
        $post_mime_types['application/pdf'] = [
            __('PDF'),
            __('Manage PDFs'),
            _n_noop('PDF <span class="count">(%s)</span>', 'PDFs <span class="count">(%s)</span>'),
        ];

        return $post_mime_types;
    }

    /**
     * @param  mixed  $classes  The body classes.
     * @return mixed[]
     */
    public function add_site_title_body_class($classes): array
    {
        $classes = is_array($classes) ? $classes : [];
        $blog_id = get_current_blog_id();
        $details = get_blog_details($blog_id);

        if ($details && ! empty($details->path)) {
            $site = array_filter(explode('/', $details->path));
            array_shift($site);
            if ($site !== []) {
                $classes[] = 'site-'.sanitize_html_class(implode('-', $site));
            }
        }

        return $classes;
    }

    /**
     * @param  mixed  $classes  The body classes.
     * @return mixed[]
     */
    public function better_template_name_body_class($classes): array
    {
        $classes = is_array($classes) ? $classes : [];
        if (is_page_template()) {
            foreach ($classes as $index => $class) {
                // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
                // @phpstan-ignore argument.type
                $classes[$index] = str_replace($this->REPLACE_TEMPLATE_CLASS, '', $class);
            }
        }

        return $classes;
    }

    /**
     * Add classes to the category dropdown widget.
     *
     * @param  array<string, mixed>  $args  The dropdown arguments.
     * @return array<string, mixed> The arguments with the class added.
     */
    public function custom_widget_classes($args)
    {
        $args['class'] = 'uams-select uams-select-wp';

        return $args;
    }

    /**
     * Italicize the configured words in the content.
     *
     * @param  mixed  $content  The content to filter.
     * @return string|array<int, string>|null The filtered content.
     */
    public function italicize($content): string|array|null
    {
        if (empty($content) || ! is_string($content)) {
            // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
            // @phpstan-ignore cast.string
            return (string) $content;
        }

        // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
        // The cast changes nothing: empty() and explode() read a missing or scalar option the same without it.
        // owner: @joshdaugherty, review: 2027-06-30
        // @pest-mutate-ignore: RemoveStringCast
        // @phpstan-ignore cast.string
        $raw_words = (string) get_option('italicized_words', '');
        if (empty($raw_words)) {
            // An empty option or '0' leaves an empty word list, for which the check below returns the content too.
            // owner: @joshdaugherty, review: 2027-06-30
            return $content; // @pest-mutate-ignore: RemoveEarlyReturn
        }

        $words = array_filter(array_map(trim(...), explode(' ', $raw_words)));
        if ($words === []) {
            return $content;
        }

        $quoted_words = array_map(preg_quote(...), $words);
        $regex = '/\b('.implode('|', $quoted_words).')\b/i';
        $new_content = preg_replace($regex, '<em>$1</em>', $content);

        if (in_array('&', $words, true)) {
            // The pattern is built from preg_quote() output, so preg_replace() does not return null.
            // @phpstan-ignore argument.type
            $new_content = str_replace([' &#038; ', ' & ', ' &amp; '], ' <em>&</em> ', $new_content);
        }

        return $new_content;
    }

    /**
     * Get the configured abbreviation, falling back to the title.
     *
     * @param  string  $title  The full title.
     * @return string The abbreviation or the title.
     */
    public function abbreviate($title)
    {
        $abbr = get_option('abbreviation');

        // The value is untyped here (WordPress data or a mixed array), and the code handles it as before.
        // @phpstan-ignore return.type
        return ! empty($abbr) ? $abbr : $title;
    }

    /**
     * Append a read more link to the excerpt.
     *
     * @param  string  $excerpt  The excerpt.
     * @return string The excerpt with the link.
     */
    public function excerpt_more_override($excerpt): string
    {
        // The stubs type this value as possibly false; the call is unchanged.
        // @phpstan-ignore argument.type
        return $excerpt.'<div><a class="more" href="'.esc_url(uams_get_permalink()).'">Read more</a></div>';
    }

    /**
     * Allow short user names on signup.
     *
     * @param  array<string, mixed>  $result  The signup validation result.
     * @return array<string, mixed> The result without the short user name error.
     */
    public function short_user_names($result)
    {
        if (! isset($result['errors']) || ! is_wp_error($result['errors'])) {
            return $result;
        }

        $error_name = $result['errors']->get_error_message('user_name');
        if (empty($error_name) || $error_name !== __('Username must be at least 4 characters.')) {
            return $result;
        }

        unset($result['errors']->errors['user_name']);

        return $result;
    }
}
