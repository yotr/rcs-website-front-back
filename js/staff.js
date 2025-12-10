const apiBaseUrl = 'http://localhost';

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

// Fetch teachers from API and render them smoothly
async function loadTeachers() {
    const container = document.querySelector(".row.justify-content-center.gy-4");

    if (!container) {
        console.warn('Teachers container not found');
        return;
    }

    // Show skeleton loaders
    const skeletonCount = 8; // Show 8 skeleton cards
    let skeletonHTML = '';
    for (let i = 0; i < skeletonCount; i++) {
        skeletonHTML += `
            <div class="col-10 col-sm-6 col-lg-4 col-xl-3">
                <div class="skeleton-card h-100">
                    <div class="skeleton-image"></div>
                    <div class="card-body text-center p-3">
                        <div class="skeleton-loader skeleton-text short mx-auto mb-2"></div>
                        <div class="skeleton-loader skeleton-text medium mx-auto"></div>
                    </div>
                </div>
            </div>
        `;
    }
    container.innerHTML = skeletonHTML;

    try {
        // Determine API URL based on current origin
        const currentOrigin = window.location.origin;
        let apiUrl = apiBaseUrl + '/backend/api/teachers.php';

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/teachers.php';
        }

        console.log('Fetching teachers from:', apiUrl);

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

        if (!result.data) {
            throw new Error("Failed to load teachers");
        }

        const teachers = result.data;

        // Handle empty teachers list
        if (teachers.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
                        <div class="text-center">
                            <p class="text-muted">No teachers available.</p>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        // Clear loading indicator
        container.innerHTML = "";

        // Track image loading
        let imagesLoaded = 0;
        let nextShowTime = 0;
        const totalImages = teachers.length;
        const staggerDelay = 100; // 100ms delay between each card appearance
        const minimumLoadTime = 500; // Minimum 500ms loading time
        const loadStartTime = Date.now();

        // Function to show card with smooth animation
        const showCard = (cardElement, isError = false) => {
            const now = Date.now();
            const delay = Math.max(0, nextShowTime - now);
            nextShowTime = now + delay + staggerDelay;

            setTimeout(() => {
                requestAnimationFrame(() => {
                    cardElement.style.opacity = isError ? "0.5" : "1";
                    cardElement.style.transform = "translateY(0) scale(1)";
                });
            }, delay);
        };

        // Create teacher cards with staggered fade-in
        teachers.forEach((teacher, index) => {
            const colDiv = document.createElement("div");
            colDiv.className = "col-10 col-sm-6 col-lg-4 col-xl-3";

            // Start completely hidden with transform for smooth animation
            colDiv.style.cssText = `
                opacity: 0;
                transform: translateY(30px) scale(0.95);
                transition: opacity 0.6s ease-out, transform 0.6s ease-out;
                will-change: opacity, transform;
            `;

            const cardHTML = `
                <div class="card h-100 border-0 shadow-sm hover-effect teacher-card" data-teacher-id="${teacher.id}" style="cursor: pointer;">
                    <div class="position-relative overflow-hidden image-loading" style="height: 420px;">
                        <img src="" 
                             class="card-img-top h-100 w-100 teacher-image" 
                             alt="${escapeHtml(teacher.name)}" 
                             style="opacity: 0; transition: opacity 0.3s ease-in-out; object-fit: cover;"
                             loading="lazy">
                        <a href="mailto:${escapeHtml(teacher.email)}" 
                           class="position-absolute translate-middle btn btn-square btn-primary rounded-circle email-btn"
                           style="opacity: 0; transition: opacity 0.3s; bottom: 5px; left: 10%; z-index: 2;"
                           onclick="event.stopPropagation();">
                            <i class="fas fa-envelope"></i>
                        </a>
                    </div>
                    <div class="card-body text-center">
                        <h5 class="card-title mb-1">${escapeHtml(teacher.name)}</h5>
                        <p class="text-muted mb-0">${escapeHtml(teacher.title)}</p>
                    </div>
                </div>
            `;

            colDiv.innerHTML = cardHTML;
            container.appendChild(colDiv);

            // Find the image element and image container
            const img = colDiv.querySelector('.teacher-image');
            const card = colDiv.querySelector('.card');
            const emailBtn = colDiv.querySelector('.email-btn');
            const imageContainer = colDiv.querySelector('.image-loading');

            // Set image source after element is created
            if (img && teacher.picture) {
                const pictureUrl = apiBaseUrl + escapeHtml(teacher.picture);
                img.src = pictureUrl;
            }

            // Add click handler to navigate to teacher profile
            if (card) {
                card.addEventListener('click', function (e) {
                    // Don't navigate if clicking on email button
                    if (e.target.closest('.email-btn')) {
                        return;
                    }
                    window.location.href = `teacher-profile.html?id=${teacher.id}`;
                });
            }

            // Set up email button hover effect (regardless of image load)
            if (card && emailBtn) {
                card.addEventListener('mouseenter', () => {
                    emailBtn.style.opacity = '1';
                });
                card.addEventListener('mouseleave', () => {
                    emailBtn.style.opacity = '0';
                });
            }

            // Track when each image loads
            if (img) {
                img.onload = () => {
                    // Show image and remove loading state
                    img.style.opacity = '1';
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    
                    imagesLoaded++;

                    // Calculate remaining time to meet minimum load time
                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    // Wait for minimum load time, then show with stagger
                    setTimeout(() => {
                        showCard(colDiv, false);
                    }, remainingTime);
                };

                img.onerror = () => {
                    // Remove loading state even on error
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    console.warn('Failed to load teacher image:', apiBaseUrl + teacher.picture);
                    
                    imagesLoaded++;

                    // Still show the card even if image fails
                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    setTimeout(() => {
                        showCard(colDiv, true);
                    }, remainingTime);
                };
                
                // Check if image is already loaded (cached)
                if (img.complete && img.naturalHeight !== 0) {
                    img.onload();
                }
            } else {
                // If no image element found, show immediately after minimum time
                imagesLoaded++;
                const elapsed = Date.now() - loadStartTime;
                const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                setTimeout(() => {
                    showCard(colDiv, false);
                }, remainingTime);
            }
        });

        // Show loading progress message
        if (totalImages > 0) {
            const loadingMsg = document.createElement("div");
            loadingMsg.className = "col-12 text-center py-2";
            loadingMsg.id = "teachersLoadingMsg";
            loadingMsg.innerHTML = `<small class="text-muted">Loading teachers... (${imagesLoaded}/${totalImages})</small>`;
            container.appendChild(loadingMsg);

            // Check periodically if all images are loaded
            const checkInterval = setInterval(() => {
                if (imagesLoaded === totalImages) {
                    clearInterval(checkInterval);
                    const msg = document.getElementById("teachersLoadingMsg");
                    if (msg) {
                        msg.style.transition = "opacity 0.3s ease-out";
                        msg.style.opacity = "0";
                        setTimeout(() => msg.remove(), 300);
                    }
                } else {
                    const msg = document.getElementById("teachersLoadingMsg");
                    if (msg) {
                        msg.innerHTML = `<small class="text-muted">Loading teachers... (${imagesLoaded}/${totalImages})</small>`;
                    }
                }
            }, 100);

            // Fallback: remove loading message after 10 seconds
            setTimeout(() => {
                const msg = document.getElementById("teachersLoadingMsg");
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
        console.error("Error loading teachers:", error);
        container.innerHTML = `
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="text-primary mb-3">Unable to Load Teachers</h4>
                        <p class="text-muted mb-0">Please try again later or contact support if the problem persists.</p>
                        <button class="btn btn-primary mt-3" onclick="loadTeachers()">Retry</button>
                    </div>
                </div>
            </div>
        `;
    }
}

// Fetch leadership from API and render them smoothly
async function loadLeadership() {
    const container = document.getElementById("leadershipContainer");

    if (!container) {
        console.warn('Leadership container not found');
        return;
    }

    // Show skeleton loaders
    const skeletonCount = 4; // Show 4 skeleton cards
    let skeletonHTML = '';
    for (let i = 0; i < skeletonCount; i++) {
        skeletonHTML += `
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 20px; border-top: 4px solid; border-image: linear-gradient(90deg, #ad1d37 0%, #213468 100%) 1;">
                    <div class="card-body text-center p-4">
                        <div class="leadership-avatar-wrapper mb-3">
                            <div class="leadership-avatar-frame image-loading" style="background: linear-gradient(135deg, #e0e0e0 0%, #d0d0d0 100%);">
                                <div style="width: 100%; height: 100%; border-radius: 50%; background: #f0f0f0; border: 3px solid white;"></div>
                            </div>
                        </div>
                        <div class="skeleton-loader skeleton-text short mx-auto mb-2" style="width: 60%; height: 16px; border-radius: 4px;"></div>
                        <div class="skeleton-loader skeleton-text medium mx-auto mb-3" style="width: 80%; height: 14px; border-radius: 4px;"></div>
                        <div class="d-flex justify-content-center">
                            <div class="skeleton-loader" style="width: 40px; height: 40px; border-radius: 50%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
    container.innerHTML = skeletonHTML;

    try {
        // Determine API URL based on current origin
        const currentOrigin = window.location.origin;
        let apiUrl = apiBaseUrl + '/backend/api/leadership.php';

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/leadership.php';
        }

        console.log('Fetching leadership from:', apiUrl);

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

        if (!result.data) {
            throw new Error("Failed to load leadership");
        }

        let leadership = result.data;

        // Handle empty leadership list
        if (leadership.length === 0) {
            container.innerHTML = `
                <div class="col-12">
                    <div class="d-flex align-items-center justify-content-center" style="min-height: 40vh;">
                        <div class="text-center">
                            <p class="text-muted">No leadership members available.</p>
                        </div>
                    </div>
                </div>
            `;
            return;
        }

        // Sort leadership: Head of School first, then others
        leadership = leadership.sort((a, b) => {
            const aIsHead = a.title && a.title.toLowerCase().includes('head of school');
            const bIsHead = b.title && b.title.toLowerCase().includes('head of school');
            if (aIsHead && !bIsHead) return -1;
            if (!aIsHead && bIsHead) return 1;
            return 0;
        });

        // Clear loading indicator
        container.innerHTML = "";

        // Track image loading
        let imagesLoaded = 0;
        let nextShowTime = 0;
        const totalImages = leadership.length;
        const staggerDelay = 150; // 150ms delay between each card appearance
        const minimumLoadTime = 500; // Minimum 500ms loading time
        const loadStartTime = Date.now();

        // Function to show card with smooth animation
        const showCard = (cardElement, isError = false) => {
            const now = Date.now();
            const delay = Math.max(0, nextShowTime - now);
            nextShowTime = now + delay + staggerDelay;

            setTimeout(() => {
                requestAnimationFrame(() => {
                    cardElement.style.opacity = isError ? "0.5" : "1";
                    cardElement.style.transform = "translateY(0) scale(1)";
                });
            }, delay);
        };

        // Create leadership cards with staggered fade-in
        leadership.forEach((member, index) => {
            // Check if this is Head of School
            const isHeadOfSchool = member.title && member.title.toLowerCase().includes('head of school');
            
            const colDiv = document.createElement("div");
            // All cards use the same sizing
            colDiv.className = "col-12 col-sm-6 col-lg-4 col-xl-3 mb-4";

            // Start completely hidden with transform for smooth animation
            colDiv.style.cssText = `
                opacity: 0;
                transform: translateY(30px) scale(0.95);
                transition: opacity 0.6s ease-out, transform 0.6s ease-out;
                will-change: opacity, transform;
            `;

            // Professional card styling with gradient frame
            const cardClass = isHeadOfSchool 
                ? 'card h-100 border-0 shadow-lg hover-effect leadership-card head-of-school-card' 
                : 'card h-100 border-0 shadow-sm hover-effect leadership-card';
            
            const cardHTML = `
                <div class="${cardClass}" data-leadership-id="${member.id}" style="cursor: pointer; background: #ffffff; border-radius: 20px; overflow: hidden; border-top: 4px solid; border-image: linear-gradient(90deg, #ad1d37 0%, #213468 100%) 1;">
                    <div class="card-body text-center p-4">
                        <div class="leadership-avatar-wrapper mb-3">
                            <div class="leadership-avatar-frame image-loading">
                                <img src="" 
                                     class="leadership-image" 
                                     alt="${escapeHtml(member.name)}" 
                                     style="width: 100%; height: 100%; object-fit: cover; opacity: 0; transition: opacity 0.3s ease-in-out; border-radius: 50%; display: block;"
                                     loading="lazy">
                            </div>
                        </div>
                        <h5 class="card-title fw-bold mb-2" style="color: #213468; font-size: 1.1rem;">${escapeHtml(member.name)}</h5>
                        <p class="text-muted mb-3" style="font-size: 0.9rem; color: #6c757d;">${escapeHtml(member.title)}</p>
                        <div class="d-flex justify-content-center">
                            <a href="mailto:${escapeHtml(member.email)}" class="btn btn-sm btn-outline-primary rounded-circle email-btn-leadership"
                               onclick="event.stopPropagation();"
                               style="width: 40px; height: 40px; padding: 0; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-envelope" style="font-size: 0.9rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            `;

            colDiv.innerHTML = cardHTML;
            container.appendChild(colDiv);

            // Find the card, image elements, and image container
            const card = colDiv.querySelector('.card');
            const img = colDiv.querySelector('.leadership-image');
            const imageContainer = colDiv.querySelector('.leadership-avatar-frame');

            // Set image source after element is created
            if (img && member.picture) {
                const pictureUrl = apiBaseUrl + escapeHtml(member.picture);
                img.src = pictureUrl;
            }

            // Add click handler to navigate to leadership profile
            if (card) {
                card.addEventListener('click', function(e) {
                    // Don't navigate if clicking on email button
                    if (e.target.closest('.email-btn-leadership')) {
                        return;
                    }
                    window.location.href = `leadership-profile.html?id=${member.id}`;
                });
            }

            // Track when each image loads
            if (img) {
                img.onload = () => {
                    // Show image and remove loading state
                    img.style.opacity = '1';
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    
                    imagesLoaded++;

                    // Calculate remaining time to meet minimum load time
                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    // Wait for minimum load time, then show with stagger
                    setTimeout(() => {
                        showCard(colDiv, false);
                    }, remainingTime);
                };

                img.onerror = () => {
                    // Remove loading state even on error
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    console.warn('Failed to load leadership image:', apiBaseUrl + member.picture);
                    
                    imagesLoaded++;

                    // Still show the card even if image fails
                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    setTimeout(() => {
                        showCard(colDiv, true);
                    }, remainingTime);
                };
                
                // Check if image is already loaded (cached)
                if (img.complete && img.naturalHeight !== 0) {
                    img.onload();
                }
            } else {
                // If no image element found, show immediately after minimum time
                imagesLoaded++;
                const elapsed = Date.now() - loadStartTime;
                const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                setTimeout(() => {
                    showCard(colDiv, false);
                }, remainingTime);
            }
        });

        // Initialize WOW animations for newly loaded items
        if (typeof WOW !== "undefined") {
            new WOW().init();
        }

    } catch (error) {
        console.error("Error loading leadership:", error);
        container.innerHTML = `
            <div class="col-12">
                <div class="d-flex align-items-center justify-content-center" style="min-height: 40vh;">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="text-primary mb-3">Unable to Load Leadership</h4>
                        <p class="text-muted mb-0">Please try again later or contact support if the problem persists.</p>
                        <button class="btn btn-primary mt-3" onclick="loadLeadership()">Retry</button>
                    </div>
                </div>
            </div>
        `;
    }
}

// Fetch reception from API and render them smoothly
async function loadReception() {
    const container = document.getElementById("receptionContainer");

    if (!container) {
        console.warn('Reception container not found');
        return;
    }

    try {
        // Determine API URL based on current origin
        const currentOrigin = window.location.origin;
        let apiUrl = apiBaseUrl + '/backend/api/reception.php';

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/reception.php';
        }

        console.log('Fetching reception from:', apiUrl);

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

        if (!result.data) {
            throw new Error("Failed to load reception");
        }

        const reception = result.data;

        // Handle empty reception list - hide section if no data
        if (reception.length === 0) {
            const sectionTitle = document.getElementById('receptionSectionTitle');
            if (sectionTitle) {
                sectionTitle.style.display = 'none';
            }
            container.style.display = 'none';
            return;
        }

        // Show section if data exists
        const sectionTitle = document.getElementById('receptionSectionTitle');
        if (sectionTitle) {
            sectionTitle.style.display = 'block';
        }
        container.style.display = 'block';

        // Clear loading indicator
        container.innerHTML = "";

        // Track image loading
        let imagesLoaded = 0;
        let nextShowTime = 0;
        const totalImages = reception.length;
        const staggerDelay = 150;
        const minimumLoadTime = 500;
        const loadStartTime = Date.now();

        // Function to show card with smooth animation
        const showCard = (cardElement, isError = false) => {
            const now = Date.now();
            const delay = Math.max(0, nextShowTime - now);
            nextShowTime = now + delay + staggerDelay;

            setTimeout(() => {
                requestAnimationFrame(() => {
                    cardElement.style.opacity = isError ? "0.5" : "1";
                    cardElement.style.transform = "translateY(0) scale(1)";
                });
            }, delay);
        };

        // Create reception cards with staggered fade-in
        reception.forEach((member, index) => {
            const colDiv = document.createElement("div");
            colDiv.className = "col-12 col-sm-6 col-lg-4 col-xl-3 mb-4";

            // Start completely hidden with transform for smooth animation
            colDiv.style.cssText = `
                opacity: 0;
                transform: translateY(30px) scale(0.95);
                transition: opacity 0.6s ease-out, transform 0.6s ease-out;
                will-change: opacity, transform;
            `;

            const cardHTML = `
                <div class="card h-100 border-0 shadow-sm hover-effect reception-card" data-reception-id="${member.id}" style="cursor: pointer; background: #ffffff; border-radius: 20px; overflow: hidden; border-top: 4px solid; border-image: linear-gradient(90deg, #ad1d37 0%, #213468 100%) 1;">
                    <div class="card-body text-center p-4">
                        <div class="reception-avatar-wrapper mb-3">
                            <div class="reception-avatar-frame image-loading">
                                <img src="" 
                                     class="reception-image" 
                                     alt="${escapeHtml(member.name)}" 
                                     style="width: 100%; height: 100%; object-fit: cover; opacity: 0; transition: opacity 0.3s ease-in-out; border-radius: 50%; display: block;"
                                     loading="lazy">
                            </div>
                        </div>
                        <h5 class="card-title fw-bold mb-2" style="color: #213468; font-size: 1.1rem;">${escapeHtml(member.name)}</h5>
                        <p class="text-muted mb-3" style="font-size: 0.9rem; color: #6c757d;">${escapeHtml(member.title)}</p>
                        <div class="d-flex justify-content-center">
                            <a href="mailto:${escapeHtml(member.email)}" class="btn btn-sm btn-outline-primary rounded-circle email-btn-reception"
                               onclick="event.stopPropagation();"
                               style="width: 40px; height: 40px; padding: 0; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-envelope" style="font-size: 0.9rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            `;

            colDiv.innerHTML = cardHTML;
            container.appendChild(colDiv);

            // Find the card, image elements, and image container
            const card = colDiv.querySelector('.card');
            const img = colDiv.querySelector('.reception-image');
            const imageContainer = colDiv.querySelector('.reception-avatar-frame');

            // Set image source after element is created
            if (img && member.picture) {
                const pictureUrl = apiBaseUrl + escapeHtml(member.picture);
                img.src = pictureUrl;
            }

            // Track when each image loads
            if (img) {
                img.onload = () => {
                    img.style.opacity = '1';
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    
                    imagesLoaded++;

                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    setTimeout(() => {
                        showCard(colDiv, false);
                    }, remainingTime);
                };

                img.onerror = () => {
                    if (imageContainer) {
                        imageContainer.classList.remove('image-loading');
                    }
                    console.warn('Failed to load reception image:', apiBaseUrl + member.picture);
                    
                    imagesLoaded++;

                    const elapsed = Date.now() - loadStartTime;
                    const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                    setTimeout(() => {
                        showCard(colDiv, true);
                    }, remainingTime);
                };
                
                if (img.complete && img.naturalHeight !== 0) {
                    img.onload();
                }
            } else {
                imagesLoaded++;
                const elapsed = Date.now() - loadStartTime;
                const remainingTime = Math.max(0, minimumLoadTime - elapsed);

                setTimeout(() => {
                    showCard(colDiv, false);
                }, remainingTime);
            }
        });

    } catch (error) {
        console.error("Error loading reception:", error);
        // Hide section on error
        const sectionTitle = document.getElementById('receptionSectionTitle');
        if (sectionTitle) {
            sectionTitle.style.display = 'none';
        }
        container.style.display = 'none';
    }
}

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", function () {
    loadTeachers();
    loadLeadership();
    loadReception();
});

