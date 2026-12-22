<?php

/**
 * Plugin Name: Bionick Compat
 * Description: Remplace « Bionick Plugin », devenu introuvable : types de contenu, champs et shortcodes attendus par le thème BionickWP. S'efface si les extensions d'origine sont installées.
 */

namespace Steezy\BionickCompat;

defined('ABSPATH') || exit;

/* ---------------------------------------------------------------- Types de contenu */

add_action('init', function () {
    $types = [
        'portfolio'   => ['Portfolio', 'dashicons-portfolio', true],
        'portfolio2'  => ['Portfolio 2', 'dashicons-portfolio', true],
        'portfolio3'  => ['Portfolio 3', 'dashicons-portfolio', true],
        'slider'      => ['Slider', 'dashicons-images-alt2', false],
        'resume'      => ['Parcours', 'dashicons-id', false],
        'services'    => ['Services', 'dashicons-hammer', false],
        'testimonial' => ['Témoignages', 'dashicons-format-quote', false],
    ];

    foreach ($types as $type => [$label, $icon, $public]) {
        if (! post_type_exists($type)) {
            register_post_type($type, [
                'labels'              => ['name' => $label, 'singular_name' => $label],
                'public'              => $public,
                'show_ui'             => true,
                'show_in_nav_menus'   => $public,
                'exclude_from_search' => ! $public,
                'menu_icon'           => $icon,
                'menu_position'       => 20,
                'supports'            => ['title', 'editor', 'thumbnail', 'page-attributes'],
            ]);
        }
    }

    foreach (['portfolio', 'portfolio2', 'portfolio3', 'slider'] as $type) {
        if (! taxonomy_exists("{$type}_category")) {
            register_taxonomy("{$type}_category", $type, [
                'label'             => 'Catégories',
                'hierarchical'      => true,
                'public'            => true,
                'show_admin_column' => true,
            ]);
        }
    }
}, 20);

/* ---------------------------------------------------------------- Champs (Meta Box) */

function field(string $id, string $name, string $type = 'text', array $extra = []): array
{
    return ['id' => "rnr_$id", 'name' => $name, 'type' => $type] + $extra;
}

function choice(string $id, string $name, array $options, ?string $std = null): array
{
    return field($id, $name, 'select', ['options' => $options, 'std' => $std ?? array_key_first($options)]);
}

