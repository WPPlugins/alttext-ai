<?php
/**
 * The file that handles attachment/image logic.
 *
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/includes
 */

/**
 * The attachment handling class.
 *
 * This is used to handle operations related to attachments.
 *
 *
 * @since      1.0.0
 * @package    ATAI
 * @subpackage ATAI/includes
 * @author     AltText.ai <info@alttext.ai>
 */
class ATAI_Attachment {
  /**
   * Generate alt text for an image/attachment.
   *
   * @since 1.0.0
   * @access public
   *
   * @param integer $attachment_id  ID of the attachment.
   */
  public function generate_alt( $attachment_id ) {
    $api_key = ATAI_Utility::get_api_key();
    $store_attachment_meta = apply_filters( 'atai_store_attachment_meta', true );

    // Bail early if no API key
    if ( empty( $api_key ) ) {
      return false;
    }

    // Bail early if attachment is not eligible
    if ( $this->is_attachment_eligible( $attachment_id ) === false ) {
      return false;
    }

    $attachment_url = wp_get_attachment_image_url( $attachment_id, 'full' );
    $attachment_url = apply_filters( 'atai_attachment_url', $attachment_url, $attachment_id );
    $api            = new ATAI_API( $api_key );
    $response       = $api->create_image( $attachment_id, $attachment_url );

    if ( ! is_array( $response ) ) {
      if ( $store_attachment_meta ) {
        update_post_meta( $attachment_id, '_atai_status', 'error' );
        update_post_meta( $attachment_id, '_atai_date', date( 'Y-m-d H:i:s' ) );
      }

      return $response;
    }

    if ( $store_attachment_meta ) {
      update_post_meta( $attachment_id, '_atai_status', 'success' );
      update_post_meta( $attachment_id, '_atai_asset_id', $response['asset_id'] );
      update_post_meta( $attachment_id, '_atai_date', date( 'Y-m-d H:i:s' ) );
    }

    update_post_meta( $attachment_id, '_wp_attachment_image_alt', $response['alt_text'] );

    if ( get_option( 'atai_update_title', 'no' ) === 'yes' ) {
      wp_update_post( array(
        'ID' => $attachment_id,
        'post_title' => $response['alt_text'],
      ) );
    };

    return $response['alt_text'];
  }

