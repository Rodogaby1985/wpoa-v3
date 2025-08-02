<?php
/
 * Clase principal del método de pago
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class WC_Gateway_Offline_Mejorado extends WC_Payment_Gateway {
    
    /
     * Constructor de la clase
     */
    public function __construct() {
        $this->id                 = 'offline_mejorado';
        $this->icon               = apply_filters('woocommerce_offline_mejorado_icon', plugins_url('../assets/images/whatsapp.png', __FILE__));
        $this->has_fields         = false;
        $this->method_title       = __('Pago Offline Mejorado', 'woo-pagos-offline-mejorado');
        $this->method_description = __('Permite pagos offline con mensajes de WhatsApp formateados correctamente.', 'woo-pagos-offline-mejorado');
        
        // Cargar configuraciones
        $this->init_form_fields();
        $this->init_settings();
        
        // Definir propiedades del usuario
        $this->title              = $this->get_option('title');
        $this->description        = $this->get_option('description');
        $this->instructions       = $this->get_option('instructions');
        $this->enable_for_methods = $this->get_option('enable_for_methods', array());
        $this->enable_for_virtual = $this->get_option('enable_for_virtual', 'yes') === 'yes';
        $this->whatsapp_number    = $this->get_option('whatsapp_number');
        $this->whatsapp_message   = $this->get_option('whatsapp_message');
        $this->button_text        = $this->get_option('button_text', __('Enviar mensaje por WhatsApp', 'woo-pagos-offline-mejorado'));
        
        // Acciones
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
        add_action('woocommerce_thankyou_' . $this->id, array($this, 'thankyou_page'));
        add_action('woocommerce_email_before_order_table', array($this, 'email_instructions'), 10, 3);
    }
    
    /
     * Inicializar campos del formulario de configuración
     */
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title'       => __('Habilitar/Deshabilitar', 'woo-pagos-offline-mejorado'),
                'type'        => 'checkbox',
                'label'       => __('Habilitar Pago Offline Mejorado', 'woo-pagos-offline-mejorado'),
                'default'     => 'no'
            ),
            'title' => array(
                'title'       => __('Título', 'woo-pagos-offline-mejorado'),
                'type'        => 'text',
                'description' => __('Esto controla el título que el usuario ve durante el pago.', 'woo-pagos-offline-mejorado'),
                'default'     => __('Pago por WhatsApp', 'woo-pagos-offline-mejorado'),
                'desc_tip'    => true,
            ),
            'description' => array(
                'title'       => __('Descripción', 'woo-pagos-offline-mejorado'),
                'type'        => 'textarea',
                'description' => __('Descripción del método de pago que verá el cliente en la página de pago.', 'woo-pagos-offline-mejorado'),
                'default'     => __('Realiza tu pago directamente a través de WhatsApp. Te enviaremos los detalles del pedido y las instrucciones de pago.', 'woo-pagos-offline-mejorado'),
                'desc_tip'    => true,
            ),
            'instructions' => array(
                'title'       => __('Instrucciones', 'woo-pagos-offline-mejorado'),
                'type'        => 'textarea',
                'description' => __('Instrucciones que se añadirán a la página de agradecimiento y correos electrónicos.', 'woo-pagos-offline-mejorado'),
                'default'     => __('Haz clic en el botón de WhatsApp para contactarnos y completar tu pago.', 'woo-pagos-offline-mejorado'),
                'desc_tip'    => true,
            ),
            'whatsapp_number' => array(
                'title'       => __('Número de WhatsApp', 'woo-pagos-offline-mejorado'),
                'type'        => 'text',
                'description' => __('Ingresa tu número de WhatsApp con código de país (sin espacios ni símbolos). Ejemplo: 5491112345678', 'woo-pagos-offline-mejorado'),
                'default'     => '',
                'desc_tip'    => true,
            ),
            'whatsapp_message' => array(
                'title'       => __('Mensaje de WhatsApp', 'woo-pagos-offline-mejorado'),
                'type'        => 'textarea',
                'description' => __('Mensaje que se enviará por WhatsApp. Puedes usar las siguientes variables: {order_id}, {order_total}, {billing_first_name}, {billing_last_name}, {payment_method}, {order_items}, {shipping_method}', 'woo-pagos-offline-mejorado'),
                'default'     => __("Hola, soy {billing_first_name} {billing_last_name}.\n\nQuiero confirmar mi pedido #{order_id} por un total de {order_total}.\n\nMi pedido incluye:\n{order_items}\n\nMétodo de envío: {shipping_method}\n\nEspero su confirmación para realizar el pago. ¡Gracias!", 'woo-pagos-offline-mejorado'),
                'css'         => 'height: 200px;',
            ),
            'button_text' => array(
                'title'       => __('Texto del botón', 'woo-pagos-offline-mejorado'),
                'type'        => 'text',
                'description' => __('Texto que se mostrará en el botón de WhatsApp.', 'woo-pagos-offline-mejorado'),
                'default'     => __('Enviar mensaje por WhatsApp', 'woo-pagos-offline-mejorado'),
                'desc_tip'    => true,
            ),
            'enable_for_virtual' => array(
                'title'       => __('Aceptar para pedidos virtuales', 'woo-pagos-offline-mejorado'),
                'type'        => 'checkbox',
                'label'       => __('Aceptar este método de pago para pedidos virtuales', 'woo-pagos-offline-mejorado'),
                'default'     => 'yes'
            ),
        );
    }
    
    /
     * Verificar si este gateway está disponible para su uso
     */
    public function is_available() {
        $order = null;
        
        if (WC()->cart && 0 < WC()->cart->get_cart_contents_count()) {
            $order_id = absint(get_query_var('order-pay'));
            
            if (0 < $order_id) {
                $order = wc_get_order($order_id);
            }
            
            // Solo disponible para pedidos virtuales si está habilitado
            if (!$this->enable_for_virtual && WC()->cart->needs_shipping()) {
                return false;
            }
        }
        
        return parent::is_available();
    }
    
    /
     * Procesar el pago
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        
        // Marcar como pendiente de pago
        $order->update_status('on-hold', __('Esperando confirmación de pago por WhatsApp.', 'woo-pagos-offline-mejorado'));
        
        // Reducir niveles de stock
        wc_reduce_stock_levels($order_id);
        
        // Vaciar carrito
        WC()->cart->empty_cart();
        
        // Guardar información de pago en metadatos
        $payment_info = $this->get_payment_info_html($order);
        $order->update_meta_data('_offline_mejorado_payment_info', $payment_info);
        $order->save();
        
        // Retornar a la página de agradecimiento
        return array(
            'result'   => 'success',
            'redirect' => $this->get_return_url($order)
        );
    }
    
    /
     * Mostrar información en la página de agradecimiento
     */
    public function thankyou_page($order_id) {
        $order = wc_get_order($order_id);
        
        if ($order->get_payment_method() !== $this->id) {
            return;
        }
        
        if ($this->instructions) {
            echo wp_kses_post(wpautop(wptexturize($this->instructions)));
        }
        
        $whatsapp_link = $this->get_whatsapp_link($order);
        
        echo '<div class="wc-offline-mejorado-whatsapp">';
        echo '<a href="' . esc_url($whatsapp_link) . '" class="button wc-offline-mejorado-button" target="_blank">';
        echo '<img src="' . esc_url(plugins_url('../assets/images/whatsapp-icon.png', __FILE__)) . '" alt="WhatsApp" /> ';
        echo esc_html($this->button_text);
        echo '</a>';
        echo '</div>';
    }
    
    /
     * Añadir instrucciones a los correos electrónicos
     */
    public function email_instructions($order, $sent_to_admin, $plain_text = false) {
        if ($sent_to_admin || $order->get_payment_method() !== $this->id || $order->has_status('completed')) {
            return;
        }
        
        if ($this->instructions) {
            echo wp_kses_post(wpautop(wptexturize($this->instructions)) . PHP_EOL);
        }
    }
    
    /
     * Generar enlace de WhatsApp con mensaje formateado
     */
    public function get_whatsapp_link($order) {
        $message = $this->prepare_whatsapp_message($order);
        $formatted_message = offline_mejorado_format_whatsapp_message($message);
        
        return 'https://api.whatsapp.com/send?phone=' . $this->whatsapp_number . '&text=' . $formatted_message;
    }
    
    /
     * Preparar mensaje de WhatsApp con variables reemplazadas
     */
    public function prepare_whatsapp_message($order) {
        $message = $this->whatsapp_message;
        
        // Obtener datos del pedido
        $order_id = $order->get_id();
        $order_total = $order->get_formatted_order_total();
        $first_name = $order->get_billing_first_name();
        $last_name = $order->get_billing_last_name();
        $payment_method = $order->get_payment_method_title();
        $shipping_method = $order->get_shipping_method();
        
        // Preparar lista de productos
        $items_text = '';
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            $qty = $item->get_quantity();
            $total = $order->get_formatted_line_subtotal($item);
            
            $items_text .= "- {$qty}x {$item->get_name()} - {$total}\n";
        }
        
        // Reemplazar variables en el mensaje
        $replacements = array(
            '{order_id}' => $order_id,
            '{order_total}' => $order_total,
            '{billing_first_name}' => $first_name,
            '{billing_last_name}' => $last_name,
            '{payment_method}' => $payment_method,
            '{order_items}' => $items_text,
            '{shipping_method}' => $shipping_method,
        );
        
        foreach ($replacements as $key => $value) {
            $message = str_replace($key, $value, $message);
        }
        
        return $message;
    }
    
    /
     * Obtener HTML con información de pago para metabox
     */
    private function get_payment_info_html($order) {
        $html = '<h4>' . __('Información de Pago', 'woo-pagos-offline-mejorado') . '</h4>';
        $html .= '<p><strong>' . __('Número de WhatsApp:', 'woo-pagos-offline-mejorado') . '</strong> ' . $this->whatsapp_number . '</p>';
        
        $message = $this->prepare_whatsapp_message($order);
        $html .= '<p><strong>' . __('Mensaje:', 'woo-pagos-offline-mejorado') . '</strong></p>';
        $html .= '<pre>' . esc_html($message) . '</pre>';
        
        $whatsapp_link = $this->get_whatsapp_link($order);
        $html .= '<p><a href="' . esc_url($whatsapp_link) . '" class="button" target="_blank">' . __('Abrir WhatsApp', 'woo-pagos-offline-mejorado') . '</a></p>';
        
        return $html;
    }
}