add_filter('rwmb_meta_boxes', function (array $boxes): array {
    if (defined('BIONICK_PLUGIN_ACTIVE')) {
        return $boxes;
    }

    $yes_no = ['yes' => 'Oui', 'no' => 'Non'];
    $layouts = ['default' => 'Par défaut', 'full' => 'Pleine largeur', 'left' => 'Barre à gauche', 'right' => 'Barre à droite'];
    $folio = ['portfolio', 'portfolio2', 'portfolio3'];

    $sets = [
        ['page', 'Réglages de la page', [
            choice('section-title-on-off', 'Afficher le titre', $yes_no),
            field('sec-menu-title', 'Titre sur l\'image latérale'),
            field('sec-sub-title', 'Sous-titre'),
            field('open_page', 'Page séparée (hors accueil défilant)', 'checkbox'),
            field('disable_section_from_menu', 'Masquer du menu', 'checkbox'),
            choice('page-layout', 'Mise en page', $layouts),
        ]],
        ['page', 'Introduction (modèle Home Page)', [
            choice('section-intro-on-off', 'Afficher l\'introduction', $yes_no, 'no'),
            choice('sec-intro-style', 'Style', ['image' => 'Image', 'slider' => 'Slider', 'slideshow' => 'Diaporama', 'video' => 'Vidéo', 'revolution' => 'Revolution Slider']),
            field('intro-slider-post-cat', 'Catégorie de slider'),
            field('intro-section-title', 'Titre'),
            field('intro-section-subtitle', 'Sous-titre'),
            field('intro-section-image', 'Image', 'image_advanced'),
            field('intro-section-video', 'Identifiant de la vidéo YouTube'),
            field('intro-section-video-sound', 'Couper le son', 'checkbox'),
            field('rev-alias', 'Shortcode Revolution Slider'),
        ]],
        ['page', 'Blog et portfolio (modèles Blog et Portfolio)', [
            choice('blog-page-layout', 'Mise en page du blog', $layouts),
            field('blog-post-show', 'Articles par page', 'number'),
            field('blog-post-cat', 'Catégorie d\'articles'),
            choice('portfolio-page-layout', 'Style du portfolio', ['default' => 'Style 1', 'full' => 'Style 2', 'inner' => 'Style 3']),
            choice('portfolio-filter-category', 'Portfolio affiché', ['portfolio-filter-1' => 'Portfolio', 'portfolio-filter-2' => 'Portfolio 2', 'portfolio-filter-3' => 'Portfolio 3']),
        ]],
        ['post', 'Options de l\'article', [
            field('blog-image', 'Images (format galerie)', 'image_advanced'),
            field('bl-video', 'URL d\'intégration vidéo'),
            field('bl-audio', 'URL d\'intégration audio'),
        ]],
        [$folio, 'Options du projet', [
            choice('port-img-size', 'Taille de la vignette', ['yes' => 'Normale', 'no' => 'Large']),
            field('port_icon', 'Icône Font Awesome', 'text', ['placeholder' => 'fa-camera-retro']),
            field('port-sec-sub-title', 'Sous-titre'),
            choice('portfolio-post-formats', 'Format', ['image' => 'Image', 'slider' => 'Slider', 'gallery' => 'Galerie', 'video' => 'Vidéo']),
            field('portfolio-image', 'Images du slider ou de la galerie', 'image_advanced'),
            choice('portfolio-video-player', 'Lecteur vidéo', ['yes' => 'YouTube', 'no' => 'Vimeo']),
            field('portfolio-video', 'URL d\'intégration vidéo'),
            field('prf_details_title', 'Titre de la description'),
            choice('prf_details_info-on-off', 'Afficher les informations', $yes_no),
            field('prf_info_details', 'Informations', 'text', ['clone' => true, 'sanitize_callback' => 'wp_kses_post']),
            field('prf_link_title', 'Texte du bouton'),
            field('prf_link_url', 'Lien du bouton'),
            choice('prf-social-on-off', 'Afficher le partage', $yes_no),
            field('prf_social_title', 'Titre du partage'),
        ]],
        [$folio, 'En-tête du projet', [
            field('port-section-title', 'Titre'),
            choice('portfolio-section-style', 'Style', ['default' => 'Par défaut', 'image' => 'Image', 'slider' => 'Slider', 'video' => 'Vidéo']),
            field('portfolio-section-image', 'Images', 'image_advanced'),
            field('portfolio-section-video', 'Identifiant de la vidéo YouTube'),
            field('portfolio-section-video-sound', 'Couper le son', 'checkbox'),
        ]],
        ['slider', 'Options du slide', [
            field('intro-slider-title', 'Titre'),
            field('intro-slider-subtitle', 'Sous-titre'),
            field('intro-slider-link', 'Lien du sous-titre', 'text', ['placeholder' => '#resume']),
            choice('intro-slider-title-style', 'Alignement', ['left' => 'Gauche', 'center' => 'Centre', 'right' => 'Droite']),
        ]],
        ['resume', 'Options du parcours', [
            field('resume_icon', 'Icône Font Awesome', 'text', ['placeholder' => 'fa-briefcase']),
            field('resume_time', 'Période'),
            field('resume_title', 'Fonction'),
            field('resume_subtitle', 'Compétences', 'text', ['clone' => true]),
        ]],
        ['services', 'Options du service', [
            field('services_subtitle', 'Prestations', 'text', ['clone' => true]),
            field('services_price', 'Prix'),
        ]],
        ['testimonial', 'Options du témoignage', [
            field('testimonial_linkname', 'Texte du lien'),
            field('testimonial_linkurl', 'Adresse du lien'),
        ]],
    ];

    foreach ($sets as $i => [$types, $title, $fields]) {
        $boxes[] = ['id' => "bionick-compat-$i", 'title' => $title, 'post_types' => (array) $types, 'fields' => $fields];
    }

    return $boxes;
});

/* ---------------------------------------------------------------- Shortcodes */

/** Attribut style="…" à partir des paramètres communs aux éléments Bionick. */
function style(array $atts, array $names): string
{
    $css = '';
    foreach ($names as $name) {
        if (($atts[$name] ?? '') !== '') {
            $css .= str_replace('_', '-', $name) . ':' . $atts[$name] . ';';
        }
    }

    return $css === '' ? '' : ' style="' . esc_attr(safecss_filter_attr($css)) . '"';
}

const TEXT = ['background', 'color', 'font_size', 'font_weight', 'line_height', 'text_align', 'text_transform', 'margin', 'padding'];

function items(string $type, array $atts): array
{
    return get_posts(['post_type' => $type, 'numberposts' => (int) ($atts['showpost'] ?? -1) ?: -1]);
}

