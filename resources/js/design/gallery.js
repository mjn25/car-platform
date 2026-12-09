/**
 * The gallery + lightbox (design-system §15): snap-x slides with the
 * 91% peek, the server-rendered counter that gallery.js keeps in sync,
 * and the black lightbox (open from any slide, drag-down >120px closes,
 * Esc closes, thumb strip). dir=rtl throughout.
 */
export function initGallery() {
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const track = gallery.querySelector('[data-gallery-track]');
        const counter = gallery.querySelector('[data-gallery-counter]');
        const slides = track ? [...track.children] : [];
        if (!track || slides.length === 0) {
            return;
        }
        if (gallery.dataset.galleryBound === '1') {
            return;
        }
        gallery.dataset.galleryBound = '1';

        const updateCounter = () => {
            if (!counter) {
                return;
            }
            const index = Math.min(slides.length - 1, Math.max(0, Math.round(track.scrollLeft / track.clientWidth * (slides.length / Math.max(track.children.length, 1)))));
            counter.textContent = counter.dataset.pattern
                ? counter.dataset.pattern.replace('#', String(index + 1))
                : String(index + 1);
        };
        track.addEventListener('scroll', updateCounter, { passive: true });

        const openLightbox = (index) => {
            const lightbox = document.getElementById(gallery.dataset.lightbox ?? '');
            if (!lightbox) {
                return;
            }
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
            const target = lightbox.querySelector(`[data-lightbox-slide="${index}"]`);
            target?.scrollIntoView({ block: 'center', inline: 'center' });
        };

        slides.forEach((slide, index) => {
            slide.addEventListener('click', () => openLightbox(index));
        });

        gallery.querySelectorAll('[data-gallery-prev],[data-gallery-next]').forEach((arrow) => {
            arrow.addEventListener('click', () => {
                const rtl = getComputedStyle(track).direction === 'rtl';
                const step = arrow.hasAttribute('data-gallery-prev') ? -1 : 1;
                track.scrollBy({ left: step * track.clientWidth * (rtl ? -1 : 1), behavior: 'smooth' });
            });
        });
    });

    // the lightbox: close button, backdrop, Esc, drag-down, thumbs
    document.querySelectorAll('[data-lightbox]').forEach((lightbox) => {
        const close = () => {
            lightbox.hidden = true;
            document.body.style.overflow = '';
        };
        lightbox.addEventListener('click', (event) => {
            if (event.target.closest('[data-lightbox-close], [data-lightbox-backdrop]')) {
                close();
                return;
            }
            const thumb = event.target.closest('[data-lightbox-thumb]');
            if (thumb) {
                lightbox.querySelector(`[data-lightbox-slide="${thumb.dataset.lightboxThumb}"]`)
                    ?.scrollIntoView({ block: 'center', inline: 'center' });
            }
        });
        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
            }
        });
        let startY = null;
        lightbox.addEventListener('pointerdown', (event) => {
            startY = event.clientY;
        });
        lightbox.addEventListener('pointerup', (event) => {
            if (startY !== null && event.clientY - startY > 120) {
                close();
            }
            startY = null;
        });
    });
}
