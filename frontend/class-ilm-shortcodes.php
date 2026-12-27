<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles frontend shortcodes.
 */
class Shortcodes {

    public function init() {
        add_shortcode( 'ilm_registration_form', array( $this, 'render_registration_form_button' ) );
        add_shortcode( 'ilm_payment_form', array( $this, 'render_payment_form' ) );
    }

    /**
     * Renders the registration download button.
     */
    public function render_registration_form_button( $atts ) {
        $pdf_id = get_option( 'ilm_registration_pdf_id' );
        
        if ( ! $pdf_id ) {
            return '<p>' . __( 'Registration form is currently unavailable.', 'ilm-trip-manager' ) . '</p>';
        }

        $file_url = wp_get_attachment_url( $pdf_id );
        
        if ( ! $file_url ) {
            return '<p>' . __( 'Registration form is currently unavailable.', 'ilm-trip-manager' ) . '</p>';
        }

        ob_start();
        ?>
        <div class="ilm-registration-download">
            <a class="ilm-registration-btn" href="<?php echo esc_url( $file_url ); ?>" download>
                <span class="ilm-btn-text"><?php _e( 'Download Registration Form', 'ilm-trip-manager' ); ?></span>
                <span class="ilm-btn-icon">
                    <svg aria-hidden="true" class="e-font-icon-svg e-fas-download" viewBox="0 0 512 512" xmlns="http://www.w3.org/2000/svg" width="15" height="15" style="fill: white;">
                        <path d="M216 0h80c13.3 0 24 10.7 24 24v168h87.7c17.8 0 26.7 21.5 14.1 34.1L269.7 378.3c-7.5 7.5-19.8 7.5-27.3 0L90.1 226.1c-12.6-12.6-3.7-34.1 14.1-34.1H192V24c0-13.3 10.7-24 24-24zm296 376v112c0 13.3-10.7 24-24 24H24c-13.3 0-24-10.7-24-24V376c0-13.3 10.7-24 24-24h146.7l49 49c20.1 20.1 52.5 20.1 72.6 0l49-49H488c13.3 0 24 10.7 24 24zm-124 88c0-11-9-20-20-20s-20 9-20 20 9 20 20 20 20-9 20-20zm64 0c0-11-9-20-20-20s-20 9-20 20 9 20 20 20 20-9 20-20z"></path>
                    </svg>
                </span>
            </a>
        </div>
        
        <style>
            .ilm-registration-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                background-color: #7a1c2e;
                color: #ffffff;
                padding: 12px 24px;
                border-radius: 50px;
                font-size: 15px;
                font-weight: 500;
                line-height: 1;
                text-decoration: none;
                transition: all 0.3s ease;
                font-family: inherit;
            }
            .ilm-registration-btn:hover {
                opacity: 0.9;
                color: #ffffff;
                background-color: #6a1828;
            }
            .ilm-btn-icon {
                display: flex;
                align-items: center;
            }
        </style>
        <?php
        return ob_get_clean();
    }

    /**
     * Renders the custom payment form (replacing Fluent Forms).
     */
    public function render_payment_form( $atts ) {
        ob_start();
        ?>
        <div class="ilm-payment-form-container">
            <h2 class="ilm-payment-heading"><?php _e( 'Make a Payment', 'ilm-trip-manager' ); ?></h2>
            <form id="ilm-payment-form">
                <?php wp_nonce_field( 'ilm_payment_submit', 'ilm_payment_nonce' ); ?>
                <input type="hidden" name="action" value="ilm_submit_payment">

                <div class="ilm-payment-options">
                    <label class="ilm-payment-card">
                        <input type="radio" name="payment_method" value="online" class="ilm-sr-only" required>
                        <div class="ilm-card-inner">
                            <div class="ilm-card-header">
                                <div class="ilm-stripe-icon">
                                    <img src="https://cdn.simpleicons.org/stripe" alt="Stripe">
                                </div>
                                <div class="ilm-connected-status">&bull; <?php _e( 'Connected', 'ilm-trip-manager' ); ?></div>
                            </div>
                            <div class="ilm-card-body">
                                <p class="ilm-card-desc"><?php _e( 'Make payment for the deposit via the link here', 'ilm-trip-manager' ); ?></p>
                                <div class="ilm-payment-logos">
                                    <img src="https://cdn.simpleicons.org/visa" alt="Visa">
                                    <img src="https://cdn.simpleicons.org/mastercard" alt="Mastercard">
                                    <img src="https://cdn.simpleicons.org/americanexpress" alt="American Express">
                                    <img src="https://cdn.simpleicons.org/discover" alt="Discover">
                                    <img src="https://cdn.simpleicons.org/jcb" alt="JCB">
                                    <img src="<?php echo esc_url( apply_filters( 'ilm_trip_paynow_logo_url', '' ) ); ?>" alt="PayNow" class="ilm-logo-paynow">
                                    <img src="https://cdn.simpleicons.org/applepay" alt="Apple Pay">
                                    <img src="https://cdn.simpleicons.org/googlepay" alt="Google Pay">
                                </div>
                            </div>
                        </div>
                    </label>

                    <label class="ilm-payment-card">
                        <input type="radio" name="payment_method" value="office" class="ilm-sr-only" required>
                        <div class="ilm-card-inner">
                            <div class="ilm-card-header">
                                <div class="ilm-office-icon">$</div>
                                <div class="ilm-connected-status">&bull; <?php _e( 'Connected', 'ilm-trip-manager' ); ?></div>
                            </div>
                            <div class="ilm-card-body">
                                <p class="ilm-card-desc"><?php _e( 'Make payment physically at our Centropod Office', 'ilm-trip-manager' ); ?></p>
                            </div>
                        </div>
                    </label>
                </div>

                <div class="ilm-submit-wrapper">
                    <button type="submit" class="ilm-submit-btn">
                        <?php _e( 'Make a Payment', 'ilm-trip-manager' ); ?>
                    </button>
                    <div class="ilm-payment-message" style="display: none;"></div>
                </div>
            </form>
        </div>

        <style>
            .ilm-payment-form-container {
                max-width: 800px;
                margin: 0;
                font-family: inherit;
            }
            .ilm-payment-heading {
                font-size: 24px;
                font-weight: 700;
                color: #222;
                margin: 0 0 24px 0;
                text-align: left;
            }
            .ilm-payment-options {
                display: flex;
                flex-direction: column;
                gap: 16px;
                margin-bottom: 32px;
            }
            /* Visually hide radio button but keep it accessible */
            .ilm-sr-only {
                position: absolute;
                width: 1px;
                height: 1px;
                padding: 0;
                margin: -1px;
                overflow: hidden;
                clip: rect(0, 0, 0, 0);
                white-space: nowrap;
                border: 0;
            }
            .ilm-payment-card {
                display: block;
                border: 1px solid #e0e0e0;
                border-radius: 12px;
                background: #fff;
                cursor: pointer;
                transition: all 0.2s ease-in-out;
                color: #333;
                position: relative;
            }
            /* Focus state for accessibility */
            .ilm-payment-card:focus-within {
                outline: 2px solid #7A1C2E;
                outline-offset: 2px;
            }
            .ilm-card-inner {
                padding: 24px;
            }
            
            /* Hover & Checked State */
            .ilm-payment-card:hover,
            .ilm-payment-card.is-selected {
                background-color: #7A1C2E;
                border-color: #7A1C2E;
                color: #fff;
            }

            .ilm-card-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 12px;
            }
            
            /* Stripe Icon */
            .ilm-stripe-icon img {
                height: 44px;
                width: auto;
            }

            /* Office Icon */
            .ilm-office-icon {
                background: #0b1c3c;
                color: #fff;
                width: 44px;
                height: 44px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 24px;
                font-weight: 700;
            }

            .ilm-connected-status {
                font-size: 14px;
                font-weight: 600;
                color: #00a67e;
                transition: color 0.2s;
            }
            .ilm-payment-card:hover .ilm-connected-status,
            .ilm-payment-card.is-selected .ilm-connected-status {
                color: #fff;
            }

            .ilm-card-desc {
                margin: 0 0 16px 0;
                font-size: 16px;
                font-weight: 500;
                line-height: 1.4;
            }
            
            /* Default p styling might override color in some themes, force inherit */
            .ilm-payment-card:hover .ilm-card-desc,
            .ilm-payment-card.is-selected .ilm-card-desc {
                color: #fff;
            }

            .ilm-payment-logos {
                display: flex;
                flex-wrap: wrap;
                gap: 16px;
                align-items: center;
            }
            .ilm-payment-logos img {
                height: 20px;
                width: auto;
                object-fit: contain;
            }
            .ilm-payment-logos .ilm-logo-paynow {
                height: 18px;
            }

            /* Submit Button */
            .ilm-submit-btn {
                background-color: #7A1C2E;
                color: #fff;
                border: none;
                border-radius: 24px;
                padding: 14px 32px;
                font-size: 16px;
                font-weight: 600;
                cursor: pointer;
                transition: opacity 0.2s;
                display: inline-block;
            }
            .ilm-submit-btn:hover {
                opacity: 0.9;
            }
            .ilm-submit-btn:disabled {
                opacity: 0.7;
                cursor: not-allowed;
            }
            .ilm-submit-wrapper {
                margin-top: 32px;
            }
            .ilm-payment-message {
                margin-top: 16px;
                font-weight: 600;
                padding: 12px;
                border-radius: 8px;
            }
            
            /* Responsive */
            @media (max-width: 600px) {
                .ilm-card-inner {
                    padding: 20px;
                }
                .ilm-submit-btn {
                    width: 100%;
                }
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var form = document.getElementById('ilm-payment-form');
                if (form) {
                    var cards = form.querySelectorAll('.ilm-payment-card');
                    var radios = form.querySelectorAll('input[type="radio"]');

                    function updateCardStates() {
                        cards.forEach(function(card) {
                            var radio = card.querySelector('input[type="radio"]');
                            if (radio && radio.checked) {
                                card.classList.add('is-selected');
                            } else {
                                card.classList.remove('is-selected');
                            }
                        });
                    }

                    radios.forEach(function(radio) {
                        radio.addEventListener('change', updateCardStates);
                    });

                    // Initialize states on load
                    updateCardStates();

                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        var btn = form.querySelector('button[type="submit"]');
                        var msg = form.querySelector('.ilm-payment-message');
                        
                        btn.disabled = true;
                        btn.innerText = 'Processing...';
                        msg.style.display = 'none';

                        var formData = new FormData(form);

                        fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                if (data.data.redirect) {
                                    msg.innerText = 'Redirecting...';
                                    msg.style.color = '#00a67e';
                                    msg.style.background = '#e6f4ea';
                                    msg.style.display = 'block';
                                    window.location.href = data.data.redirect;
                                } else {
                                    msg.innerText = data.data.message;
                                    msg.style.color = '#00a67e';
                                    msg.style.background = '#e6f4ea';
                                    msg.style.display = 'block';
                                    btn.disabled = false;
                                    btn.innerText = '<?php _e( 'Make a Payment', 'ilm-trip-manager' ); ?>';
                                }
                            } else {
                                msg.innerText = data.data.message;
                                msg.style.color = '#d32f2f';
                                msg.style.background = '#fdecea';
                                msg.style.display = 'block';
                                btn.disabled = false;
                                btn.innerText = '<?php _e( 'Make a Payment', 'ilm-trip-manager' ); ?>';
                            }
                        })
                        .catch(error => {
                            msg.innerText = 'An error occurred. Please try again.';
                            msg.style.color = '#d32f2f';
                            msg.style.background = '#fdecea';
                            msg.style.display = 'block';
                            btn.disabled = false;
                            btn.innerText = '<?php _e( 'Make a Payment', 'ilm-trip-manager' ); ?>';
                        });
                    });
                }
            });
        </script>
        <?php
        return ob_get_clean();
    }
}
