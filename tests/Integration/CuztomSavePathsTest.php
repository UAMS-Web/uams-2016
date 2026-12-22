<?php

/**
 * The bundled Cuztom library's render and save paths in a real WordPress, after the
 * WordPress security sniff findings in setup/cuztom/ were fixed or annotated (#257).
 *
 * A post type's meta box renders its fields, saves through the nonce and capability checks,
 * and shows the saved value escaped. The value reaches update_post_meta() still slashed, so
 * a backslash survives. Term meta now needs its own nonce and the edit_term capability. No
 * admin-ajax action is registered for a single field's save.
 *
 * @see setup/cuztom/classes/meta.class.php
 * @see setup/cuztom/classes/meta/meta_box.class.php
 * @see setup/cuztom/classes/meta/term_meta.class.php
 * @see setup/cuztom/classes/meta/user_meta.class.php
 */

declare(strict_types=1);

namespace UAMS\Tests\Integration;

use Cuztom_Field;
use Cuztom_Initializer;
use Cuztom_Meta;
use Cuztom_Meta_Box;
use Cuztom_Term_Meta;
use Cuztom_User_Meta;
use UAMS\Tests\Support\IntegrationTestCase;
use WP_Post;

final class CuztomSavePathsTest extends IntegrationTestCase
{
    private const POST_TYPE = 'cuztom_book';

    private const TAXONOMY = 'cuztom_genre';

    public function tear_down(): void
    {
        $_POST = [];

        parent::tear_down();
    }

    public function test_the_library_is_loaded_with_the_theme(): void
    {
        $this->assertTrue(class_exists(Cuztom_Meta_Box::class), 'setup/custom-post-types.php did not load Cuztom');
    }

    public function test_no_admin_ajax_action_saves_a_single_field(): void
    {
        // Control: the initializer's own hooks are visible to has_action().
        $this->assertNotFalse(has_action('admin_enqueue_scripts', [Cuztom_Initializer::instance(), 'enqueue_scripts']));

        $this->assertFalse(has_action('wp_ajax_cuztom_field_ajax_save'));
        $this->assertFalse(has_action('wp_ajax_nopriv_cuztom_field_ajax_save'));
        $this->assertFalse(method_exists(Cuztom_Field::class, 'ajax_save'));
    }

    public function test_a_field_marked_ajax_renders_without_a_save_button(): void
    {
        register_post_type(self::POST_TYPE);
        $box = new Cuztom_Meta_Box('book_info', 'Book info', self::POST_TYPE, [
            ['name' => 'author', 'label' => 'Author', 'type' => 'text', 'ajax' => true],
        ]);
        $fields = $box->fields;
        $this->assertIsArray($fields);
        $field = $fields[$this->firstFieldId($box)] ?? null;
        $this->assertInstanceOf(Cuztom_Field::class, $field);

        $html = $field->output('Jane');
        $this->assertIsString($html);

        $this->assertStringContainsString('value="Jane"', $html);
        $this->assertStringNotContainsString('js-cuztom-ajax-save', $html);
    }

    public function test_a_meta_box_renders_saves_and_shows_its_value(): void
    {
        [$box, $fieldId, $postId] = $this->bookWithMetaBox();

        $form = $this->render($box, $postId);
        $this->assertStringContainsString('name="cuztom_nonce"', $form);
        $this->assertStringContainsString('name="cuztom['.$fieldId.']"', $form);

        $this->post($fieldId, 'Jane <b>Doe</b>');
        do_action('save_post', $postId, get_post($postId), true);

        $this->assertSame('Jane &lt;b&gt;Doe&lt;/b&gt;', get_post_meta($postId, $fieldId, true));

        $shown = $this->render($box, $postId);
        $this->assertStringContainsString('value="Jane &lt;b&gt;Doe&lt;/b&gt;"', $shown);
        $this->assertStringNotContainsString('<b>', $shown);
    }

    public function test_a_meta_box_keeps_a_backslash_in_a_saved_value(): void
    {
        [, $fieldId, $postId] = $this->bookWithMetaBox();

        $this->post($fieldId, 'C:\\Temp\\notes');
        do_action('save_post', $postId, get_post($postId), true);

        $this->assertSame('C:\\Temp\\notes', get_post_meta($postId, $fieldId, true));
    }

    public function test_a_meta_box_saves_nothing_without_its_nonce(): void
    {
        [, $fieldId, $postId] = $this->bookWithMetaBox();

        $this->post($fieldId, 'Jane', null);
        do_action('save_post', $postId, get_post($postId), true);

        $this->assertSame('', get_post_meta($postId, $fieldId, true));
    }

