/**
 * Read More gate: settings screen behaviour.
 *
 * Tabs (with arrow-key support and remembered selection), colour
 * pickers, conditional rows and the live preview.
 *
 * @package Read_More_Gate
 * @version 1.1.0
 */
( function ( $ ) {
	'use strict';

	var OPTION = 'menj_rmf_settings';
	var STORAGE_KEY = 'menjRmfTab';
	var data = window.menjRmfAdmin || { schemes: {} };

	function field( key ) {
		return $( '[name="' + OPTION + '[' + key + ']"]' );
	}

	function value( key ) {
		var $field = field( key );
		if ( $field.is( ':radio' ) ) {
			return $field.filter( ':checked' ).val();
		}
		return $field.val();
	}

	/* Tabs ---------------------------------------------------------------- */

	function activate( name, moveFocus ) {
		var $tabs = $( '.rmf-tabs__tab' );

		if ( ! $tabs.filter( '[data-tab="' + name + '"]' ).length ) {
			name = $tabs.first().data( 'tab' );
		}

		$tabs.each( function () {
			var on = this.getAttribute( 'data-tab' ) === name;
			this.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			this.setAttribute( 'tabindex', on ? '0' : '-1' );
			this.classList.toggle( 'is-active', on );
			if ( on && moveFocus ) {
				this.focus();
			}
		} );

		$( '.rmf-panel' ).each( function () {
			this.hidden = this.getAttribute( 'data-panel' ) !== name;
		} );

		try {
			window.sessionStorage.setItem( STORAGE_KEY, name );
		} catch ( error ) {
			// Storage unavailable; the first tab opens next time.
		}
	}

	function bindTabs() {
		var $tabs = $( '.rmf-tabs__tab' );
		var saved = null;

		$tabs.on( 'click', function () {
			activate( this.getAttribute( 'data-tab' ), false );
		} );

		$tabs.on( 'keydown', function ( event ) {
			var index = $tabs.index( this );
			var next = null;

			switch ( event.key ) {
				case 'ArrowRight':
					next = ( index + 1 ) % $tabs.length;
					break;
				case 'ArrowLeft':
					next = ( index - 1 + $tabs.length ) % $tabs.length;
					break;
				case 'Home':
					next = 0;
					break;
				case 'End':
					next = $tabs.length - 1;
					break;
			}

			if ( null !== next ) {
				event.preventDefault();
				activate( $tabs.eq( next ).data( 'tab' ), true );
			}
		} );

		try {
			saved = window.sessionStorage.getItem( STORAGE_KEY );
		} catch ( error ) {
			saved = null;
		}
		if ( saved ) {
			activate( saved, false );
		}
	}

	/* Conditional rows ---------------------------------------------------- */

	function refreshConditions() {
		$( '[data-rmf-show]' ).each( function () {
			var rule = this.getAttribute( 'data-rmf-show' ).split( '=' );
			this.hidden = value( rule[ 0 ] ) !== rule[ 1 ];
		} );
	}

	/* Preview ------------------------------------------------------------- */

	function colours() {
		var scheme = value( 'scheme' );
		var result = {};

		if ( 'custom' !== scheme && data.schemes[ scheme ] ) {
			return data.schemes[ scheme ];
		}

		$( '.rmf-colour__input' ).each( function () {
			result[ this.getAttribute( 'data-key' ) ] = this.value || this.getAttribute( 'data-default-color' );
		} );
		return result;
	}

	function refreshPreview() {
		var preview = document.getElementById( 'rmf-preview' );
		var c = colours();
		var fade = parseInt( value( 'fade_height' ), 10 ) || 160;
		var radius = parseInt( value( 'radius' ), 10 );
		var label = $.trim( value( 'label' ) ) || field( 'label' ).attr( 'placeholder' );

		if ( ! preview ) {
			return;
		}

		preview.style.setProperty( '--rmf-p-fade', c.fade );
		preview.style.setProperty( '--rmf-p-bg', c.button_bg );
		preview.style.setProperty( '--rmf-p-text', c.button_text );
		preview.style.setProperty( '--rmf-p-border', c.button_border );
		preview.style.setProperty( '--rmf-p-hover-bg', c.button_hover_bg );
		preview.style.setProperty( '--rmf-p-hover-text', c.button_hover_text );
		preview.style.setProperty( '--rmf-p-fade-height', Math.min( fade, 180 ) + 'px' );
		preview.style.setProperty( '--rmf-p-radius', ( isNaN( radius ) ? 4 : radius ) + 'px' );

		$( '.rmf-preview__button', preview ).text( label );
	}

	/* Boot ---------------------------------------------------------------- */

	$( function () {
		bindTabs();

		$( '.rmf-colour__input' ).wpColorPicker( {
			change: function ( event, ui ) {
				event.target.value = ui.color.toString();
				refreshPreview();
			},
			clear: function () {
				window.setTimeout( refreshPreview, 0 );
			}
		} );

		$( '.rmf-form' ).on( 'input change', 'input', function () {
			refreshConditions();
			refreshPreview();
		} );

		refreshConditions();
		refreshPreview();
	} );
}( jQuery ) );
