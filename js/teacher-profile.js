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

// Get teacher ID from URL parameter
function getTeacherIdFromUrl() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('id');
}

// Load teacher profile data
async function loadTeacherProfile() {
    const teacherId = getTeacherIdFromUrl();

    if (!teacherId) {
        showError('Teacher ID not provided in URL');
        return;
    }

    try {
        // Determine API URL based on current origin
        const currentOrigin = window.location.origin;
        let apiUrl = apiBaseUrl + '/backend/api/teachers.php?id=' + teacherId;

        if (currentOrigin.includes('127.0.0.1:5500') || currentOrigin.includes('localhost:5500')) {
            apiUrl = apiBaseUrl + '/backend/api/teachers.php?id=' + teacherId;
        }

        console.log('Fetching teacher from:', apiUrl);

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
                throw new Error('Teacher not found');
            }
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (result.error) {
            throw new Error(result.error);
        }

        if (!result.data) {
            throw new Error("Failed to load teacher data");
        }

        const teacher = result.data;
        displayTeacherProfile(teacher);

    } catch (error) {
        console.error("Error loading teacher profile:", error);
        showError(error.message || 'Unable to load teacher profile. Please try again later.');
    }
}

// Display teacher profile data
function displayTeacherProfile(teacher) {
    // Update cover section
    document.getElementById('teacherName').textContent = escapeHtml(teacher.name || '');
    document.getElementById('teacherTitle').textContent = escapeHtml(teacher.title || '');

    // Update avatar with loading state
    const pictureUrl = teacher.picture ? (apiBaseUrl + escapeHtml(teacher.picture)) : '';
    const teacherPicture = document.getElementById('teacherPicture');
    const avatarContainer = document.getElementById('avatarContainer');

    // Function to show the image
    const showImage = function () {
        if (teacherPicture) {
            teacherPicture.classList.remove('loading');
            teacherPicture.classList.add('loaded');
            teacherPicture.style.opacity = '1';
        }
        if (avatarContainer) {
            avatarContainer.classList.remove('image-loading');
        }
    };

    // Ensure image starts with loading state
    if (teacherPicture) {
        teacherPicture.classList.add('loading');
        teacherPicture.classList.remove('loaded');
        teacherPicture.style.opacity = '0';
    }

    // Set up image load handlers BEFORE setting src
    if (teacherPicture) {
        let imageShown = false;

        teacherPicture.onload = function () {
            if (!imageShown) {
                imageShown = true;
                showImage();
            }
        };

        teacherPicture.onerror = function () {
            if (!imageShown) {
                imageShown = true;
                // Show even on error
                if (teacherPicture) {
                    teacherPicture.style.opacity = '1';
                    teacherPicture.classList.remove('loading');
                }
                if (avatarContainer) {
                    avatarContainer.classList.remove('image-loading');
                }
                // Try fallback image only if we had a picture URL
                if (pictureUrl && this.src !== 'img/default-teacher.png') {
                    this.src = 'img/default-teacher.png';
                }
            }
        };

        // Set image source
        if (pictureUrl) {
            teacherPicture.src = pictureUrl;
            teacherPicture.alt = escapeHtml(teacher.name || 'Teacher');

            // Check if image is already loaded (cached) - use multiple checks
            const checkImageLoaded = () => {
                if (teacherPicture.complete && teacherPicture.naturalHeight !== 0) {
                    if (!imageShown) {
                        imageShown = true;
                        showImage();
                    }
                    return true;
                }
                return false;
            };

            // Immediate check
            if (!checkImageLoaded()) {
                // Check again after a short delay (for cached images)
                setTimeout(() => {
                    if (!imageShown) {
                        checkImageLoaded();
                    }
                }, 100);

                // Fallback: Show image after 3 seconds even if onload didn't fire
                setTimeout(() => {
                    if (!imageShown && teacherPicture.src) {
                        imageShown = true;
                        showImage();
                    }
                }, 3000);
            }
        } else {
            teacherPicture.src = 'img/default-teacher.png'; // Fallback image
            teacherPicture.alt = 'Teacher';
            // For default image, show after short delay
            setTimeout(() => {
                if (!imageShown) {
                    imageShown = true;
                    showImage();
                }
            }, 500);
        }
    }

    // Update info section
    document.getElementById('infoName').textContent = escapeHtml(teacher.name || '-');
    document.getElementById('infoTitle').textContent = escapeHtml(teacher.title || '-');

    const emailLink = document.getElementById('infoEmail');
    if (teacher.email) {
        emailLink.href = 'mailto:' + escapeHtml(teacher.email);
        emailLink.textContent = escapeHtml(teacher.email);
    } else {
        emailLink.textContent = '-';
        emailLink.href = '#';
    }

    // Update nationality if available
    if (teacher.nationality) {
        document.getElementById('infoNationality').textContent = escapeHtml(teacher.nationality);
        document.getElementById('nationalityItem').style.display = 'block';
    } else {
        document.getElementById('nationalityItem').style.display = 'none';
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
                        <h4 class="text-primary mb-3">Unable to Load Teacher Profile</h4>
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
    loadTeacherProfile();
});

