jQuery(document).ready(function($) {
    // Función para probar el formato del mensaje
    $('#offline-mejorado-test-button').on('click', function() {
        var messageText = $('#woocommerce_offline_mejorado_whatsapp_message').val();
        
        // Reemplazar variables de ejemplo
        var exampleReplacements = {
            '{order_id}': '12345',
            '{order_total}': '$150.00',
            '{billing_first_name}': 'Juan',
            '{billing_last_name}': 'Pérez',
            '{payment_method}': 'Pago por WhatsApp',
            '{order_items}': '- 2x Camiseta Premium - $60.00\n- 1x Pantalón Vaquero - $90.00',
            '{shipping_method}': 'Envío Estándar'
        };
        
        // Aplicar reemplazos
        for (var key in exampleReplacements) {
            messageText = messageText.replace(new RegExp(key, 'g'), exampleReplacements[key]);
        }
        
        // Mostrar vista previa
        $('#offline-mejorado-message-preview').text(messageText);
        $('#offline-mejorado-test-result').slideDown();
    });
    
    // Mejorar la experiencia de edición del campo de mensaje
    $('#woocommerce_offline_mejorado_whatsapp_message').on('keydown', function(e) {
        // Permitir tabulaciones en el textarea
        if (e.key === 'Tab') {
            e.preventDefault();
            var start = this.selectionStart;
            var end = this.selectionEnd;
            
            // Establecer texto tabulado
            this.value = this.value.substring(0, start) + "    " + this.value.substring(end);
            
            // Colocar cursor en la posición correcta
            this.selectionStart = this.selectionEnd = start + 4;
        }
    });
});