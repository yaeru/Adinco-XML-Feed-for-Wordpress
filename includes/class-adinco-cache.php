<?php
if (!defined('ABSPATH')) {
    exit;
}

class Adinco_Cache {

    public static function init() {
        add_action('adinco_cron_update_feed', array(__CLASS__, 'refresh_cache'));
    }

    public static function get_json_file_path() {
        $upload_dir = wp_upload_dir();
        return $upload_dir['basedir'] . '/adinco-properties.json';
    }

    /**
     * Traduce los tipos de operación de Adinco al español.
     */
    public static function translate_operation($type) {
        $translations = array(
            'For Sale' => 'Venta',
            'For Rent' => 'Alquiler',
        );
        return isset($translations[$type]) ? $translations[$type] : $type;
    }

    public static function refresh_cache() {
        $xml_feed_url = get_option('adinco_xml_url', '');
        if (empty($xml_feed_url)) {
            return false;
        }

        $response = wp_remote_get($xml_feed_url, array('timeout' => 30));

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
            return false;
        }

        $xml_raw = wp_remote_retrieve_body($response);
        if (empty($xml_raw)) {
            return false;
        }

        $xml = simplexml_load_string($xml_raw, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$xml) {
            return false;
        }

        $properties = array();

        foreach ($xml->ad as $ad) {
            $id = trim((string)$ad->id);
            if (empty($id)) continue;

            // Extraer imágenes
            $pictures = array();
            if (isset($ad->pictures->picture)) {
                foreach ($ad->pictures->picture as $pic) {
                    $is_featured = ((string)$pic->attributes()->featured === 'true');
                    $url = trim((string)$pic->picture_url);
                    if ($url) {
                        $pictures[] = array(
                            'url' => $url,
                            'featured' => $is_featured
                        );
                    }
                }
            }

            // Extraer Videos (YouTube / Instagram Reels)
            $videos = array();
            if (isset($ad->videos->video)) {
                foreach ($ad->videos->video as $video) {
                    $vu = trim((string)$video->video_url);
                    if ($vu) {
                        $videos[] = array(
                            'url'          => $vu,
                            'embed_url'    => self::video_embed_url($vu),
                            'provider'     => self::video_provider($vu)
                        );
                    }
                }
            }

            // Extraer Servicios
            $services = array();
            if (isset($ad->services->service)) {
                foreach ($ad->services->service as $service) {
                    $services[] = trim((string)$service);
                }
            }

            // Extraer Datos Adicionales
            $other_data = array();
            if (isset($ad->other_data->other)) {
                foreach ($ad->other_data->other as $other) {
                    $other_data[] = trim((string)$other);
                }
            }

            // Extraer info del Vendedor
            $seller_info = array();
            if (isset($ad->seller_info)) {
                $seller_info = array(
                    'name'  => trim((string)$ad->seller_info->full_name),
                    'email' => trim((string)$ad->seller_info->email),
                    'phone' => ''
                );
                if (isset($ad->seller_info->seller_telephones->phone[0])) {
                    $seller_info['phone'] = trim((string)$ad->seller_info->seller_telephones->phone[0]);
                }
            }

            $properties[$id] = array(
                'id'            => $id,
                'code'          => trim((string)$ad->code),
                'title'         => trim((string)$ad->title),
                'content_title' => trim((string)$ad->content_title),
                'type'          => self::translate_operation(trim((string)$ad->type)),
                'property_type' => trim((string)$ad->property_type),
                'content'       => trim((string)$ad->content),
                'price'         => array(
                    'value'    => trim((string)$ad->price),
                    'currency' => (string)$ad->price->attributes()->currency ?: 'ARS'
                ),
                'address'       => trim((string)$ad->address),
                'city'          => trim((string)$ad->city),
                'region'        => trim((string)$ad->region),
                'neighborhood'  => trim((string)$ad->neighborhood),
                'rooms'         => trim((string)$ad->rooms),
                'bathrooms'     => trim((string)$ad->bathrooms),
                'floor_area'    => trim((string)$ad->floor_area),
                'plot_area'     => trim((string)$ad->plot_area),
                'condition'     => trim((string)$ad->condition),
                'pictures'      => $pictures,
                'videos'        => $videos,
                'services'      => $services,
                'other_data'    => $other_data,
                'seller'        => $seller_info,
                'date'          => trim((string)$ad->date),
                'old'           => trim((string)$ad->old),
                'latitude'      => trim((string)$ad->latitude),
                'longitude'     => trim((string)$ad->longitude),
            );
        }

        file_put_contents(self::get_json_file_path(), json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $properties;
    }

    public static function get_properties() {
        $file_path = self::get_json_file_path();
        if (!file_exists($file_path)) {
            return self::refresh_cache();
        }
        $data = file_get_contents($file_path);
        return json_decode($data, true) ?: array();
    }

    public static function get_property_by_id($id) {
        $properties = self::get_properties();
        return isset($properties[$id]) ? $properties[$id] : null;
    }

    /**
     * Convierte una URL de video (YouTube / Instagram Reel) en URL embebible.
     */
    public static function video_embed_url($url) {
        $url = trim((string)$url);
        if ($url === '') {
            return '';
        }

        // YouTube: watch, shorts, embed o youtu.be
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        // Instagram Reel
        if (preg_match('~instagram\.com/(?:reel|tv|p)/([A-Za-z0-9_-]+)~', $url, $m)) {
            return 'https://www.instagram.com/reel/' . $m[1] . '/embed/';
        }

        // Ya es un iframe embed directo.
        if (strpos($url, 'youtube.com/embed/') !== false || strpos($url, '/embed/') !== false) {
            return $url;
        }

        return '';
    }

    /**
     * Detecta el proveedor (youtube / instagram / '').
     */
    public static function video_provider($url) {
        $url = trim((string)$url);
        if (preg_match('~youtube\.com|youtu\.be~i', $url)) {
            return 'youtube';
        }
        if (preg_match('~instagram\.com~i', $url)) {
            return 'instagram';
        }
        return '';
    }
}