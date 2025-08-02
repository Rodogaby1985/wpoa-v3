<?php
/
 * Plugin Name: Woo Pagos Offline Mejorados
 * Plugin URI: https://tudominio.com/plugins
 * Description: Método de pago offline para WooCommerce con mensajes de WhatsApp formateados correctamente.
 * Version: 1.0.0
 * Author: Tu Nombre
 * Author URI: https://tudominio.com
 * Text Domain: woo-pagos-offline-mejorado
 * Domain Path: /languages
 * WC requires at least: 3.0.0
 * WC tested up to: 8.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// Verificar si WooCommerce está activo
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    return;
}

// Incluir archivos necesarios
require_once plugin_dir_path(__FILE__) . 'includes/class-wc-gateway-offline-mejorado.php';
require_once plugin_dir_path(__FILE__) . 'includes/admin/class-wc-settings-offline-mejorado.php';

// Agregar el método de pago a WooCommerce
function add_offline_mejorado_gateway($methods) {
    $methods[] = 'WC_Gateway_Offline_Mejorado';
    return $methods;
}
add_filter('woocommerce_payment_gateways', 'add_offline_mejorado_gateway');

// Agregar enlace de configuración en la página de plugins
function offline_mejorado_plugin_links($links) {
    $plugin_links = array(
        '<a href="' . admin_url('admin.php?page=wc-settings&tab=checkout&section=offline_mejorado') . '">' . __('Configurar', 'woo-pagos-offline-mejorado') . '</a>'
    );
    return array_merge($plugin_links, $links);
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'offline_mejorado_plugin_links');

// Cargar traducciones
function offline_mejorado_load_textdomain() {
    load_plugin_textdomain('woo-pagos-offline-mejorado', false, dirname(plugin_basename(__FILE__)) . '/languages');
}
add_action('plugins_loaded', 'offline_mejorado_load_textdomain');

// Agregar scripts y estilos de admin
function offline_mejorado_admin_scripts($hook) {
    if ('woocommerce_page_wc-settings' !== $hook) {
        return;
    }
    
    wp_enqueue_style('offline-mejorado-admin-css', plugins_url('assets/css/admin.css', __FILE__), array(), '1.0.0');
    wp_enqueue_script('offline-mejorado-admin-js', plugins_url('assets/js/admin.js', __FILE__), array('jquery'), '1.0.0', true);
}
add_action('admin_enqueue_scripts', 'offline_mejorado_admin_scripts');

// Función para formatear correctamente el mensaje de WhatsApp
function offline_mejorado_format_whatsapp_message($message) {
    // Reemplazar saltos de línea HTML con el formato correcto para WhatsApp
    $message = str_replace('<br>', '%0A', $message);
    $message = str_replace('<br/>', '%0A', $message);
    $message = str_replace('<br />', '%0A', $message);
    
    // Reemplazar espacios múltiples con el formato correcto
    $message = preg_replace('/ {2,}/', '%20%20', $message);
    
    // Asegurar que los caracteres especiales se codifiquen correctamente
    $message = rawurlencode($message);
    
    // Evitar doble codificación de los saltos de línea
    $message = str_replace('%250A', '%0A', $message);
    
    return $message;
}

// Agregar metabox en la página de pedido
function offline_mejorado_add_order_metabox() {
    add_meta_box(
        'wc_offline_mejorado_metabox',
        __('Información de Pago Offline', 'woo-pagos-offline-mejorado'),
        'offline_mejorado_order_metabox_content',
        'shop_order',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'offline_mejorado_add_order_metabox');

// Contenido del metabox
function offline_mejorado_order_metabox_content($post) {
    $order = wc_get_order($post->ID);
    
    if ($order->get_payment_method() !== 'offline_mejorado') {
        echo '<p>' . __('Este pedido no utiliza el método de pago offline mejorado.', 'woo-pagos-offline-mejorado') . '</p>';
        return;
    }
    
    $payment_info = $order->get_meta('_offline_mejorado_payment_info');
    
    if (!empty($payment_info)) {
        echo '<div class="offline-mejorado-info">';
        echo wp_kses_post($payment_info);
        echo '</div>';
    } else {
        echo '<p>' . __('No hay información de pago disponible.', 'woo-pagos-offline-mejorado') . '</p>';
    }
}