<?php
/**
 * Provide an admin area view for the plugin settings.
 *
 * This file is used to markup the admin-facing settings of the plugin.
 *
 * @link       https://alttext.ai
 * @since      1.0.0
 *
 * @package    ATAI
 * @subpackage ATAI/admin/partials
 */
?>

<?php  if ( ! defined( 'WPINC' ) ) die; ?>

<?php
  $has_file_based_api_key = defined( 'ATAI_API_KEY' );
  $wp_kses_args = array(
    'a' => array(
        'href' => array(),
        'target' => array()
    ),
    'br' => array()
  );
?>

<div class="wrap">
  <h2><?php esc_html_e( 'AltText.ai WordPress Settings', 'alttext-ai' ); ?></h2>
  <?php settings_errors(); ?>

  <form method="post" action="<?php echo esc_url( admin_url() . 'options.php' ); ?>">
    <?php settings_fields( 'atai-settings' ); ?>
    <?php do_settings_sections( 'atai-settings' ); ?>

    <table class="form-table form-table--atai">
      <tbody>
        <tr>
          <th scope="row">
            <label><?php esc_html_e( 'API Key', 'alttext-ai' ); ?></label>
          </th>

          <td>
            <div>
              <input
                type="text"
                name="atai_api_key"
                id="atai_api_key"
                class="input--api-key regular-text"
                placeholder="<?php echo ( ATAI_Utility::get_api_key() ) ? '********' : null; ?>"
                <?php echo ( $has_file_based_api_key || ATAI_Utility::get_api_key() ) ? 'disabled' : null; ?>
              >
              <input
                type="submit"
                name="submit"
                id="submit"
                class="button button--api-key"
                value="<?php echo ( ATAI_Utility::get_api_key() ) ? esc_attr__( 'Clear API Key', 'alttext-ai' ) : esc_attr__( 'Add API Key', 'alttext-ai' ); ?>"
                <?php echo ( $has_file_based_api_key ) ? 'disabled' : null; ?>
              >
            </div>

            <div>
              <?php if ( ! ATAI_Utility::get_api_key() ) : ?>
                <p>
                  <?php
                    printf (
                      wp_kses(
                        __( 'Get your API Key at <a href="%s" target="_blank">AltText.ai > Account > API Keys</a>.', 'alttext-ai' ),
                        array( 'a' => array( 'href' => array(), 'target' => array() ) )
                      ),
                      esc_url( 'https://alttext.ai/account/api_keys' )
                    );
                  ?>
                </p>
              <?php elseif ( ATAI_Utility::get_api_key() && $this->account === false ) : ?>
                <p style="color: red;">
                  <?php
                    printf (
                      wp_kses(
                        __( 'Your API key is invalid. Get a new API Key at <a href="%s" target="_blank">AltText.ai > Account > API Keys</a>.', 'alttext-ai' ),
                        array( 'a' => array( 'href' => array(), 'target' => array() ) )
                      ),
                      esc_url( 'https://alttext.ai/account/api_keys' )
                    );
                  ?>
                </p>
              <?php else : ?>
                <p>
                  <?php
                    printf(
                      wp_kses(
                        __( 'You\'re on the <strong>%s</strong> plan.', 'alttext-ai' ),
                        array( 'strong' => array() )
                      ),
                      esc_html( $this->account['plan'] )
                    );

                    echo '<br>';

                    printf(
                      wp_kses(
                        __( 'You have <strong>%d</strong> credits available out of <strong>%d</strong>.', 'alttext-ai' ),
                        array( 'strong' => array() )
                      ),
                      (int) $this->account['available'],
                      (int) $this->account['quota']
                    );

                    echo '<br>';

                    printf(
                      wp_kses(
                        __( 'You can <a href="%s" target="_blank">upgrade your plan</a> to get more credits.', 'alttext-ai' ),
                        array( 'a' => array( 'href' => array(), 'target' => array() ) )
                      ),
                      esc_url( 'https://alttext.ai/subscriptions' )
                    );
                  ?>
                </p>
              <?php endif; ?>
            </div>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <?php esc_html_e( 'Public?', 'alttext-ai' ); ?>
          </th>

          <td>
            <div>
              <label>
                <input
                  type="checkbox"
                  id="atai_public"
                  <?php echo ( get_option( 'atai_public', 'yes' ) === 'yes' ) ? 'checked' : null; ?>
                  data-atai-settings-toggle
                  data-atai-option-name="public"
                >
                <?php esc_html_e( 'This site is reachable over the internet', 'alttext-ai' ); ?>
              </label>
            </div>

            <div>
              <p>
                Check this box to allow AltText.ai to analyze site images via URLs. If this site is private,
                then uncheck this box to allow images to be uploaded for analysis. Note: Private sites will not work
                with our Human Reviews feature.
              </p>
            </div>

            <p class="atai-toggle-notice" style="color: green; position: absolute; visibility: hidden;"><?php esc_html_e( 'Updated.', 'alttext-ai' ); ?></p>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <?php esc_html_e( 'Enabled?', 'alttext-ai' ); ?>
          </th>

          <td>
            <label>
              <input
                type="checkbox"
                id="atai_enabled"
                <?php echo ( get_option( 'atai_enabled', 'yes' ) === 'yes' ) ? 'checked' : null; ?>
                data-atai-settings-toggle
                data-atai-option-name="enabled"
              >
              <?php esc_html_e( 'Automatically generate alt text for new images.', 'alttext-ai' ); ?>
            </label>

            <p class="atai-toggle-notice" style="color: green; position: absolute; visibility: hidden;"><?php esc_html_e( 'Updated.', 'alttext-ai' ); ?></p>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <label><?php esc_html_e( 'Error Logs', 'alttext-ai' ); ?></label>
          </th>

          <td>
            <div>
              <div id="atai_error_logs" disabled><?php echo wp_kses( ATAI_Utility::get_error_logs(), $wp_kses_args ); ?></div>
              <a href="<?php echo esc_url( add_query_arg( 'atai_action', 'clear-error-logs' ) ); ?>" class="button button--api-key"><?php esc_html_e( 'Clear Logs', 'alttext-ai' ); ?></a>
            </div>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <label><?php esc_html_e( 'AltText.ai Account', 'alttext-ai' ); ?></label>
          </th>

          <td>
            <p>
              <?php
                printf(
                  wp_kses(
                    __( 'Go to <a href="%s" target="_blank">My Account</a>.', 'alttext-ai' ),
                    array( 'a' => array( 'href' => array(), 'target' => array() ) )
                  ),
                  esc_url( 'https://alttext.ai/account/edit' )
                );
              ?>
            </p>
          </td>
        </tr>
      </tbody>
    </table>
  </form>
</div>
