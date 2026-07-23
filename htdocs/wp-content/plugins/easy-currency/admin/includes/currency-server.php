<?php
if (!defined('ABSPATH')) die('No direct access allowed');
class ECCW_CURRENCY_SERVER extends ECCW_Plugin_Settings
{

    protected $ecccw_get_plugin_settings;
    protected $plugin_settings;
    public $welcome_currency;

    public function __construct()
    {
        $this->ecccw_get_plugin_settings = new ECCW_Plugin_Settings();
        $this->plugin_settings = $this->ecccw_get_plugin_settings->ecccw_get_plugin_settings();

    }

    public function eccw_get_currency_rate_live_aggregators()
    {

        $aggregators = array(
            'yahoo' => 'www.finance.yahoo.com',
            'openexchangerates' => 'Open exchange rates',
            'cryptocompare' => 'CryptoCompare',
            'ecb' => 'www.ecb.europa.eu',
            'apilayer' => 'API Layer',
            'privatbank' => 'Ukrainian Privatbank [api.privatbank.ua]',
            'mnb' => 'Magyar Nemzeti Bank',
            'wise' => 'Wise',
            'custom' => 'Custom',
        );

        $aggregators = apply_filters('eccw_aggregator', $aggregators);
        return $aggregators;
    }

    /**
     * Get the currency/country map.
     *
     * Returns an associative array. It used to hand back stdClass objects from
     * json_decode(), but every caller immediately round-tripped it through
     * json_decode(json_encode($x), true) to get arrays anyway, so that step is
     * now a no-op rather than a rebuild.
     *
     * @return array
     */
    public function eccw_get_currency_countries()
    {
        return eccw_get_currency_countries_data();
    }

    public function get_default_currency()
    {
        $currency_settings = get_option('eccw_currency_settings');
        $default_currency = $currency_settings['default_currency'];

        return $default_currency;
    }

    public function eccw_get_user_preferred_currency()
    {

        $plugin_settings = $this->plugin_settings;
        $eccw_currency_table = isset($plugin_settings['eccw_currency_table']) ? $plugin_settings['eccw_currency_table'] : [];

        $user_currency = eccw_get_user_currency();
        $default_currency = !empty($user_currency)
            ? $user_currency
            : (isset($plugin_settings['default_currency']) ? $plugin_settings['default_currency'] : 'USD');

        // 1. Manual switcher selection (cookie/session) always wins.
        if ( ! empty( $user_currency ) ) {
            return $user_currency;
        }

        // 2. Auto-select by country: when ON it OUTRANKS welcome. If GeoIP matches we use it;
        //    otherwise fall straight to plugin default so welcome doesn't bury the auto-detect intent.
        $advanced_settings   = isset( $plugin_settings['advanced_settings'] ) ? $plugin_settings['advanced_settings'] : array();
        $auto_select_enabled = isset( $advanced_settings['eccw_auto_select_currency_by_country'] )
            && in_array( (string) $advanced_settings['eccw_auto_select_currency_by_country'], array( 'yes', '1' ), true );

        if ( $auto_select_enabled ) {
            $geo_currency = function_exists('eccw_resolve_currency_by_geoip') ? eccw_resolve_currency_by_geoip() : '';
            if ( ! empty( $geo_currency ) ) {
                return $geo_currency;
            }
            return $default_currency;
        }

        // 3. Auto-select OFF: legacy welcome fallback.
        $welcome_currency = eccw_get_first_visit_currency();
        if ( !empty($welcome_currency) ) {
            $default_currency = $welcome_currency;
        }

        return $default_currency;
    }

    /**
     * The currency table row this visitor's prices should be rendered with.
     *
     * @return array|false
     */
    public function eccw_get_user_preferred_currency_data()
    {
        /**
         * Short-circuit the currency-row read before the resolver runs.
         *
         * The resolver reads the WooCommerce session; returning a row here skips
         * it, so a cacheable render stays free of any session interaction.
         * Cache-compatibility mode uses this to pin to the base currency row.
         *
         * @since 1.2.0
         *
         * @param array|false|null $pre Null to resolve as usual.
         */
        $pre = apply_filters( 'eccw_pre_user_preferred_currency_data', null );
        if ( null !== $pre ) {
            return $pre;
        }

        /**
         * Filter the resolved currency row.
         *
         * @since 1.2.0
         *
         * @param array|false $row Currency table row.
         */
        return apply_filters( 'eccw_user_preferred_currency_data', $this->eccw_resolve_user_preferred_currency_data() );
    }

