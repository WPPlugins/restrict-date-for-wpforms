<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}
class Superaddons_WPForms_Restrict_Date_Field extends WPForms_Field {
	/**
	 * Primary class constructor.
	 *
	 * @since 1.0.0
	 */
	public function init() {
		// Define field type information.
		$this->name  = 'Restrict Date';
		$this->type  = 'restrict_date';
		$this->icon  = 'fa-calendar-o';
		$this->order = 130;
		$this->defaults = [
			'date_limit_days_sun'         => '1',
			'date_limit_days_mon'         => '1',
			'date_limit_days_tue'         => '1',
			'date_limit_days_wed'         => '1',
			'date_limit_days_thu'         => '1',
			'date_limit_days_fri'         => '1',
			'date_limit_days_sat'         => '1',
		];
		add_action( 'wpforms_frontend_js', array( $this, 'frontend_js' ) );
		add_action( 'wpforms_frontend_css', array( $this, 'frontend_css' ) );
		add_action( 'wpforms_builder_enqueues', array( $this, 'addmin_js' ) );
		add_filter( 'wpforms_calculations_helpers_get_fields_calculation_is_possible', array( $this, 'allow_calculation_is_possible' ) );
		add_filter( 'wpforms_calculations_helpers_get_fields_allowed_in_calculation', array( $this, 'allow_in_calculation' ) );
		add_action( 'init', array( $this, 'load_translations' ) );
	}
	/**
	 * Load translated field name at the appropriate hook.
	 *
	 * @since 1.1.4
	 */
	public function load_translations() {
		$this->name = esc_html__( 'Restrict Date', 'restrict-date-for-wpforms' );
	}
	/**
	 * Allow restrict_date calculations to be enabled.
	 *
	 * @param array $fields
	 * @return array
	 */
	public function allow_calculation_is_possible( $fields ) {
		if ( ! in_array( 'restrict_date', $fields, true ) ) {
			$fields[] = 'restrict_date';
		}
		return $fields;
	}

