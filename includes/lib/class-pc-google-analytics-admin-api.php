<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class Pc_Google_Analytics_Admin_API {

	/**
	 * Field types that show several controls, so one label cannot name them.
	 * @var 	array
	 */
	const GROUP_TYPES = array( 'checkbox_multi', 'radio', 'image' );

	/**
	 * Generate HTML for displaying fields
	 * @param  array         $data Field data, or an array with the field data in 'field' and the option name's prefix in 'prefix'
	 * @param  mixed         $post Not used. Kept so that $echo stays the third argument
	 * @param  boolean       $echo Whether to echo the field HTML or return it
	 * @return string|void         Field HTML, if $echo is false
	 */
	public function display_field ( $data = array(), $post = false, $echo = true ) {
		// Get field info
		if ( isset( $data['field'] ) ) {
			$field = $data['field'];
		} else {
			$field = $data;
		}

		if ( empty( $field['id'] ) || empty( $field['type'] ) ) return $echo ? null : '';

		$field = wp_parse_args( $field, array( 'description' => '', 'placeholder' => '', 'options' => array() ) );

		// Check for prefix on option name
		$option_name = '';
		if ( isset( $data['prefix'] ) ) {
			$option_name = $data['prefix'];
		}

		// Get saved data
		$data = '';

		// Get saved option
		$option_name .= $field['id'];
		$option = get_option( $option_name );

		// Get data to display in field
		if ( isset( $option ) ) {
			$data = $option;
		}

		// Show default data if no option saved and default is supplied
		if ( $data === false && isset( $field['default'] ) ) {
			$data = $field['default'];
		} elseif ( $data === false ) {
			$data = '';
		}

		$html = '';

		$description_id = $field['id'] . '-description';
		$described_by = '';
		if ( ! empty( $field['description'] ) ) {
			$described_by = ' aria-describedby="' . esc_attr( $description_id ) . '"';
		}

		$is_group = in_array( $field['type'], self::GROUP_TYPES, true );
		if ( $is_group ) {
			$html .= '<fieldset' . $described_by . '>';
			if ( ! empty( $field['label'] ) ) {
				$html .= '<legend class="screen-reader-text"><span>' . wp_kses_post( $field['label'] ) . '</span></legend>';
			}
			$html .= "\n";
		}

		switch( $field['type'] ) {

			case 'text':
			case 'url':
			case 'email':
				$html .= '<input id="' . esc_attr( $field['id'] ) . '" type="' . esc_attr( $field['type'] ) . '" name="' . esc_attr( $option_name ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '" value="' . esc_attr( $data ) . '" class="regular-text"' . $described_by . ' />' . "\n";
			break;

			case 'password':
			case 'number':
			case 'hidden':
				$min = '';
				if ( isset( $field['min'] ) ) {
					$min = ' min="' . esc_attr( $field['min'] ) . '"';
				}

				$max = '';
				if ( isset( $field['max'] ) ) {
					$max = ' max="' . esc_attr( $field['max'] ) . '"';
				}
				$html .= '<input id="' . esc_attr( $field['id'] ) . '" type="' . esc_attr( $field['type'] ) . '" name="' . esc_attr( $option_name ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '" value="' . esc_attr( $data ) . '"' . $min . '' . $max . $described_by . '/>' . "\n";
			break;

			case 'text_secret':
				// Say that a value is saved, without showing it. A field's own callback may not keep it.
				$hint   = '';
				$linked = $described_by;
				if ( ! in_array( $option, array( false, null, '' ), true ) ) {
					$hint = isset( $field['callback'] ) ? __( 'Saved.', 'pc-google-analytics' ) : __( 'Saved. Leave empty to keep it.', 'pc-google-analytics' );
					$hint = '<em id="' . esc_attr( $field['id'] ) . '-saved">' . esc_html( $hint ) . '</em>' . "\n";
					$linked = ' aria-describedby="' . esc_attr( $field['id'] . '-saved' . ( $described_by ? ' ' . $description_id : '' ) ) . '"';
				}
				$html .= '<input id="' . esc_attr( $field['id'] ) . '" type="text" name="' . esc_attr( $option_name ) . '" placeholder="' . esc_attr( $field['placeholder'] ) . '" value=""' . $linked . ' />' . "\n" . $hint;
			break;

			case 'textarea':
				$html .= '<textarea id="' . esc_attr( $field['id'] ) . '" rows="5" cols="50" name="' . esc_attr( $option_name ) . '"' . $described_by . ' placeholder="' . esc_attr( $field['placeholder'] ) . '">' . esc_textarea( $data ) . '</textarea><br/>'. "\n";
			break;

			case 'checkbox':
				$checked = '';
				if ( $data && 'on' == $data ) {
					$checked = 'checked="checked"';
				}
				$html .= '<input id="' . esc_attr( $field['id'] ) . '" type="' . esc_attr( $field['type'] ) . '" name="' . esc_attr( $option_name ) . '" ' . $checked . $described_by . '/>' . "\n";
			break;

			case 'checkbox_multi':
				foreach ( $field['options'] as $k => $v ) {
					$checked = false;
					if ( $this->is_chosen( $k, $data ) ) {
						$checked = true;
					}
					$html .= '<label for="' . esc_attr( $field['id'] . '_' . $k ) . '" class="checkbox_multi"><input type="checkbox" ' . checked( $checked, true, false ) . ' name="' . esc_attr( $option_name ) . '[]" value="' . esc_attr( $k ) . '" id="' . esc_attr( $field['id'] . '_' . $k ) . '" /> ' . wp_kses_post( $v ) . '</label> ';
				}
			break;

			case 'radio':
				foreach ( $field['options'] as $k => $v ) {
					$checked = false;
					if ( is_scalar( $data ) && (string) $k === (string) $data ) {
						$checked = true;
					}
					$html .= '<label for="' . esc_attr( $field['id'] . '_' . $k ) . '"><input type="radio" ' . checked( $checked, true, false ) . ' name="' . esc_attr( $option_name ) . '" value="' . esc_attr( $k ) . '" id="' . esc_attr( $field['id'] . '_' . $k ) . '" /> ' . wp_kses_post( $v ) . '</label> ';
				}
			break;

			case 'select':
				$html .= '<select name="' . esc_attr( $option_name ) . '" id="' . esc_attr( $field['id'] ) . '"' . $described_by . '>';
				foreach ( $field['options'] as $k => $v ) {
					$selected = false;
					if ( is_scalar( $data ) && (string) $k === (string) $data ) {
						$selected = true;
					}
					$html .= '<option ' . selected( $selected, true, false ) . ' value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
				}
				$html .= '</select> ';
			break;

			case 'select_multi':
				$html .= '<select name="' . esc_attr( $option_name ) . '[]" id="' . esc_attr( $field['id'] ) . '" multiple="multiple"' . $described_by . '>';
				foreach ( $field['options'] as $k => $v ) {
					$selected = false;
					if ( $this->is_chosen( $k, $data ) ) {
						$selected = true;
					}
					$html .= '<option ' . selected( $selected, true, false ) . ' value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
				}
				$html .= '</select> ';
			break;

			case 'image':
				$image_thumb = '';
				if ( $data && is_numeric( $data ) ) {
					$image_thumb = wp_get_attachment_thumb_url( (int) $data );
				}
				$html .= '<img id="' . esc_attr( $option_name ) . '_preview" class="image_preview" ' . ( $image_thumb ? 'src="' . esc_url( $image_thumb ) . '"' : 'style="display:none"' ) . ' /><br/>' . "\n";
				$html .= '<input id="' . esc_attr( $option_name ) . '_button" type="button" data-uploader_title="' . esc_attr__( 'Upload an image' , 'pc-google-analytics' ) . '" data-uploader_button_text="' . esc_attr__( 'Use image' , 'pc-google-analytics' ) . '" class="image_upload_button button" value="'. esc_attr__( 'Upload new image' , 'pc-google-analytics' ) . '" />' . "\n";
				$html .= '<input id="' . esc_attr( $option_name ) . '_delete" type="button" class="image_delete_button button" value="'. esc_attr__( 'Remove image' , 'pc-google-analytics' ) . '" />' . "\n";
				$html .= '<input id="' . esc_attr( $option_name ) . '" class="image_data_field" type="hidden" name="' . esc_attr( $option_name ) . '" value="' . esc_attr( $data ) . '"/><br/>' . "\n";
			break;

			case 'color':
				$html .= '<input id="' . esc_attr( $field['id'] ) . '" type="text" name="' . esc_attr( $option_name ) . '" class="color" value="' . esc_attr( $data ) . '"' . $described_by . ' />' . "\n";
			break;

		} 

		if ( $described_by ) {
			$html .= '<p class="description" id="' . esc_attr( $description_id ) . '">' . wp_kses_post( $field['description'] ) . '</p>' . "\n";
		}

		if ( $is_group ) {
			$html .= '</fieldset>' . "\n";
		}

		if ( ! $echo ) {
			return $html;
		}

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each part is escaped above.

	}

	/**
	 * Check whether a list of saved values holds an option key
	 * @param  int|string $key  Option key. PHP turns numeric keys into integers.
	 * @param  mixed      $data Saved value
	 * @return boolean          False when the saved value is not a list
	 */
	private function is_chosen ( $key, $data ) {
		return is_array( $data ) && in_array( (string) $key, array_map( 'strval', array_filter( $data, 'is_scalar' ) ), true );
	}

}
