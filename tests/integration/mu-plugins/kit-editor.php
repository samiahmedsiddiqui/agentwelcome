<?php
// Switches to the classic editor when the kit asks for it.
if ( get_option( 'kit_classic_editor' ) ) {
	add_filter( 'use_block_editor_for_post', '__return_false' );
}