    protected function eccw_resolve_user_preferred_currency_data()
    {
        $plugin_settings = $this->plugin_settings;

        $default_currency = '';

        $eccw_currency_table = isset($plugin_settings['eccw_currency_table']) ? $plugin_settings['eccw_currency_table'] : [];

        $saved_settings = get_option('eccw_currency_settings');

       $is_checkout_context = is_checkout() || is_order_received_page();

        // Ignore nonce verification warning because this is read-only GET param used safely
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (defined('DOING_AJAX') && DOING_AJAX && isset($_GET['wc-ajax'])) {
            // Ignore nonce verification warning because this is read-only GET param used safely
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $wc_ajax = sanitize_text_field(wp_unslash($_GET['wc-ajax']));
            if ($wc_ajax) {
                $is_checkout_context = true;
            }
        }


        $checkout_currency_payenable = isset($saved_settings['checkout_settings']['eccw_checkout_currency']) 
        ? $saved_settings['checkout_settings']['eccw_checkout_currency'] 
        : '';

        if ($is_checkout_context && WC()->session && WC()->session->get('eccw_checkout_currency') && in_array(  $checkout_currency_payenable, [ 1,'yes'] ) ) {
            $default_currency = sanitize_text_field(WC()->session->get('eccw_checkout_currency'));
        } else {
            $user_currency = eccw_get_user_currency();
            if (!empty($user_currency)) {
                $default_currency = $user_currency;
            } elseif (isset($plugin_settings['default_currency'])) {
                $default_currency = $plugin_settings['default_currency'];
            }
        }

        if ($is_checkout_context && WC()->session && WC()->session->get('eccw_checkout_currency') && in_array(  $checkout_currency_payenable, [ 1,'yes'] ) ) {
            $default_currency = sanitize_text_field(WC()->session->get('eccw_checkout_currency'));
        } else {
            $advanced_settings   = isset( $plugin_settings['advanced_settings'] ) ? $plugin_settings['advanced_settings'] : array();
            $auto_select_enabled = isset( $advanced_settings['eccw_auto_select_currency_by_country'] )
                && in_array( (string) $advanced_settings['eccw_auto_select_currency_by_country'], array( 'yes', '1' ), true );

            $user_currency_now = eccw_get_user_currency();

            if ( empty( $user_currency_now ) ) {
                if ( $auto_select_enabled ) {
                    $geo_currency = function_exists('eccw_resolve_currency_by_geoip') ? eccw_resolve_currency_by_geoip() : '';
                    if ( ! empty( $geo_currency ) ) {
                        $default_currency = $geo_currency;
                    }
                    // No match: keep plugin default — welcome is intentionally skipped.
                } else {
                    $welcome_currency = eccw_get_first_visit_currency();
                    if ( ! empty($welcome_currency) ) {
                        $default_currency = $welcome_currency;
                    }
                }
            }
        }

        $result = array_filter($eccw_currency_table, function ($item) use ($default_currency) {
            return $item["code"] === $default_currency;
        });

        $result = reset($result);
        return $result;
    }


    /**
     * Current currency rate, always a usable positive float.
     *
     * The rate column is a free-text field in the settings UI, so it can hold
     * "0.00", "abc" or "". This used to return that string verbatim and let
     * callers guard with `?: 1`, which doesn't help: "0.00" is a truthy string,
     * so it sailed through and threw DivisionByZeroError on cart/checkout, and
     * "abc" threw a TypeError on every product price render. Normalising here
     * means no caller can inherit the problem — a bad rate now shows the
     * unconverted price instead of taking the page down.
     *
     * @return float
     */
    public function eccw_get_currency_rate()
    {
        $eccw_get_user_preferred_currency_data = $this->eccw_get_user_preferred_currency_data();

        $rate = isset($eccw_get_user_preferred_currency_data['rate'])
            ? $eccw_get_user_preferred_currency_data['rate']
            : 1;

        $rate = is_numeric($rate) ? (float) $rate : 0.0;

        return $rate > 0 ? $rate : 1.0;
    }