  /**
   * Check if an attachment is eligible for alt text generation.
   *
   * @since 1.0.10
   * @access public
   *
   * @param integer $attachment_id  ID of the attachment.
   *
   * @return boolean  True if eligible, false otherwise.
   */
  public function is_attachment_eligible( $attachment_id, $context = 'generate' ) {
    $meta                   = wp_get_attachment_metadata( $attachment_id );
    $store_attachment_meta  = apply_filters( 'atai_store_attachment_meta', true );

    if ( empty( $meta ) ) {
      $file = get_attached_file( $attachment_id );

      if ( file_exists( $file ) ) {
        $meta = wp_generate_attachment_metadata( $attachment_id, $file );
      }
    }

    $width    = $meta['width'];
    $height   = $meta['height'];
    $size     = filesize( get_attached_file( $attachment_id ) ) / pow(1024, 2); // in MBs
    $type     = wp_check_filetype( $meta['file'] );

    if ( $width < 50 || $height < 50 || $size > 10 || ! in_array( $type['ext'], [ 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp' ] ) ) {
      $attachment_edit_url = get_edit_post_link( $attachment_id );

      // Bail early if context does not require logging
      if ( $context !== 'generate' ) {
        return false;
      }

      ATAI_Utility::log_error(
        sprintf(
          '<a href="%s" target="_blank">Image #%d</a>: %s',
          esc_url( $attachment_edit_url ),
          (int) $attachment_id,
          esc_html__( 'Not eligible. Check minimum dimensions/max size/file type.', 'alttext-ai' )
        )
      );

      if ( $store_attachment_meta ) {
        update_post_meta( $attachment_id, '_atai_status', 'pending' );
        update_post_meta( $attachment_id, '_atai_date', date( 'Y-m-d H:i:s' ) );
      }

      return false;
    }

    return true;
  }

  /**
   * Generate alt text for newly added image/attachment
   *
   * @since 1.0.0
   * @access public
   *
   * @param integer $attachment_id ID of the newly uploaded image/attachment
   */
  public function add_attachment( $attachment_id ) {
    if ( get_option( 'atai_enabled', 'yes' ) === 'no' ) {
      return;
    }

    $this->generate_alt( $attachment_id );
  }

  /**
   * Generate alt text in bulk
   *
   * @since 1.0.0
   * @access public
   */
  public function bulk_generate() {
    check_ajax_referer( 'atai_bulk_generate', 'security' );

    $images_successful  = 0;
    $args               = array(
      'post_type' => 'attachment',
      'post_status' => 'inherit',
      'post_mime_type' => 'image',
      'posts_per_page' => $_REQUEST['posts_per_page'] ?? 3,
      'offset' => $_REQUEST['offset'] ?? 0,
      'fields' => 'ids',
      'meta_query' => array(
        'relation' => 'OR',
        array(
          'key'     => '_wp_attachment_image_alt',
          'compare' => 'NOT EXISTS',
        ),
        array(
          'key'     => '_wp_attachment_image_alt',
          'value'   => '',
          'compare' => '=',
        ),
      ),
    );

    $args     = apply_filters( 'atai_bulk_generate_query_args', $args );
    $images   = new WP_Query( $args );

    if ( ! $images->have_posts() ) {
      wp_send_json( array(
        'status' => 'success',
        'message' => __( 'No images to process.', 'alttext-ai' ),
        'process_count'   => 0,
        'success_count'   => 0,
        'recursive' => false
      ));
    }

    while ( $images->have_posts() ) {
      $images->the_post();
      $response = $this->generate_alt( get_the_ID() );

      if ( $response === 'insufficient_credits' ) {
        wp_send_json( array(
          'status'      => 'success',
          'message'     => __( 'Images successfully updated.', 'alttext-ai' ),
          'process_count'   => $images->post_count,
          'success_count'   => $images_successful,
          'recursive'   => false
        ));
      }

      if ( ! is_array( $response ) && $response !== false ) {
        $images_successful++;
      }
    }

    $recursive = true;

    if ( ( $images->found_posts === $images->post_count ) && ( $images->post_count === $images_successful ) ) {
      $recursive = false;
    }

    wp_send_json( array(
      'status'          => 'success',
      'message'         => __( 'Images successfully updated.', 'alttext-ai' ),
      'process_count'   => $images->post_count,
      'success_count'   => $images_successful,
      'recursive'       => $recursive
    ));
  }

  /**
   * Generate ALT text for a single image, based on URL-based parameters
   *
   * @since 1.0.10
   * @access public
   */
  public function action_single_generate() {
    // Bail early if action does not exist
    // or action is not relevant
    if ( ! isset( $_GET['atai_action'] ) || $_GET['atai_action'] !== 'generate' ) {
      return;
    }

    $attachment_id  = isset( $_GET['item'] ) ? $_GET['item'] : 0;

    if ( ! $attachment_id ) {
      $attachment_id  = isset( $_GET['post'] ) ? $_GET['post'] : 0;
    }

    // Bail early if attachment ID is not valid
    if ( ! $attachment_id ) {
      return;
    }

    // Generate ALT text
    $this->generate_alt( $attachment_id );

    // Redirect back to edit page
    wp_safe_redirect( wp_get_referer() );
  }

  /**
   * Generate ALT text for a single image, via AJAX
   *
   * @since 1.0.11
   * @access public
   */
  public function ajax_single_generate() {
    // Bail early if attachment ID does not exist, or ID is not numeric
    if ( ! isset( $_REQUEST['attachment_id'] ) || empty( $_REQUEST['attachment_id'] ) || ! is_numeric( $_REQUEST['attachment_id'] ) ) {
      return;
    }

    $attachment_id = $_REQUEST['attachment_id'];

    // Generate ALT text
    $response = $this->generate_alt( $attachment_id );

    if ( $response === 'insufficient_credits' ) {
      wp_send_json( array(
        'status' => 'error',
        'message' => 'You have no more credits available. Go to your account on AltText.ai to get more credits.',
      ));
    }

    if ( ! is_array( $response ) && $response !== false ) {
      wp_send_json( array(
        'status' => 'success',
        'alt_text' => $response,
      ));
    }

    wp_send_json( array(
      'status' => 'error',
    ));
  }

  /**
   * Check if attachment is eligible for auto-generating ALT text via AJAX
   *
   * @since 1.0.10
   * @access public
   */
  public function ajax_check_attachment_eligibility() {
    check_ajax_referer( 'atai_check_attachment_eligibility', 'security' );

    $attachment_id = isset( $_POST['attachment_id'] ) ? $_POST['attachment_id'] : 0;

    // Bail early if post ID is not valid
    if ( ! $attachment_id ) {
      wp_send_json( array(
        'status' => 'error',
        'message' => __( 'Invalid post ID.', 'alttext-ai' )
      ));
    }

    if ( ! $this->is_attachment_eligible( $attachment_id, 'check' ) ) {
      wp_send_json( array(
        'status' => 'error',
        'message' => __( 'Image is not eligible for auto-generating ALT text.', 'alttext-ai' )
      ));
    }

    wp_send_json( array(
      'status' => 'success',
      'message' => __( 'Image is eligible for auto-generating ALT text.', 'alttext-ai' )
    ));
  }
}
