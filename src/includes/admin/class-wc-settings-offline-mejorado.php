<?php
/
 * Clase para configuraciones adicionales del admin
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class WC_Settings_Offline_Mejorado {
    
    /
     * Constructor
     */
    public function __construct() {
        // Agregar pestaña de ayuda
        add_action('admin_head', array($this, 'add_help_tab'));
        
        // Agregar campos personalizados en la configuración
        add_filter('woocommerce_gateway_offline_mejorado_settings', array($this, 'add_custom_settings'));
    }
    
    /
     * Agregar pestaña de ayuda en la configuración
     */
    public function add_help_tab() {
        $screen = get_current_screen();
        
        // Solo agregar en la página de configuración del método de pago
        if (!$screen || $screen->id !== 'woocommerce_page_wc-settings') {
            return;
        }
        
        // Verificar si estamos en la sección correcta
        if (!isset($_GET['section']) || $_GET['section'] !== 'offline_mejorado') {
            return;
        }
        
        $screen->add_help_tab(array(
            'id'      => 'wc_offline_mejorado_help',
            'title'   => __('Ayuda con Pagos Offline', 'woo-pagos-offline-mejorado'),
            'content' => $this->get_help_content(),
        ));
    }
    
    /
     * Contenido de la pestaña de ayuda
     */
    private function get_help_content() {
        $content = '<h2>' . __('Ayuda con Pagos Offline Mejorados', 'woo-pagos-offline-mejorado') . '</h2>';
        
        $content .= '<h3>' . __('Variables disponibles', 'woo-pagos-offline-mejorado') . '</h3>';
        $content .= '<ul>';
        $content .= '<li><code>{order_id}</code> - ' . __('ID del pedido', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{order_total}</code> - ' . __('Total del pedido', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{billing_first_name}</code> - ' . __('Nombre del cliente', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{billing_last_name}</code> - ' . __('Apellido del cliente', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{payment_method}</code> - ' . __('Método de pago', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{order_items}</code> - ' . __('Lista de productos', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '<li><code>{shipping_method}</code> - ' . __('Método de envío', 'woo-pagos-offline-mejorado') . '</li>';
        $content .= '</ul>';
        
        $content .= '<h3>' . __('Formato del mensaje', 'woo-pagos-offline-mejorado') . '</h3>';
        $content .= '<p>' . __('Para agregar saltos de línea en tu mensaje, simplemente usa la tecla Enter en el campo de texto. El plugin se encargará de formatear correctamente el mensaje para WhatsApp.', 'woo-pagos-offline-mejorado') . '</p>';
        
        $content .= '<h3>' . __('Ejemplo de mensaje', 'woo-pagos-offline-mejorado') . '</h3>';
        $content .= '<pre>';
        $content .= __("Hola, soy {billing_first_name} {billing_last_name}.\n\nQuiero confirmar mi pedido #{order_id} por un total de {order_total}.\n\nMi pedido incluye:\n{order_items}\n\nMétodo de envío: {shipping_method}\n\nEspero su confirmación para realizar el pago. ¡Gracias!", 'woo-pagos-offline-mejorado');
        $content .= '</pre>';
        
        return $content;
    }
    
    /
     * Agregar campos personalizados a la configuración
     */
    public function add_custom_settings($settings) {
        // Agregar campo de prueba de mensaje
        $test_field = array(
            'title'       => __('Probar mensaje', 'woo-pagos-offline-mejorado'),
            'type'        => 'title',
            'description' => '<div class="offline-mejorado-test-message">
                <button type="button" class="button" id="offline-mejorado-test-button">' . __('Probar formato del mensaje', 'woo-pagos-offline-mejorado') . '</button>
                <div id="offline-mejorado-test-result" style="display:none;margin-top:10px;padding:10px;border:1px solid #ddd;background:#f9f9f9;">
                    <h4>' . __('Vista previa del mensaje', 'woo-pagos-offline-mejorado') . '</h4>
                    <pre id="offline-mejorado-message-preview"></pre>
                </div>
            </div>',
        );
        
        // Insertar después del campo de mensaje
        $new_settings = array();
        foreach ($settings as $setting) {
            $new_settings[] = $setting;
            if (isset($setting['id']) && $setting['id'] === 'whatsapp_message') {
                $new_settings[] = $test_field;
            }
        }
        
        return $new_settings;
    }
}

// Inicializar la clase
new WC_Settings_Offline_Mejorado();