    public function eccw_make_request($url, $args = [])
    {
        $args = wp_parse_args($args, [
            'timeout' => 10,
        ]);

        if (function_exists('wp_remote_get')) {
            $response = wp_remote_get($url, $args);

            if (is_wp_error($response)) {
                return false;
            }

            return wp_remote_retrieve_body($response);
        }

        return false;
    }

    // Yahoo Finance fetch used as a silent fallback when the selected aggregator
    // can't serve a particular pair (e.g. CryptoCompare lacks USD→BDT). Returns 0 on failure.
    // $allow_peg controls one-level peg substitution for currencies with no live forex
    // market but a fixed parity to a fetchable currency (GGP→GBP, CUC→USD).
    protected function eccw_fetch_yahoo_rate($from_currency, $to_currency, $allow_peg = true)
    {
        $current_time = current_time('timestamp', true);
        $query_url = sprintf(
            'https://query1.finance.yahoo.com/v8/finance/chart/%s%s=X?symbol=%s%s=X&period1=%d&period2=%d&interval=1d&includePrePost=false&lang=en-US&region=US',
            $from_currency,
            $to_currency,
            $from_currency,
            $to_currency,
            $current_time - 60 * 86400,
            $current_time
        );
        $response = $this->eccw_make_request($query_url);

        $rate = 0;
        if (false !== $response && !empty($response)) {
            $data = json_decode($response, true);

            $result = [];
            if (!empty($data['chart']['result'][0]['indicators']['quote'][0]['open'])) {
                $result = array_filter(
                    $data['chart']['result'][0]['indicators']['quote'][0]['open'],
                    function ($v) { return is_numeric($v) && $v > 0; }
                );
            }
            if (empty($result) && !empty($data['chart']['result'][0]['meta']['regularMarketPrice'])) {
                $result = [$data['chart']['result'][0]['meta']['regularMarketPrice']];
            }
            if (empty($result) && !empty($data['chart']['result'][0]['meta']['previousClose'])) {
                $result = [$data['chart']['result'][0]['meta']['previousClose']];
            }

            $rate = (is_array($result) && count($result)) ? (float) end($result) : 0;
        }

        if ($rate > 0 || !$allow_peg) {
            return $rate;
        }

        // Peg substitution: currencies with no live forex market but fixed parity to a fetchable one.
        // GGP (Guernsey Pound) is 1:1 with GBP. CUC was 1:1 with USD historically.
        $pegs = [
            'GGP' => 'GBP',
            'CUC' => 'USD',
        ];
        $sub_from = isset($pegs[$from_currency]) ? $pegs[$from_currency] : $from_currency;
        $sub_to   = isset($pegs[$to_currency])   ? $pegs[$to_currency]   : $to_currency;

        if ($sub_from !== $from_currency || $sub_to !== $to_currency) {
            return $this->eccw_fetch_yahoo_rate($sub_from, $sub_to, false);
        }
        return 0;
    }

