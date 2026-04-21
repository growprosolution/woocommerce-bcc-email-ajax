<?php
/*
Plugin Name: WooCommerce BCC Email Notifications by Status with AJAX
Plugin URI: https://www.menslaveAI.com
Description: Add BCC to WooCommerce order notifications for different statuses and manage email addresses in WooCommerce > Settings > Emails with AJAX.
Version: 2.7
Author: PeterGPT
Author URI: https://www.menslaveAI.com
License: Beta2
*/

// Add BCC email field and custom buttons to specific email settings under the 'Recipient(s)' section
function wc_bcc_email_notifications_add_bcc_field( $email ) {
    $bcc_field_key = 'wc_bcc_email_' . $email->id;
    $bcc_value = get_option( $bcc_field_key, '' ); // Get saved BCC emails
    
    // Only add the BCC field if the email notification has a 'Recipient(s)' field
    if ( isset( $email->recipient ) ) {
        echo '<div style="display:flex; flex-direction:row; width:60%; align-items: flex-start; justify-content: space-between;"><div><label><strong>' . __( 'BCC Email Addresses', 'woocommerce-bcc' ) . '</strong></label></div>';
        
        // BCC email textarea
        echo '<div><textarea id="' . esc_attr( $bcc_field_key ) . '" name="' . esc_attr( $bcc_field_key ) . '" style="width:100%;">' . esc_textarea( $bcc_value ) . '</textarea>';
        echo '<span class="description">' . __( 'Enter comma-separated email addresses to BCC for this email notification.', 'woocommerce-bcc' ) . '</span></div>';
        
        // Custom save and test buttons using AJAX
        echo '<div>';
        echo '<button type="button" class="button-secondary wc-bcc-save-button" style="margin-right:10px;" data-email-id="' . esc_attr( $email->id ) . '" data-bcc-field-key="' . esc_attr( $bcc_field_key ) . '">' . __( 'Save BCC Emails', 'woocommerce-bcc' ) . '</button>';
        echo '<button type="button" class="button-secondary wc-bcc-test-button" data-email-id="' . esc_attr( $email->id ) . '" data-recipient-email="' . esc_attr( $email->recipient ) . '" data-bcc-field-key="' . esc_attr( $bcc_field_key ) . '">' . __( 'Test', 'woocommerce-bcc' ) . '</button>';
        echo '</div></div>';
        
        // Add a placeholder for displaying the AJAX save result
        echo '<div id="wc-bcc-save-result-' . esc_attr( $email->id ) . '"></div>';
    }
}

// Enqueue the required AJAX script (inline JavaScript)
function wc_bcc_enqueue_inline_ajax_script() {
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // Save BCC emails
        $('.wc-bcc-save-button').on('click', function() {
            var emailId = $(this).data('email-id');
            var bccFieldKey = $(this).data('bcc-field-key');
            var bccEmails = $('#' + bccFieldKey).val();

            var data = {
                action: 'wc_bcc_save_bcc',
                email_id: emailId,
                bcc_emails: bccEmails,
                nonce: '<?php echo wp_create_nonce( "wc_bcc_ajax_nonce" ); ?>'
            };

            // AJAX request to save the BCC emails
            $.post('<?php echo admin_url( 'admin-ajax.php' ); ?>', data, function(response) {
                if (response.success) {
                    $('#wc-bcc-save-result-' + emailId).html('<div class="notice notice-success is-dismissible"><p>' + response.data + '</p></div>');
                } else {
                    $('#wc-bcc-save-result-' + emailId).html('<div class="notice notice-error is-dismissible"><p>' + response.data + '</p></div>');
                }
            });
        });

        // Test email sending
        $('.wc-bcc-test-button').on('click', function() {
            var emailId = $(this).data('email-id');
            var recipientEmail = $(this).data('recipient-email');
            var bccFieldKey = $(this).data('bcc-field-key');
            var bccEmails = $('#' + bccFieldKey).val();

            var data = {
                action: 'wc_bcc_send_test_email',
                email_id: emailId,
                recipient_email: recipientEmail,
                bcc_emails: bccEmails,
                nonce: '<?php echo wp_create_nonce( "wc_bcc_ajax_nonce" ); ?>'
            };

            // AJAX request to send the test email
            $.post('<?php echo admin_url( 'admin-ajax.php' ); ?>', data, function(response) {

                if (response.success) {
                    alert(response.data); // Show success message in alert
                } else {
                    alert(response.data); // Show error message in alert
                }
            });
        });
    });
    </script>
    <?php
}
add_action( 'admin_footer', 'wc_bcc_enqueue_inline_ajax_script' );

