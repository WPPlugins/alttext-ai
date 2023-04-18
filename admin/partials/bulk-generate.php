<?php
/**
 * This file is used to markup the bulk generate page of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php  if ( ! defined( 'WPINC' ) ) die; ?>

<div class="wrap">
  <h2><?php esc_html_e( 'Bulk Generate Alt Text', 'alttext-ai' ); ?></h2>

  <?php
    global $wpdb;

    // Count of all images in the media gallery
    $all_images_query = <<<SQL
SELECT COUNT(*) as total_images
FROM {$wpdb->prefix}posts
WHERE ({$wpdb->prefix}posts.post_mime_type LIKE 'image/%')
  AND {$wpdb->prefix}posts.post_type = 'attachment'
  AND (({$wpdb->prefix}posts.post_status = 'inherit'))
SQL;

    $all_images_count = $wpdb->get_results($all_images_query)[0]->total_images;

    // Images without alt text
    $images_without_alt_text_sql = <<<SQL
SELECT COUNT(DISTINCT {$wpdb->prefix}posts.ID) as total_images
FROM {$wpdb->prefix}posts
  LEFT JOIN {$wpdb->prefix}postmeta
    ON ({$wpdb->prefix}posts.ID = {$wpdb->prefix}postmeta.post_id AND {$wpdb->prefix}postmeta.meta_key = '_wp_attachment_image_alt')
  LEFT JOIN {$wpdb->prefix}postmeta AS mt1 ON ({$wpdb->prefix}posts.ID = mt1.post_id)
WHERE ({$wpdb->prefix}posts.post_mime_type LIKE 'image/%')
  AND ({$wpdb->prefix}postmeta.post_id IS NULL OR (mt1.meta_key = '_wp_attachment_image_alt' AND mt1.meta_value = ''))
  AND {$wpdb->prefix}posts.post_type = 'attachment'
  AND (({$wpdb->prefix}posts.post_status = 'inherit'))
SQL;

    $images_count = (int) $wpdb->get_results($images_without_alt_text_sql)[0]->total_images;

    $subscriptions_url = esc_url( 'https://alttext.ai/subscriptions?utm_source=wp&utm_medium=dl' );
  ?>

  <h3><?php printf( esc_html__( 'Total Images: %d', 'alttext-ai' ), (int) $all_images_count ); ?></h3>
  <h3><?php printf( esc_html__( 'Images missing alt text: %d', 'alttext-ai' ), (int) $images_count ); ?></h3>

  <?php if ( $this->account ) : ?>
    <h4>
      <?php printf( esc_html__( 'Available credits: %d', 'alttext-ai' ), (int) $this->account['available'] ); ?>
    </h4>
  <?php endif; ?>

  <?php if ( ! $this->account || ! $this->account['available'] ) : ?>
    <p>
      <?php
        printf (
          wp_kses(
            __( 'You have no credits available. Please <a href="%s" target="_blank">upgrade your plan</a> to get more credits.', 'alttext-ai' ),
            array( 'a' => array( 'href' => array(), 'target' => array() ) )
          ),
          $subscriptions_url,
          "blank"
        );
      ?>
    </p>
  <?php elseif ( $images_count === 0 ) : ?>
    <p>
      <button class="button button-hero" style="pointer-events: none;">
        <?php esc_html_e( 'Nice job! All your images have alt text!', 'alttext-ai' ); ?>
      </button>
    </p>
  <?php elseif ( $images_count !== 0 ) : ?>
    <span>Need more credits? <a href="<?php echo $subscriptions_url; ?>" target="_blank" rel="noopener noreferrer">Purchase additional credits</a> for your account</span>
    <p class="atai-bulk-generate-button">
      <button class="button button-primary button-hero" data-bulk-generate-start>
        <?php printf( esc_html__( 'Generate Alt Text For All %d Images', 'alttext-ai' ), (int) $images_count ); ?>
      </button>
    </p>
  <?php endif; ?>

  <div style="display: none;" data-bulk-generate-progress-wrapper>
    <hr>
    <h3 data-bulk-generate-progress-heading><?php esc_html_e( 'Update in progress (Please keep this page open until the update completes)', 'alttext-ai' ); ?></h3>

    <div class="atai-bulk-generate__progress" data-bulk-generate-progress-bar-wrapper>
      <div
        class="atai-bulk-generate__progress-bar atai-bulk-generate__progress-bar-striped atai-bulk-generate__progress-bar-animated"
        role="progressbar"
        data-max="<?php echo (int) $images_count; ?>"
        data-current="0"
        data-successful="0"
        style="width: 0.5%"
        data-bulk-generate-progress-bar
      ></div>
    </div>

    <p>
      <?php
        printf(
          esc_html__( '%s / %d images processed (%s successful)', 'alttext-ai' ),
          '<span data-bulk-generate-progress-current>0</span>',
          (int) $images_count,
          '<span data-bulk-generate-progress-successful>0</span>'
        );
      ?>
    </p>

    <p>
      <button class="button" data-bulk-generate-cancel onclick="window.location.reload();">
        <?php esc_html_e( 'Cancel', 'alttext-ai' ); ?>
      </button>
    </p>

    <p>
      <button class="button button-primary button-hero" data-bulk-generate-finished onclick="window.location.reload();" style="display: none;">
        <?php esc_html_e( 'Done', 'alttext-ai' ); ?>
      </button>
    </p>
  </div>
</div>
