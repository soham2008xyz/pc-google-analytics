<?php
/**
 * Pc_Google_Analytics_Admin_API: field HTML.
 */
class Test_Admin_API extends WP_UnitTestCase {

	const NASTY = '"><script>alert(1)</script></textarea>';

	/** @var Pc_Google_Analytics_Admin_API */
	private $api;

	public function set_up() {
		parent::set_up();
		$this->api = new Pc_Google_Analytics_Admin_API();
	}

	public function tear_down() {
		$_REQUEST = array();
		parent::tear_down();
	}

	/** HTML for a field whose saved option is $value (null: nothing saved). */
	private function html( $type, $value = null, $extra = array() ) {
		if ( null === $value ) {
			delete_option( 'x_f' );
		} else {
			update_option( 'x_f', $value );
		}
		$field = array_merge( array( 'id' => 'f', 'type' => $type, 'description' => 'About it', 'placeholder' => 'Hint', 'options' => array( 'a' => 'Apple', 'b' => 'Banana' ) ), $extra );

		return get_echo( array( $this->api, 'display_field' ), array( array( 'prefix' => 'x_', 'field' => $field ) ) );
	}

	/** Values of the ticked or selected choices. */
	private function chosen( $html ) {
		preg_match_all( '/<(?:input|option)\b[^>]*\b(?:checked|selected)=[^>]*>/', $html, $tags );
		return array_map( function ( $tag ) {
			return preg_match( '/value="([^"]*)"/', $tag, $m ) ? $m[1] : '';
		}, $tags[0] );
	}

	/** @dataProvider data_input_types */
	public function test_input_fields( $type, $html_type ) {
		$html = $this->html( $type, 'saved' );
		$this->assertStringContainsString( '<input id="f" type="' . $html_type . '" name="x_f" placeholder="Hint" value="saved"', $html );
		$this->assertStringContainsString( '<p class="description" id="f-description">About it</p>', $html );
	}

	public static function data_input_types() {
		return array(
			array( 'text', 'text' ),
			array( 'url', 'url' ),
			array( 'email', 'email' ),
			array( 'password', 'password' ),
			array( 'number', 'number' ),
			array( 'hidden', 'hidden' ),
		);
	}

	/** @dataProvider data_free_text_types */
	public function test_saved_text_is_escaped( $type ) {
		$html = $this->html( $type, self::NASTY );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;', $html );
	}

	public static function data_free_text_types() {
		return array( array( 'text' ), array( 'url' ), array( 'email' ), array( 'password' ), array( 'number' ), array( 'hidden' ), array( 'textarea' ), array( 'color' ), array( 'image' ) );
	}

	public function test_textarea_keeps_the_saved_text() {
		$this->assertStringContainsString( 'placeholder="Hint">' . "one\ntwo" . '</textarea>', $this->html( 'textarea', "one\ntwo" ) );
	}

	public function test_number_limits() {
		$html = $this->html( 'number', '5', array( 'min' => 0, 'max' => 10 ) );
		$this->assertStringContainsString( ' min="0" max="10"', $html );
		$html = $this->html( 'number', '5' );
		$this->assertStringNotContainsString( 'min=', $html );
		$this->assertStringNotContainsString( 'max=', $html );
	}

	public function test_secret_text_is_never_shown() {
		$html = $this->html( 'text_secret', 'hunter2' );
		$this->assertStringContainsString( 'value=""', $html );
		$this->assertStringNotContainsString( 'hunter2', $html );
	}

	public function test_secret_text_shows_a_hint_only_when_a_value_is_saved() {
		$this->assertStringContainsString( 'Saved. Leave empty to keep it.', $this->html( 'text_secret', 'hunter2' ) );
		$this->assertStringContainsString( 'Saved. Leave empty to keep it.', $this->html( 'text_secret', '0' ) );
		$this->assertStringNotContainsString( 'Saved.', $this->html( 'text_secret', '' ) );
		$this->assertStringNotContainsString( 'Saved.', $this->html( 'text_secret', null, array( 'default' => 'fallback' ) ) );
	}