	/**
	 * Allow restrict_date field variables inside calculation formulas.
	 *
	 * @param array $fields
	 * @return array
	 */
	public function allow_in_calculation( $fields ) {
		if ( ! isset( $fields['restrict_date'] ) ) {
			$fields['restrict_date'] = [];
		}
		return $fields;
	}
	function addmin_js() {
		wp_enqueue_script( 'wpforms-date-restrict', SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_URL . 'libs/js/date_restrict_admin.js', array( 'jquery' ), SUPERADDONS_WPFORMS_RESTRICT_DATE_VERSION, true );
		wp_enqueue_style( 'wpforms-date-restrict', SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_URL . 'libs/css/admin.css', array(), SUPERADDONS_WPFORMS_RESTRICT_DATE_VERSION );
	}
	/** The files are only needed on pages with this field. */
	private function is_needed( $forms ) {
		return wpforms()->obj( 'frontend' )->assets_global() || true === wpforms_has_field_type( $this->type, $forms, true );
	}
	function frontend_js( $forms ) {
		if ( ! $this->is_needed( $forms ) ) {
			return;
		}
		wp_enqueue_script( 'jquery-ui-datepicker' );
		wp_localize_jquery_ui_datepicker();
		wp_enqueue_script( 'wpforms-restrict-date', SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_URL . 'libs/js/date_restrict.js', array( 'jquery', 'jquery-ui-datepicker' ), SUPERADDONS_WPFORMS_RESTRICT_DATE_VERSION, true );
		wp_localize_script( 'wpforms-restrict-date', 'wpforms_restrict_date', array( 'messages' => Superaddons_WPForms_Restrict_Date_Rules::messages() ) );
	}
	function frontend_css( $forms ) {
		if ( $this->is_needed( $forms ) ) {
			wp_enqueue_style( 'jquery-ui', SUPERADDONS_WPFORMS_RESTRICT_DATE_PLUGIN_URL . 'libs/css/jquery-ui.css', array(), SUPERADDONS_WPFORMS_RESTRICT_DATE_VERSION );
		}
	}
	/** The date is checked again on the server: a visitor can type any day, or send the form without the calendar. */
	public function validate( $field_id, $field_submit, $form_data ) {
		parent::validate( $field_id, $field_submit, $form_data );
		$form_id = $form_data['id'];
		$process = wpforms()->obj( 'process' );
		if ( ! empty( $process->errors[ $form_id ][ $field_id ] ) || ! isset( $form_data['fields'][ $field_id ] ) ) {
			return;
		}
		if ( ! is_scalar( $field_submit ) ) {
			$field_submit = '-';
		}
		$value = trim( (string) $field_submit );
		if ( '' === $value ) {
			return;
		}
		$field       = $form_data['fields'][ $field_id ];
		$start       = Superaddons_WPForms_Restrict_Date_Rules::start_of( $field, $form_data['fields'] );
		$start_value = $start ? $this->submitted( $start['id'], $field_id ) : '';
		$error       = Superaddons_WPForms_Restrict_Date_Rules::check( $field, $value, $form_data['fields'], $start_value );
		if ( '' !== $error ) {
			$messages = Superaddons_WPForms_Restrict_Date_Rules::messages();
			$process->errors[ $form_id ][ $field_id ] = $messages[ $error ];
		}
	}
	/** What was sent for another field. In a row of a repeater ("3_1234") the field of the same row comes first. */
	private function submitted( $id, $asked_by ) {
		$sent = isset( $_POST['wpforms']['fields'] ) ? (array) wp_unslash( $_POST['wpforms']['fields'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$row  = strstr( (string) $asked_by, '_' );
		foreach ( $row ? array( $id . $row, $id ) : array( $id ) as $key ) {
			if ( isset( $sent[ $key ] ) && is_scalar( $sent[ $key ] ) ) {
				return sanitize_text_field( $sent[ $key ] );
			}
		}
		return '';
	}
	/**
	 * Field options panel inside the builder.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field Field data.
	 */
	public function field_options( $field ) {
		/*
		 * Basic field options.
		 */
		// Options open markup.
		$args = array(
			'markup' => 'open',
		);
		$this->field_option( 'basic-options', $field, $args );
		// Label.
		$this->field_option( 'label', $field );
		$this->add_options( 'format', $field );
		// Description.
		$this->field_option( 'description', $field );
		// Required toggle.
		$this->field_option( 'required', $field );
		// Options close markup.
		$this->field_option(
			'basic-options',
			$field,
			[
				'markup' => 'close',
			]
		);

		/*
		 * Advanced field options
		 */

		// Options open markup.
		$this->field_option(
			'advanced-options',
			$field,
			[
				'markup' => 'open',
			]
		);
		$this->field_option( 'size', $field );
		$this->field_option( 'css', $field );
		$this->add_option_readonly($field );
		$this->field_option( 'placeholder', $field );
		// Options close markup.
		$this->field_option(
			'advanced-options',
			$field,
			[
				'markup' => 'close',
			]
		);
	}
	function add_option_readonly($field){
		$value   = isset( $field['readonly'] ) ? esc_attr( $field['readonly'] ) : "";

		$output = $this->field_element(
			'toggle',
			$field,
			[
				'slug'    => 'readonly',
				'value'   => $value,
				'desc'    => esc_html__( 'Readonly', 'restrict-date-for-wpforms' ),
				'tooltip' => esc_html__( 'Visitors choose a day in the calendar, and cannot type.', 'restrict-date-for-wpforms' ),
			],
			false
		);

		$output = $this->field_element(
			'row',
			$field,
			[
				'slug'    => 'readonly',
				'content' => $output,
			],
			false
		);
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	function add_options($type,$field){
		$output ="";
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'date_format',
				'value'   => esc_html__( 'Format', 'restrict-date-for-wpforms' ),
				'tooltip' => esc_html__( 'dd = day, mm = month, yy = year with four digits, D or DD = name of the day, M or MM = name of the month. For example dd/mm/yy or D, d M yy.', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$fld = $this->field_element(
			'text',
			$field,
			array(
				'slug'  => 'date_format',
				'value' => ! empty( $field['date_format'] ) ? esc_attr( $field['date_format'] ) : 'yy-mm-dd',
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'date_format',
				'content' => $lbl . $fld,
			)
		);
		//min
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'date_min',
				'value'   => esc_html__( 'Min', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$date_min   = ! empty( $field['date_min'] ) ? esc_attr( $field['date_min'] ) : '';
		$fld = $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'date_min',
				'options' => array(""=>"None","current_date"=>"Current date","special"=>"Set date"),
				'value' => $date_min,
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'date_min',
				'content' => $lbl . $fld,
			)
		);
		//min type Current date
		$current_date_class = "hidden";
		$special_class = "hidden";
		if( $date_min == "current_date"){
			$current_date_class ="";
		}elseif( $date_min == "special"){
			$special_class = "";
		}
		$fld = $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'current_date_min_plus',
				'options' => array("+"=>"+","-"=>"-"),
				'value' => ! empty( $field['current_date_min_plus'] ) ? esc_attr( $field['current_date_min_plus'] ) : '-',
			),
			false
		);
		$fld .= $this->field_element(
			'text',
			$field,
			array(
				'slug'  => 'current_date_min_number',
				'value' => ! empty( $field['current_date_min_number'] ) ? esc_attr( $field['current_date_min_number'] ) : '0',
			),
			false
		);
		$fld .= $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'current_date_min_type',
				'options' => array("d"=>"Day(s)","m"=>"Month(s)","y"=>"Year(s)"),
				'value' => ! empty( $field['current_date_min_type'] ) ? esc_attr( $field['current_date_min_type'] ) : 'd',
			),
			false
		);
		$columns ='<div class="wpforms-field-options-columns-3 wpforms-field-options-columns">';
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'min_current_date',
				'class'  => array('wpforms-field-options-columns',$current_date_class),
				'content' => $fld,
			)
		);
		//min set date
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'min_pick',
				'value'   => esc_html__( 'Min set date', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$min_pick = ! empty( $field['min_pick'] ) ? esc_attr( $field['min_pick'] ) : '';
		$fld = '<input type="date" class="" id="wpforms-field-option-'.$field['id'].'-min_pick" name="fields['.$field['id'].'][min_pick]" value="'.$min_pick.'" placeholder="YYYY-MM-DD">';
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'min_pick',
				'class'  => $special_class,
				'content' => $lbl . $fld,
			)
		);
		
		
		//---------------------------max---------------------
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'date_max',
				'value'   => esc_html__( 'Max', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$date_max   = ! empty( $field['date_max'] ) ? esc_attr( $field['date_max'] ) : '';
		$current_date_class = "hidden";
		$special_class = "hidden";
		if( $date_max == "current_date"){
			$current_date_class ="";
		}elseif( $date_max == "special"){
			$special_class = "";
		}
		$fld = $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'date_max',
				'options' => array(""=>"None","current_date"=>"Current date","special"=>"Set date"),
				'value' => $date_max,
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'date_max',
				'content' => $lbl . $fld,
			)
		);
		//min type Current date
		$fld = $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'current_date_max_plus',
				'options' => array("+"=>"+","-"=>"-"),
				'value' => ! empty( $field['current_date_max_plus'] ) ? esc_attr( $field['current_date_max_plus'] ) : '+',
			),
			false
		);
		$fld .= $this->field_element(
			'text',
			$field,
			array(
				'slug'  => 'current_date_max_number',
				'value' => ! empty( $field['current_date_max_number'] ) ? esc_attr( $field['current_date_max_number'] ) : '0',
			),
			false
		);
		$fld .= $this->field_element(
			'select',
			$field,
			array(
				'slug'  => 'current_date_max_type',
				'options' => array("d"=>"Day(s)","m"=>"Month(s)","y"=>"Year(s)"),
				'value' => ! empty( $field['current_date_max_type'] ) ? esc_attr( $field['current_date_max_type'] ) : 'd',
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'max_current_date',
				'class'  => array($current_date_class,'wpforms-field-options-columns'),
				'content' => $fld,
			)
		);
		//min set date
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'max_pick',
				'value'   => esc_html__( 'Max set date', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$max_pick = ! empty( $field['max_pick'] ) ? esc_attr( $field['max_pick'] ) : '';
		$fld = '<input type="date" class="" id="wpforms-field-option-'.$field['id'].'-max_pick" name="fields['.$field['id'].'][max_pick]" value="'.$max_pick.'" placeholder="YYYY-MM-DD">';
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'max_pick',
				'content' => $lbl . $fld,
				'class'=> $special_class,
			)
		);
		// The rows of these settings are printed at once, and the rest is returned.
		echo apply_filters( 'yeeaddons_restrict_wp_settings', '', $field ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		//Weeks
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'weeks',
				'value'   => esc_html__( 'Weeks', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'weeks',
				'content' => $lbl,
			)
		);
		$output .= $this->field_options_limit_days($field);
		$lbl = $this->field_element(
			'label',
			$field,
			array(
				'slug'    => 'exceptions',
				'value'   => esc_html__( 'Exceptions', 'restrict-date-for-wpforms' ),
				'tooltip' => esc_html__( 'One day in every line, for example 2027-12-24. For a period write 2027-12-24 to 2028-01-02. An exception closes an open weekday, and opens a closed one.', 'restrict-date-for-wpforms' ),
			),
			false
		);
		$fld = $this->field_element(
			'textarea',
			$field,
			array(
				'slug'  => 'exceptions',
				'attrs' => array( 'placeholder' => '2027-12-24' ),
				'value' => ! empty( $field['exceptions'] ) ? esc_textarea( $field['exceptions'] ) : '',
			),
			false
		);
		$output .= $this->field_element(
			'row',
			$field,
			array(
				'slug'    => 'exceptions',
				'content' => $lbl .$fld,
			)
		);
		echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	/**
	 * Field preview inside the builder.
	 *
	 * @since 1.0.0
	 *
	 * @param array $field Field data.
	 */
	private function field_options_limit_days( $field ) {
		$output = '<div class="wpforms-clear"></div>';
		$week_days = [
			'sun' => esc_html__( 'Sun', 'restrict-date-for-wpforms' ),
			'mon' => esc_html__( 'Mon', 'restrict-date-for-wpforms' ),
			'tue' => esc_html__( 'Tue', 'restrict-date-for-wpforms' ),
			'wed' => esc_html__( 'Wed', 'restrict-date-for-wpforms' ),
			'thu' => esc_html__( 'Thu', 'restrict-date-for-wpforms' ),
			'fri' => esc_html__( 'Fri', 'restrict-date-for-wpforms' ),
			'sat' => esc_html__( 'Sat', 'restrict-date-for-wpforms' ),
		];
		// Rearrange days array according to the Start of Week setting.
		$start_of_week = get_option( 'start_of_week' );
		$start_of_week = ! empty( $start_of_week ) ? (int) $start_of_week : 0;
		if ( $start_of_week > 0 ) {
			$days_after = $week_days;
			$days_begin = array_splice( $days_after, 0, $start_of_week );
			$days       = array_merge( $days_after, $days_begin );
		} else {
			$days = $week_days;
		}
		// Limit Days body.
		$output = '';
		$defaults = array();
		foreach ( $days as $day => $day_translation ) {
			$day_slug = 'date_limit_days_' . $day;
			// Set defaults.
			if ( ! isset( $field['date_format'] ) ) {
				$field[ $day_slug ] = $this->defaults[ $day_slug ];
			}
			$output .= '<label class="sub-label">';
			$output .= $this->field_element(
				'checkbox',
				$field,
				[
					'slug'   => $day_slug,
					'value'  => ! empty( $field[ $day_slug ] ) ? '1' : '0',
					'nodesc' => '1',
					'class'  => 'wpforms-field-options-column',
				],
				false
			);
			$output .= '<br>' . $day_translation . '</label>';
		}
		printf(
			'<div
				class="wpforms-field-option-row wpforms-field-option-row-date_limit_days_options wpforms-panel-field-toggle-body wpforms-field-options-columns wpforms-field-options-columns-7 checkboxes-row"
				id="wpforms-field-option-row-%1$d-date_limit_days_options"
				data-toggle="%2$s"
				data-toggle-value="1"
				data-field-id="%1$d">%3$s</div>',
			esc_attr( $field['id'] ),
			esc_attr( 'fields[' . (int) $field['id'] . '][date_limit_days]' ),
			$output // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}
	public function field_preview( $field ) {
		// Define data.
		$placeholder = ! empty( $field['placeholder'] ) ? $field['placeholder'] : '';
		// Label.
		$this->field_preview_option( 'label', $field );
		// Primary input.
		printf('<input value="" type="text" placeholder="%s" class="primary-input" readonly>',esc_attr( $placeholder ) );
		$this->field_preview_option( 'description', $field );
	}
	public function field_display( $field, $deprecated, $form_data ) {
		// Define data.
		$primary = $field['properties']['inputs']['primary'];
		$class = $primary['class'];
		$class[] = "wpforms-restrict_date-field";
		$attr = $primary['attr'];
		$rules = 'Superaddons_WPForms_Restrict_Date_Rules';
		if ( ! empty( $field['readonly'] ) ) {
			$attr['readonly'] = 'readonly';
		}
		$attr['autocomplete'] = 'off';
		$attr['data-restrict_id'] = absint( $field['id'] );
		foreach ( array( 'min' => '-', 'max' => '+' ) as $side => $sign ) {
			$type = $rules::get( $field, 'date_' . $side );
			if ( 'current_date' === $type ) {
				$type .= '|' . $rules::get( $field, 'current_date_' . $side . '_plus', $sign ) . '|' . absint( $rules::get( $field, 'current_date_' . $side . '_number' ) ) . '|' . $rules::get( $field, 'current_date_' . $side . '_type', 'd' );
			} elseif ( 'special' === $type ) {
				$type = $rules::bound( $field, $side );
			}
			$attr[ 'data-' . $side ] = $type;
		}
		$attr['data-special'] = implode( '|', array_keys( $rules::exceptions( $field ) ) );
		$attr['data-format'] = $rules::format( $field );
		foreach ( array( 'sync_min', 'sync_max' ) as $name ) {
			$linked = $rules::linked( $field, $name );
			$attr[ 'data-' . $name ] = $linked ? $linked : '';
			$attr[ 'data-' . $name . '_number' ] = absint( $rules::get( $field, $name . '_number' ) );
		}
		$attr['data-weekdays'] = implode( '|', $rules::weekdays( $field ) );
		$attr['data-exclude_offset'] = ! empty( $field['exclude_offset'] ) ? '1' : '0';
		printf(
			'<input type="text" %s %s>',
			wpforms_html_attributes( $primary['id'], $class, $primary['data'], $attr ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$primary['required'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}
}
new Superaddons_WPForms_Restrict_Date_Field();