    public function test_a_meta_box_saves_nothing_for_a_user_who_cannot_edit_the_post(): void
    {
        [, $fieldId, $postId] = $this->bookWithMetaBox();
        wp_set_current_user($this->user('subscriber'));

        $this->post($fieldId, 'Jane');
        do_action('save_post', $postId, get_post($postId), true);

        $this->assertSame('', get_post_meta($postId, $fieldId, true));
    }

    public function test_both_term_forms_print_the_nonce_and_no_second_referer_field(): void
    {
        [$meta] = $this->genreWithTermMeta();
        $termId = $this->genre();

        foreach ([
            'add' => fn () => $meta->add_form_fields(self::TAXONOMY),
            'edit' => fn () => $meta->edit_form_fields(get_term($termId)),
        ] as $form => $print) {
            ob_start();
            $print();
            $html = (string) ob_get_clean();

            $this->assertStringContainsString('name="cuztom_nonce"', $html, $form.' form');
            $this->assertStringNotContainsString('_wp_http_referer', $html, $form.' form');
        }
    }

    public function test_term_meta_saves_with_its_nonce_and_the_edit_term_capability(): void
    {
        [$meta, $fieldId] = $this->genreWithTermMeta();
        $termId = $this->genre();

        $this->post($fieldId, 'Mystery', 'cuztom_meta', ['taxonomy' => self::TAXONOMY]);
        $meta->save_term($termId);

        $this->assertSame([$fieldId => 'Mystery'], get_option('term_meta_'.self::TAXONOMY.'_'.$termId));
    }

    public function test_term_meta_saves_nothing_without_its_nonce(): void
    {
        [$meta, $fieldId] = $this->genreWithTermMeta();
        $termId = $this->genre();

        $this->post($fieldId, 'Mystery', null, ['taxonomy' => self::TAXONOMY]);
        $meta->save_term($termId);

        $this->assertFalse(get_option('term_meta_'.self::TAXONOMY.'_'.$termId));
    }

    public function test_term_meta_saves_nothing_with_a_nonce_for_another_action(): void
    {
        [$meta, $fieldId] = $this->genreWithTermMeta();
        $termId = $this->genre();

        $this->post($fieldId, 'Mystery', 'another_action', ['taxonomy' => self::TAXONOMY]);
        $meta->save_term($termId);

        $this->assertFalse(get_option('term_meta_'.self::TAXONOMY.'_'.$termId));
    }

