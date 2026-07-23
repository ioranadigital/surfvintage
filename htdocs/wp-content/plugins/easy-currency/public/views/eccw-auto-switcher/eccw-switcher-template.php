<?php
if (! defined('ABSPATH')) exit; // Exit if accessed directly.
    $eccw_common_settings = eccw_get_currency_common_settings();
    extract($eccw_common_settings);
    extract($this->settings);

    $eccw_sticky_position = "eccw-position-$sticky_position";

    $eccw_classes = [
        $eccw_template,
        $eccw_sticky_position,
    ];

    $eccw_classes = array_map(function($eccw_class) {
        if (!empty($eccw_class)) {
            return esc_attr(str_replace('_', '-', $eccw_class));
        }
        return '';
    }, $eccw_classes);

    $eccw_classes = array_filter($eccw_classes);

    $eccw_wrapper_class = ' ' . implode(' ', $eccw_classes);

    ob_start();


?>

<div class="easy-currency-switcher-auto-select <?php echo esc_attr($eccw_wrapper_class); ?>">
    <form method="post" action="#" id="easy_currency_switcher_form" class="easy_currency_switcher_form">
        <?php wp_nonce_field('eccw_currency_update_nonce', 'eccw_nonce'); ?>
        <input type="hidden" name="easy_currency">

        <ul class="easy-currency-switcher-select list">
            <?php
            // Already decoded by eccw_get_currency_common_settings().
            $eccw_currency_countries_json = is_array($currency_countries) ? $currency_countries : [];

            if (!empty($eccw_currency_table) && is_array($eccw_currency_table)) {

                foreach ($eccw_currency_table as $eccw_currency) {
                    $eccw_currency_code = $eccw_currency['code'] ?? '';
                    $eccw_country       = $eccw_currency_countries_json[$eccw_currency_code]['countries'][0] ?? '';
                    $eccw_symbol        = $eccw_currency_countries_json[$eccw_currency_code]['symbol'] ?? '';
                    $eccw_name          = $eccw_currency_countries_json[$eccw_currency_code]['name'] ?? '';
                    $eccw_flag_url      = ECCW_PL_URL . 'public/assets/images/flags/' . strtolower($eccw_country) . '.png';

                    $eccw_is_selected = ($default_currency === $eccw_currency_code) ? 'selected' : '';


                    ?>
                    <li data-value="<?php echo esc_attr($eccw_currency_code); ?>" class="option <?php echo esc_attr($eccw_is_selected); ?>">

                        <?php if (in_array($eccw_template, ['eccw_sticky_template_1', 'eccw_sticky_template_3'])): ?>

                            <?php if ($flag_show_hide == 'yes' || $flag_show_hide == '1'): ?>
                                <img src="<?php echo esc_url($eccw_flag_url); ?>" alt="<?php echo esc_attr($eccw_currency_code); ?> flag" class="flag" data-value="<?php echo esc_attr($eccw_currency_code); ?>">
                            <?php endif; ?>

                            <?php if ($code_show_hide === 'yes' || $code_show_hide === '1'): ?>
                                <span class="eccw-side-country-code"><?php echo esc_html($eccw_currency_code); ?></span>
                            <?php endif; ?>

                        <?php else: ?>

                            <?php if ($code_show_hide === 'yes' || $code_show_hide === '1'): ?>
                                <span class="eccw-side-country-code"><?php echo esc_html($eccw_currency_code); ?></span>
                            <?php endif; ?>

                            <?php if ( $flag_show_hide === 'yes' || $flag_show_hide === '1'): ?>
                                <img src="<?php echo esc_url($eccw_flag_url); ?>" alt="<?php echo esc_attr($eccw_currency_code); ?> flag" class="flag" data-value="<?php echo esc_attr($eccw_currency_code); ?>">
                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if ($currency_name_show_hide === '1' || $currency_name_show_hide === 'yes'): ?>
                            <span class="eccw-side-country-name"><?php echo esc_html($eccw_name); ?></span>
                        <?php endif; ?>

                        <?php if ($symbol_show_hide === 'yes' || $symbol_show_hide === '1'): ?>
                            <span class="eccw-side-symbol-code">(<?php echo esc_html($eccw_symbol); ?>)</span>
                        <?php endif; ?>
                    </li>
                    <?php
                }
            }
            ?>
        </ul>
    </form>
</div>
<?php
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo  ob_get_clean();