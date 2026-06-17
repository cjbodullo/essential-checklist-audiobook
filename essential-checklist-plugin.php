<?php
/**
 * Plugin Name: Essential Hospital Bag Checklist
 * Description: Hospital-bag checklist and audio book. Shortcodes — [essential_checklist] and [essential_checklist_audio].
 * Version: 1.0.0
 * Author: BabyBrands
 * Text Domain: essential-checklist-plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ECL_VERSION', '1.0.0');
define('ECL_PLUGIN_FILE', __FILE__);
define('ECL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ECL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ECL_OPTION_KEY', 'ecl_settings');
define('ECL_CONTENT_HTML', ECL_PLUGIN_PATH . 'assets/html/hospital-checklist-content.html');
define('ECL_DEFAULT_AUDIO', ECL_PLUGIN_PATH . 'assets/essential.mp3');
define('ECL_DEFAULT_LOGO', ECL_PLUGIN_PATH . 'assets/logo.webp');
define('ECL_AUDIO_PLACEHOLDER', '<!-- ECL_AUDIO_WIDGET -->');
define('ECL_HEADER_ACTIONS_PLACEHOLDER', '<!-- ECL_HEADER_ACTIONS -->');

/* -------------------------------------------------------------------------
 * Settings
 * ---------------------------------------------------------------------- */

function ecl_default_settings()
{
    return [
        'audio_url' => '',
        'logo_url' => '',
        'listen_label' => 'Listen Now',
        'spreadsheet_url' => '',
        'print_pdf_url' => '',
    ];
}

function ecl_get_settings()
{
    $saved = get_option(ECL_OPTION_KEY, []);
    if (!is_array($saved)) {
        $saved = [];
    }

    return array_merge(ecl_default_settings(), $saved);
}

function ecl_sanitize_settings($input)
{
    $defaults = ecl_default_settings();
    $input = is_array($input) ? $input : [];

    return [
        'audio_url' => esc_url_raw($input['audio_url'] ?? ''),
        'logo_url' => esc_url_raw($input['logo_url'] ?? ''),
        'listen_label' => sanitize_text_field($input['listen_label'] ?? $defaults['listen_label']),
        'spreadsheet_url' => esc_url_raw($input['spreadsheet_url'] ?? ''),
        'print_pdf_url' => esc_url_raw($input['print_pdf_url'] ?? ''),
    ];
}

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

function ecl_register_assets()
{
    wp_register_style(
        'essential-checklist',
        ECL_PLUGIN_URL . 'assets/css/essential-checklist.css',
        [],
        ECL_VERSION
    );

    wp_register_script(
        'essential-checklist',
        ECL_PLUGIN_URL . 'assets/js/essential-checklist.js',
        [],
        ECL_VERSION,
        true
    );
}

add_action('wp_enqueue_scripts', 'ecl_register_assets');

function ecl_truthy($value)
{
    $value = strtolower(trim((string) $value));

    return in_array($value, ['yes', 'y', 'true', '1', 'on'], true);
}

function ecl_plugin_asset_url($relativePath)
{
    $path = ECL_PLUGIN_PATH . ltrim((string) $relativePath, '/');

    if (!is_readable($path)) {
        return '';
    }

    return ECL_PLUGIN_URL . ltrim((string) $relativePath, '/');
}

function ecl_resolve_media_url($url, $fallbackRelativePath)
{
    $url = trim((string) $url);
    if ($url !== '') {
        return esc_url($url);
    }

    return esc_url(ecl_plugin_asset_url($fallbackRelativePath));
}

/**
 * Resolve a header action icon from assets/img/.
 *
 * @param string $action spreadsheet|print
 */
function ecl_header_icon_url($action)
{
    $action = sanitize_key((string) $action);
    $candidates = [
        'spreadsheet' => ['icon-excel'],
        'print' => ['icon-download'],
    ];

    if (!isset($candidates[$action])) {
        return '';
    }

    $extensions = ['png', 'webp', 'svg', 'jpg', 'jpeg'];

    foreach ($candidates[$action] as $basename) {
        foreach ($extensions as $ext) {
            $url = ecl_plugin_asset_url('assets/img/' . $basename . '.' . $ext);
            if ($url !== '') {
                return esc_url($url);
            }
        }
    }

    return '';
}

/**
 * Spreadsheet + Print action buttons below the article header.
 * Style: coral pillow icon + underlined label (Babylist-style).
 */