	public function test_secret_text_hint_is_linked_to_the_input() {
		$html = $this->html( 'text_secret', 'hunter2' );
		$this->assertStringContainsString( ' aria-describedby="f-saved f-description" />', $html );
		$this->assertStringContainsString( '<em id="f-saved">', $html );
		$this->assertStringContainsString( ' aria-describedby="f-saved" />', $this->html( 'text_secret', 'hunter2', array( 'description' => '' ) ) );
		$this->assertStringNotContainsString( 'f-saved', $this->html( 'text_secret' ) );
	}

	/** Its own callback decides what an empty value does. */
	public function test_secret_text_with_a_callback_does_not_promise_to_keep_the_value() {
		$html = $this->html( 'text_secret', 'hunter2', array( 'callback' => 'strtoupper' ) );
		$this->assertStringContainsString( 'Saved.', $html );
		$this->assertStringNotContainsString( 'Leave empty', $html );
		$this->assertStringNotContainsString( 'hunter2', $html );
	}

	public function test_checkbox() {
		$this->assertStringContainsString( 'checked="checked"', $this->html( 'checkbox', 'on' ) );
		$this->assertStringNotContainsString( 'checked', $this->html( 'checkbox', '' ) );
		$this->assertStringNotContainsString( 'checked', $this->html( 'checkbox' ) );
	}

	/** @dataProvider data_choice_types */
	public function test_choice_fields( $type, $name, $value, $expected ) {
		$html = $this->html( $type, $value );
		$this->assertStringContainsString( 'name="' . $name . '"', $html );
		$this->assertStringContainsString( 'Apple', $html );
		$this->assertStringContainsString( 'Banana', $html );
		$this->assertSame( $expected, $this->chosen( $html ) );
	}

	public static function data_choice_types() {
		return array(
			array( 'radio', 'x_f', 'b', array( 'b' ) ),
			array( 'radio', 'x_f', null, array() ),
			array( 'select', 'x_f', 'b', array( 'b' ) ),
			array( 'select', 'x_f', null, array() ),
			array( 'checkbox_multi', 'x_f[]', array( 'a', 'b' ), array( 'a', 'b' ) ),
			array( 'checkbox_multi', 'x_f[]', 'a', array() ),
			array( 'checkbox_multi', 'x_f[]', null, array() ),
			array( 'select_multi', 'x_f[]', array( 'b' ), array( 'b' ) ),
			array( 'select_multi', 'x_f[]', 'a', array() ),
			array( 'select_multi', 'x_f[]', null, array() ),
		);
	}

	/**
	 * A saved list holds strings, but PHP turns a numeric option key into an int.
	 *
	 * @dataProvider data_multi_types
	 */
	public function test_numeric_choices_match_saved_strings( $type ) {
		$options = array( 'options' => array( 0 => 'None', 1 => 'One', 2 => 'Two', 'a' => 'Apple' ) );
		$this->assertSame( array( '0', '2' ), $this->chosen( $this->html( $type, array( '0', '2' ), $options ) ) );
		$this->assertSame( array( '1' ), $this->chosen( $this->html( $type, array( 1 ), $options ) ) );
		// PHP 7.4 counts 0 and 'a' as equal in a loose comparison.
		$this->assertSame( array( 'a' ), $this->chosen( $this->html( $type, array( 'a' ), $options ) ) );
		$this->assertSame( array(), $this->chosen( $this->html( $type, array( '01', array( '1' ), null ), $options ) ) );
	}

	public static function data_multi_types() {
		return array( array( 'checkbox_multi' ), array( 'select_multi' ) );
	}

	/** @dataProvider data_label_types */
	public function test_option_labels_are_escaped( $type ) {
		$html = $this->html( $type, 'a', array( 'options' => array( 'a' => 'Fish &amp; <script>alert(1)</script>chips' ) ) );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( 'Fish &amp; ', $html );
	}

	public static function data_label_types() {
		return array( array( 'checkbox_multi' ), array( 'radio' ), array( 'select' ), array( 'select_multi' ) );
	}

