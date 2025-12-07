<?php
/**
 * Class: dev_gustabe_My_Plugin_License_Manager_by_b
 * * คลาสหลักที่ควบคุม Logic การจัดการ License Key ทั้งหมด (API, Storage, Grace Period)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class dev_gustabe_My_Plugin_License_Manager_by_b {

    /**
     * กำหนดช่วงเวลาผ่อนผัน (Grace Period) เป็น 5 วัน (หน่วยเป็นวินาที)
     */
    const DEV_GUSTABE_GRACE_PERIOD_BY_B = 5 * DAY_IN_SECONDS; 
    
    // Key สำหรับบันทึก Timestamp ที่เริ่ม Grace Period
    const DEV_GUSTABE_GRACE_START_KEY_BY_B = 'grace_period_start';
    
    // Key สำหรับบันทึกวันหมดอายุที่ได้รับจาก API
    const DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B = 'expiry_date'; 
    
    // Key สำหรับใช้ในโค้ดส่วนอื่นๆ (เรียกใช้จากภายนอก Class นี้ได้)
    const LICENSE_OPTION_KEY = dev_gustabe_Storage_Handler_by_b::DEV_GUSTABE_LICENSE_OPTION_KEY_BY_B;
    const LICENSE_TRANSIENT_KEY = dev_gustabe_Storage_Handler_by_b::DEV_GUSTABE_VALIDATION_TRANSIENT_KEY_BY_B;


    private dev_gustabe_API_Client_by_b $api_client;
    private dev_gustabe_Storage_Handler_by_b $storage;
    private dev_gustabe_Error_Handler_by_b $error_handler;

    public function __construct( 
        dev_gustabe_API_Client_by_b $api_client, 
        dev_gustabe_Storage_Handler_by_b $storage,
        dev_gustabe_Error_Handler_by_b $error_handler
    ) {
        // ใช้ Dependency Injection (DI) เพื่อรับ Service ต่างๆ เข้ามา
        $this->api_client = $api_client;
        $this->storage = $storage;
        $this->error_handler = $error_handler;
    }

    // ----------------------------------------------------
    // 1. Activation Logic
    // ----------------------------------------------------

    /**
     * เปิดใช้งาน License Key โดยเรียก API
     */
    public function dev_gustabe_activate_license_by_b( $license_key ) {

        $domain = get_site_url();
        $product_slug = DEV_GUSTABE_PLUGIN_SLUG_BY_B; 

        // 1. เรียก API เพื่อ Activate
        $response = $this->api_client->activate( $license_key, $domain, $product_slug );

        if ( is_wp_error( $response ) ) {
            die('FLAG 7A: API Error Received. Message: ' . $response->get_error_message());
            
            $error_msg = $this->error_handler->dev_gustabe_format_wp_error_by_b( $response );
            $this->error_handler->dev_gustabe_add_admin_notice_by_b( 'activation_fail', $error_msg, 'error' );
            return $response;
        }

        // 2. บันทึกข้อมูลที่ได้รับ
        $data_to_save = [
            'is_active'          => true,
            'key'                => $license_key,
            'domain'             => $domain,
            'last_validation'    => time(), 
            self::DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B => $response[ self::DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B ] ?? 'lifetime', // วันหมดอายุ
        ];
        
        $this->storage->dev_gustabe_save_license_data_by_b( $data_to_save );
        $this->storage->dev_gustabe_set_validation_transient_by_b( 12 * HOUR_IN_SECONDS ); // ตั้ง Transient 12 ชม.
        
        $this->error_handler->dev_gustabe_add_admin_notice_by_b( 'activation_success', 
                                                                 __( 'เปิดใช้งาน License Key สำเร็จ!', 'dev-gustabe-pro-plugin-by-b' ), 
                                                                 'success' );

        return true;
    }

    // ----------------------------------------------------
    // 2. Deactivation Logic
    // ----------------------------------------------------

    /**
     * ยกเลิกการใช้งาน License Key
     */
    public function dev_gustabe_deactivate_license_by_b() {
        $data = $this->storage->dev_gustabe_get_license_data_by_b();
        $license_key = $data['key'] ?? '';

        if ( empty( $license_key ) ) {
            $this->storage->dev_gustabe_delete_license_data_by_b();
            return true;
        }

        $domain = get_site_url();
        $response = $this->api_client->deactivate( $license_key, $domain );
        
        // ลบข้อมูลในเครื่องเสมอ
        $this->storage->dev_gustabe_delete_license_data_by_b();
        $this->storage->dev_gustabe_delete_validation_transient_by_b();
        
        if ( is_wp_error( $response ) ) {
            $this->error_handler->dev_gustabe_log_error_by_b( 
                sprintf( 'Deactivation API Failed for key %s: %s', $license_key, $response->get_error_message() ) 
            );
            $this->error_handler->dev_gustabe_add_admin_notice_by_b( 'deactivation_api_fail', 
                                                                     __( 'เกิดข้อผิดพลาดในการติดต่อเซิร์ฟเวอร์ แต่ License ถูกยกเลิกในเว็บไซต์นี้แล้ว', 'dev-gustabe-pro-plugin-by-b' ), 
                                                                     'warning' );
        } else {
             $this->error_handler->dev_gustabe_add_admin_notice_by_b( 'deactivation_success', 
                                                                      __( 'ยกเลิกการใช้งาน License Key สำเร็จ', 'dev-gustabe-pro-plugin-by-b' ), 
                                                                      'success' );
        }

        return true;
    }

    // ----------------------------------------------------
    // 3. Validation Logic (Heartbeat Check)
    // ----------------------------------------------------

    /**
     * ตรวจสอบสถานะ License กับเซิร์ฟเวอร์ภายนอก (ผ่าน WP Cron Hook)
     */
    public function dev_gustabe_validate_license_check_by_b() {
        
        $current_data = $this->storage->dev_gustabe_get_license_data_by_b();
        $license_key  = $current_data['key'] ?? '';
        
        // 1. ถ้า Key ยังไม่ถูก Active หรือยังไม่ถึงเวลาตรวจสอบ (Transient ยังมีผล) ให้หยุด
        if ( ! $this->storage->dev_gustabe_is_active_in_local_by_b() || ! $this->storage->dev_gustabe_is_validation_check_needed_by_b() ) {
            return true;
        }

        // 2. เรียก API Validation
        $response = $this->api_client->validate( $license_key, get_site_url() );

        if ( is_wp_error( $response ) ) {
            // **API Call FAILED (เซิร์ฟเวอร์ล่ม/ติดต่อไม่ได้) -> เข้าสู่ Grace Period**
            return $this->dev_gustabe_handle_api_failure_by_b( $current_data, $response );
        }

        // **API Call SUCCESS (ได้รับสถานะกลับมา)**
        $this->dev_gustabe_handle_api_success_by_b( $response, $current_data );
        return true;
    }
    
    // ----------------------------------------------------
    // 4. Grace Period & Status Handlers
    // ----------------------------------------------------
    
    /**
     * จัดการเมื่อการเรียก API Validation ล้มเหลว (Grace Period Logic)
     */
    private function dev_gustabe_handle_api_failure_by_b( $current_data, WP_Error $error ) {
        
        $grace_start = $current_data[ self::DEV_GUSTABE_GRACE_START_KEY_BY_B ] ?? 0;

        if ( $grace_start === 0 ) {
            // ความล้มเหลวครั้งแรก: เริ่ม Grace Period
            $current_data[ self::DEV_GUSTABE_GRACE_START_KEY_BY_B ] = time();
            $this->storage->dev_gustabe_save_license_data_by_b( $current_data );
            $this->error_handler->dev_gustabe_log_error_by_b( 'API failed, starting Grace Period.' );
            
            // ตั้ง Transient สั้นๆ (1 ชม.) เพื่อให้ลองตรวจสอบใหม่เร็วขึ้นใน Grace Period
            $this->storage->dev_gustabe_set_validation_transient_by_b( HOUR_IN_SECONDS ); 
            return $error;
        }

        $elapsed_time = time() - $grace_start;

        if ( $elapsed_time > self::DEV_GUSTABE_GRACE_PERIOD_BY_B ) {
            // เกิน Grace Period (5 วัน): ล็อกฟีเจอร์
            $this->dev_gustabe_force_deactivate_local_by_b( 
                __( 'License ถูกระงับ: ไม่สามารถติดต่อเซิร์ฟเวอร์ตรวจสอบสิทธิ์ได้เกิน 5 วัน', 'dev-gustabe-pro-plugin-by-b' ) 
            );
            return new WP_Error( 'grace_expired', 'Grace Period expired.' );
        }

        // ยังอยู่ใน Grace Period
        $this->storage->dev_gustabe_set_validation_transient_by_b( HOUR_IN_SECONDS ); 
        return $error;
    }

    /**
     * จัดการเมื่อการเรียก API Validation สำเร็จ
     */
    private function dev_gustabe_handle_api_success_by_b( $response, $current_data ) {
        
        if ( ( $response['status'] ?? 'invalid' ) === 'valid' ) {
            // 1. License ถูกต้อง: รีเซ็ต Grace Period
            unset( $current_data[ self::DEV_GUSTABE_GRACE_START_KEY_BY_B ] ); 
            $current_data['is_active'] = true;
            $current_data['last_validation'] = time();
            $current_data[ self::DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B ] = $response[ self::DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B ] ?? $current_data[ self::DEV_GUSTABE_EXPIRY_DATE_KEY_BY_B ] ?? 'lifetime';
            $this->storage->dev_gustabe_save_license_data_by_b( $current_data );
            $this->storage->dev_gustabe_set_validation_transient_by_b( 12 * HOUR_IN_SECONDS ); // ตั้ง Transient 12 ชม.
        } else {
            // 2. License ไม่ถูกต้อง/หมดอายุ: ล็อกฟีเจอร์ทันที
            $message = $response['message'] ?? __( 'License Key ไม่ถูกต้อง, ถูกเพิกถอน หรือหมดอายุ', 'dev-gustabe-pro-plugin-by-b' );
            $this->dev_gustabe_force_deactivate_local_by_b( $message );
        }
    }
    
    /**
     * บังคับปิดการใช้งาน License ในเครื่อง (เมื่อหมดอายุ/ถูกเพิกถอน/Grace Expired)
     */
    private function dev_gustabe_force_deactivate_local_by_b( $message ) {
        $current_data = $this->storage->dev_gustabe_get_license_data_by_b();
        
        $current_data['is_active'] = false;
        $current_data['error_message'] = $message;
        unset( $current_data[ self::DEV_GUSTABE_GRACE_START_KEY_BY_B ] );
        
        $this->storage->dev_gustabe_save_license_data_by_b( $current_data );
        $this->storage->dev_gustabe_delete_validation_transient_by_b();
        
        $this->error_handler->dev_gustabe_add_admin_notice_by_b( 'license_forced_deactivated', $message, 'error' );
    }

    // ----------------------------------------------------
    // 5. Public Accessors (สำหรับใช้ในส่วนอื่น)
    // ----------------------------------------------------

    /**
     * เมธอดสาธารณะสำหรับส่วนอื่นๆ ของปลั๊กอินเพื่อตรวจสอบว่าฟีเจอร์ Pro ควรทำงานหรือไม่
     */
    public function dev_gustabe_is_pro_feature_active_by_b() {
        return $this->storage->dev_gustabe_is_active_in_local_by_b();
    }
    
    /**
     * ดึงข้อมูล License Status เพื่อแสดงในหน้า Admin
     */
    public function dev_gustabe_get_status_for_admin_by_b() {
        return $this->storage->dev_gustabe_get_license_data_by_b();
    }

    /**
     * ตั้งเวลา Cron Job (ถูกเรียกใช้เมื่อปลั๊กอินถูกเปิดใช้งาน)
     */
    public function schedule_validation() {
        // ... (Logic ถูกย้ายไปที่ dev_gustabe_class-activator_by_b.php)
    }
}