function ecl_render_header_actions()
{
    $settings = ecl_get_settings();
    $spreadsheetUrl = trim((string) $settings['spreadsheet_url']);
    $printPdfUrl = trim((string) $settings['print_pdf_url']);

    if ($spreadsheetUrl === '' && $printPdfUrl === '') {
        return '';
    }

    $printIcon = ecl_header_icon_url('print');
    $spreadsheetIcon = ecl_header_icon_url('spreadsheet');

    ob_start();
    ?>
    <div class="ecl-header-actions" data-ecl-header-actions>
		<?php if ($printPdfUrl !== '') : ?>
            <a class="ecl-action-btn" href="<?php echo esc_url($printPdfUrl); ?>" target="_blank" rel="noopener noreferrer">
                <span class="ecl-action-icon<?php echo $printIcon !== '' ? ' ecl-action-icon--img' : ''; ?>" aria-hidden="true">
                    <?php if ($printIcon !== '') : ?>
                        <img src="<?php echo $printIcon; ?>" alt="" width="44" height="44" loading="lazy" decoding="async">
                    <?php else : ?>
                        <?php echo ecl_inline_action_icon('print'); ?>
                    <?php endif; ?>
                </span>
                <span class="ecl-action-label"><?php esc_html_e('Download', 'essential-checklist-plugin'); ?></span>
            </a>
        <?php endif; ?>
        <?php if ($spreadsheetUrl !== '') : ?>
            <a class="ecl-action-btn" href="<?php echo esc_url($spreadsheetUrl); ?>" target="_blank" rel="noopener noreferrer">
                <span class="ecl-action-icon<?php echo $spreadsheetIcon !== '' ? ' ecl-action-icon--img' : ''; ?>" aria-hidden="true">
                    <?php if ($spreadsheetIcon !== '') : ?>
                        <img src="<?php echo $spreadsheetIcon; ?>" alt="" width="44" height="44" loading="lazy" decoding="async">
                    <?php else : ?>
                        <?php echo ecl_inline_action_icon('spreadsheet'); ?>
                    <?php endif; ?>
                </span>
                <span class="ecl-action-label"><?php esc_html_e('Spreadsheet', 'essential-checklist-plugin'); ?></span>
            </a>
        <?php endif; ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

/**
 * White-stroke SVG icons used inside the coral action pills.
 */
function ecl_inline_action_icon($name)
{
    $attrs = ' xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22"'
        . ' fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true" focusable="false"';

    switch ($name) {
        case 'print':
            return '<svg' . $attrs . '><path d="M6 9V3h12v6"/><rect x="4" y="9" width="16" height="8" rx="2"/><path d="M6 14h12v7H6z"/><circle cx="17" cy="12.5" r="0.6" fill="#ffffff" stroke="none"/></svg>';
        case 'spreadsheet':
            return '<svg' . $attrs . '><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><polyline points="14 3 14 8 19 8"/><line x1="8" y1="12" x2="16" y2="12"/><line x1="8" y1="15" x2="16" y2="15"/><line x1="8" y1="18" x2="13" y2="18"/></svg>';
    }

    return '';
}

function ecl_icon($name, $extraClass = '')
{
    $class = trim('ecl-icon ecl-icon-' . $name . ' ' . $extraClass);
    $common = ' xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"'
        . ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"'
        . ' stroke-linejoin="round" class="' . esc_attr($class) . '" aria-hidden="true" focusable="false"';

    switch ($name) {
        case 'headphones':
            return '<svg' . $common . '><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>';
        case 'play':
            return '<svg' . $common . ' fill="currentColor" stroke="none"><polygon points="9 6 18 12 9 18 9 6"/></svg>';
        case 'pause':
            return '<svg' . $common . ' fill="currentColor" stroke="none"><rect x="7" y="6" width="3" height="12" rx="1"/><rect x="14" y="6" width="3" height="12" rx="1"/></svg>';
    }

    return '';
}

/**
 * @param array<string, string> $atts
 */
function ecl_render_audio_widget($atts = [])
{
   
    $audioUrl = ecl_resolve_media_url($atts['audio_url'] ?? '', 'assets/essential.mp3');
    $logoUrl = ecl_resolve_media_url($atts['logo_url'] ?? '', 'assets/logo.webp');
    $listenLabel = sanitize_text_field($atts['listen_label'] ?? 'Listen Now');

    if ($audioUrl === '') {
        return '';
    }

    ob_start();
    ?>
    <div class="ecl-audio-widget" data-ecl-audio>
        <div class="ecl-audio-brand">
            <?php if ($logoUrl !== '') : ?>
                <img src="<?php echo $logoUrl; ?>" alt="" class="ecl-audio-logo" loading="lazy" decoding="async">
            <?php endif; ?>
        </div>

        <button type="button" class="ecl-play-btn" data-ecl-play aria-label="<?php esc_attr_e('Play audio', 'essential-checklist-plugin'); ?>">
            <span class="ecl-play-icon" data-ecl-play-icon><?php echo ecl_icon('play'); ?></span>
            <span class="ecl-pause-icon" data-ecl-pause-icon hidden><?php echo ecl_icon('pause'); ?></span>
        </button>

        <div class="ecl-audio-main">
            <div class="ecl-audio-heading">
                <?php echo ecl_icon('headphones'); ?>
                <span><?php echo esc_html($listenLabel); ?></span>
            </div>
            <div class="ecl-waveform" data-ecl-waveform role="slider" tabindex="0"
                aria-label="<?php esc_attr_e('Audio progress', 'essential-checklist-plugin'); ?>"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <div class="ecl-waveform-bars" data-ecl-bars></div>
            </div>
            <div class="ecl-audio-time" aria-live="polite">
                <span data-ecl-time-current>0:00</span>
                <span class="ecl-audio-time-sep" aria-hidden="true">/</span>
                <span data-ecl-time-total>0:00</span>
            </div>
        </div>

        <button type="button" class="ecl-speed-btn" data-ecl-speed aria-label="<?php esc_attr_e('Change playback speed', 'essential-checklist-plugin'); ?>">1x</button>

        <audio class="ecl-audio-el" data-ecl-audio-el preload="metadata">
            <source controls src="<?php echo $audioUrl; ?>" type="audio/mpeg">
        </audio>
    </div>
    <?php

    return (string) ob_get_clean();
}

/**
 * Load checklist markup from the plugin HTML page file.
 */
function ecl_get_checklist_html()
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    if (!is_readable(ECL_CONTENT_HTML)) {
        $cached = '';
        return $cached;
    }

    $html = file_get_contents(ECL_CONTENT_HTML);
    $cached = $html !== false ? $html : '';

    return $cached;
}