	/** @dataProvider data_description_types */
	public function test_descriptions_keep_only_safe_html( $type ) {
		$safe = 'See <a href="https://example.org/">the <strong>docs</strong></a>';
		$html = $this->html( $type, 'a', array( 'description' => $safe . '<script>alert(1)</script><img src="x" onerror="alert(1)">' ) );
		$this->assertStringContainsString( $safe, $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( 'onerror', $html );
	}

	public static function data_description_types() {
		return array( array( 'text' ), array( 'checkbox_multi' ) );
	}

	/** @dataProvider data_html_label_types */
	public function test_choice_labels_keep_safe_html( $type ) {
		$html = $this->html( $type, 'a', array( 'options' => array( 'a' => '<strong>Apple</strong>' ) ) );
		$this->assertStringContainsString( '<strong>Apple</strong></label>', $html );
	}

	public static function data_html_label_types() {
		return array( array( 'checkbox_multi' ), array( 'radio' ) );
	}

	/**
	 * PHP 7.4 and PHP 8 differ on 0 == '', and both treat '1' and '01' as equal.
	 *
	 * @dataProvider data_single_choice_types
	 */
	public function test_single_choice_compares_keys_as_text( $type ) {
		$options = array( 'options' => array( 0 => 'Zero', 1 => 'One', '01' => 'Padded' ) );
		$this->assertSame( array(), $this->chosen( $this->html( $type, null, $options ) ) );
		$this->assertSame( array( '0' ), $this->chosen( $this->html( $type, '0', $options ) ) );
		$this->assertSame( array( '1' ), $this->chosen( $this->html( $type, 1, $options ) ) );
		$this->assertSame( array(), $this->chosen( $this->html( $type, array( '1' ), $options ) ) );
	}

	public static function data_single_choice_types() {
		return array( array( 'radio' ), array( 'select' ) );
	}

	/** @dataProvider data_incomplete_fields */
	public function test_field_without_an_id_or_type_prints_nothing( $field ) {
		$this->assertSame( '', get_echo( array( $this->api, 'display_field' ), array( array( 'prefix' => 'x_', 'field' => $field ) ) ) );
		$this->assertSame( '', $this->api->display_field( $field, false, false ) );
	}

	public static function data_incomplete_fields() {
		return array(
			'no id'   => array( array( 'type' => 'text' ) ),
			'no type' => array( array( 'id' => 'f' ) ),
			'nothing' => array( array() ),
		);
	}

	public function test_image_field() {
		$id   = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$html = $this->html( 'image', $id );
		$this->assertStringContainsString( 'src="' . wp_get_attachment_thumb_url( $id ) . '"', $html );
		$this->assertStringNotContainsString( 'display:none', $html );
		$this->assertStringContainsString( 'class="image_data_field" type="hidden" name="x_f" value="' . $id . '"', $html );
		// assets/js/settings.js finds the field from these IDs.
		foreach ( array( 'x_f', 'x_f_preview', 'x_f_button', 'x_f_delete' ) as $element ) {
			$this->assertStringContainsString( 'id="' . $element . '"', $html );
		}
		$this->remove_added_uploads();
	}

	/** @dataProvider data_missing_images */
	public function test_image_field_hides_the_preview_without_an_image( $saved ) {
		$html = $this->html( 'image', $saved );
		$this->assertStringContainsString( 'class="image_preview" style="display:none"', $html );
		$this->assertStringNotContainsString( 'src=', $html );
	}

	public static function data_missing_images() {
		return array( array( null ), array( '' ), array( 999999 ) );
	}

	public function test_image_field_escapes_its_name() {
		$html = get_echo( array( $this->api, 'display_field' ), array( array( 'prefix' => 'x_', 'field' => array( 'id' => 'f"><script>', 'type' => 'image', 'description' => '' ) ) ) );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_color_field() {
		$html = $this->html( 'color', '#ff0000' );
		$this->assertStringContainsString( '<input id="f" type="text" name="x_f" class="color" value="#ff0000"', $html );
	}

	public function test_color_field_is_not_translated() {
		$translate = function ( $translation, $text ) {
			return in_array( $text, array( 'x_f', '#ff0000' ), true ) ? 'translated' : $translation;
		};
		add_filter( 'gettext', $translate, 10, 2 );
		$html = $this->html( 'color', '#ff0000' );
		remove_filter( 'gettext', $translate, 10 );
		$this->assertStringNotContainsString( 'translated', $html );
	}

	/** @dataProvider data_single_types */
	public function test_description_is_linked_to_a_single_input( $type ) {
		$this->assertMatchesRegularExpression( '/<(?:input|select|textarea)\b(?=[^>]* id="f")(?=[^>]* aria-describedby="f-description")/', $this->html( $type ) );
	}

	public static function data_single_types() {
		return array( array( 'text' ), array( 'url' ), array( 'email' ), array( 'password' ), array( 'number' ), array( 'text_secret' ), array( 'textarea' ), array( 'checkbox' ), array( 'select' ), array( 'select_multi' ), array( 'color' ) );
	}

	/** @dataProvider data_group_types */
	public function test_groups_have_a_fieldset_and_legend( $type ) {
		$html = $this->html( $type, null, array( 'label' => 'Fruit' ) );
		$this->assertStringContainsString( '<fieldset aria-describedby="f-description"><legend class="screen-reader-text"><span>Fruit</span></legend>', $html );
		$this->assertSame( 1, substr_count( $html, 'aria-describedby' ) );
		$this->assertStringContainsString( '<p class="description" id="f-description">About it</p>', $html );
		$this->assertStringEndsWith( '</fieldset>', trim( $html ) );
	}

	public static function data_group_types() {
		return array( array( 'checkbox_multi' ), array( 'radio' ), array( 'image' ) );
	}

	public function test_no_description_leaves_no_empty_element_or_broken_link() {
		foreach ( array( 'text', 'checkbox_multi' ) as $type ) {
			$this->assertStringNotContainsString( 'description', $this->html( $type, null, array( 'description' => '', 'label' => 'Fruit' ) ) );
		}
	}

	public function test_label_and_description_keep_links_but_not_scripts() {
		$text = '<a href="https://example.org/">Help</a><script>alert(1)</script>';
		$html = $this->html( 'radio', null, array( 'label' => $text, 'description' => $text ) );
		$this->assertSame( 2, substr_count( $html, '<a href="https://example.org/">Help</a>' ) );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_default_is_used_only_when_nothing_is_saved() {
		$default = array( 'default' => 'fallback' );
		$this->assertStringContainsString( 'value="fallback"', $this->html( 'text', null, $default ) );
		$this->assertStringContainsString( 'value=""', $this->html( 'text', '', $default ) );
	}

	public function test_field_can_be_passed_without_a_wrapper() {
		update_option( 'plain', 'saved' );
		$html = get_echo( array( $this->api, 'display_field' ), array( array( 'id' => 'plain', 'type' => 'text', 'description' => '', 'placeholder' => '' ) ) );
		$this->assertStringContainsString( 'name="plain" placeholder="" value="saved"', $html );
	}

	/** @dataProvider data_returned_types */
	public function test_can_return_the_html( $type ) {
		$this->expectOutputString( '' );
		$html = $this->api->display_field( array( 'id' => 'f', 'type' => $type, 'description' => '', 'placeholder' => '' ), false, false );
		$this->assertStringContainsString( '<input id="f"', $html );
	}

	public static function data_returned_types() {
		return array( array( 'text' ), array( 'color' ) );
	}

	/** Other plugins built from the same template use this filter for their own fields. */
	public function test_saving_a_post_leaves_other_plugins_fields_alone() {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'missing', 'old' );
		update_post_meta( $post_id, 'sent', 'old' );
		add_filter( 'post_custom_fields', function () {
			return array(
				array( 'id' => 'missing', 'type' => 'text' ),
				array( 'id' => 'sent', 'type' => 'text' ),
			);
		} );
		$_REQUEST = array( 'sent' => '<b>' );

		wp_update_post( array( 'ID' => $post_id, 'post_title' => 'New' ) );

		$this->assertSame( 'old', get_post_meta( $post_id, 'missing', true ) );
		$this->assertSame( 'old', get_post_meta( $post_id, 'sent', true ) );
	}
}
