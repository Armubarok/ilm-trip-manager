<?php
namespace IlmTours\TripManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the Frontend Gallery Renderer.
 */
class Gallery {

    public function init() {
        add_shortcode( 'ilm_homepage_gallery', array( $this, 'render_gallery' ) );
    }

    public function render_gallery( $atts ) {
        $image_ids = get_option( 'ilm_homepage_gallery_images', array() );

        if ( empty( $image_ids ) ) {
            return '';
        }

        ob_start();
        ?>
        <div class="ilm-gallery" id="ilm-gallery-wrapper">
            <div class="ilm-gallery__container">
                <?php foreach ( $image_ids as $id ) : 
                    $image_src = wp_get_attachment_image_src( $id, 'full' );
                    if ( $image_src ) {
                        $url = $image_src[0];
                        $width = $image_src[1];
                        $height = $image_src[2];
                        // If it uses lightbox, we wrap with <a>
                        // The prompt mentioned: "If the current gallery opens images in Elementor's lightbox, preserve equivalent image-click/lightbox behavior... The gallery data itself must belong to the ILM Tours plugin."
                        // Elementor's lightbox is triggered automatically if the link points to the media file and data-elementor-open-lightbox is present, 
                        // or we can just render the 'a' tag to the image.
                        ?>
                        <a href="<?php echo esc_url( $url ); ?>" class="ilm-gallery__item" data-elementor-open-lightbox="yes" data-elementor-lightbox-slideshow="ilm-gallery">
                            <div class="ilm-gallery__image" data-width="<?php echo esc_attr( $width ); ?>" data-height="<?php echo esc_attr( $height ); ?>" style="background-image: url('<?php echo esc_url( $url ); ?>');"></div>
                        </a>
                        <?php 
                    }
                endforeach; ?>
            </div>
            <!-- Navigation Buttons will be injected by JS or we can hardcode them here to ensure they exist immediately -->
            <div class="gallery-nav-btn nav-left"></div>
            <div class="gallery-nav-btn nav-right"></div>
        </div>

        <style>
        .ilm-gallery {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100% !important;
        }

        .ilm-gallery__container {
            display: flex !important;
            flex-direction: column !important;
            flex-wrap: wrap !important;
            align-content: flex-start !important;

            height: 500px !important;

            row-gap: 10px !important;
            column-gap: 10px !important;

            overflow-x: auto !important;
            overflow-y: hidden !important;

            padding: 0 !important;

            scroll-behavior: smooth;
            width: 100%;

            scrollbar-width: none;
            -ms-overflow-style: none;
            
            /* Required for mouse drag cursor */
            cursor: grab;
        }

        .ilm-gallery__container:active {
            cursor: grabbing;
        }

        .ilm-gallery__container::-webkit-scrollbar {
            display: none;
        }

        .ilm-gallery__item {
            position: relative !important;
            transform: none !important;
            top: auto !important;
            left: auto !important;
            margin: 0 !important;
            display: block !important;
            flex-shrink: 0 !important;

            height: calc((500px - 10px) / 2) !important;
            width: auto !important;
            text-decoration: none;
            border-radius: 10px !important;
            overflow: hidden !important;
        }

        .ilm-gallery__image {
            width: 100% !important;
            height: 100% !important;
            background-size: cover !important;
            background-position: center !important;
            /* Prevent image dragging natively to allow custom drag scroll */
            pointer-events: none;
        }

        .ilm-gallery .gallery-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);

            width: 45px;
            height: 45px;

            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(4px);

            border: 1px solid rgba(0, 0, 0, 0.1);
            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            cursor: pointer;
            z-index: 10;

            box-shadow: 0 4px 12px rgba(0,0,0,0.15);

            transition: opacity 0.3s ease, visibility 0.3s ease;

            opacity: 0;
            visibility: hidden;
        }

        .ilm-gallery .gallery-nav-btn:hover {
            background: rgba(255, 255, 255, 1);
        }

        .ilm-gallery .gallery-nav-btn.nav-left {
            left: 15px;
        }

        .ilm-gallery .gallery-nav-btn.nav-right {
            right: 15px;
        }

        .ilm-gallery .gallery-nav-btn.is-visible {
            opacity: 1;
            visibility: visible;
        }

        .ilm-gallery .gallery-nav-btn::before {
            content: '';
            width: 10px;
            height: 10px;
            border-top: 3px solid #222;
            border-right: 3px solid #222;
            display: inline-block;
        }

        .ilm-gallery .gallery-nav-btn.nav-left::before {
            transform: rotate(-135deg);
            margin-left: 4px;
        }

        .ilm-gallery .gallery-nav-btn.nav-right::before {
            transform: rotate(45deg);
            margin-right: 4px;
        }
        
        /* Prevent text selection while dragging */
        .ilm-gallery__container.is-dragging {
            user-select: none;
        }
        </style>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const widgetContainer = document.getElementById('ilm-gallery-wrapper');
            if (!widgetContainer) return;

            const slider = widgetContainer.querySelector('.ilm-gallery__container');
            if (!slider) return;

            // 1. Maintain Image Aspect Ratio
            const items = slider.querySelectorAll('.ilm-gallery__item');
            items.forEach(item => {
                const imgDiv = item.querySelector('.ilm-gallery__image');
                if (imgDiv) {
                    const width = imgDiv.getAttribute('data-width');
                    const height = imgDiv.getAttribute('data-height');
                    if (width && height) {
                        item.style.aspectRatio = `${width} / ${height}`;
                    }
                }
            });

            // 2. Navigation Arrows
            const leftBtn = widgetContainer.querySelector('.nav-left');
            const rightBtn = widgetContainer.querySelector('.nav-right');

            function updateArrowsVisibility() {
                const scrollLeft = slider.scrollLeft;
                const maxScrollLeft = slider.scrollWidth - slider.clientWidth;

                if (scrollLeft > 2) {
                    leftBtn.classList.add('is-visible');
                } else {
                    leftBtn.classList.remove('is-visible');
                }

                if (scrollLeft < maxScrollLeft - 2) {
                    rightBtn.classList.add('is-visible');
                } else {
                    rightBtn.classList.remove('is-visible');
                }
            }

            setTimeout(updateArrowsVisibility, 300);
            slider.addEventListener('scroll', updateArrowsVisibility);
            window.addEventListener('resize', updateArrowsVisibility);

            leftBtn.addEventListener('click', () => {
                slider.scrollBy({ left: -(slider.clientWidth * 0.75), behavior: 'smooth' });
            });

            rightBtn.addEventListener('click', () => {
                slider.scrollBy({ left: slider.clientWidth * 0.75, behavior: 'smooth' });
            });

            // 3. Mouse Drag Scrolling
            let isDown = false;
            let startX;
            let scrollLeft;

            slider.addEventListener('mousedown', (e) => {
                isDown = true;
                slider.classList.add('is-dragging');
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });

            slider.addEventListener('mouseleave', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
            });

            slider.addEventListener('mouseup', () => {
                isDown = false;
                slider.classList.remove('is-dragging');
            });

            slider.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - slider.offsetLeft;
                const walk = (x - startX) * 1.5; // Drag multiplier 1.5
                slider.scrollLeft = scrollLeft - walk;
            });
            
            // Prevent link click when dragging
            let dragged = false;
            slider.addEventListener('mousedown', () => dragged = false);
            slider.addEventListener('mousemove', () => dragged = true);
            const links = slider.querySelectorAll('a.ilm-gallery__item');
            links.forEach(link => {
                link.addEventListener('click', (e) => {
                    if (dragged) {
                        e.preventDefault();
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
}