    public function eccw_get_currency_rate_live($from_currency, $to_currency)
    {

        $currency_settings = get_option('eccw_currency_settings');
        // Default to 'yahoo' (free, no API key required) to match the admin UI
        // default. Using 'apilayer' here would silently return rate=0 on a fresh
        // install before the user saves the settings page.
        $selected_server = isset($currency_settings['options']['currency_aggregator']) ? $currency_settings['options']['currency_aggregator'] : 'yahoo';
        $api_key = $currency_settings['options']['currency_aggregator_api_key'] ?? '';

        $from_currency = urlencode($from_currency);
        $to_currency = urlencode($to_currency);

        $invalid_api_msg = 'Invalid API Credentials. Update Valid API Credentials and try again';

        $rate = 1;
        $response_data = [
            'success' => true,
            'error' => false,
        ];

        $rate = 0;

        $network_error_msg = __( 'Unable to reach the exchange rate aggregator. Check your internet connection and try again.', 'easy-currency' );

        switch ($selected_server) {
            case 'yahoo':
                $current_time = current_time('timestamp', true);
                $query_url = sprintf(
                    'https://query1.finance.yahoo.com/v8/finance/chart/%s%s=X?symbol=%s%s=X&period1=%d&period2=%d&interval=1d&includePrePost=false&lang=en-US&region=US',
                    $from_currency,
                    $to_currency,
                    $from_currency,
                    $to_currency,
                    $current_time - 60 * 86400,
                    $current_time
                );
                $response = $this->eccw_make_request($query_url);

                if (false === $response || empty($response)) {
                    $response_data['success'] = false;
                    $response_data['error']   = $network_error_msg;
                    break;
                }

                $data = json_decode($response, true);

                $result = [];
                if (!empty($data['chart']['result'][0]['indicators']['quote'][0]['open'])) {
                    $result = $data['chart']['result'][0]['indicators']['quote'][0]['open'];
                } elseif (!empty($data['chart']['result'][0]['meta']['previousClose'])) {
                    $result = [$data['chart']['result'][0]['meta']['previousClose']];
                }
                $rate = is_array($result) && count($result) ? end($result) : 0;
                break;

            case 'cryptocompare':
                $query_url = sprintf("https://min-api.cryptocompare.com/data/price?fsym=%s&tsyms=%s", $from_currency, $to_currency);
                $response = $this->eccw_make_request($query_url);

                $cc_failed = false;

                if (false === $response || empty($response)) {
                    $cc_failed = true;
                } else {
                    $data = json_decode($response, true);

                    if (is_array($data) && isset($data['Response']) && $data['Response'] === 'Error') {
                        // CryptoCompare doesn't support this pair (typical for non-major fiats like BDT, PKR).
                        $cc_failed = true;
                    } elseif (is_array($data) && isset($data[$to_currency])) {
                        $rate = $data[$to_currency];
                    } else {
                        $cc_failed = true;
                    }
                }

                // Silent Yahoo fallback for pairs CryptoCompare can't serve, so users can mix
                // crypto (BTC) and minor fiats (BDT) under the same aggregator selection.
                if ($cc_failed) {
                    $yahoo_rate = $this->eccw_fetch_yahoo_rate($from_currency, $to_currency);
                    if ($yahoo_rate > 0) {
                        $rate = $yahoo_rate;
                    } else {
                        $response_data['success'] = false;
                        $response_data['error']   = sprintf(
                            /* translators: %s: pair */
                            __('Could not fetch a rate for %s. CryptoCompare and the Yahoo Finance fallback both returned no data for this pair.', 'easy-currency'),
                            $from_currency . ' → ' . $to_currency
                        );
                    }
                }
                break;

            case 'ecb':
                $response = $this->eccw_make_request('http://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml');

                if (false === $response || empty($response)) {
                    $response_data['success'] = false;
                    $response_data['error']   = $network_error_msg;
                    break;
                }

                $data = simplexml_load_string($response);
                $rates = [];
                foreach ($data->Cube->Cube->Cube ?? [] as $xml) {
                    $attr = (array)$xml->attributes();
                    $rates[$attr['@attributes']['currency']] = (float)$attr['@attributes']['rate'];
                }
                $rate = $rates[$to_currency] ?? $rate;
                break;

            case 'apilayer':
                if (!empty($api_key)) {

                    $api_base = 'USD';

                    $query_url = sprintf(
                        "https://api.apilayer.com/exchangerates_data/latest?symbols=%s,%s&base=%s",
                        $from_currency,
                        $to_currency,
                        $api_base
                    );

                    $response = $this->eccw_make_request($query_url, [
                        'headers' => ['apikey' => $api_key]
                    ]);

                    if (false === $response || empty($response)) {
                        $response_data['success'] = false;
                        $response_data['error']   = $network_error_msg;
                        break;
                    }

                    $data = json_decode($response, true);

                    if (
                        isset($data['rates'][$from_currency]) &&
                        isset($data['rates'][$to_currency])
                    ) {
                        $rate = $data['rates'][$to_currency] / $data['rates'][$from_currency];
                    } elseif (is_array($data) && isset($data['error'])) {
                        // apilayer error shape: {"success":false,"error":{"code":...,"info":"..."}} OR {"error":"..."}.
                        $err = $data['error'];
                        if (is_array($err)) {
                            $err = isset($err['info']) ? $err['info'] : (isset($err['message']) ? $err['message'] : json_encode($err));
                        }
                        $response_data['success'] = false;
                        $response_data['error']   = (string) $err;
                    } elseif (isset($data['message'])) {
                        $response_data['success'] = false;
                        $response_data['error']   = $data['message'];
                    } else {
                        // Successful response but the requested pair is missing — apilayer fiat API
                        // does not include cryptocurrencies (e.g. BTC), so this hits when crypto is queried.
                        $response_data['success'] = false;
                        $response_data['error']   = sprintf(
                            /* translators: %s: pair */
                            __('apilayer did not return a rate for %s. The apilayer Exchange Rates Data API supports fiat only — switch to CryptoCompare for cryptocurrency.', 'easy-currency'),
                            $from_currency . ' → ' . $to_currency
                        );
                    }
                } else {
                    $response_data['success'] = false;
                    $response_data['error']   = $invalid_api_msg;
                }
                break;

            case 'privatbank':
                $response = $this->eccw_make_request('https://api.privatbank.ua/p24api/pubinfo?json&exchange&coursid=5');

                if (false === $response || empty($response)) {
                    $response_data['success'] = false;
                    $response_data['error']   = $network_error_msg;
                    break;
                }

                $data = json_decode($response, true);
                $rates = [];
                foreach ($data ?? [] as $currency) {
                    if ($currency['base_ccy'] === 'UAH') {
                        $rates[$currency['ccy']] = (float)$currency['sale'];
                    }
                }
                // PrivatBank's feed only quotes a handful of currencies against
                // UAH, so any of these lookups can be missing. The old code read
                // `1 / $rates[$x] ?? $rate`, but `/` binds tighter than `??` —
                // the division ran first and fataled with DivisionByZeroError
                // before the fallback was ever considered.
                $from_rate = isset($rates[$from_currency]) ? (float) $rates[$from_currency] : 0.0;
                $to_rate   = isset($rates[$to_currency]) ? (float) $rates[$to_currency] : 0.0;

                if ($from_currency !== 'UAH' && $to_currency !== 'UAH') {
                    if ($from_rate > 0 && $to_rate > 0) {
                        $rate = $from_rate / $to_rate;
                    }
                } elseif ($to_currency === 'UAH') {
                    if ($from_rate > 0) {
                        $rate = 1 / $from_rate;
                    }
                } elseif ($from_currency === 'UAH') {
                    if ($to_rate > 0) {
                        $rate = 1 / $to_rate;
                    }
                }

                if (empty($rate)) {
                    $response_data['success'] = false;
                    $response_data['error']   = sprintf(
                        /* translators: 1: from currency code, 2: to currency code */
                        __('PrivatBank does not publish a rate for %1$s to %2$s.', 'easy-currency'),
                        $from_currency,
                        $to_currency
                    );
                }
                break;

            case 'mnb':
                // ext-soap is absent on plenty of shared hosts, and a missing
                // class throws Error, not Exception — `catch (\Exception)` alone
                // let that through as an uncaught fatal.
                if ( ! class_exists( 'SoapClient' ) ) {
                    $response_data['success'] = false;
                    $response_data['error']   = __('The MNB aggregator needs the PHP SOAP extension, which is not enabled on this server.', 'easy-currency');
                    break;
                }

                try {
                    $soap_client = new SoapClient('http://www.mnb.hu/arfolyamok.asmx?wsdl');
                    $response = $soap_client->GetCurrentExchangeRates(null)->GetCurrentExchangeRatesResult;
                } catch ( \Throwable $e ) {
                    $response_data['success'] = false;
                    $response_data['error']   = $network_error_msg;
                    break;
                }

                $data = simplexml_load_string($response);

                if ( false === $data ) {
                    $response_data['success'] = false;
                    $response_data['error']   = $network_error_msg;
                    break;
                }

                $rate_base = $rate_current = 0;

                foreach ($data->Day->Rate ?? [] as $rate_xml) {
                    $attributes = $rate_xml->attributes();
                    $value      = (float) str_replace(',', '.', (string) $rate_xml);

                    if ( $value <= 0 ) {
                        continue;
                    }

                    if ((string)$attributes->curr === $from_currency && $from_currency !== 'HUF') {
                        $rate_base = (int)$attributes->unit / $value;
                    }
                    if ((string)$attributes->curr === $to_currency && $to_currency !== 'HUF') {
                        $rate_current = (int)$attributes->unit / $value;
                    }
                }

                // MNB quotes ~30 currencies. Anything outside that list leaves
                // $rate_base at 0, and the old `($rate_current / $rate_base) ?: $rate`
                // threw DivisionByZeroError before the `?:` could stand in.
                if ( $from_currency === 'HUF' ) {
                    $rate = $rate_current;
                } elseif ( $rate_base > 0 ) {
                    $rate = ( $rate_current / $rate_base ) ?: $rate;
                }

                if (empty($rate)) {
                    $response_data['success'] = false;
                    $response_data['error']   = sprintf(
                        /* translators: 1: from currency code, 2: to currency code */
                        __('MNB does not publish a rate for %1$s to %2$s.', 'easy-currency'),
                        $from_currency,
                        $to_currency
                    );
                }
                break;

            case 'openexchangerates':

                if (!empty($api_key)) {
                    $query_url = sprintf(
                        "https://openexchangerates.org/api/latest.json?app_id=%s&symbols=%s,%s",
                        $api_key,
                        $from_currency,
                        $to_currency
                    );

                    $response = $this->eccw_make_request($query_url);

                    if (false === $response || empty($response)) {
                        $response_data['success'] = false;
                        $response_data['error']   = $network_error_msg;
                        break;
                    }

                    $data = json_decode($response, true);

                    if (isset($data['rates'][$from_currency]) && isset($data['rates'][$to_currency])) {
                        $rate = $data['rates'][$to_currency] / $data['rates'][$from_currency];
                    } else {
                        $response_data['success'] = false;
                        $response_data['error'] = 'Currency not available in OXR response';
                    }
                } else {
                    $response_data['success'] = false;
                    $response_data['error'] = $invalid_api_msg;
                }
                break;

            case 'wise':
                if (!empty($api_key)) {
                    $query_url = sprintf(
                        'https://api.wise.com/v1/rates?source=%s&target=%s',
                        $from_currency,
                        $to_currency
                    );

                    $response = $this->eccw_make_request($query_url, [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $api_key,
                        ],
                    ]);

                    if (false === $response || empty($response)) {
                        $response_data['success'] = false;
                        $response_data['error']   = $network_error_msg;
                        break;
                    }

                    $data = json_decode($response, true);

                    if (is_array($data) && !empty($data[0]['rate'])) {
                        $rate = (float) $data[0]['rate'];
                    } elseif (is_array($data) && isset($data['error'])) {
                        $response_data['success'] = false;
                        $response_data['error'] = $data['error'];
                    } else {
                        $response_data['success'] = false;
                        $response_data['error'] = 'Unable to retrieve rate from Wise API';
                    }
                } else {
                    $response_data['success'] = false;
                    $response_data['error'] = $invalid_api_msg;
                }
                break;

            case 'custom':
                $custom_rate = apply_filters('eccw_get_currency_exchange_rates', 0, $from_currency, $to_currency);

                if (!empty($custom_rate) && is_numeric($custom_rate)) {
                    $rate = (float) $custom_rate;
                } else {
                    $response_data['success'] = false;
                    $response_data['error'] = __('No custom exchange rate provided. Use the eccw_get_currency_exchange_rates filter hook to return a rate.', 'easy-currency');
                }
                break;

            default:
                $response_data['error'] = 'Invalid currency server selected';
                $response_data['success'] = false;
                break;
        }

