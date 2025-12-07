<?php
/**
 * Class: Plugin Updater (Final Working Version)
 * แก้ไข Logic ให้ตรงกับ Debug Code ที่ทดสอบผ่านแล้ว
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class dev_gustabe_Plugin_Updater_by_b {

    private $slug;
    private $plugin_file;
    private $plugin_basename;
    private $license_key;

    public function __construct( $plugin_file, $slug, $license_key ) {
        $this->plugin_file = $plugin_file;
        $this->plugin_basename = plugin_basename( $plugin_file );
        $this->slug = $slug;
        $this->license_key = $license_key;
        
        // ใช้ Filter ตัวเดียวกับที่ทดสอบผ่าน
        add_filter( 'site_transient_update_plugins', [ $this, 'check_update' ] );
        add_filter( 'plugins_api', [ $this, 'check_info' ], 10, 3 );
    }

    public function check_update( $transient ) {
        // ต้องตรวจสอบว่าเป็น Object เสมอ (เหมือนโค้ดทดสอบ)
        if ( ! is_object( $transient ) ) {
            $transient = new stdClass();
        }

        if ( ! isset( $transient->response ) ) {
            $transient->response = [];
        }

        // 1. เรียก API
        $remote_version = $this->request_info();

        // 2. ถ้า API ตอบกลับมา และมีเวอร์ชันใหม่
        if ( $remote_version && isset( $remote_version->new_version ) ) {
            
            // ดึงเวอร์ชันปัจจุบัน
            $plugin_data = get_plugin_data( $this->plugin_file );
            $current_version = $plugin_data['Version'];

            if ( version_compare( $remote_version->new_version, $current_version, '>' ) ) {
                
                // สร้าง Object แบบเดียวกับโค้ดทดสอบเป๊ะๆ
                $obj = new stdClass();
                $obj->slug = $this->slug; // Slug จาก Server
                $obj->plugin = $this->plugin_basename; // Basename ที่ถูกต้อง
                $obj->new_version = $remote_version->new_version;
                $obj->url = $remote_version->url;
                $obj->package = $remote_version->package;
                
                // ข้อมูลเสริม (Optional)
                $obj->icons = [];
                $obj->banners = [];
                $obj->banners_rtl = [];
                $obj->tested = '6.4'; // อาจดึงจาก API ได้ในอนาคต
                $obj->requires_php = '7.4';
                $obj->compatibility = new stdClass();

                // ยัดใส่ Response
                $transient->response[ $this->plugin_basename ] = $obj;
            }
        }

        return $transient;
    }

    public function check_info( $false, $action, $args ) {
        if ( $action !== 'plugin_information' ) { return $false; }
        
        // เช็ค Slug
        if ( ! isset( $args->slug ) || ($args->slug !== $this->slug && $args->slug !== dirname($this->plugin_basename)) ) { 
            return $false; 
        }

        $remote_version = $this->request_info();

        if ( $remote_version ) {
            $obj = new stdClass();
            $obj->name = $this->slug; // ชื่อปลั๊กอิน
            $obj->slug = $this->slug;
            $obj->version = $remote_version->new_version;
            $obj->download_link = $remote_version->package;
            $obj->trunk = $remote_version->package;
            
            // แปลง sections จาก object เป็น array
            $sections = json_decode(json_encode($remote_version->sections), true);
            $obj->sections = $sections;
            
            return $obj;
        }

        return $false;
    }

    private function request_info() {
        $plugin_data = get_plugin_data( $this->plugin_file );
        $current_version = $plugin_data['Version'];
        $url = DEV_GUSTABE_LICENSE_API_URL_BY_B . 'check_update';

        $body = [
            'product_slug'    => $this->slug,
            'current_version' => $current_version,
            'license_key'     => $this->license_key,
            'domain'          => get_site_url(),
            
            // [New] ส่งข้อมูลสุขภาพเว็บไปด้วย
            'wp_version'      => get_bloginfo('version'),
            'php_version'     => phpversion(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'
        ];
        
        if ( defined('DEV_GUSTABE_API_SECRET_KEY_BY_B') ) {
            $body['api_secret'] = DEV_GUSTABE_API_SECRET_KEY_BY_B;
        }

        $request = wp_remote_post( $url, [
            'body' => $body, 'timeout' => 10, 'sslverify' => false,
            'headers' => ['User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . get_site_url()]
        ]);

        if ( is_wp_error( $request ) || wp_remote_retrieve_response_code( $request ) != 200 ) {
            return false;
        }

        $response = json_decode( wp_remote_retrieve_body( $request ) );
        
        if ( isset($response->status) && $response->status !== 'success' && !isset($response->new_version) ) {
            return false;
        }

        return $response;
    }
}