    public function test_term_meta_saves_nothing_for_a_user_who_cannot_edit_the_term(): void
    {
        [$meta, $fieldId] = $this->genreWithTermMeta();
        $termId = $this->genre();
        wp_set_current_user($this->user('subscriber'));

        $this->post($fieldId, 'Mystery', 'cuztom_meta', ['taxonomy' => self::TAXONOMY]);
        $meta->save_term($termId);

        $this->assertFalse(get_option('term_meta_'.self::TAXONOMY.'_'.$termId));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function fieldTypes(): array
    {
        return ['text' => ['text'], 'color' => ['color'], 'hidden' => ['hidden'], 'textarea' => ['textarea'], 'file' => ['file']];
    }

    /**
     * @dataProvider fieldTypes
     */
    public function test_a_field_escapes_markup_in_the_value_it_renders(string $type): void
    {
        register_post_type(self::POST_TYPE);
        $box = new Cuztom_Meta_Box('book_info', 'Book info', self::POST_TYPE, [
            ['name' => 'author', 'label' => 'Author', 'type' => $type],
        ]);
        $fields = $box->fields;
        $this->assertIsArray($fields);
        $field = $fields[$this->firstFieldId($box)] ?? null;
        $this->assertInstanceOf(Cuztom_Field::class, $field);

        $html = $field->output('"><script>alert(1)</script>');
        $this->assertIsString($html);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_a_radios_field_reads_its_value_as_stored(): void
    {
        register_post_type(self::POST_TYPE);
        $box = new Cuztom_Meta_Box('book_info', 'Book info', self::POST_TYPE, [
            ['name' => 'format', 'label' => 'Format', 'type' => 'radios', 'options' => ['print' => 'Print', 'ebook' => 'Ebook']],
        ]);
        $fields = $box->fields;
        $this->assertIsArray($fields);
        $field = $fields[$this->firstFieldId($box)] ?? null;
        $this->assertInstanceOf(Cuztom_Field::class, $field);

        $checked = (static fn (mixed $html): int => is_string($html) ? substr_count($html, 'checked=') : -1);

        $this->assertSame(1, $checked($field->output('ebook')));
        $this->assertSame(1, $checked($field->output(['ebook'])));
        $this->assertSame(0, $checked($field->output(serialize(['ebook']))));
    }

    public function test_term_meta_saves_when_wordpress_fires_the_edited_term_hook(): void
    {
        [, $fieldId] = $this->genreWithTermMeta();
        $termId = $this->genre();

        $this->post($fieldId, 'Mystery', 'cuztom_meta', ['taxonomy' => self::TAXONOMY]);
        do_action('edited_'.self::TAXONOMY, $termId, $termId, []);

        $this->assertSame([$fieldId => 'Mystery'], get_option('term_meta_'.self::TAXONOMY.'_'.$termId));
    }

    public function test_user_meta_saves_nothing_for_a_user_who_cannot_edit_that_user(): void
    {
        [$meta, $fieldId] = $this->profileWithUserMeta();
        $target = $this->user('editor');
        wp_set_current_user($this->user('subscriber'));

        $this->post($fieldId, 'Room 1');
        $meta->save_user($target);

        $this->assertSame('', get_user_meta($target, $fieldId, true));
    }

    public function test_user_meta_keeps_a_backslash_in_a_saved_value(): void
    {
        [$meta, $fieldId] = $this->profileWithUserMeta();
        $userId = $this->user('administrator');
        wp_set_current_user($userId);

        $this->post($fieldId, 'C:\\Temp\\notes');
        $meta->save_user($userId);

        $this->assertSame('C:\\Temp\\notes', get_user_meta($userId, $fieldId, true));
    }

    public function test_user_meta_saves_with_its_nonce_and_not_without(): void
    {
        [$meta, $fieldId] = $this->profileWithUserMeta();
        $userId = $this->user('administrator');
        wp_set_current_user($userId);

        $this->post($fieldId, 'Room 1', null);
        $meta->save_user($userId);
        $this->assertSame('', get_user_meta($userId, $fieldId, true));

        $this->post($fieldId, 'Room 1');
        $meta->save_user($userId);
        $this->assertSame('Room 1', get_user_meta($userId, $fieldId, true));
    }

    /**
     * A post type with one text field in a meta box, a post of it, and an administrator.
     *
     * @return array{0: Cuztom_Meta_Box, 1: string, 2: int}
     */
    private function bookWithMetaBox(): array
    {
        register_post_type(self::POST_TYPE);
        $box = new Cuztom_Meta_Box('book_info', 'Book info', self::POST_TYPE, [
            ['name' => 'author', 'label' => 'Author', 'type' => 'text'],
        ]);
        wp_set_current_user($this->user('administrator'));
        $postId = self::factory()->post->create(['post_type' => self::POST_TYPE]);
        $this->assertIsInt($postId);

        return [$box, $this->firstFieldId($box), $postId];
    }

    /**
     * A taxonomy with one text field of term meta, and an administrator.
     *
     * @return array{0: Cuztom_Term_Meta, 1: string}
     */
    private function genreWithTermMeta(): array
    {
        register_taxonomy(self::TAXONOMY, 'post');
        $meta = new Cuztom_Term_Meta(self::TAXONOMY, [
            ['name' => 'shelf', 'label' => 'Shelf', 'type' => 'text'],
        ]);
        wp_set_current_user($this->user('administrator'));

        return [$meta, $this->firstFieldId($meta)];
    }

    /**
     * User meta with one text field.
     *
     * @return array{0: Cuztom_User_Meta, 1: string}
     */
    private function profileWithUserMeta(): array
    {
        $meta = new Cuztom_User_Meta('profile_extra', 'Profile extra', [], [
            ['name' => 'office', 'label' => 'Office', 'type' => 'text'],
        ]);

        return [$meta, $this->firstFieldId($meta)];
    }

    /**
     * The id of the first field a meta object built, which is the name its form posts under.
     */
    private function firstFieldId(Cuztom_Meta $meta): string
    {
        $fields = $meta->fields;
        $this->assertIsArray($fields);
        $id = array_key_first($fields);
        $this->assertIsString($id);

        return $id;
    }

    private function user(string $role): int
    {
        $id = self::factory()->user->create(['role' => $role]);
        $this->assertIsInt($id);

        return $id;
    }

    private function genre(): int
    {
        $id = self::factory()->term->create(['taxonomy' => self::TAXONOMY]);
        $this->assertIsInt($id);

        return $id;
    }

    /**
     * Sets $_POST as wp-admin would, slashed like every request WordPress handles.
     *
     * @param  array<string, string>  $extra
     */
    private function post(string $fieldId, string $value, ?string $nonceAction = 'cuztom_meta', array $extra = []): void
    {
        $_POST = $extra;
        $_POST['cuztom'] = wp_slash([$fieldId => $value]);

        if ($nonceAction !== null) {
            $_POST['cuztom_nonce'] = wp_create_nonce($nonceAction);
        }
    }

    private function render(Cuztom_Meta_Box $box, int $postId): string
    {
        $post = get_post($postId);
        $this->assertInstanceOf(WP_Post::class, $post);
        $GLOBALS['post'] = $post;
        setup_postdata($post);

        ob_start();
        $box->callback($post);

        return (string) ob_get_clean();
    }
}

// cspell:ignore cuztom nopriv