        $response_data['rate'] = $rate;

        if (empty($rate) || $rate == 1) {
            $usd = 'USD';

            if ($from_currency !== $usd && $to_currency !== $usd) {

                $from_to_usd = $this->eccw_get_currency_rate_live($from_currency, $usd);
                $from_usd_rate = $from_to_usd['rate'] ?? 0;

                $to_to_usd = $this->eccw_get_currency_rate_live($to_currency, $usd);
                $to_usd_rate = $to_to_usd['rate'] ?? 0;

                if ($from_usd_rate && $to_usd_rate) {
                    $rate = $from_usd_rate / $to_usd_rate;
                    $response_data['rate']    = $rate;
                    $response_data['success'] = true;
                    $response_data['error']   = false;
                }
            }
        }

        // Final guard: if every attempt failed (no rate, no specific error)
        // make sure the AJAX layer surfaces a meaningful error instead of
        // accidentally returning the default rate=1 as if it were valid.
        if ( empty( $response_data['rate'] ) && empty( $response_data['error'] ) ) {
            $response_data['success'] = false;
            $response_data['error']   = sprintf(
                /* translators: 1: aggregator name, 2: pair */
                __('Could not fetch a rate for %2$s from %1$s. The aggregator may not support this currency pair.', 'easy-currency'),
                $selected_server,
                $from_currency . ' → ' . $to_currency
            );
        }

        return $response_data;
    }
}