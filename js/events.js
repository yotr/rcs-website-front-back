const apiBaseUrl = 'http://localhost';

// Load events with pagination and search
async function loadEvents(page = 1, search = '') {
    const eventsContainer = document.getElementById('eventsContainer');
    const loadingContainer = document.getElementById('eventsLoadingContainer');
    const paginationContainer = document.getElementById('eventsPagination');

    // Show loading
    if (loadingContainer) {
        loadingContainer.style.display = 'block';
    }
    if (eventsContainer) {
        eventsContainer.innerHTML = '';
    }

    try {
        // Build API URL
        let apiUrl = apiBaseUrl + '/backend/api/events.php';
        const params = new URLSearchParams({
            page: page.toString(),
            per_page: '9'
        });

        if (search.trim() !== '') {
            params.append('search', search.trim());
        }

        apiUrl += '?' + params.toString();

        // Handle different origins
        const currentOrigin = window.location.origin;
        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            // Development
            apiUrl = apiBaseUrl + '/backend/api/events.php?' + params.toString();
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

        const events = result.data || [];
        const total = result.total || 0;
        const totalPages = result.totalPages || 1;
        const currentPage = result.page || 1;

        // Hide loading
        if (loadingContainer) {
            loadingContainer.style.display = 'none';
        }

        // Render events
        if (events.length === 0) {
            if (eventsContainer) {
                eventsContainer.innerHTML = `
                    <div class="d-flex align-items-center justify-content-center" style="grid-column: 1 / -1; min-height: 60vh; width: 100%;">
                        <div class="text-center">
                            <p class="text-muted">No events found.</p>
                        </div>
                    </div>
                `;
            }
        } else {
            if (eventsContainer) {
                eventsContainer.innerHTML = '';
                events.forEach(event => {
                    const eventCard = createEventCard(event);
                    eventsContainer.appendChild(eventCard);
                });
            }
        }

        // Render pagination
        if (paginationContainer) {
            renderPagination(paginationContainer, currentPage, totalPages, search);
        }

        // Update URL without reload
        const url = new URL(window.location);
        if (page > 1) {
            url.searchParams.set('page', page);
        } else {
            url.searchParams.delete('page');
        }
        if (search.trim() !== '') {
            url.searchParams.set('search', search.trim());
        } else {
            url.searchParams.delete('search');
        }
        window.history.pushState({}, '', url);

    } catch (error) {
        console.error('Error loading events:', error);
        if (loadingContainer) {
            loadingContainer.style.display = 'none';
        }
        if (eventsContainer) {
            eventsContainer.innerHTML = `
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
}

// Create event card element
function createEventCard(event) {
    const col = document.createElement('div');
    col.className = 'col-lg-4 col-md-6 mb-4';

    const coverImage = event.cover_image || '';
    const title = event.title || 'Untitled Event';
    const description = event.description || '';
    const descriptionShort = description.length > 120 ? description.substring(0, 120) + '...' : description;
    const imagesCount = Array.isArray(event.images) ? event.images.length : 0;
    const videosCount = Array.isArray(event.videos) ? event.videos.length : 0;
    const eventUrl = `event-detail.html?id=${event.id}`;

    col.innerHTML = `
        <div class="card border-0 shadow-sm h-100 event-card" style="transition: transform 0.3s ease, box-shadow 0.3s ease;">
            ${coverImage ? `
                <a href="${eventUrl}">
                    <img src="${apiBaseUrl}${coverImage}" class="card-img-top" alt="${title}" style="height: 250px; object-fit: cover;">
                </a>
            ` : `
                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                    <i class="fas fa-calendar-alt text-muted" style="font-size: 4rem;"></i>
                </div>
            `}
            <div class="card-body d-flex flex-column">
                <h5 class="card-title">
                    <a href="${eventUrl}" class="text-decoration-none text-primary">${escapeHtml(title)}</a>
                </h5>
                <p class="card-text text-muted flex-grow-1">${escapeHtml(descriptionShort)}</p>
                <div class="d-flex justify-content-between align-items-center mt-auto">
                    <div class="text-muted small">
                        ${imagesCount > 0 ? `<i class="fas fa-image"></i> ${imagesCount} ` : ''}
                        ${videosCount > 0 ? `<i class="fas fa-video"></i> ${videosCount}` : ''}
                    </div>
                    <a href="${eventUrl}" class="btn btn-sm btn-primary">Read More</a>
                </div>
            </div>
        </div>
    `;

    // Add hover effect
    const card = col.querySelector('.event-card');
    card.addEventListener('mouseenter', function () {
        this.style.transform = 'translateY(-5px)';
        this.style.boxShadow = '0 8px 16px rgba(0,0,0,0.1)';
    });
    card.addEventListener('mouseleave', function () {
        this.style.transform = 'translateY(0)';
        this.style.boxShadow = '';
    });

    return col;
}

// Render pagination
function renderPagination(container, currentPage, totalPages, search) {
    if (totalPages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = '<nav aria-label="Events pagination"><ul class="pagination justify-content-center">';

    // Previous button
    if (currentPage > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" data-page="${currentPage - 1}">Previous</a></li>`;
    } else {
        html += '<li class="page-item disabled"><span class="page-link">Previous</span></li>';
    }

    // Page numbers
    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, currentPage + 2);

    if (startPage > 1) {
        html += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
        if (startPage > 2) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for (let i = startPage; i <= endPage; i++) {
        if (i === currentPage) {
            html += `<li class="page-item active"><span class="page-link">${i}</span></li>`;
        } else {
            html += `<li class="page-item"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
        }
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        html += `<li class="page-item"><a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a></li>`;
    }

    // Next button
    if (currentPage < totalPages) {
        html += `<li class="page-item"><a class="page-link" href="#" data-page="${currentPage + 1}">Next</a></li>`;
    } else {
        html += '<li class="page-item disabled"><span class="page-link">Next</span></li>';
    }

    html += '</ul></nav>';

    container.innerHTML = html;

    // Add click handlers
    container.querySelectorAll('.page-link[data-page]').forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            const page = parseInt(this.getAttribute('data-page'));
            const searchInput = document.getElementById('eventsSearch');
            const searchValue = searchInput ? searchInput.value : '';
            loadEvents(page, searchValue);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
}

// Load single event details
async function loadEventDetail(eventId) {
    const detailContainer = document.getElementById('eventDetailContainer');
    const loadingContainer = document.getElementById('eventDetailLoading');

    if (loadingContainer) {
        loadingContainer.style.display = 'block';
    }
    if (detailContainer) {
        detailContainer.innerHTML = '';
    }

    try {
        let apiUrl = apiBaseUrl + '/backend/api/events.php?id=' + eventId;

        // Handle different origins
        const currentOrigin = window.location.origin;
        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/events.php?id=' + eventId;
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

        if (result.error || !result.data) {
            throw new Error(result.error || 'Event not found');
        }

        const event = result.data;

        if (loadingContainer) {
            loadingContainer.style.display = 'none';
        }

        if (detailContainer) {
            detailContainer.innerHTML = renderEventDetail(event);
        }

        // Initialize WOW animations if available
        if (typeof WOW !== 'undefined') {
            new WOW().init();
        }

    } catch (error) {
        console.error('Error loading event detail:', error);
        if (loadingContainer) {
            loadingContainer.style.display = 'none';
        }
        if (detailContainer) {
            detailContainer.innerHTML = `
                <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
                    <div class="text-center">
                        <div class="mb-4">
                            <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="text-primary mb-3">Event not found</h4>
                        <p class="text-muted mb-0">The event you're looking for doesn't exist or has been removed.</p>
                        <a href="events.html" class="btn btn-primary mt-3">Back to Events</a>
                    </div>
                </div>
            `;
        }
    }
}

// Render event detail HTML
function renderEventDetail(event) {
    const coverImage = event.cover_image ? apiBaseUrl + event.cover_image : '';
    const title = event.title || 'Untitled Event';
    const description = event.description || '';
    const images = Array.isArray(event.images) ? event.images : [];
    const videos = Array.isArray(event.videos) ? event.videos : [];
    const createdDate = event.created_at ? new Date(event.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }) : '';

    let html = `
        <div class="event-detail">
            ${coverImage ? `
                <div class="event-cover mb-4">
                    <img src="${coverImage}" alt="${escapeHtml(title)}" class="img-fluid rounded shadow">
                </div>
            ` : ''}
            
            <div class="event-header mb-4">
                <h1 class="display-4 fw-bold text-primary mb-3">${escapeHtml(title)}</h1>
                ${createdDate ? `<p class="text-muted"><i class="far fa-calendar"></i> ${createdDate}</p>` : ''}
            </div>

            <div class="event-content mb-5">
                <div class="event-description">
                    ${description.split('\n').map(p => p.trim() ? `<p>${escapeHtml(p)}</p>` : '').join('')}
                </div>
            </div>

            ${images.length > 0 ? `
                <div class="event-images mb-5">
                    <h2 class="h4 mb-4">Event Images</h2>
                    <div class="row g-3">
                        ${images.map(image => `
                            <div class="col-md-6 col-lg-4">
                                <img src="${apiBaseUrl}${image.path || image}" alt="Event image" class="img-fluid rounded shadow-sm" style="cursor: pointer;" onclick="openImageLightbox('${apiBaseUrl}${image.path || image}')">
                            </div>
                        `).join('')}
                    </div>
                </div>
            ` : ''}

            ${videos.length > 0 ? `
                <div class="event-videos mb-5">
                    <h2 class="h4 mb-4">Event Videos</h2>
                    
                    <!-- Video Links List -->
                    <div class="mb-4">
                        <h5 class="mb-3">Video Links:</h5>
                        <ul class="list-unstyled">
                            ${videos.map((video, index) => {
        if (video.type === 'youtube' && video.url) {
            const truncatedUrl = truncateUrl(video.url, 50);
            return `
                                        <li class="mb-2">
                                            <a href="${video.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <span class="badge bg-danger me-2">YouTube</span>
                                                <span class="text-truncate flex-grow-1" style="max-width: 400px;" title="${escapeHtml(video.url)}">${escapeHtml(truncatedUrl)}</span>
                                                <i class="fas fa-external-link-alt ms-2 text-muted"></i>
                                            </a>
                                        </li>
                                    `;
        } else if (video.type === 'facebook' && video.url) {
            const truncatedUrl = truncateUrl(video.url, 50);
            return `
                                        <li class="mb-2">
                                            <a href="${video.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <span class="badge bg-primary me-2" style="background-color: #1877f2 !important;">Facebook</span>
                                                <span class="text-truncate flex-grow-1" style="max-width: 400px;" title="${escapeHtml(video.url)}">${escapeHtml(truncatedUrl)}</span>
                                                <i class="fas fa-external-link-alt ms-2 text-muted"></i>
                                            </a>
                                        </li>
                                    `;
        } else if (video.type === 'file' && video.path) {
            const truncatedPath = truncateUrl(video.path, 50);
            return `
                                        <li class="mb-2">
                                            <a href="${apiBaseUrl}${video.path}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <span class="badge bg-secondary me-2">File</span>
                                                <span class="text-truncate flex-grow-1" style="max-width: 400px;" title="${escapeHtml(video.path)}">${escapeHtml(truncatedPath)}</span>
                                                <i class="fas fa-external-link-alt ms-2 text-muted"></i>
                                            </a>
                                        </li>
                                    `;
        } else if (video.type === 'url' && video.url) {
            const truncatedUrl = truncateUrl(video.url, 50);
            return `
                                        <li class="mb-2">
                                            <a href="${video.url}" target="_blank" class="d-flex align-items-center text-decoration-none">
                                                <span class="badge bg-info me-2">URL</span>
                                                <span class="text-truncate flex-grow-1" style="max-width: 400px;" title="${escapeHtml(video.url)}">${escapeHtml(truncatedUrl)}</span>
                                                <i class="fas fa-external-link-alt ms-2 text-muted"></i>
                                            </a>
                                        </li>
                                    `;
        }
        return '';
    }).join('')}
                        </ul>
                    </div>
                    
                    <!-- Embedded Videos -->
                    <div class="row g-4">
                        ${videos.map((video, index) => {
        console.log('Processing video:', index, video);
        if (video.type === 'youtube' && video.url) {
            const videoId = extractYouTubeId(video.url);
            if (videoId) {
                return `
                                        <div class="col-md-6">
                                            <div class="ratio ratio-16x9">
                                                <iframe src="https://www.youtube.com/embed/${videoId}" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                            </div>
                                        </div>
                                    `;
            }
        } else if (video.type === 'facebook' && video.url) {
            console.log('Processing Facebook video:', video.url);
            const embedUrl = getFacebookVideoEmbedUrl(video.url);
            console.log('Facebook embed URL:', embedUrl);
            if (embedUrl) {
                return `
                                        <div class="col-md-6">
                                            <div class="ratio ratio-16x9">
                                                <iframe src="${embedUrl}" style="border:none;overflow:hidden;width:100%;height:100%;" scrolling="no" frameborder="0" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
                                            </div>
                                        </div>
                                    `;
            } else {
                console.warn('Failed to create Facebook embed URL for:', video.url);
            }
        } else if (video.type === 'file' && video.path) {
            return `
                                    <div class="col-md-6">
                                        <div class="ratio ratio-16x9">
                                            <video controls class="w-100 h-100" style="object-fit: contain;">
                                                <source src="${apiBaseUrl}${video.path}" type="video/mp4">
                                                Your browser does not support the video tag.
                                            </video>
                                        </div>
                                    </div>
                                `;
        } else if (video.type === 'url' && video.url) {
            return `
                                    <div class="col-md-6">
                                        <div class="ratio ratio-16x9">
                                            <video controls class="w-100 h-100" style="object-fit: contain;">
                                                <source src="${video.url}" type="video/mp4">
                                                Your browser does not support the video tag.
                                            </video>
                                        </div>
                                    </div>
                                `;
        }
        return '';
    }).join('')}
                    </div>
                </div>
            ` : ''}
        </div>
    `;

    return html;
}

// Extract YouTube video ID from URL
function extractYouTubeId(url) {
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
    const match = url.match(regExp);
    return (match && match[2].length === 11) ? match[2] : null;
}

// Get Facebook video embed URL
function getFacebookVideoEmbedUrl(url) {
    if (!url) {
        console.warn('Facebook video URL is empty');
        return null;
    }

    // Normalize Facebook video URL
    let normalizedUrl = url.trim();

    // Check if it's a Facebook URL
    const isFacebookUrl = normalizedUrl.includes('facebook.com') || normalizedUrl.includes('fb.watch');

    if (!isFacebookUrl) {
        console.warn('Not a Facebook URL:', normalizedUrl);
        return null;
    }

    // For Facebook video embeds, we need the full URL with protocol
    // Keep the full URL including query parameters as Facebook needs them
    if (!normalizedUrl.startsWith('http://') && !normalizedUrl.startsWith('https://')) {
        normalizedUrl = 'https://' + normalizedUrl;
    }

    // Ensure we're using https for security
    normalizedUrl = normalizedUrl.replace(/^http:\/\//, 'https://');

    // Create Facebook video embed URL
    // Facebook embed format: https://www.facebook.com/plugins/video.php?href=ENCODED_FULL_URL
    // Note: Facebook needs the full URL including query parameters for proper embedding
    const encodedUrl = encodeURIComponent(normalizedUrl);
    const embedUrl = `https://www.facebook.com/plugins/video.php?href=${encodedUrl}&width=500&show_text=false&height=281&allowfullscreen=true`;

    console.log('Facebook embed URL created:', embedUrl);
    return embedUrl;
}

// Open image in lightbox
function openImageLightbox(imageSrc) {
    // Create lightbox if it doesn't exist
    let lightbox = document.getElementById('imageLightbox');
    if (!lightbox) {
        lightbox = document.createElement('div');
        lightbox.id = 'imageLightbox';
        lightbox.className = 'image-lightbox';
        lightbox.innerHTML = `
            <span class="close-lightbox">&times;</span>
            <img src="" alt="Lightbox image">
        `;
        document.body.appendChild(lightbox);

        // Add styles
        const style = document.createElement('style');
        style.textContent = `
            .image-lightbox {
                display: none;
                position: fixed;
                z-index: 9999;
                left: 0;
                top: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0, 0, 0, 0.9);
                cursor: pointer;
            }
            .image-lightbox.active {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .image-lightbox img {
                max-width: 90%;
                max-height: 90%;
                object-fit: contain;
            }
            .close-lightbox {
                position: absolute;
                top: 20px;
                right: 40px;
                color: #fff;
                font-size: 40px;
                font-weight: bold;
                cursor: pointer;
                z-index: 10000;
            }
            .close-lightbox:hover {
                color: #ccc;
            }
        `;
        document.head.appendChild(style);

        // Close handlers
        lightbox.querySelector('.close-lightbox').addEventListener('click', closeLightbox);
        lightbox.addEventListener('click', function (e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    lightbox.querySelector('img').src = imageSrc;
    lightbox.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    const lightbox = document.getElementById('imageLightbox');
    if (lightbox) {
        lightbox.classList.remove('active');
        document.body.style.overflow = '';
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
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Truncate URL to specified length with ellipsis
function truncateUrl(url, maxLength = 50) {
    if (!url) return '';
    if (url.length <= maxLength) return url;
    return url.substring(0, maxLength) + '...';
}

// Initialize events page
document.addEventListener('DOMContentLoaded', function () {
    // Check if we're on events listing page
    if (document.getElementById('eventsContainer')) {
        const urlParams = new URLSearchParams(window.location.search);
        const page = parseInt(urlParams.get('page') || '1');
        const search = urlParams.get('search') || '';

        // Set search input value
        const searchInput = document.getElementById('eventsSearch');
        const clearButton = document.getElementById('eventsClearButton');
        let searchTimeout = null;

        // Show/hide clear button based on input
        function toggleClearButton() {
            if (clearButton && searchInput) {
                if (searchInput.value.trim() !== '') {
                    clearButton.style.display = 'block';
                } else {
                    clearButton.style.display = 'none';
                }
            }
        }

        // Debounce function for search
        function performSearch(searchValue) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            loadEvents(1, searchValue);
            toggleClearButton();
        }

        if (searchInput) {
            searchInput.value = search;
            toggleClearButton();

            // Search on Enter key
            searchInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (searchTimeout) {
                        clearTimeout(searchTimeout);
                    }
                    performSearch(this.value);
                }
            });

            // Debounced search on input (search as you type)
            searchInput.addEventListener('input', function (e) {
                const searchValue = e.target.value;
                toggleClearButton();

                // Clear existing timeout
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }

                // Debounce search - wait 500ms after user stops typing
                searchTimeout = setTimeout(function () {
                    performSearch(searchValue);
                }, 500);
            });
        }

        // Search button
        const searchButton = document.getElementById('eventsSearchButton');
        if (searchButton) {
            searchButton.addEventListener('click', function (e) {
                e.preventDefault();
                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }
                const searchValue = searchInput ? searchInput.value : '';
                performSearch(searchValue);
            });
        }

        // Clear button functionality
        if (clearButton) {
            clearButton.addEventListener('click', function (e) {
                e.preventDefault();
                if (searchInput) {
                    searchInput.value = '';
                    if (searchTimeout) {
                        clearTimeout(searchTimeout);
                    }
                    performSearch('');
                    searchInput.focus();
                }
            });
        }

        loadEvents(page, search);
    }

    // Check if we're on event detail page
    if (document.getElementById('eventDetailContainer')) {
        const urlParams = new URLSearchParams(window.location.search);
        const eventId = urlParams.get('id');
        if (eventId) {
            loadEventDetail(parseInt(eventId));
        } else {
            const detailContainer = document.getElementById('eventDetailContainer');
            const loadingContainer = document.getElementById('eventDetailLoading');
            if (loadingContainer) {
                loadingContainer.style.display = 'none';
            }
            if (detailContainer) {
                detailContainer.innerHTML = `
                    <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
                        <div class="text-center">
                            <h4 class="text-primary mb-3">Invalid Event ID</h4>
                            <p class="text-muted mb-0">Please select a valid event.</p>
                            <a href="events.html" class="btn btn-primary mt-3">Back to Events</a>
                        </div>
                    </div>
                `;
            }
        }
    }
});