function meta(\WP_Post $post, string $key)
{
    return get_post_meta($post->ID, "rnr_$key", true);
}

function text(\WP_Post $post): string
{
    return wpautop(do_shortcode($post->post_content));
}

function listing(\WP_Post $post, string $key): string
{
    $rows = array_filter((array) meta($post, $key));

    return $rows ? '<ul><li>' . implode('</li><li>', array_map('esc_html', $rows)) . '</li></ul>' : '';
}

const ARROWS = '<div class="customNavigation"><a class="next-slide transition"><i class="fa fa-angle-right"></i></a><a class="prev-slide transition"><i class="fa fa-angle-left"></i></a></div>';

function shortcodes(): array
{
    return [
        'vc_row' => fn ($a, $c) => '<div class="row"' . (empty($a['el_id']) ? '' : ' id="' . esc_attr($a['el_id']) . '"') . '>' . do_shortcode($c) . '</div>',

        'vc_column' => function ($a, $c) {
            [$n, $d] = array_map('intval', explode('/', $a['width'] ?? '1/1')) + [1, 1];

            return '<div class="col-md-' . (int) round(12 * $n / max($d, 1)) . '">' . do_shortcode($c) . '</div>';
        },

        // Comme dans Visual Composer : HTML brut, encodé, saisi par un rédacteur de confiance
        'vc_raw_html' => fn ($a, $c) => rawurldecode((string) base64_decode(wp_strip_all_tags((string) $c))),

        'wr_vc_section_title' => fn ($a) => '<h3 class="' . esc_attr($a['class'] ?? '') . '"' . style($a + ['margin' => '0 0 15px'], TEXT) . '>' . esc_html(wp_specialchars_decode($a['title'] ?? '')) . '</h3>',

        'wr_vc_section_text' => fn ($a, $c) => '<div class="' . esc_attr($a['class'] ?? '') . '"' . style($a, TEXT) . '>' . wpautop(do_shortcode($c)) . '</div>',

        'wr_vc_section_image' => function ($a) {
            $id = (int) ($a['img_url'] ?? 0);
            $img = wp_get_attachment_image($id, 'full', false, ['class' => 'respimg']);
            if (($a['link_url'] ?? '') !== '') {
                $img = '<a href="' . esc_url($a['link_url']) . '" target="' . esc_attr($a['link_target'] ?? '_self') . '">' . $img . '</a>';
            }

            return '<div class="' . esc_attr($a['class'] ?? '') . '"' . style($a, ['width', 'height', 'float', 'position', 'margin', 'padding']) . '>' . $img . '</div>';
        },

        'wr_vc_section_button' => fn ($a) => '<a class="btn hide-icon ' . esc_attr($a['class'] ?? '') . '" href="' . esc_url($a['link_url'] ?? '#') . '" target="' . esc_attr($a['link_target'] ?? '_self') . '"'
            . style($a, ['background', 'color', 'font_size', 'font_weight', 'text_transform', 'border', 'border_radius', 'float', 'margin', 'padding'])
            . '><i class="fa fa-angle-right"></i><span>' . esc_html($a['title'] ?? '') . '</span></a>',

        'wr_vc_bar' => fn ($a) => '<div class="' . esc_attr($a['class'] ?? '') . '"' . style(['background' => $a['color'] ?? ''] + $a, ['background', 'width', 'height', 'float', 'position', 'border', 'border_radius', 'margin', 'padding']) . '></div>',

        'wr_vc_counter' => function ($a) {
            $out = '';
            for ($i = 1; $i <= 3; $i++) {
                if (($a["counter_num$i"] ?? '') !== '') {
                    $num = esc_attr($a["counter_num$i"]);
                    $out .= "<div class=\"inline-facts\"><div class=\"num\" data-content=\"$num\" data-num=\"$num\">0</div><h6>" . esc_html($a["counter_name$i"] ?? '') . '</h6></div>';
                }
            }

            return '<div class="facts-title"><h3>' . esc_html($a['title'] ?? '') . '</h3></div><div class="inline-facts-holder stats animaper">' . $out . '</div>';
        },

        'wr_vc_resume' => function ($a) {
            $out = '';
            foreach (items('resume', $a) as $p) {
                $out .= '<div class="accordion-title"><a href="#"><i class="fa ' . esc_attr(meta($p, 'resume_icon')) . '"></i>' . esc_html(meta($p, 'resume_time')) . ' <span>- ' . esc_html(get_the_title($p)) . '</span></a></div>'
                    . '<div class="accordion-inner"><h4>' . esc_html(meta($p, 'resume_title')) . '</h4>' . listing($p, 'resume_subtitle') . text($p) . '</div>';
            }

            return '<div class="resume-alt"><div class="accordion" data-name="1">' . $out . '</div></div>';
        },

        'wr_vc_services' => function ($a) {
            $out = '';
            foreach (items('services', $a) as $p) {
                $price = meta($p, 'services_price');
                $out .= '<div class="item"><div class="services-box"><div class="services-image">' . get_the_post_thumbnail($p, 'large', ['class' => 'respimg']) . '</div>'
                    . '<div class="services-box-info"><h4>' . esc_html(get_the_title($p)) . '</h4>' . text($p) . listing($p, 'services_subtitle')
                    . ($price ? '<div class="price">' . esc_html($price) . '</div>' : '') . '</div></div></div>';
            }

            return '<div class="ser-carous-holder">' . ARROWS . '<div class="services-carusel owl-carousel" style="clear:both;text-align:center">' . $out . '</div></div>';
        },

        'wr_vc_testimonial' => function ($a) {
            $out = '';
            foreach (items('testimonial', $a) as $p) {
                $name = meta($p, 'testimonial_linkname');
                $out .= '<div class="item"><div class="testi-item"><div class="testi-item-img">' . get_the_post_thumbnail($p, 'testimonial-img', ['class' => 'respimg']) . '</div>'
                    . '<div class="testi-item-text"><h3>' . esc_html(get_the_title($p)) . '</h3>' . text($p)
                    . ($name ? '<a href="' . esc_url(meta($p, 'testimonial_linkurl')) . '">' . esc_html($name) . '</a>' : '') . '</div></div></div>';
            }

            return '<div class="sec-testimonial"><div class="single-slider-holder">' . ARROWS . '<div class="single-slider owl-carousel">' . $out . '</div></div></div>';
        },

        'wr_vc_progress_bar' => function ($a) {
            $bars = '';
            for ($i = 1; $i <= 5; $i++) {
                if (($a["sub_title$i"] ?? '') !== '') {
                    $n = (int) ($a["sub_counter_num$i"] ?? 0);
                    $bars .= '<div class="custom-skillbar-title"><span>' . esc_html($a["sub_title$i"]) . "</span></div><div class=\"skill-bar-percent\">$n%</div><div class=\"skillbar-bg\" data-percent=\"$n%\"><div class=\"custom-skillbar\"></div></div>";
                }
            }
            $n = (int) ($a['counter_num'] ?? 0);

            return '<div class="row"><div class="col-md-3"><div class="piechart-holder animaper" data-skcolor="#8F8F8F"><div class="piechart"><span class="chart" data-percent="' . $n . '"><span class="percent"></span></span><div class="skills-description">' . esc_html($a['title'] ?? '') . '</div></div></div></div>'
                . '<div class="col-md-9"><div class="custom-skillbar-holder"><div class="skillbar-box animaper">' . $bars . '</div></div></div></div>';
        },

        'wr_vc_contact_info' => function ($a) {
            $li = '';
            $phone = $a['con_phone'] ?? '';
            $mail = $a['con_mail'] ?? '';
            $address = $a['con_address'] ?? '';
            $li .= $phone ? '<li><a href="' . esc_url('tel:' . preg_replace('/[^+\d]/', '', $phone)) . '"><i class="fa fa-phone"></i>' . esc_html($phone) . '</a></li>' : '';
            $li .= $address ? '<li><a><i class="fa fa-map-marker"></i>' . esc_html($address) . '</a></li>' : '';
            $li .= $mail ? '<li><a href="' . esc_url('mailto:' . $mail) . '"><i class="fa fa-envelope-o"></i>' . esc_html($mail) . '</a></li>' : '';

            return '<div class="contact-info"><ul>' . $li . '</ul></div>';
        },

        'wr_vc_contact_form' => fn ($a) => '<div id="contact-form">' . do_shortcode('[contact-form-7 id="' . esc_attr($a['contactfromid'] ?? '') . '"]') . '</div>',
    ];
}

// Tardif : les vraies extensions, si elles sont là, gardent la main
add_action('init', function () {
    foreach (shortcodes() as $tag => $render) {
        if (! shortcode_exists($tag)) {
            add_shortcode($tag, fn ($atts, $content = '') => $render(is_array($atts) ? $atts : [], $content));
        }
    }
}, 99);
