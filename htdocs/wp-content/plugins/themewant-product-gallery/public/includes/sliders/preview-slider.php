<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$twpgy_dynamic_class =
    $slider_orientaiton . ' ' .
    $main_product_nav_visibility . ' ' .
    $mproduct_pagination_visibility . ' ' .
    $pagination_layout . ' ' .
    $twpgy_bullet_position . ' ' .
    $gallery_image_zoom_class;

if ( $product->get_image_id() ) { ?>
    <div class="themewant-product-gallery-preview-slider-container <?php echo esc_attr( $twpgy_dynamic_class ); ?>">

        <?php
        if ( $gallery_layout !== 'carousel_two' ) {
            do_action( 'twpgy_on_product_image' );
        }

        global $post;
        echo wp_kses_post(
            $this->twpgy_woocommerce_get_sale_flash( $html, $post, $product )
        );
        ?>

        <div class="twpgy-swiper twpgy-eapgy-swiper">
            <div class="twpgy-swiper-wrapper">
                <?php
                if ( ! empty( $attachment_ids ) && is_array( $attachment_ids ) ) {
                    foreach ( $attachment_ids as $twpgy_attachment_id ) {

                        $twpgy_image_url = wp_get_attachment_image_url(
                            $twpgy_attachment_id,
                            $preview_image_size
                        );

                        $twpgy_image_caption = (
                            isset( $plugin_settings['lightbox_caption'] ) &&
                            'on' === $plugin_settings['lightbox_caption']
                        )
                            ? wp_get_attachment_caption( $twpgy_attachment_id )
                            : '';

                        $twpgy_video_url     = get_post_meta(
                            $twpgy_attachment_id,
                            'twpgy_eswoglry_video',
                            true
                        );

                        $twpgy_lightbox_url  = $twpgy_image_url;
                        $twpgy_slide_classes = $gallery_image_zoom_class;

                        $twpgy_has_playable_video = false;
                        $twpgy_video_host         = '';
                        $twpgy_is_self_hosted     = false;

                        if (
                            isset( $plugin_settings['gallery_video'] ) &&
                            'on' === $plugin_settings['gallery_video'] &&
                            ! empty( $twpgy_video_url )
                        ) {
                            $twpgy_parsed_video_url = wp_parse_url( $twpgy_video_url );
                            $twpgy_video_host       = $twpgy_parsed_video_url['host'] ?? '';

                            if ( preg_match( '/\.(mp4|webm|ogg)(\?.*)?$/i', $twpgy_video_url ) ) {
                                $twpgy_is_self_hosted = true;
                            }

                            $twpgy_slide_classes     .= ' has-video';
                            $twpgy_lightbox_url       = $twpgy_video_url;
                            $twpgy_has_playable_video = true;
                        }

                        $twpgy_is_inline_video = (
                            $twpgy_has_playable_video &&
                            isset( $plugin_settings['video_play_mode'] ) &&
                            'inline' === $plugin_settings['video_play_mode']
                        );

                        if ( $twpgy_is_inline_video ) {
                            $twpgy_slide_classes .= ' twpgy-inline-video-slide';
                        }

                        $twpgy_video_type = '';

                        $twpgy_allowed_video_sources = array(
                            'youtube'    => array( 'youtube.com', 'youtu.be' ),
                        );

                        $twpgy_allowed_video_sources = apply_filters(
                            'twpgy_allowed_video_sources',
                            $twpgy_allowed_video_sources
                        );

                        foreach ( $twpgy_allowed_video_sources as $type => $twpgy_domains ) {
                            foreach ( $twpgy_domains as $twpgy_domain ) {
                                if ( false !== strpos( $twpgy_lightbox_url, $twpgy_domain ) ) {
                                    $twpgy_video_type = 'data-type="' . esc_attr( $type ) . '"';
                                    break 2; 
                                }
                            }
                        }

                        $twpgy_lightbox_start = sprintf(
                            '<a href="%s"   data-fancybox="gallery" data-caption="%s"  class="lightbox-toggle">',
                            esc_url( $twpgy_lightbox_url ),
                            esc_attr( $twpgy_image_caption ),
                           // $twpgy_video_type
                        );
                        

                        $twpgy_lightbox_end = '</a>';

                        $twpgy_full_size_image = wp_get_attachment_image_src( $twpgy_attachment_id, 'full' );
                        $twpgy_preview_image = wp_get_attachment_image(
                            $twpgy_attachment_id,
                            $preview_image_size,
                            false,
                            array(
                                'data-caption'          => esc_attr( $twpgy_image_caption ),
                                'class'                 => 'preview-image ' . esc_attr( $zoom_style ),
                                'data-src'              => $twpgy_full_size_image ? esc_url( $twpgy_full_size_image[0] ) : '',
                                'data-large_image'      => $twpgy_full_size_image ? esc_url( $twpgy_full_size_image[0] ) : '',
                                'data-large_image_width'  => $twpgy_full_size_image ? esc_attr( $twpgy_full_size_image[1] ) : '',
                                'data-large_image_height' => $twpgy_full_size_image ? esc_attr( $twpgy_full_size_image[2] ) : '',
                            )
                        );
                        ?>
                        <div class="twpgy-swiper-slide product-thumb <?php echo esc_attr( $twpgy_slide_classes ); ?>"
                             <?php if ( ! empty( $gallery_image_zoom_class ) && ! $twpgy_is_inline_video ) : ?>
                             style="background-image: url(<?php echo esc_url( $twpgy_image_url ); ?>);"
                             <?php endif; ?>>

                            <?php
                            if ( $gallery_layout === 'carousel_two' ) {
                               do_action( 'twpgy_on_product_image' );
                            }

                            if ( ! $twpgy_is_inline_video ) {
                                echo wp_kses_post( $twpgy_lightbox_start );
                            }

                            if (
                                ! $twpgy_is_inline_video &&
                                $twpgy_has_playable_video &&
                                isset( $plugin_settings['video_play_mode'] ) &&
                                'popup' === $plugin_settings['video_play_mode']
                            ) { ?>
                                <span class="play-icon position-<?php echo esc_attr( $plugin_settings['video_play_icon_position'] ?? 'middle' ); ?>"
                                      title="<?php echo esc_attr__( 'Click here to play video.', 'themewant-product-gallery' ); ?>">
                                    <svg id="Layer_1" height="512" viewBox="0 0 512 512" width="512" xmlns="http://www.w3.org/2000/svg" data-name="Layer 1"><circle cx="256.5" cy="256" fill="red" r="256" transform="matrix(.707 -.707 .707 .707 -105.892 256.353)"/><path d="m383.55 233.228-172.85-99.79a26.3 26.3 0 0 0 -39.44 22.762v199.6a26.039 26.039 0 0 0 13.14 22.77 26.067 26.067 0 0 0 26.3 0l172.85-99.8a26.3 26.3 0 0 0 0-45.54z" fill="#fff" fill-rule="evenodd"/></svg>
                                </span>
                            <?php }

                            if (
                                ! $twpgy_is_inline_video &&
                                isset( $plugin_settings['gallery_lightbox'] ) &&
                                'on' === $plugin_settings['gallery_lightbox']
                            ) { ?>
                                <button class="twpgy-woglry-lightbox-trigger position-<?php echo esc_attr( $plugin_settings['lightbox_icon_position'] ?? 'top_right' ); ?>">
                                    <svg id="Layer_2" enable-background="new 0 0 32 32" height="512" viewBox="0 0 32 32" width="512" xmlns="http://www.w3.org/2000/svg"><path d="m18.337 18.348c-.851.851-1.98 1.319-3.184 1.319s-2.333-.468-3.184-1.319c-.851-.85-1.318-1.98-1.318-3.183s.468-2.333 1.318-3.184c.851-.851 1.98-1.319 3.184-1.319s2.333.468 3.184 1.319c.851.85 1.318 1.981 1.318 3.184s-.467 2.333-1.318 3.183zm13.601-2.285c0 8.822-7.178 16-16 16s-16-7.178-16-16 7.178-16 16-16 16 7.177 16 16zm-8.881 5.568-2.646-2.653c.804-1.103 1.244-2.423 1.244-3.814 0-1.737-.676-3.37-1.904-4.598s-2.86-1.905-4.598-1.905-3.37.677-4.598 1.905-1.904 2.861-1.904 4.598.677 3.37 1.904 4.597c1.228 1.228 2.86 1.905 4.598 1.905 1.405 0 2.739-.45 3.849-1.27l2.639 2.646c.195.196.451.294.708.294.256 0 .511-.097.706-.292.391-.388.391-1.022.002-1.413z"/></svg>
                                </button>
                            <?php }

                            if ( $twpgy_is_inline_video ) {
                                $twpgy_autoplay = ! empty( $plugin_settings['autoplay_video'] ) && 'on' === $plugin_settings['autoplay_video'];
                                $twpgy_loop     = ! empty( $plugin_settings['loop_video'] ) && 'on' === $plugin_settings['loop_video'];
                                $twpgy_controls = ! empty( $plugin_settings['video_player_controls'] ) && 'on' === $plugin_settings['video_player_controls'];
                                $twpgy_preload  = ! empty( $plugin_settings['video_preloader'] ) && 'on' === $plugin_settings['video_preloader'];

                                if (
                                    isset( $plugin_settings['gallery_lightbox'] ) &&
                                    'on' === $plugin_settings['gallery_lightbox']
                                ) { ?>
                                    <a href="<?php echo esc_url( $twpgy_lightbox_url ); ?>"
                                       data-fancybox="gallery"
                                       data-caption="<?php echo esc_attr( $twpgy_image_caption ); ?>"
                                       class="lightbox-toggle twpgy-inline-lightbox-anchor">
                                        <button type="button" class="twpgy-woglry-lightbox-trigger position-<?php echo esc_attr( $plugin_settings['lightbox_icon_position'] ?? 'top_right' ); ?>">
                                            <svg id="Layer_2" enable-background="new 0 0 32 32" height="512" viewBox="0 0 32 32" width="512" xmlns="http://www.w3.org/2000/svg"><path d="m18.337 18.348c-.851.851-1.98 1.319-3.184 1.319s-2.333-.468-3.184-1.319c-.851-.85-1.318-1.98-1.318-3.183s.468-2.333 1.318-3.184c.851-.851 1.98-1.319 3.184-1.319s2.333.468 3.184 1.319c.851.85 1.318 1.981 1.318 3.184s-.467 2.333-1.318 3.183zm13.601-2.285c0 8.822-7.178 16-16 16s-16-7.178-16-16 7.178-16 16-16 16 7.177 16 16zm-8.881 5.568-2.646-2.653c.804-1.103 1.244-2.423 1.244-3.814 0-1.737-.676-3.37-1.904-4.598s-2.86-1.905-4.598-1.905-3.37.677-4.598 1.905-1.904 2.861-1.904 4.598.677 3.37 1.904 4.597c1.228 1.228 2.86 1.905 4.598 1.905 1.405 0 2.739-.45 3.849-1.27l2.639 2.646c.195.196.451.294.708.294.256 0 .511-.097.706-.292.391-.388.391-1.022.002-1.413z"/></svg>
                                        </button>
                                    </a>
                                <?php }

                                echo '<div class="twpgy-inline-video-wrap">';
                                ?>
                                <img class="twpgy-inline-video-spacer"
                                     src="<?php echo esc_url( $twpgy_image_url ); ?>"
                                     alt=""
                                     aria-hidden="true" />
                                <?php

                                if ( $twpgy_is_self_hosted ) {
                                    $twpgy_video_ext = strtolower( pathinfo( wp_parse_url( $twpgy_video_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
                                    $twpgy_mime_map  = array(
                                        'mp4'  => 'video/mp4',
                                        'webm' => 'video/webm',
                                        'ogg'  => 'video/ogg',
                                    );
                                    $twpgy_video_mime = $twpgy_mime_map[ $twpgy_video_ext ] ?? 'video/mp4';
                                    ?>
                                    <video class="twpgy-inline-video"
                                           playsinline
                                           poster="<?php echo esc_url( $twpgy_image_url ); ?>"
                                           <?php echo $twpgy_controls ? 'controls ' : ''; ?>
                                           <?php echo $twpgy_autoplay ? 'autoplay muted ' : ''; ?>
                                           <?php echo $twpgy_loop ? 'loop ' : ''; ?>
                                           preload="<?php echo $twpgy_preload ? 'auto' : 'metadata'; ?>">
                                        <source src="<?php echo esc_url( $twpgy_video_url ); ?>" type="<?php echo esc_attr( $twpgy_video_mime ); ?>" />
                                    </video>
                                    <?php
                                } else {
                                    $twpgy_embed_src = '';
                                    $twpgy_host_l    = strtolower( $twpgy_video_host );

                                    if ( false !== strpos( $twpgy_host_l, 'youtu' ) ) {
                                        $twpgy_yt_id = '';
                                        if ( false !== strpos( $twpgy_host_l, 'youtu.be' ) ) {
                                            $twpgy_yt_id = trim( wp_parse_url( $twpgy_video_url, PHP_URL_PATH ), '/' );
                                        } else {
                                            parse_str( (string) wp_parse_url( $twpgy_video_url, PHP_URL_QUERY ), $twpgy_yt_q );
                                            $twpgy_yt_id = $twpgy_yt_q['v'] ?? '';
                                            if ( empty( $twpgy_yt_id ) && false !== strpos( $twpgy_video_url, '/embed/' ) ) {
                                                $twpgy_yt_id = basename( wp_parse_url( $twpgy_video_url, PHP_URL_PATH ) );
                                            }
                                        }
                                        if ( $twpgy_yt_id ) {
                                            $twpgy_embed_src = add_query_arg(
                                                array(
                                                    'autoplay' => $twpgy_autoplay ? 1 : 0,
                                                    'mute'     => $twpgy_autoplay ? 1 : 0,
                                                    'loop'     => $twpgy_loop ? 1 : 0,
                                                    'playlist' => $twpgy_loop ? $twpgy_yt_id : false,
                                                    'controls' => $twpgy_controls ? 1 : 0,
                                                    'rel'      => 0,
                                                ),
                                                'https://www.youtube-nocookie.com/embed/' . rawurlencode( $twpgy_yt_id )
                                            );
                                        }
                                    } elseif ( false !== strpos( $twpgy_host_l, 'vimeo' ) ) {
                                        $twpgy_vm_id = trim( wp_parse_url( $twpgy_video_url, PHP_URL_PATH ), '/' );
                                        $twpgy_vm_id = basename( $twpgy_vm_id );
                                        if ( $twpgy_vm_id ) {
                                            $twpgy_embed_src = add_query_arg(
                                                array(
                                                    'autoplay' => $twpgy_autoplay ? 1 : 0,
                                                    'muted'    => $twpgy_autoplay ? 1 : 0,
                                                    'loop'     => $twpgy_loop ? 1 : 0,
                                                ),
                                                'https://player.vimeo.com/video/' . rawurlencode( $twpgy_vm_id )
                                            );
                                        }
                                    } elseif ( false !== strpos( $twpgy_host_l, 'dailymotion' ) ) {
                                        $twpgy_dm_id = '';
                                        if ( false !== strpos( $twpgy_host_l, 'geo.dailymotion.com' ) ) {
                                            parse_str( (string) wp_parse_url( $twpgy_video_url, PHP_URL_QUERY ), $twpgy_dm_q );
                                            $twpgy_dm_id = $twpgy_dm_q['video'] ?? '';
                                        } else {
                                            $twpgy_dm_path = wp_parse_url( $twpgy_video_url, PHP_URL_PATH );
                                            $twpgy_dm_id   = basename( (string) $twpgy_dm_path );
                                        }
                                        if ( $twpgy_dm_id ) {
                                            $twpgy_embed_src = add_query_arg(
                                                array(
                                                    'video'    => $twpgy_dm_id,
                                                    'autoplay' => $twpgy_autoplay ? 1 : 0,
                                                    'mute'     => $twpgy_autoplay ? 1 : 0,
                                                ),
                                                'https://geo.dailymotion.com/player.html'
                                            );
                                        }
                                    }

                                    if ( $twpgy_embed_src ) {
                                        ?>
                                        <iframe class="twpgy-inline-video"
                                                src="<?php echo esc_url( $twpgy_embed_src ); ?>"
                                                frameborder="0"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                                allowfullscreen
                                                loading="<?php echo $twpgy_preload ? 'eager' : 'lazy'; ?>"></iframe>
                                        <?php
                                    } else {
                                        echo wp_kses_post( $twpgy_preview_image );
                                    }
                                }

                                echo '</div>';
                            } else {
                                echo wp_kses_post( $twpgy_preview_image );
                                echo wp_kses_post( $twpgy_lightbox_end );
                            }
                            ?>
                        </div>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
        
            <?php
            if (
                count( $attachment_ids ) > 1 &&
                'on' === $enable_main_product_nav 
                
            ) {
                echo wp_kses_post( $slider_nav_btns );
            }

            if (
                count( $attachment_ids ) > 1 &&
                'on' === $enable_main_product_pagination 
                
            ) {
                echo '<div class="twpgy-swiper-pagination"></div>';
            }
            ?>
        
    </div>
<?php } ?>