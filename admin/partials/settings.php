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

<?php
  $lang = get_option( 'atai_lang', 'en' );
  $supported_languages = array(
    "af" => "Afrikaans",
    "sq" => "Albanian",
    "am" => "Amharic",
    "ar" => "Arabic",
    "hy" => "Armenian",
    "as" => "Assamese",
    "ay" => "Aymara",
    "az" => "Azerbaijani",
    "bm" => "Bambara",
    "eu" => "Basque",
    "be" => "Belarusian",
    "bn" => "Bengali",
    "bho" => "Bhojpuri",
    "bs" => "Bosnian",
    "bg" => "Bulgarian",
    "ca" => "Catalan",
    "ceb" => "Cebuano",
    "zh-CN" => "Chinese (Simplified)",
    "zh-TW" => "Chinese (Traditional)",
    "co" => "Corsican",
    "hr" => "Croatian",
    "cs" => "Czech",
    "da" => "Danish",
    "dv" => "Dhivehi",
    "doi" => "Dogri",
    "nl" => "Dutch",
    "en" => "English",
    "eo" => "Esperanto",
    "et" => "Estonian",
    "ee" => "Ewe",
    "fil" => "Filipino (Tagalog)",
    "fi" => "Finnish",
    "fr" => "French",
    "fy" => "Frisian",
    "gl" => "Galician",
    "ka" => "Georgian",
    "de" => "German",
    "el" => "Greek",
    "gn" => "Guarani",
    "gu" => "Gujarati",
    "ht" => "Haitian Creole",
    "ha" => "Hausa",
    "haw" => "Hawaiian",
    "he" => "Hebrew",
    "hi" => "Hindi",
    "hmn" => "Hmong",
    "hu" => "Hungarian",
    "is" => "Icelandic",
    "ig" => "Igbo",
    "ilo" => "Ilocano",
    "id" => "Indonesian",
    "ga" => "Irish",
    "it" => "Italian",
    "ja" => "Japanese",
    "jv" => "Javanese",
    "kn" => "Kannada",
    "kk" => "Kazakh",
    "km" => "Khmer",
    "rw" => "Kinyarwanda",
    "gom" => "Konkani",
    "ko" => "Korean",
    "kri" => "Krio",
    "ku" => "Kurdish",
    "ckb" => "Kurdish (Sorani)",
    "ky" => "Kyrgyz",
    "lo" => "Lao",
    "la" => "Latin",
    "lv" => "Latvian",
    "ln" => "Lingala",
    "lt" => "Lithuanian",
    "lg" => "Luganda",
    "lb" => "Luxembourgish",
    "mk" => "Macedonian",
    "mai" => "Maithili",
    "mg" => "Malagasy",
    "ms" => "Malay",
    "ml" => "Malayalam",
    "mt" => "Maltese",
    "mi" => "Maori",
    "mr" => "Marathi",
    "mni-Mtei" => "Meiteilon (Manipuri)",
    "lus" => "Mizo",
    "mn" => "Mongolian",
    "my" => "Myanmar (Burmese)",
    "ne" => "Nepali",
    "no" => "Norwegian",
    "ny" => "Nyanja (Chichewa)",
    "or" => "Odia (Oriya)",
    "om" => "Oromo",
    "ps" => "Pashto",
    "fa" => "Persian",
    "pl" => "Polish",
    "pt" => "Portuguese",
    "pa" => "Punjabi",
    "qu" => "Quechua",
    "ro" => "Romanian",
    "ru" => "Russian",
    "sm" => "Samoan",
    "sa" => "Sanskrit",
    "gd" => "Scots Gaelic",
    "nso" => "Sepedi",
    "sr" => "Serbian",
    "st" => "Sesotho",
    "sn" => "Shona",
    "sd" => "Sindhi",
    "si" => "Sinhala (Sinhalese)",
    "sk" => "Slovak",
    "sl" => "Slovenian",
    "so" => "Somali",
    "es" => "Spanish",
    "su" => "Sundanese",
    "sw" => "Swahili",
    "sv" => "Swedish",
    "tl" => "Tagalog (Filipino)",
    "tg" => "Tajik",
    "ta" => "Tamil",
    "tt" => "Tatar",
    "te" => "Telugu",
    "th" => "Thai",
    "ti" => "Tigrinya",
    "ts" => "Tsonga",
    "tr" => "Turkish",
    "tk" => "Turkmen",
    "ak" => "Twi (Akan)",
    "uk" => "Ukrainian",
    "ur" => "Urdu",
    "ug" => "Uyghur",
    "uz" => "Uzbek",
    "vi" => "Vietnamese",
    "cy" => "Welsh",
    "xh" => "Xhosa",
    "yi" => "Yiddish",
    "yo" => "Yoruba",
    "zu" => "Zulu"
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
                      esc_url( 'https://alttext.ai/subscriptions?utm_source=wp&utm_medium=dl' )
                    );
                  ?>
                </p>
              <?php endif; ?>
            </div>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <?php esc_html_e( 'Alt Text Language', 'alttext-ai' ); ?>
          </th>

          <td>
            <div>
              <label>
                <select
                  id="atai_lang"
                  name="atai_lang"
                  required
                  data-atai-settings-toggle
                  data-atai-option-name="lang"
                >
                  <?php
                    foreach ($supported_languages as $lang_code => $lang_name) {
                      $option_str = "<option value=\"$lang_code\"";
                      if ($lang === $lang_code) {
                        $option_str = $option_str . " selected";
                      }
                      $option_str = $option_str . ">$lang_name</option>\n";
                      echo $option_str;
                    }
                  ?>
                </select>
              </label>
            </div>

            <p class="atai-toggle-notice" style="color: green; position: absolute; visibility: hidden;"><?php esc_html_e( 'Updated.', 'alttext-ai' ); ?></p>
          </td>
        </tr>

        <tr>
          <th scope="row">
            <?php esc_html_e( 'Set image title?', 'alttext-ai' ); ?>
          </th>

          <td>
            <label>
              <input
                type="checkbox"
                id="atai_update_title"
                <?php echo ( get_option( 'atai_update_title', 'no' ) === 'yes' ) ? 'checked' : null; ?>
                data-atai-settings-toggle
                data-atai-option-name="update_title"
              >
              <?php esc_html_e( 'Also set the image title with the generated alt text.', 'alttext-ai' ); ?>
            </label>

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
            <label><?php esc_html_e( 'AltText.ai Account', 'alttext-ai' ); ?></label>
          </th>

          <td>
            <p>
              <?php
                printf(
                  wp_kses(
                    __( '<a href="%s" target="_blank">Manage your account</a> and additional settings.', 'alttext-ai' ),
                    array( 'a' => array( 'href' => array(), 'target' => array() ) )
                  ),
                  esc_url( 'https://alttext.ai/account/edit?utm_source=wp&utm_medium=dl' )
                );
              ?>
            </p>
          </td>
        </tr>

        <?php if (ATAI_Utility::has_woocommerce()) : ?>
          <tr><td colspan="2"><hr /></td></tr>
          <tr>
            <td>&nbsp;</td>
            <td><span style="font-size: 16px; font-weight: 500;"><?php esc_html_e( 'WooCommerce Integration', 'alttext-ai' ); ?></span></td>
          </tr>

          <tr>
            <th scope="row">
              <?php esc_html_e( 'Ecommerce Vision™', 'alttext-ai' ); ?>
            </th>

            <td>
              <label>
                <input
                  type="checkbox"
                  id="atai_ecomm"
                  <?php echo ( get_option( 'atai_ecomm', 'yes' ) === 'yes' ) ? 'checked' : null; ?>
                  data-atai-settings-toggle
                  data-atai-option-name="ecomm"
                >
                <?php esc_html_e( 'Use product name in generated alt text for WooCommerce product images.', 'alttext-ai' ); ?>
              </label>

              <p class="atai-toggle-notice" style="color: green; position: absolute; visibility: hidden;"><?php esc_html_e( 'Updated.', 'alttext-ai' ); ?></p>
            </td>
          </tr>
        <?php endif; ?>

        <tr><td colspan="2"><hr /></td></tr>
        <tr>
          <td>&nbsp;</td>
          <td><span style="font-size: 16px; font-weight: 500;"><?php esc_html_e( 'Advanced', 'alttext-ai' ); ?></span></td>
        </tr>

        <tr>
          <th scope="row">
            <?php esc_html_e( 'Public Site?', 'alttext-ai' ); ?>
          </th>

          <td>
            <div>
              <label>
                <input
                  type="checkbox"
                  id="atai_public"
                  <?php echo ( get_option( 'atai_public', 'no' ) === 'yes' ) ? 'checked' : null; ?>
                  data-atai-settings-toggle
                  data-atai-option-name="public"
                >
                <?php esc_html_e( 'This site is reachable over the public internet', 'alttext-ai' ); ?>
              </label>
            </div>

            <div>
              <p>
                Check this box to allow AltText.ai to fetch your images via URLs. If this site is private
                then uncheck this box, and images will be uploaded to AltText.ai. Our Human Review service
                is only available to public sites.
              </p>
            </div>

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

      </tbody>
    </table>
  </form>
</div>