/**
 * @param array<string, string> $atts
 */
function ecl_prepare_checklist_html($atts)
{
    $html = ecl_get_checklist_html();

    if ($html === '') {
        return '';
    }

    $showAudio = ecl_truthy($atts['show_audio'] ?? 'yes');
    $audioMarkup = $showAudio ? ecl_render_audio_widget($atts) : '';
    $headerActionsMarkup = ecl_render_header_actions();

    if (strpos($html, ECL_AUDIO_PLACEHOLDER) !== false) {
        $html = str_replace(ECL_AUDIO_PLACEHOLDER, $audioMarkup, $html);
    } elseif ($audioMarkup !== '') {
        $html = $audioMarkup . $html;
    }

    if (strpos($html, ECL_HEADER_ACTIONS_PLACEHOLDER) !== false) {
        return str_replace(ECL_HEADER_ACTIONS_PLACEHOLDER, $headerActionsMarkup, $html);
    }

    if ($headerActionsMarkup !== '') {
        $replaced = preg_replace(
            '#(</header>\s*)#i',
            '$1' . $headerActionsMarkup,
            $html,
            1
        );
        if (is_string($replaced)) {
            $html = $replaced;
        }
    }

    return $html;
}

/**
 * @param array<string, string> $atts
 * @return array<string, string>
 */
function ecl_parse_audio_atts($atts, $shortcodeTag)
{
    $settings = ecl_get_settings();

    return shortcode_atts(
        [
            'audio_url' => $settings['audio_url'],
            'logo_url' => $settings['logo_url'],
            'listen_label' => $settings['listen_label'],
            'max_width' => '1200px',
        ],
        $atts,
        $shortcodeTag
    );
}

function ecl_sanitize_max_width($value, $fallback = '1200px')
{
    $value = trim((string) $value);

    return preg_match('/^\d+(\.\d+)?(px|%|rem|em|vw)$/', $value) ? $value : $fallback;
}

/* -------------------------------------------------------------------------
 * Shortcode: [essential_checklist]
 * ---------------------------------------------------------------------- */

/**
 * Attributes:
 *   max_width    — outer max width (default: 1200px)
 *   audio_url    — MP3 URL (default: assets/essential.mp3)
 *   logo_url     — logo image (default: assets/logo.webp)
 *   listen_label — label above waveform (default: Listen Now)
 *   show_audio   — yes/no (default: yes)
 */
