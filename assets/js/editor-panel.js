( function ( wp, strings ) {
	'use strict';

	if ( ! wp || ! wp.plugins || ! strings ) {
		return;
	}

	// The panel moved from wp.editPost to wp.editor in WordPress 6.6.
	var Panel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	if ( ! Panel ) {
		return;
	}

	var el = wp.element.createElement;

	function Controls() {
		var choices = wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'agentwelcome' );
		}, [] );
		var editPost = wp.data.useDispatch( 'core/editor' ).editPost;
		var saving = wp.data.useSelect( function ( select ) {
			var editor = select( 'core/editor' );

			return editor.isSavingPost() && ! editor.isAutosavingPost();
		}, [] );
		var wasSaving = wp.element.useRef( false );

		// Tells the status box when a save has finished.
		wp.element.useEffect( function () {
			if ( wasSaving.current && ! saving ) {
				document.dispatchEvent( new window.CustomEvent( 'agentwelcome:saved' ) );
			}

			wasSaving.current = saving;
		}, [ saving ] );

		// Post types without this plugin's REST field have nothing to edit.
		if ( ! choices ) {
			return null;
		}

		function change( name, value ) {
			var next = Object.assign( {}, choices );

			next[ name ] = value;
			editPost( { agentwelcome: next } );
		}

		return el(
			Panel,
			{ name: 'agentwelcome-controls', title: strings.title },
			el(
				'div',
				// The controls have no margin of their own, so keep the two apart.
				{ style: { marginBottom: '16px' } },
				el( wp.components.CheckboxControl, {
					__nextHasNoMarginBottom: true,
					label: strings.hide,
					checked: choices.hidden,
					onChange: function ( value ) {
						change( 'hidden', value );
					}
				} )
			),
			el( wp.components.TextareaControl, {
				__nextHasNoMarginBottom: true,
				label: strings.description,
				help: strings.help,
				rows: 3,
				maxLength: 300,
				value: choices.description,
				onChange: function ( value ) {
					change( 'description', value );
				}
			} )
		);
	}

	wp.plugins.registerPlugin( 'agentwelcome', { render: Controls } );
}( window.wp, window.agentwelcomePanel ) );
