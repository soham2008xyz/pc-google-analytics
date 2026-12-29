jQuery(document).ready(function($) {

    /***** Colour picker *****/

    $('.colorpicker').hide();
    $('.colorpicker').each( function() {
        $(this).farbtastic( $(this).closest('.color-picker').find('.color') );
    });

    $('.color').click(function() {
        $(this).closest('.color-picker').find('.colorpicker').fadeIn();
    });

    $(document).mousedown(function() {
        $('.colorpicker').each(function() {
            var display = $(this).css('display');
            if ( display == 'block' )
                $(this).fadeOut();
        });
    });


    /***** Uploading images *****/

    jQuery.fn.uploadMediaFile = function( button, preview_media ) {
        var button_id = button.attr('id');
        var field_id = button_id.replace( /_button$/, '' );
        var preview_id = field_id + '_preview';

        // Create a media frame for this field.
        var file_frame = wp.media.frames.file_frame = wp.media({
          title: button.data( 'uploader_title' ),
          button: {
            text: button.data( 'uploader_button_text' ),
          },
          multiple: false
        });

        // When an image is selected, run a callback.
        file_frame.on( 'select', function() {
          var attachment = file_frame.state().get('selection').first().toJSON();
          jQuery("#"+field_id).val(attachment.id);
          if( preview_media ) {
            // Small images and SVGs have no thumbnail. Other files, such as PDFs, may have nothing to show.
            var thumbnail = attachment.sizes && attachment.sizes.thumbnail;
            var url = thumbnail ? thumbnail.url : ( attachment.type === 'image' ? attachment.url : '' );
            jQuery("#"+preview_id).attr( 'src', url || null ).toggle( !! url );
          }
        });

        // Finally, open the modal
        file_frame.open();
    }

    jQuery('.image_upload_button').click(function() {
        jQuery.fn.uploadMediaFile( jQuery(this), true );
    });

    jQuery('.image_delete_button').click(function() {
        var field_id = this.id.replace( /_delete$/, '' );
        jQuery("#"+field_id).val( '' );
        jQuery("#"+field_id+"_preview").removeAttr( 'src' ).hide();
        return false;
    });

});