// Handle AJAX request to save BCC emails
function wc_bcc_save_bcc_via_ajax() {
    check_ajax_referer( 'wc_bcc_ajax_nonce', 'nonce' );

    if ( isset( $_POST['email_id'] ) && isset( $_POST['bcc_emails'] ) ) {
        $email_id = sanitize_text_field( $_POST['email_id'] );
        $bcc_emails = sanitize_textarea_field( $_POST['bcc_emails'] );
        
        // Update the BCC email option
        $bcc_field_key = 'wc_bcc_email_' . $email_id;
        update_option( $bcc_field_key, wc_clean( wp_unslash( $bcc_emails ) ) );

        wp_send_json_success( __( 'BCC emails saved successfully.', 'woocommerce-bcc' ) );
    } else {
        wp_send_json_error( __( 'Failed to save BCC emails.', 'woocommerce-bcc' ) );
    }

    wp_die();
}
add_action( 'wp_ajax_wc_bcc_save_bcc', 'wc_bcc_save_bcc_via_ajax' );

// Handle AJAX request to send a test email to BCC recipients and show the full script
function wc_bcc_send_test_email_via_ajax() {
    check_ajax_referer( 'wc_bcc_ajax_nonce', 'nonce' );

    if ( isset( $_POST['bcc_emails'] ) && isset( $_POST['recipient_email'] ) ) {
        $recipient_email = sanitize_text_field( $_POST['recipient_email'] );
        $bcc_emails = sanitize_textarea_field( $_POST['bcc_emails'] );

        if ( ! empty( $recipient_email ) && ! empty( $bcc_emails ) ) {
            // Prepare the email-sending script
            $to = $recipient_email; // Use the current recipient email
            $bcc_array = explode( ',', $bcc_emails ); // Split BCC emails by comma
            $subject = 'Test Email';
            $message = 'This is a test email to BCC recipients.';
            $headers = array('Content-Type: text/html; charset=UTF-8');

            // Add BCC headers
            foreach ( $bcc_array as $bcc_email ) {
                $headers[] = 'Bcc: ' . trim( $bcc_email );
            }

            // Send the test email
            if ( wp_mail( $to, $subject, $message, $headers ) ) {
                wp_send_json_success( 'Test email sent successfully to ' . $to . ' and BCC: ' . implode( ', ', $bcc_array ) );
            } else {
                wp_send_json_error( 'Test email failed to send.' );
            }
        } else {
            wp_send_json_error( __( 'No recipient or BCC emails provided.', 'woocommerce-bcc' ) );
        }
    } else {
        wp_send_json_error( __( 'Failed to send test email.', 'woocommerce-bcc' ) );
    }

    wp_die();
}
add_action( 'wp_ajax_wc_bcc_send_test_email', 'wc_bcc_send_test_email_via_ajax' );

// Add BCC email addresses to WooCommerce email headers
function wc_bcc_add_bcc_to_email_headers( $headers, $email_id, $order ) {
    // Fetch the original recipients
    $original_recipient = $order->get_billing_email();

    // Fetch BCC email list
    $bcc_emails = get_option( 'wc_bcc_email_' . $email_id, '' );

    // Append BCC emails if they exist
    if ( ! empty( $bcc_emails ) ) {
        $bcc_array = explode( ',', $bcc_emails );
        foreach ( $bcc_array as $bcc_email ) {
            $headers .= 'Bcc: ' . trim( $bcc_email ) . "\r\n";
        }
    }

    return $headers;
}
add_filter( 'woocommerce_email_headers', 'wc_bcc_add_bcc_to_email_headers', 10, 3 );

// Hook into WooCommerce's email settings
add_action( 'woocommerce_email_settings_before', 'wc_bcc_email_notifications_add_bcc_field' );
