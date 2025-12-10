const apiBaseUrl = 'http://localhost';

// Initialize lightbox functionality
function initLightbox() {
    const lightbox = document.getElementById("galleryLightbox");
    const lightboxImage = lightbox.querySelector("img");
    const closeBtn = lightbox.querySelector(".close-lightbox");

    // Use event delegation for dynamically loaded images
    document.addEventListener("click", (event) => {
        const galleryItem = event.target.closest("[data-gallery]");
        if (galleryItem) {
            const imageSrc = galleryItem.dataset.gallery;
            lightboxImage.src = imageSrc;
            lightbox.classList.add("active");
        }
    });

    const closeLightbox = () => {
        lightbox.classList.remove("active");
        lightboxImage.src = "";
    };

    closeBtn.addEventListener("click", closeLightbox);
    lightbox.addEventListener("click", (event) => {
        if (event.target === lightbox) {
            closeLightbox();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && lightbox.classList.contains("active")) {
            closeLightbox();
        }
    });
}

// Fetch gallery items from API
async function loadGallery() {
    const galleryContainer = document.getElementById("galleryContainer");

    // Show loading indicator immediately - centered over the whole grid
    galleryContainer.innerHTML = `
        <div class="d-flex align-items-center justify-content-center" style="grid-column: 1 / -1; min-height: 60vh; width: 100%;">
            <div class="text-center">
                <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading gallery...</p>
            </div>
        </div>
    `;

    try {
        // Determine API URLs to try based on current origin
        const currentOrigin = window.location.origin;
        let apiUrls = [];

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            // Development: VS Code Live Server - try localhost API with different formats
            apiUrls = [
                apiBaseUrl + '/backend/api',
                apiBaseUrl + '/backend/api/index.php',
                apiBaseUrl + '/backend/api',
                apiBaseUrl + '/backend/api/index.php'
            ];
        } else {
            // Production: use relative paths
            apiUrls = [
                apiBaseUrl + '/backend/api',
                apiBaseUrl + '/backend/api/index.php'
            ];
        }

        let response = null;
        let apiUrl = null;
        let lastError = null;

        // Try each URL until one works
        for (const url of apiUrls) {
            try {
                console.log('Trying API URL:', url);
                apiUrl = url;

                response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    },
                    mode: 'cors',
                    credentials: 'omit'
                });

                // If we get a response (even if not ok), this URL works
                console.log('Response received from:', url, 'Status:', response.status);
                break;
            } catch (error) {
                console.warn('Failed to fetch from', url, ':', error.message);
                lastError = error;
                response = null;
                // Continue to next URL
            }
        }

        if (!response) {
            throw new Error(`Failed to connect to API. Tried: ${apiUrls.join(', ')}. Last error: ${lastError?.message || 'Unknown error'}`);
        }

        console.log('Response status:', response.status);
        console.log('Response headers:', {
            'content-type': response.headers.get('content-type'),
            'access-control-allow-origin': response.headers.get('access-control-allow-origin')
        });

        // Get response as text first to handle both success and error cases
        const responseText = await response.text();

        if (!response.ok) {
            console.error('Error response:', responseText);
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        // Parse JSON from text
        let result;
        try {
            result = JSON.parse(responseText);
            console.log('Gallery data received:', result);
        } catch (parseError) {
            console.error('Failed to parse JSON:', responseText);
            throw new Error(`Invalid JSON response: ${parseError.message}`);
        }

        if (!result.data) {
            throw new Error(result.error || "Failed to load gallery");
        }

        const galleryItems = result.data;

        // Render gallery items
        if (galleryItems.length === 0) {
            galleryContainer.innerHTML = `
                <div class="d-flex align-items-center justify-content-center" style="grid-column: 1 / -1; min-height: 60vh; width: 100%;">
                    <div class="text-center">
                        <p class="text-muted">No gallery items available.</p>
                    </div>
                </div>
            `;
            return;
        }

        // Clear loading indicator and prepare container
        galleryContainer.innerHTML = "";

        // Track image loading
        let imagesLoaded = 0;
        let nextShowTime = 0; // Track when next image can be shown
        const totalImages = galleryItems.length;
        const staggerDelay = 80; // 80ms delay between each image appearance

        // Function to show image with smooth animation
        const showImage = (figure, isError = false) => {
            const now = Date.now();
            const delay = Math.max(0, nextShowTime - now);
            nextShowTime = now + delay + staggerDelay;

            setTimeout(() => {
                requestAnimationFrame(() => {
                    figure.style.opacity = isError ? "0.5" : "1";
                    figure.style.transform = "translateY(0) scale(1)";
                });
            }, delay);
        };

        // Create gallery items with staggered fade-in
        galleryItems.forEach((item, index) => {
            const figure = document.createElement("figure");
            figure.setAttribute("data-gallery", apiBaseUrl + item.path);
            // Start completely hidden with transform for smooth animation
            figure.style.cssText = `
                opacity: 0;
                transform: translateY(20px) scale(0.95);
                transition: opacity 0.6s ease-out, transform 0.6s ease-out;
                will-change: opacity, transform;
            `;

            const img = document.createElement("img");
            img.src = apiBaseUrl + item.path;
            img.alt = item.title || item.description || "Gallery Image";
            img.loading = "lazy";

            // Track when each image loads
            img.onload = () => {
                imagesLoaded++;
                showImage(figure, false);

                // When all images are loaded, hide loading indicator
                if (imagesLoaded === totalImages) {
                    console.log('All gallery images loaded');
                }
            };

            img.onerror = () => {
                imagesLoaded++;
                showImage(figure, true);
                console.warn('Failed to load image:', apiBaseUrl + item.path);

                if (imagesLoaded === totalImages) {
                    console.log('All gallery images processed (some may have failed)');
                }
            };

            const figcaption = document.createElement("figcaption");
            figcaption.textContent = item.title || item.description || "";

            figure.appendChild(img);
            figure.appendChild(figcaption);
            galleryContainer.appendChild(figure);
        });

        // Show a subtle loading message while images load
        if (totalImages > 0) {
            const loadingMsg = document.createElement("div");
            loadingMsg.className = "text-center py-2";
            loadingMsg.id = "galleryLoadingMsg";
            loadingMsg.innerHTML = `<small class="text-muted">Loading images... (${imagesLoaded}/${totalImages})</small>`;
            galleryContainer.appendChild(loadingMsg);

            // Check periodically if all images are loaded
            const checkInterval = setInterval(() => {
                if (imagesLoaded === totalImages) {
                    clearInterval(checkInterval);
                    const msg = document.getElementById("galleryLoadingMsg");
                    if (msg) {
                        msg.style.transition = "opacity 0.3s ease-out";
                        msg.style.opacity = "0";
                        setTimeout(() => msg.remove(), 300);
                    }
                } else {
                    const msg = document.getElementById("galleryLoadingMsg");
                    if (msg) {
                        msg.innerHTML = `<small class="text-muted">Loading images... (${imagesLoaded}/${totalImages})</small>`;
                    }
                }
            }, 100);

            // Fallback: remove loading message after 10 seconds
            setTimeout(() => {
                const msg = document.getElementById("galleryLoadingMsg");
                if (msg) {
                    msg.style.transition = "opacity 0.3s ease-out";
                    msg.style.opacity = "0";
                    setTimeout(() => msg.remove(), 300);
                }
            }, 10000);
        }

        // Initialize WOW animations for newly loaded items
        if (typeof WOW !== "undefined") {
            new WOW().init();
        }
    } catch (error) {
        console.error("Error loading gallery:", error);
        galleryContainer.innerHTML = `
            <div class="d-flex align-items-center justify-content-center" style="grid-column: 1 / -1; min-height: 60vh; width: 100%;">
                <div class="text-center">
                    <div class="mb-4">
                        <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                    </div>
                    <h4 class="text-primary mb-3">There is a problem with the server</h4>
                    <p class="text-muted mb-0">Please try again later or contact support if the problem persists.</p>
                </div>
            </div>
        `;
    }
}