function ecl_render_shortcode($atts, $content = '', $tag = '')
{
    static $instanceCount = 0;
    $instanceCount++;
    $instanceId = 'ecl-' . $instanceCount;

    $shortcodeTag = $tag !== '' ? $tag : 'essential_checklist';
    $settings = ecl_get_settings();

    $atts = shortcode_atts(
        [
            'max_width' => '1200px',
            'audio_url' => $settings['audio_url'],
            'logo_url' => $settings['logo_url'],
            'listen_label' => $settings['listen_label'],
            'show_audio' => 'yes',
        ],
        $atts,
        $shortcodeTag
    );

    $checklistHtml = ecl_prepare_checklist_html($atts);

    if (trim($checklistHtml) === '') {
        return '<p class="ecl-shell ecl-empty">' . esc_html__('Essential Checklist: assets/html/hospital-checklist-content.html was not found or is empty.', 'essential-checklist-plugin') . '</p>';
    }

    $maxWidth = ecl_sanitize_max_width($atts['max_width']);

    wp_enqueue_style('essential-checklist');
    wp_enqueue_script('essential-checklist');

    ob_start();
    ?>
    <div class="ecl-shell" id="<?php echo esc_attr($instanceId); ?>" style="--ecl-max-width:<?php echo esc_attr($maxWidth); ?>;">
        <div class="ecl-doc-wrap">
            <div class="ecl-doc-paper">
                <?php echo $checklistHtml; ?>
            </div>
        </div>
    </div>
    <?php

    return (string) ob_get_clean();
}

add_shortcode('essential_checklist', 'ecl_render_shortcode');

/* -------------------------------------------------------------------------
 * Shortcode: [essential_checklist_audio]
 * ---------------------------------------------------------------------- */

/**
 * Audio widget only. Same settings/attributes as the checklist shortcode (except show_audio).
 *
 * Attributes:
 *   max_width    — outer max width (default: 1200px)
 *   audio_url    — MP3 URL
 *   logo_url     — logo image URL
 *   listen_label — label above waveform
 */
function ecl_render_audio_shortcode($atts, $content = '', $tag = '')
{
    static $instanceCount = 0;
    $instanceCount++;
    $instanceId = 'ecl-audio-' . $instanceCount;

    $shortcodeTag = $tag !== '' ? $tag : 'essential_checklist_audio';
    $atts = ecl_parse_audio_atts($atts, $shortcodeTag);

    $audioHtml = ecl_render_audio_widget($atts);

    if (trim($audioHtml) === '') {
        return '<p class="ecl-shell ecl-empty">' . esc_html__('Essential Checklist: no audio file found. Add an MP3 in Settings → Hospital Bag Checklist or pass audio_url on the shortcode.', 'essential-checklist-plugin') . '</p>';
    }

    $maxWidth = ecl_sanitize_max_width($atts['max_width']);

    wp_enqueue_style('essential-checklist');
    wp_enqueue_script('essential-checklist');

    ob_start();
    ?>
    <div class="ecl-shell ecl-shell--audio-only" id="<?php echo esc_attr($instanceId); ?>" style="--ecl-max-width:<?php echo esc_attr($maxWidth); ?>;">
        <?php echo $audioHtml; ?>
    </div>
    <?php

    return (string) ob_get_clean();
}

add_shortcode('essential_checklist_audio', 'ecl_render_audio_shortcode');

/* -------------------------------------------------------------------------
 * Admin settings
 * ---------------------------------------------------------------------- */

function ecl_admin_menu()
{
    add_options_page(
        __('Hospital Bag Checklist', 'essential-checklist-plugin'),
        __('Hospital Bag Checklist', 'essential-checklist-plugin'),
        'manage_options',
        'essential-checklist',
        'ecl_render_settings_page'
    );
}

add_action('admin_menu', 'ecl_admin_menu');

function ecl_admin_init()
{
    register_setting('ecl_settings_group', ECL_OPTION_KEY, [
        'type' => 'array',
        'sanitize_callback' => 'ecl_sanitize_settings',
        'default' => ecl_default_settings(),
    ]);
}

add_action('admin_init', 'ecl_admin_init');

function ecl_admin_assets($hook)
{
    if ($hook !== 'settings_page_essential-checklist') {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'ecl-admin',
        ECL_PLUGIN_URL . 'assets/js/essential-checklist-admin.js',
        ['jquery'],
        ECL_VERSION,
        true
    );
}

add_action('admin_enqueue_scripts', 'ecl_admin_assets');

