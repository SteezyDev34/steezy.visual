<?php

/**
 * Étapes autour de « wp import », appelées par bin/import-demo.sh.
 *
 * Les photos de la démo ne sont plus en ligne. « before » recrée chaque image sous son identifiant
 * d'origine, à partir des trois photos livrées avec le thème : les contenus importés les retrouvent.
 * « after » règle l'accueil, les menus, les widgets, les options du thème et le formulaire.
 */

const DEMO = 'http://webredox.net/demo/wp/bionick/demo1';

$items = simplexml_load_file('/tmp/demo/demo.xml')->channel->item;

if ($args[0] === 'before') {
    require_once ABSPATH . 'wp-admin/includes/image.php';

    if (get_page_by_path('intro')) {
        WP_CLI::error('La démo est déjà importée.');
    }

    // Exemples de WordPress, mis à la corbeille
    foreach (['post' => 'hello-world', 'page' => 'sample-page'] as $type => $slug) {
        if ($sample = get_page_by_path($slug, OBJECT, $type)) {
            wp_trash_post($sample->ID);
        }
    }

    $photos = array_map('imagecreatefromjpeg', glob('/tmp/demo/*.jpg'));
    $n = 0;
    foreach ($items as $item) {
        $wp = $item->children('wp', true);
        $id = (int) $wp->post_id;
        $name = basename((string) $wp->attachment_url);
        if ((string) $wp->post_type !== 'attachment' || ! str_ends_with($name, '.jpg')) {
            continue;
        }
        [$w, $h] = [850, 567];
        foreach ($wp->postmeta as $meta) {
            if ((string) $meta->meta_key === '_wp_attachment_metadata' && preg_match('/"width";i:(\d+);s:6:"height";i:(\d+)/', $meta->meta_value, $m)) {
                [$w, $h] = [(int) $m[1], (int) $m[2]];
            }
        }

        // Recadrage qui remplit le format, décalé d'une image à l'autre
        $photo = $photos[$n % count($photos)];
        [$pw, $ph] = [imagesx($photo), imagesy($photo)];
        $scale = max($w / $pw, $h / $ph) * (1 + 0.15 * (intdiv($n, count($photos)) % 3));
        [$cw, $ch] = [(int) ($w / $scale), (int) ($h / $scale)];
        $image = imagecreatetruecolor($w, $h);
        imagecopyresampled($image, $photo, 0, 0, intdiv($pw - $cw, 2), intdiv($ph - $ch, 2), $w, $h, $cw, $ch);
        ob_start();
        imagejpeg($image, null, 85);
        $file = wp_upload_bits("demo-$name", null, ob_get_clean());
        if ($file['error']) {
            WP_CLI::error($file['error']);
        }

        $new = wp_insert_attachment(['import_id' => $id, 'post_title' => "Démo $name", 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit'], $file['file'], 0, true);
        if (is_wp_error($new) || $new !== $id) {
            WP_CLI::error("L'identifiant $id est déjà pris : le site n'est pas vide.");
        }
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file['file']));
        $n++;
    }
    WP_CLI::success("$n images recréées.");

    return;
}

// Accueil et menus
$intro = get_page_by_path('intro') ?? WP_CLI::error("La page Intro n'a pas été importée.");
update_option('show_on_front', 'page');
update_option('page_on_front', $intro->ID);
set_theme_mod('nav_menu_locations', [
    'main-menu' => get_term_by('slug', 'main-menu', 'nav_menu')->term_id,
    'home-menu' => get_term_by('slug', 'home-page-menu', 'nav_menu')->term_id,
]);

// Formulaire de contact : destinataire local (la démo écrit à l'auteur du thème) et nouvel identifiant
$forms = get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'DESC']);
$mail = get_post_meta($forms[0]->ID, '_mail', true);
$mail['recipient'] = '[_site_admin_email]';
$mail['sender'] = '[_site_title] <wordpress@' . wp_parse_url(home_url(), PHP_URL_HOST) . '>';
update_post_meta($forms[0]->ID, '_mail', $mail);
$mail2 = get_post_meta($forms[0]->ID, '_mail_2', true);
$mail2['active'] = false;
update_post_meta($forms[0]->ID, '_mail_2', $mail2);

// Contenus : identifiant du formulaire, et liens cachés dans le HTML encodé de Visual Composer
foreach (get_posts(['post_type' => 'page', 'numberposts' => -1]) as $page) {
    $content = str_replace('contactfromid="5"', 'contactfromid="' . $forms[0]->ID . '"', $page->post_content);
    $content = preg_replace_callback('~(\[vc_raw_html\])(.*?)(\[/vc_raw_html\])~s', function ($m) {
        $html = str_replace(DEMO, home_url(), rawurldecode(base64_decode($m[2])));

        return $m[1] . base64_encode(rawurlencode($html)) . $m[3];
    }, $content);
    // Images d'une autre démo de l'auteur, elles aussi hors ligne
    $content = preg_replace('~http://webredox\.net/demo/wp/marvela/[^"]+\.jpg~', wp_get_attachment_url(80), $content);
    if ($content !== $page->post_content) {
        wp_update_post(wp_slash(['ID' => $page->ID, 'post_content' => $content]));
    }
}

// Options du thème
$options = (array) get_option('bionick_wp', []);
$options['port-page-link'] = home_url('/portfolio/');
$options['blog-section-title'] = 'My Journal';
$options['blog-single-image'] = ['url' => wp_get_attachment_url(61), 'id' => '61'];
$options['custom-css'] = ".sect-subtitle span{\n    font-size: 80px!important;\n}";
update_option('bionick_wp', $options);

// Widgets ; « Bionick Demos » est ignoré, ses liens sont morts
$sidebars = get_option('sidebars_widgets');
foreach (json_decode(file_get_contents('/tmp/demo/widgets.json'), true) as $sidebar => $widgets) {
    $sidebars['wp_inactive_widgets'] = array_merge($sidebars['wp_inactive_widgets'] ?? [], $sidebars[$sidebar] ?? []);
    $sidebars[$sidebar] = [];
    foreach ($widgets as $widget => $settings) {
        if (($settings['title'] ?? '') === 'Bionick Demos') {
            continue;
        }
        preg_match('/^(.+)-(\d+)$/', $widget, $m);
        $all = (array) get_option("widget_$m[1]", []);
        $all[(int) $m[2]] = $settings;
        update_option("widget_$m[1]", $all + ['_multiwidget' => 1]);
        $sidebars[$sidebar][] = $widget;
    }
}
wp_set_sidebars_widgets($sidebars);
WP_CLI::success('Accueil, menus, widgets et formulaire réglés.');
