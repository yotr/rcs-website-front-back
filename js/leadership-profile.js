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

// Get leadership ID from URL parameter
function getLeadershipIdFromUrl() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id');
}

// Load leadership profile data
async function loadLeadershipProfile() {
    const leadershipId = getLeadershipIdFromUrl();

    if (!leadershipId) {
        showError('Leadership ID not provided in URL');
        return;
    }

    try {
        // Determine API URL based on current origin
        const currentOrigin = window.location.origin;
        let apiUrl = apiBaseUrl + '/backend/api/leadership.php?id=' + leadershipId;

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/leadership.php?id=' + leadershipId;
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
            if (response.status === 404) {
                throw new Error('Leadership member not found');
            }
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (result.error) {
            throw new Error(result.error);
        }

        if (!result.data) {
            throw new Error("Failed to load leadership data");
        }

        const leadership = result.data;
        displayLeadershipProfile(leadership);

    } catch (error) {
        console.error("Error loading leadership profile:", error);
        showError(error.message || 'Unable to load leadership profile. Please try again later.');
    }
}

// Display leadership profile data
function displayLeadershipProfile(leadership) {
    // Update cover section
    document.getElementById('leadershipName').textContent = escapeHtml(leadership.name || '');
    document.getElementById('leadershipTitle').textContent = escapeHtml(leadership.title || '');

    // Update avatar with loading state
    const pictureUrl = leadership.picture ? (apiBaseUrl + escapeHtml(leadership.picture)) : '';
    const leadershipPicture = document.getElementById('leadershipPicture');
    const avatarContainer = document.getElementById('avatarContainer');

    // Ensure image starts with loading state
    if (leadershipPicture) {
        leadershipPicture.classList.add('loading');
        leadershipPicture.classList.remove('loaded');
        leadershipPicture.style.opacity = '0';
    }

    // Set up image load handlers BEFORE setting src
    if (leadershipPicture) {
        leadershipPicture.onload = function () {
            this.classList.remove('loading');
            this.classList.add('loaded');
            this.style.opacity = '1';
            if (avatarContainer) {
                avatarContainer.classList.remove('image-loading');
            }
        };

        leadershipPicture.onerror = function () {
            this.classList.remove('loading');
            this.style.opacity = '1'; // Show even on error
            if (avatarContainer) {
                avatarContainer.classList.remove('image-loading');
            }
            // Try fallback image only if we had a picture URL
            if (pictureUrl && this.src !== 'img/default-profile.png') {
                this.src = 'img/default-profile.png';
            }
        };

        // Set image source
        if (pictureUrl) {
            leadershipPicture.src = pictureUrl;
            leadershipPicture.alt = escapeHtml(leadership.name || 'Leadership');

            // Check if image is already loaded (cached)
            if (leadershipPicture.complete && leadershipPicture.naturalHeight !== 0) {
                // Image is already loaded, trigger onload manually
                leadershipPicture.onload();
            }
        } else {
            leadershipPicture.src = 'img/default-profile.png'; // Fallback image
            leadershipPicture.alt = 'Leadership';
        }
    }

    // Update info section
    document.getElementById('infoName').textContent = escapeHtml(leadership.name || '-');
    document.getElementById('infoTitle').textContent = escapeHtml(leadership.title || '-');

    const emailLink = document.getElementById('infoEmail');
    if (leadership.email) {
        emailLink.href = 'mailto:' + escapeHtml(leadership.email);
        emailLink.textContent = escapeHtml(leadership.email);
    } else {
        emailLink.textContent = '-';
        emailLink.href = '#';
    }

    // Hide spinner
    const spinner = document.getElementById('spinner');
    if (spinner) {
        spinner.classList.remove('show');
    }
}

// Show error message
function showError(message) {
    const container = document.querySelector('.container.py-5');
    if (container) {
        container.innerHTML = `
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="text-primary mb-3">Unable to Load Leadership Profile</h4>
                        <p class="text-muted mb-4">${escapeHtml(message)}</p>
                        <a href="staff.html" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Staff
                        </a>
                    </div>
                </div>
            </div>
        `;
    }

    // Hide spinner
    const spinner = document.getElementById('spinner');
    if (spinner) {
        spinner.classList.remove('show');
    }
}

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", function () {
    loadLeadershipProfile();
});

