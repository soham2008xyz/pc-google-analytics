<?php
/**
 * Pc_Google_Analytics_Admin_API: field HTML, validation and meta boxes.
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
			array( 'url', 'text' ),
			array( 'email', 'text' ),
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

	public function test_image_field() {
		$id   = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$html = $this->html( 'image', $id );
		$this->assertStringContainsString( 'src="' . wp_get_attachment_thumb_url( $id ) . '"', $html );
		$this->assertStringContainsString( 'class="image_data_field" type="hidden" name="x_f" value="' . $id . '"', $html );
		// assets/js/settings.js finds the field from these IDs.
		foreach ( array( 'x_f', 'x_f_preview', 'x_f_button', 'x_f_delete' ) as $element ) {
			$this->assertStringContainsString( 'id="' . $element . '"', $html );
		}
		$this->remove_added_uploads();
	}

	public function test_image_field_escapes_its_name() {
		$html = get_echo( array( $this->api, 'display_field' ), array( array( 'prefix' => 'x_', 'field' => array( 'id' => 'f"><script>', 'type' => 'image', 'description' => '' ) ) ) );
		$this->assertStringNotContainsString( '<script>', $html );
	}

	public function test_color_field() {
		$html = $this->html( 'color', '#ff0000' );
		$this->assertStringContainsString( 'name="x_f" class="color" value="#ff0000"', $html );
		$this->assertStringContainsString( 'class="colorpicker"', $html );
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

	public function test_can_return_the_html() {
		$this->expectOutputString( '' );
		$html = $this->api->display_field( array( 'id' => 'f', 'type' => 'text', 'description' => '', 'placeholder' => '' ), false, false );
		$this->assertStringContainsString( '<input id="f"', $html );
	}

	/** @dataProvider data_validation */
	public function test_validate_field( $type, $value, $expected ) {
		$this->assertSame( $expected, $this->api->validate_field( $value, $type ) );
	}

	public static function data_validation() {
		return array(
			array( 'text', 'a "b" <c>', 'a &quot;b&quot; &lt;c&gt;' ),
			array( 'url', 'https://example.org/', 'https://example.org/' ),
			array( 'url', 'javascript:alert(1)', '' ),
			array( 'email', 'a@example.org', 'a@example.org' ),
			array( 'email', 'nope', false ),
			array( 'checkbox', 'on', 'on' ),
		);
	}

	private function add_post_fields() {
		add_filter( 'post_custom_fields', function () {
			return array(
				array( 'id' => 'site', 'type' => 'url', 'label' => 'Site', 'description' => '', 'placeholder' => '', 'metabox' => 'box' ),
				array( 'id' => 'other', 'type' => 'text', 'label' => 'Other', 'description' => '', 'placeholder' => '', 'metabox' => array( 'elsewhere' ) ),
				array( 'id' => 'loose', 'type' => 'text', 'label' => 'Loose', 'description' => '', 'placeholder' => '' ),
			);
		} );
	}

	public function test_meta_box_is_added_to_each_post_type() {
		global $wp_meta_boxes;
		$old = $wp_meta_boxes;
		$this->api->add_meta_box( 'box', 'Box', array( 'post', 'page' ), 'side', 'low' );
		$this->api->add_meta_box( 'single', 'Single', 'post' );
		$boxes         = $wp_meta_boxes;
		$wp_meta_boxes = $old;

		$this->assertSame( array( $this->api, 'meta_box_content' ), $boxes['post']['side']['low']['box']['callback'] );
		$this->assertArrayHasKey( 'box', $boxes['page']['side']['low'] );
		$this->assertArrayHasKey( 'single', $boxes['post']['advanced']['default'] );
	}

	public function test_meta_box_shows_only_its_own_fields() {
		$this->add_post_fields();
		$post = self::factory()->post->create_and_get();
		update_post_meta( $post->ID, 'site', 'https://example.org/' );
		$html = get_echo( array( $this->api, 'meta_box_content' ), array( $post, array( 'id' => 'box' ) ) );

		$this->assertStringContainsString( '<label for="site">Site</label>', $html );
		$this->assertStringContainsString( 'value="https://example.org/"', $html );
		$this->assertStringNotContainsString( 'Other', $html );
		$this->assertStringNotContainsString( 'Loose', $html );
	}

	/** Meta box fields sit in a <p>, which cannot hold a <p> or <fieldset>. */
	public function test_meta_box_fields_use_only_inline_elements() {
		$post = self::factory()->post->create_and_get();
		foreach ( array( 'text', 'radio' ) as $type ) {
			$field = array( 'id' => 'f', 'type' => $type, 'label' => 'Fruit', 'description' => 'About it', 'placeholder' => '', 'options' => array( 'a' => 'Apple' ) );
			$html  = get_echo( array( $this->api, 'display_meta_box_field' ), array( $field, $post ) );
			$this->assertStringContainsString( '<span class="description" id="f-description">About it</span>', $html );
			$this->assertStringNotContainsString( '<fieldset', $html );
			$this->assertSame( 1, substr_count( $html, '<p' ) );
		}
	}

	public function test_meta_box_is_empty_without_fields() {
		$post = self::factory()->post->create_and_get();
		$this->assertSame( '', get_echo( array( $this->api, 'meta_box_content' ), array( $post, array( 'id' => 'box' ) ) ) );
		$this->assertSame( '', get_echo( array( $this->api, 'display_meta_box_field' ), array( array(), $post ) ) );
	}

	public function test_saving_a_post_saves_cleaned_fields_and_clears_missing_ones() {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'other', 'old' );
		$this->add_post_fields();
		$_REQUEST = array( 'site' => 'javascript:alert(1)', 'loose' => '<b>' );

		wp_update_post( array( 'ID' => $post_id, 'post_title' => 'New' ) );

		$this->assertSame( '', get_post_meta( $post_id, 'site', true ) );
		$this->assertSame( '&lt;b&gt;', get_post_meta( $post_id, 'loose', true ) );
		$this->assertSame( '', get_post_meta( $post_id, 'other', true ) );
	}

	public function test_saving_a_post_leaves_meta_alone_without_fields() {
		$post_id = self::factory()->post->create();
		update_post_meta( $post_id, 'site', 'kept' );
		$_REQUEST = array( 'site' => 'changed' );
		$this->api->save_meta_boxes( $post_id );
		$this->api->save_meta_boxes( 0 );
		$this->assertSame( 'kept', get_post_meta( $post_id, 'site', true ) );
	}
}
