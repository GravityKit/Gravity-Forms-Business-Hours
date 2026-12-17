/**
 * Adds, removes and stores the hours in a Business Hours field, in forms and on the Edit Entry screen.
 *
 * globals jQuery, GFBusinessHours
 */
(function($){

	"use strict";

	var self = {};

	self.init = function() {

		self.setup_bindings();

		self.setup_fields();
	};

	/**
	 * Bind clicks and changes for every field, including fields that AJAX adds later.
	 */
	self.setup_bindings = function() {

		$( document )
			.on( 'click', '.business_hours_add_button', self.click_add_button )
			.on( 'click', '.business_hours_remove_button', self.click_remove_button )
			.on( 'change', '.business_hours_item .item_fromtime', self.change_opening_time )
			.on( 'change', '.business_hours_item .item_day, .business_hours_item .item_totime', function() {
				self.sync( $( this ).closest( '.business_hours_item' ) );
			} )
			// Forms with AJAX on replace the field after each submission.
			.on( 'gform_post_render', self.setup_fields );
	};

	self.setup_fields = function() {
		$( '.business_hours_item' ).each( function() {
			self.limit_closing_times( $( this ) );
		} );
	};

	self.get_input = function( $field ) {
		return $field.find( 'input[type="hidden"]' ).first();
	};

	/**
	 * The hours in the field's list, in the order its rows show them.
	 *
	 * Kept on the element, so a field that AJAX replaced starts again from its own saved value.
	 *
	 * @param {jQuery} $field Field container.
	 * @return {Array}
	 */
	self.get_list = function( $field ) {

		var list = $field.data( 'business_hours_list' );

		if ( ! list ) {
			try {
				list = JSON.parse( self.get_input( $field ).val() ) || [];
			} catch ( e ) {
				list = [];
			}

			$field.data( 'business_hours_list', list );
		}

		return list;
	};

	/**
	 * The hours picked in the dropdowns.
	 *
	 * @param {jQuery} $field Field container.
	 * @return {Object}
	 */
	self.get_selected = function( $field ) {

		var $day = $field.find( '.item_day' );
		var $from = $field.find( '.item_fromtime' );
		var $to = $field.find( '.item_totime' );

		return {
			day: $day.val(),
			daylabel: $day.find( 'option:selected' ).text(),
			fromtime: $from.val(),
			fromtimelabel: $from.find( 'option:selected' ).text(),
			totime: $to.val(),
			totimelabel: $to.find( 'option:selected' ).text()
		};
	};

	/**
	 * Why the hours cannot be added.
	 *
	 * @param {Object} item Hours picked in the dropdowns.
	 * @param {Array} list Hours already in the list.
	 * @return {string} Message, or an empty string when the hours can be added.
	 */
	self.get_error = function( item, list ) {

		if ( ! item.day ) {
			return GFBusinessHours.choose_day;
		}

		// jQuery returns no value for a select whose chosen option is disabled.
		if ( ! item.fromtime || ! item.totime ) {
			return GFBusinessHours.invalid_closing;
		}

		return self.does_exact_day_exist( item, list ) ? GFBusinessHours.already_exists : '';
	};

	self.get_label = function( item ) {
		return item.daylabel + ' ' + item.fromtimelabel + ' - ' + item.totimelabel;
	};

	/**
	 * Put a value into a translated message.
	 *
	 * @param {string} message Message with a %s placeholder.
	 * @param {string} value Text to show in its place.
	 * @return {string}
	 */
	self.format = function( message, value ) {
		// A function, because "$" has a special meaning in a replacement string.
		return message.replace( '%s', function() {
			return value;
		} );
	};

	self.show_message = function( $field, message ) {
		$field.find( '.business_hours_message' ).text( message );
	};

	/**
	 * Store the listed hours, plus any picked in the dropdowns but not added yet, so that submitting
	 * without clicking Add Hours does not lose them. Call it after every change to either one.
	 *
	 * @param {jQuery} $field Field container.
	 * @param {string} [notice] Message to show first.
	 */
	self.sync = function( $field, notice ) {

		var list = self.get_list( $field );
		var item = self.get_selected( $field );
		var error = self.get_error( item, list );
		var messages = notice ? [ notice ] : [];

		if ( ! error ) {
			messages.push( self.format( GFBusinessHours.will_be_saved, self.get_label( item ) ) );
		} else if ( item.day ) {
			messages.push( error );
		}

		self.get_input( $field ).val( JSON.stringify( error ? list : list.concat( item ) ) );

		self.show_message( $field, messages.join( ' ' ) );
	};

	/**
	 * Allow only closing times after the opening time.
	 *
	 * @param {jQuery} $field Field container.
	 * @return {boolean} Whether the chosen closing time had to change.
	 */
	self.limit_closing_times = function( $field ) {

		var from = $field.find( '.item_fromtime' ).val();
		var $to = $field.find( '.item_totime' );

		var $options = $to.find( 'option' );

		$options.each( function() {
			// Next-day times start with "+". The others are H:i, which sorts in time order.
			this.disabled = this.value.charAt( 0 ) !== '+' && this.value <= from;
		} );

		var $first_allowed = $options.not( ':disabled' ).first();
		var is_selected_allowed = ! $options.filter( ':selected' ).prop( 'disabled' );

		if ( is_selected_allowed || ! $first_allowed.length ) {
			return false;
		}

		$to.val( $first_allowed.val() );

		return true;
	};

	self.change_opening_time = function() {

		var $field = $( this ).closest( '.business_hours_item' );
		var notice = '';

		if ( self.limit_closing_times( $field ) ) {
			notice = self.format( GFBusinessHours.closing_changed, self.get_selected( $field ).totimelabel );
		}

		self.sync( $field, notice );
	};

	self.click_add_button = function( e ) {
		e.preventDefault();

		var $field = $( this ).closest( '.business_hours_item' );
		var item = self.get_selected( $field );
		var list = self.get_list( $field );
		var error = self.get_error( item, list );

		if ( error ) {
			self.show_message( $field, error );
			return;
		}

		list.push( item );

		self.render_list( $field );

		// A day left selected would look like hours that are about to be saved.
		$field.find( '.item_day' ).val( '' );

		self.sync( $field );
	};

	self.click_remove_button = function( e ) {
		e.preventDefault();

		var $field = $( this ).closest( '.business_hours_item' );
		var index = $( this ).closest( '.business_hours_list_item' ).index();

		self.get_list( $field ).splice( index, 1 );

		self.render_list( $field );
		self.sync( $field );

		// The clicked button is gone; keep keyboard users in the field.
		var $buttons = $field.find( '.business_hours_remove_button' );
		var $focus = $buttons.length ? $buttons.eq( Math.min( index, $buttons.length - 1 ) ) : $field.find( '.item_day' );

		$focus.trigger( 'focus' );
	};

	/**
	 * Show one row for each item in the field's list.
	 *
	 * @param {jQuery} $field Field container.
	 */
	self.render_list = function( $field ) {

		var $container = $field.find( '.business_hours_list' ).empty();

		// .text() and .attr() escape the labels.
		$.each( self.get_list( $field ), function( i, item ) {
			$( '<div class="business_hours_list_item"></div>' )
				.append( $( '<strong></strong>' ).text( item.daylabel ), $( '<span></span>' ).text( item.fromtimelabel ), ' - ', $( '<span></span>' ).text( item.totimelabel ) )
				.append( $( '<button type="button" class="business_hours_remove_button gform-theme-no-framework"><i class="dashicons dashicons-dismiss" aria-hidden="true"></i></button>' ).attr( 'aria-label', GFBusinessHours.remove + ' ' + self.get_label( item ) ) )
				.appendTo( $container );
		} );
	};

	/**
	 * check if business hours array contain an object
	 * @param  {object}
	 * @return {boolean}
	 */
	self.does_exact_day_exist = function(obj, list) {
		var i;
		for (i = 0; i < list.length; i++) {
			if (list[i].day === obj.day && list[i].fromtime === obj.fromtime && list[i].totime === obj.totime) {
				return true;
			}
		}
		return false;
	};

	$(self.init);

}(jQuery));