function ecl_render_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings = ecl_get_settings();
    $contentHtml = ECL_CONTENT_HTML;
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Essential Hospital Bag Checklist', 'essential-checklist-plugin'); ?></h1>
        <p><?php esc_html_e('Configure the audio widget defaults for [essential_checklist] and [essential_checklist_audio].', 'essential-checklist-plugin'); ?></p>

        <form method="post" action="options.php">
            <?php settings_fields('ecl_settings_group'); ?>

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="ecl-audio-url"><?php esc_html_e('Audio file URL', 'essential-checklist-plugin'); ?></label></th>
                    <td>
                        <input type="url" class="large-text" id="ecl-audio-url"
                            name="<?php echo esc_attr(ECL_OPTION_KEY); ?>[audio_url]"
                            value="<?php echo esc_attr($settings['audio_url']); ?>"
                            placeholder="<?php echo esc_attr(ecl_plugin_asset_url('assets/essential.mp3')); ?>">
                        <button type="button" class="button ecl-media-btn" data-target="ecl-audio-url"><?php esc_html_e('Media Library', 'essential-checklist-plugin'); ?></button>
                        <p class="description">
                            <?php esc_html_e('MP3 URL for the audio player. Leave blank to use assets/essential.mp3 from the plugin folder.', 'essential-checklist-plugin'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ecl-logo-url"><?php esc_html_e('Logo image URL', 'essential-checklist-plugin'); ?></label></th>
                    <td>
                        <input type="url" class="large-text" id="ecl-logo-url"
                            name="<?php echo esc_attr(ECL_OPTION_KEY); ?>[logo_url]"
                            value="<?php echo esc_attr($settings['logo_url']); ?>"
                            placeholder="<?php echo esc_attr(ecl_plugin_asset_url('assets/logo.webp')); ?>">
                        <button type="button" class="button ecl-media-btn" data-target="ecl-logo-url"><?php esc_html_e('Media Library', 'essential-checklist-plugin'); ?></button>
                        <p class="description">
                            <?php esc_html_e('Logo shown on the left of the audio widget. Leave blank to use assets/logo.webp from the plugin folder.', 'essential-checklist-plugin'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ecl-listen-label"><?php esc_html_e('Listen label', 'essential-checklist-plugin'); ?></label></th>
                    <td>
                        <input type="text" class="regular-text" id="ecl-listen-label"
                            name="<?php echo esc_attr(ECL_OPTION_KEY); ?>[listen_label]"
                            value="<?php echo esc_attr($settings['listen_label']); ?>">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ecl-spreadsheet-url"><?php esc_html_e('Spreadsheet URL', 'essential-checklist-plugin'); ?></label></th>
                    <td>
                        <input type="url" class="large-text" id="ecl-spreadsheet-url"
                            name="<?php echo esc_attr(ECL_OPTION_KEY); ?>[spreadsheet_url]"
                            value="<?php echo esc_attr($settings['spreadsheet_url']); ?>"
                            placeholder="https://docs.google.com/spreadsheets/d/...">
                        <p class="description">
                            <?php esc_html_e('Optional. If set, a “Spreadsheet” action button is shown above the article. Leave blank to hide it.', 'essential-checklist-plugin'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ecl-print-pdf-url"><?php esc_html_e('Print PDF URL', 'essential-checklist-plugin'); ?></label></th>
                    <td>
                        <input type="url" class="large-text" id="ecl-print-pdf-url"
                            name="<?php echo esc_attr(ECL_OPTION_KEY); ?>[print_pdf_url]"
                            value="<?php echo esc_attr($settings['print_pdf_url']); ?>"
                            placeholder="https://yoursite.com/wp-content/uploads/checklist.pdf">
                        <button type="button" class="button ecl-media-btn" data-target="ecl-print-pdf-url"><?php esc_html_e('Media Library', 'essential-checklist-plugin'); ?></button>
                        <p class="description">
                            <?php esc_html_e('Optional. If set, the Print button opens this PDF in a new tab. Leave blank to hide the Print button.', 'essential-checklist-plugin'); ?>
                        </p>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>
        </form>

        <hr>

        <h2><?php esc_html_e('Shortcodes', 'essential-checklist-plugin'); ?></h2>
        <p><strong><?php esc_html_e('Full checklist page:', 'essential-checklist-plugin'); ?></strong> <code>[essential_checklist]</code></p>
        <p><strong><?php esc_html_e('Audio widget only:', 'essential-checklist-plugin'); ?></strong> <code>[essential_checklist_audio]</code></p>
        <p class="description"><?php esc_html_e('Optional attributes: max_width, audio_url, logo_url, listen_label. On the checklist shortcode you can also use show_audio="no" to hide the player.', 'essential-checklist-plugin'); ?></p>
    </div>
    <?php
}