// Load highlights carousel
async function loadHighlights() {
    const carouselContainer = document.getElementById("highlightsCarousel");

    if (!carouselContainer) {
        return; // Highlights carousel not present on this page
    }

    // Show loading
    carouselContainer.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading highlights...</p>
        </div>
    `;

    try {
        let apiUrl = apiBaseUrl + '/backend/api/highlights.php';

        // Handle different origins
        const currentOrigin = window.location.origin;
        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/highlights.php';
        }

        const response = await fetch(apiUrl, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
            mode: 'cors',
            credentials: 'omit'
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (result.error) {
            throw new Error(result.error);
        }

        const highlights = result.data || [];

        if (highlights.length === 0) {
            carouselContainer.innerHTML = `
                <div class="text-center py-5">
                    <p class="text-muted">No highlights available.</p>
                </div>
            `;
            return;
        }

        // Clear loading and create carousel items
        carouselContainer.innerHTML = '';

        highlights.forEach((highlight) => {
            const item = document.createElement("div");
            item.className = "carousel-item-wrapper";

            const imagePath = highlight.image_path || '';
            const title = highlight.title || '';
            const description = highlight.description || '';

            item.innerHTML = `
                <img src="${apiBaseUrl}${imagePath}" alt="${escapeHtml(title)}" />
                <div class="carousel-caption">
                    <h3>${escapeHtml(title)}</h3>
                    ${description ? `<p>${escapeHtml(description)}</p>` : ''}
                </div>
            `;

            carouselContainer.appendChild(item);
        });

        // Initialize Owl Carousel if available
        if (typeof $ !== 'undefined' && $.fn.owlCarousel) {
            $(carouselContainer).owlCarousel({
                items: 1,
                loop: true,
                margin: 24,
                nav: true,
                dots: true,
                autoplay: true,
                autoplayTimeout: 5000,
                autoplayHoverPause: true,
                smartSpeed: 900,
                navText: [
                    '<i class="bi bi-arrow-left"></i>',
                    '<i class="bi bi-arrow-right"></i>',
                ],
            });
        }

    } catch (error) {
        console.error("Error loading highlights:", error);
        carouselContainer.innerHTML = `
            <div class="text-center py-5">
                <p class="text-muted">Unable to load highlights at this time.</p>
            </div>
        `;
    }
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", function () {
    initLightbox();
    loadGallery();
    loadHighlights();
});

