// Experiences Video Page - Facebook and YouTube Support
// This file handles displaying parent testimonial videos from Facebook and YouTube

// Detect API base URL
function getApiBaseUrl() {
  // Try to detect the base URL from the current location
  const currentOrigin = window.location.origin;
  const currentPath = window.location.pathname;

  // If we're on localhost or 127.0.0.1, use localhost
  if (currentOrigin.includes('localhost') || currentOrigin.includes('127.0.0.1')) {
    return 'http://localhost';
  }

  // Otherwise, use the current origin
  return currentOrigin;
}

const apiBaseUrl = getApiBaseUrl();
let videoCounter = 0; // Counter for unique video IDs

// Extract YouTube video ID from URL (handles regular videos, Shorts, and Reels)
function extractYouTubeId(url) {
  if (!url) return null;

  // Handle YouTube Shorts: youtube.com/shorts/VIDEO_ID or /shorts/VIDEO_ID
  const shortsMatch = url.match(/(?:youtube\.com\/shorts\/|youtube\.com\/.*\/shorts\/)([a-zA-Z0-9_-]{11})/);
  if (shortsMatch && shortsMatch[1]) {
    return shortsMatch[1];
  }

  // Handle YouTube Reels: youtube.com/reels/VIDEO_ID or /reels/VIDEO_ID
  const reelsMatch = url.match(/(?:youtube\.com\/reels\/|youtube\.com\/.*\/reels\/)([a-zA-Z0-9_-]{11})/);
  if (reelsMatch && reelsMatch[1]) {
    return reelsMatch[1];
  }

  // Handle regular YouTube URLs: youtu.be/VIDEO_ID, youtube.com/watch?v=VIDEO_ID, etc.
  const regExp = /^.*(youtu\.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=|youtube\.com\/.*[?&]v=)([^#&?]*).*/;
  const match = url.match(regExp);
  if (match && match[2]) {
    const videoId = match[2].substring(0, 11); // YouTube IDs are 11 characters
    if (videoId.length === 11) {
      return videoId;
    }
  }

  return null;
}

// Get YouTube embed URL
function getYouTubeEmbedUrl(url) {
  const videoId = extractYouTubeId(url);
  if (!videoId) return null;
  return `https://www.youtube.com/embed/${videoId}`;
}

// Get Facebook video embed URL (handles facebook.com/videos, fb.watch, etc.)
// Note: Facebook embeds may show CSP warnings in console - this is a known Facebook embed limitation
// and doesn't affect functionality. The warning comes from Facebook's own iframe CSP policy.
function getFacebookVideoEmbedUrl(url) {
  if (!url) {
    console.warn('Facebook video URL is empty');
    return null;
  }

  let normalizedUrl = url.trim();

  // Check if it's a Facebook URL
  const isFacebookUrl = normalizedUrl.includes('facebook.com') ||
    normalizedUrl.includes('fb.watch') ||
    normalizedUrl.includes('fb.com') ||
    normalizedUrl.includes('fb.watch');

  if (!isFacebookUrl) {
    console.warn('Not a Facebook URL:', normalizedUrl);
    return null;
  }

  // Normalize URL to https
  if (!normalizedUrl.startsWith('http://') && !normalizedUrl.startsWith('https://')) {
    normalizedUrl = 'https://' + normalizedUrl;
  }
  normalizedUrl = normalizedUrl.replace(/^http:\/\//, 'https://');

  // Handle fb.watch short URLs - Facebook embed API can handle these directly
  // Facebook's embed API works with various formats:
  // - https://www.facebook.com/videos/VIDEO_ID
  // - https://www.facebook.com/PAGE/videos/VIDEO_ID
  // - https://fb.watch/VIDEO_ID
  // - https://www.facebook.com/watch/?v=VIDEO_ID

  const encodedUrl = encodeURIComponent(normalizedUrl);
  // Use responsive width and height for better embedding
  // Note: Facebook embeds may log CSP warnings - this is expected and harmless
  const embedUrl = `https://www.facebook.com/plugins/video.php?href=${encodedUrl}&width=500&show_text=false&height=281&allowfullscreen=true`;

  console.log('Facebook embed URL created:', embedUrl);
  return embedUrl;
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
  if (!text) return '';
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

// Create video card element
function createVideoCard(experience) {
  const card = document.createElement('div');
  card.className = 'col-lg-6 col-md-12';

  let embedCode = '';
  let platformBadge = '';
  const videoUrl = experience.video_url || '';
  const videoType = experience.video_type || '';

  if (videoType === 'youtube' && videoUrl) {
    // Ensure YouTube URL is properly formatted
    let youtubeUrl = videoUrl.trim();
    // Normalize YouTube URL
    if (!youtubeUrl.startsWith('http://') && !youtubeUrl.startsWith('https://')) {
      youtubeUrl = 'https://' + youtubeUrl;
    }
    console.log('Processing YouTube URL:', youtubeUrl);
    const embedUrl = getYouTubeEmbedUrl(youtubeUrl);
    if (embedUrl) {
      console.log('YouTube embed URL created:', embedUrl);
      embedCode = `
        <iframe 
          src="${embedUrl}" 
          frameborder="0" 
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
          allowfullscreen
        ></iframe>
      `;
      platformBadge = '<span class="badge bg-danger video-platform-badge">YouTube</span>';
    } else {
      console.warn('Failed to extract YouTube video ID from URL:', youtubeUrl);
    }
  } else if (videoType === 'facebook' && videoUrl) {
    // Ensure Facebook URL is properly formatted
    let facebookUrl = videoUrl.trim();
    // Normalize Facebook URL
    if (!facebookUrl.startsWith('http://') && !facebookUrl.startsWith('https://')) {
      facebookUrl = 'https://' + facebookUrl;
    }
    console.log('Processing Facebook URL:', facebookUrl);
    const embedUrl = getFacebookVideoEmbedUrl(facebookUrl);
    if (embedUrl) {
      console.log('Facebook embed URL created:', embedUrl);
      // Note: Facebook embed iframe may show CSP warnings in console - this is expected
      // and harmless. It's a known Facebook embed limitation and doesn't affect video playback.
      embedCode = `
        <iframe 
          src="${embedUrl}" 
          style="border:none;overflow:hidden;width:100%;height:100%;" 
          scrolling="no" 
          frameborder="0" 
          allowfullscreen="true" 
          allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
          loading="lazy"
          referrerpolicy="no-referrer-when-downgrade"
        ></iframe>
      `;
      platformBadge = '<span class="badge bg-primary video-platform-badge" style="background-color: #1877f2 !important;">Facebook</span>';
    } else {
      console.warn('Failed to create Facebook embed URL from:', facebookUrl);
    }
  } else if (videoType === 'url' && videoUrl) {
    // Direct video URL - use custom video controls
    const videoId = `exp-video-${videoCounter++}`;
    // Resolve URL properly - handle absolute URLs, relative URLs, and paths
    let fullVideoUrl = videoUrl;
    if (!videoUrl.startsWith('http://') && !videoUrl.startsWith('https://')) {
      // Relative URL or path
      if (videoUrl.startsWith('/')) {
        fullVideoUrl = apiBaseUrl + videoUrl;
      } else {
        // Relative path - assume it's from root
        fullVideoUrl = apiBaseUrl + '/' + videoUrl;
      }
    }
    console.log('Processing direct video URL - Original:', videoUrl, 'Resolved:', fullVideoUrl);

    // Resolve thumbnail URL
    let thumbnailUrl = '';
    if (experience.thumbnail) {
      const thumb = experience.thumbnail;
      if (thumb.startsWith('http://') || thumb.startsWith('https://')) {
        thumbnailUrl = thumb;
      } else if (thumb.startsWith('/')) {
        thumbnailUrl = apiBaseUrl + thumb;
      } else {
        thumbnailUrl = apiBaseUrl + '/' + thumb;
      }
    }

    embedCode = `
      <div class="custom-video-container" id="container-${videoId}">
        <div class="video-wrapper w-100 h-100" style="background: #000;">
          <video 
            id="${videoId}"
            class="custom-video-player" 
            preload="metadata"
            ${thumbnailUrl ? `poster="${escapeHtml(thumbnailUrl)}"` : ''}
            src="${escapeHtml(fullVideoUrl)}"
          >
            <source src="${escapeHtml(fullVideoUrl)}" type="video/mp4">
            Your browser does not support the video tag.
          </video>
          
          <!-- Custom Video Controls -->
          <div class="custom-video-controls">
            <!-- Progress Bar -->
            <div class="video-progress-container">
              <div class="video-progress-bar">
                <div class="video-progress-filled"></div>
                <input type="range" class="video-progress-slider" min="0" max="100" value="0" step="0.1">
              </div>
            </div>
            
            <!-- Control Buttons -->
            <div class="video-controls-bottom">
              <div class="d-flex align-items-center">
                <button class="video-control-btn exp-playPauseBtn" aria-label="Play/Pause">
                  <i class="fas fa-play"></i>
                </button>
                <div class="video-time-display ms-3">
                  <span class="exp-currentTime">0:00</span> / <span class="exp-duration">0:00</span>
                </div>
                <div class="video-volume-control ms-3">
                  <button class="video-control-btn exp-volumeBtn" aria-label="Volume">
                    <i class="fas fa-volume-up"></i>
                  </button>
                  <div class="volume-slider-container">
                    <input type="range" class="volume-slider exp-volumeSlider" min="0" max="100" value="100" step="1">
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center">
                <button class="video-control-btn exp-fullscreenBtn" aria-label="Fullscreen">
                  <i class="fas fa-expand"></i>
                </button>
              </div>
            </div>
          </div>
          
          <!-- Play Button Overlay -->
          <div class="video-play-overlay exp-playOverlay">
            <button class="video-play-button exp-playButton" aria-label="Play">
              <i class="fas fa-play"></i>
            </button>
          </div>
        </div>
      </div>
    `;
    platformBadge = '<span class="badge bg-info video-platform-badge">Video</span>';
  } else if (videoType === 'file' && videoUrl) {
    // File-based video - use custom video controls with full path
    const videoId = `exp-video-${videoCounter++}`;
    // Resolve URL properly - file paths are typically relative from root
    let fullVideoUrl = videoUrl;
    if (!videoUrl.startsWith('http://') && !videoUrl.startsWith('https://')) {
      // Relative URL or path
      if (videoUrl.startsWith('/')) {
        fullVideoUrl = apiBaseUrl + videoUrl;
      } else {
        // Relative path - assume it's from root
        fullVideoUrl = apiBaseUrl + '/' + videoUrl;
      }
    }
    console.log('Processing file video - Original:', videoUrl, 'Resolved:', fullVideoUrl);

    // Resolve thumbnail URL
    let thumbnailUrl = '';
    if (experience.thumbnail) {
      const thumb = experience.thumbnail;
      if (thumb.startsWith('http://') || thumb.startsWith('https://')) {
        thumbnailUrl = thumb;
      } else if (thumb.startsWith('/')) {
        thumbnailUrl = apiBaseUrl + thumb;
      } else {
        thumbnailUrl = apiBaseUrl + '/' + thumb;
      }
    }

    embedCode = `
      <div class="custom-video-container" id="container-${videoId}">
        <div class="video-wrapper w-100 h-100" style="background: #000;">
          <video 
            id="${videoId}"
            class="custom-video-player" 
            preload="metadata"
            ${thumbnailUrl ? `poster="${escapeHtml(thumbnailUrl)}"` : ''}
            src="${escapeHtml(fullVideoUrl)}"
          >
            <source src="${escapeHtml(fullVideoUrl)}" type="video/mp4">
            Your browser does not support the video tag.
          </video>
          
          <!-- Custom Video Controls -->
          <div class="custom-video-controls">
            <!-- Progress Bar -->
            <div class="video-progress-container">
              <div class="video-progress-bar">
                <div class="video-progress-filled"></div>
                <input type="range" class="video-progress-slider" min="0" max="100" value="0" step="0.1">
              </div>
            </div>
            
            <!-- Control Buttons -->
            <div class="video-controls-bottom">
              <div class="d-flex align-items-center">
                <button class="video-control-btn exp-playPauseBtn" aria-label="Play/Pause">
                  <i class="fas fa-play"></i>
                </button>
                <div class="video-time-display ms-3">
                  <span class="exp-currentTime">0:00</span> / <span class="exp-duration">0:00</span>
                </div>
                <div class="video-volume-control ms-3">
                  <button class="video-control-btn exp-volumeBtn" aria-label="Volume">
                    <i class="fas fa-volume-up"></i>
                  </button>
                  <div class="volume-slider-container">
                    <input type="range" class="volume-slider exp-volumeSlider" min="0" max="100" value="100" step="1">
                  </div>
                </div>
              </div>
              <div class="d-flex align-items-center">
                <button class="video-control-btn exp-fullscreenBtn" aria-label="Fullscreen">
                  <i class="fas fa-expand"></i>
                </button>
              </div>
            </div>
          </div>
          
          <!-- Play Button Overlay -->
          <div class="video-play-overlay exp-playOverlay">
            <button class="video-play-button exp-playButton" aria-label="Play">
              <i class="fas fa-play"></i>
            </button>
          </div>
        </div>
      </div>
    `;
    platformBadge = '<span class="badge bg-success video-platform-badge">File</span>';
  }

  if (!embedCode) {
    return null;
  }

  const thumbnail = experience.thumbnail || '';
  const thumbnailUrl = thumbnail ? (thumbnail.startsWith('http') ? thumbnail : apiBaseUrl + thumbnail) : '';

  card.innerHTML = `
    <div class="video-card h-100">
      <div class="video-thumbnail position-relative">
        ${platformBadge}
        <div class="ratio ratio-16x9">
          ${embedCode}
        </div>
      </div>
      <div class="card-body">
        <h5 class="card-title mb-3">${escapeHtml(experience.title || 'Parent Testimonial')}</h5>
        <p class="card-text text-muted mb-3">${escapeHtml(experience.description || '')}</p>
        ${videoUrl ? `<a href="${escapeHtml(videoUrl)}" target="_blank" class="btn btn-sm btn-outline-primary">
          <i class="fas fa-external-link-alt me-2"></i>Watch on ${videoType === 'youtube' ? 'YouTube' : videoType === 'facebook' ? 'Facebook' : 'Original Source'}
        </a>` : ''}
      </div>
    </div>
  `;

  // Initialize custom video controls if it's a direct video URL or file
  if (videoType === 'url' || videoType === 'file') {
    const videoElement = card.querySelector('video');
    if (videoElement) {
      // Ensure video source is set correctly before initializing
      const videoSrc = videoElement.getAttribute('src') || videoElement.querySelector('source')?.getAttribute('src');
      if (videoSrc) {
        // Ensure src is set on video element
        if (!videoElement.src) {
          videoElement.src = videoSrc;
        }
        // Log for debugging
        console.log('Initializing video controls for:', videoSrc, 'Type:', videoType);
        // Use setTimeout to ensure DOM is ready and video can load metadata
        setTimeout(() => {
          initializeCustomVideoControls(videoElement);
          // Force metadata loading
          if (videoElement.readyState === 0) {
            videoElement.load();
          }
        }, 300);
      } else {
        console.warn('Video source not found for video element');
      }
    }
  }

  return card;
}

// Load experiences with pagination
async function loadExperiences(page = 1, search = '') {
  const container = document.getElementById('experiencesContainer');
  const loadingContainer = document.getElementById('experiencesLoadingContainer');
  const paginationContainer = document.getElementById('experiencesPagination');

  // Show loading
  if (loadingContainer) {
    loadingContainer.style.display = 'block';
  }
  if (container) {
    container.innerHTML = '';
  }

  try {
    // Build API URL
    const params = new URLSearchParams({
      page: page.toString(),
      per_page: '6'
    });

    if (search.trim() !== '') {
      params.append('search', search.trim());
    }

    const apiUrl = apiBaseUrl + '/backend/api/experiences.php?' + params.toString();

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

    const experiences = result.data || [];
    const total = result.total || 0;
    const totalPages = result.totalPages || 1;
    const currentPage = result.page || 1;

    // Hide loading
    if (loadingContainer) {
      loadingContainer.style.display = 'none';
    }

    // Render experiences
    if (experiences.length === 0) {
      if (container) {
        container.innerHTML = `
          <div class="d-flex align-items-center justify-content-center" style="grid-column: 1 / -1; min-height: 60vh; width: 100%;">
            <div class="text-center">
              <p class="text-muted">No experiences found.</p>
            </div>
          </div>
        `;
      }
    } else {
      if (container) {
        container.innerHTML = '';
        experiences.forEach(experience => {
          const card = createVideoCard(experience);
          if (card) {
            container.appendChild(card);
          }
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
    console.error('Error loading experiences:', error);

    // Hide loading
    if (loadingContainer) {
      loadingContainer.style.display = 'none';
    }

    // Show error message
    if (container) {
      container.innerHTML = `
        <div class="col-12 text-center py-5">
          <p class="text-danger">Error loading experiences. Please try again later.</p>
          <p class="text-muted small">${error.message}</p>
        </div>
      `;
    }
  }
}

// Render pagination
function renderPagination(container, currentPage, totalPages, search) {
  if (totalPages <= 1) {
    container.innerHTML = '';
    return;
  }

  let paginationHtml = '<nav aria-label="Experiences pagination"><ul class="pagination justify-content-center mb-0">';

  // Previous button
  if (currentPage > 1) {
    paginationHtml += `
      <li class="page-item">
        <a class="page-link" href="#" onclick="loadExperiences(${currentPage - 1}, '${escapeHtml(search)}'); return false;">Previous</a>
      </li>
    `;
  } else {
    paginationHtml += `
      <li class="page-item disabled">
        <span class="page-link">Previous</span>
      </li>
    `;
  }

  // Page numbers
  const startPage = Math.max(1, currentPage - 2);
  const endPage = Math.min(totalPages, currentPage + 2);

  if (startPage > 1) {
    paginationHtml += `
      <li class="page-item">
        <a class="page-link" href="#" onclick="loadExperiences(1, '${escapeHtml(search)}'); return false;">1</a>
      </li>
    `;
    if (startPage > 2) {
      paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }
  }

  for (let i = startPage; i <= endPage; i++) {
    if (i === currentPage) {
      paginationHtml += `
        <li class="page-item active">
          <span class="page-link">${i}</span>
        </li>
      `;
    } else {
      paginationHtml += `
        <li class="page-item">
          <a class="page-link" href="#" onclick="loadExperiences(${i}, '${escapeHtml(search)}'); return false;">${i}</a>
        </li>
      `;
    }
  }

  if (endPage < totalPages) {
    if (endPage < totalPages - 1) {
      paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }
    paginationHtml += `
      <li class="page-item">
        <a class="page-link" href="#" onclick="loadExperiences(${totalPages}, '${escapeHtml(search)}'); return false;">${totalPages}</a>
      </li>
    `;
  }

  // Next button
  if (currentPage < totalPages) {
    paginationHtml += `
      <li class="page-item">
        <a class="page-link" href="#" onclick="loadExperiences(${currentPage + 1}, '${escapeHtml(search)}'); return false;">Next</a>
      </li>
    `;
  } else {
    paginationHtml += `
      <li class="page-item disabled">
        <span class="page-link">Next</span>
      </li>
    `;
  }

  paginationHtml += '</ul></nav>';

  container.innerHTML = paginationHtml;
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function () {
  // Get page and search from URL
  const urlParams = new URLSearchParams(window.location.search);
  const page = parseInt(urlParams.get('page') || '1', 10);
  const search = urlParams.get('search') || '';

  // Load experiences
  loadExperiences(page, search);
});

// Initialize custom video controls for a video element
function initializeCustomVideoControls(videoElement) {
  if (!videoElement || !videoElement.id) return;

  const video = videoElement;
  const container = video.closest('.custom-video-container');
  if (!container) return;

  const videoId = video.id;
  const playPauseBtn = container.querySelector('.exp-playPauseBtn');
  const playOverlay = container.querySelector('.exp-playOverlay');
  const playButton = container.querySelector('.exp-playButton');
  const volumeBtn = container.querySelector('.exp-volumeBtn');
  const volumeSlider = container.querySelector('.exp-volumeSlider');
  const progressSlider = container.querySelector('.video-progress-slider');
  const progressFilled = container.querySelector('.video-progress-filled');
  const progressBar = container.querySelector('.video-progress-bar');
  const currentTimeDisplay = container.querySelector('.exp-currentTime');
  const durationDisplay = container.querySelector('.exp-duration');
  const fullscreenBtn = container.querySelector('.exp-fullscreenBtn');

  if (!playPauseBtn || !playOverlay || !playButton || !volumeBtn || !volumeSlider ||
    !progressSlider || !progressFilled || !progressBar || !currentTimeDisplay ||
    !durationDisplay || !fullscreenBtn) {
    console.warn('Custom video controls elements not found for video:', videoId);
    return;
  }

  // Format time helper
  function formatTime(seconds) {
    if (!isFinite(seconds) || isNaN(seconds)) return '0:00';
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, '0')}`;
  }

  // Update progress bar
  function updateProgress() {
    if (video.duration && isFinite(video.duration)) {
      const percent = (video.currentTime / video.duration) * 100;
      progressFilled.style.width = percent + '%';
      progressSlider.value = percent;
      currentTimeDisplay.textContent = formatTime(video.currentTime);
    }
  }

  // Fix video container height
  function fixVideoHeight() {
    const wrapper = video.closest('.video-wrapper');
    if (wrapper && container) {
      const currentHeight = container.offsetHeight;
      if (currentHeight > 0) {
        container.style.height = currentHeight + 'px';
        wrapper.style.height = currentHeight + 'px';
      }
    }
  }

  // Update duration display - try multiple events to ensure metadata loads
  function updateDuration() {
    if (video.duration && isFinite(video.duration) && video.duration > 0) {
      durationDisplay.textContent = formatTime(video.duration);
    } else {
      durationDisplay.textContent = '0:00';
      // Try to load metadata again if duration is still not available
      if (video.readyState < 1) {
        video.load();
      }
    }
  }

  video.addEventListener('loadedmetadata', function () {
    updateDuration();
    fixVideoHeight();
  });

  video.addEventListener('durationchange', function () {
    updateDuration();
  });

  video.addEventListener('loadeddata', function () {
    updateDuration();
  });

  video.addEventListener('canplay', function () {
    updateDuration();
    fixVideoHeight();
  });

  // Ensure height doesn't change when playing
  video.addEventListener('loadstart', fixVideoHeight);
  video.addEventListener('playing', fixVideoHeight);

  // Handle video errors
  video.addEventListener('error', function (e) {
    console.error('Video loading error:', e);
    const error = video.error;
    if (error) {
      let errorMsg = 'Video error: ';
      switch (error.code) {
        case error.MEDIA_ERR_ABORTED:
          errorMsg += 'Video loading aborted';
          break;
        case error.MEDIA_ERR_NETWORK:
          errorMsg += 'Network error loading video';
          break;
        case error.MEDIA_ERR_DECODE:
          errorMsg += 'Video decoding error';
          break;
        case error.MEDIA_ERR_SRC_NOT_SUPPORTED:
          errorMsg += 'Video format not supported';
          break;
        default:
          errorMsg += 'Unknown error';
      }
      console.error(errorMsg, 'Video source:', video.src || video.querySelector('source')?.src);
      durationDisplay.textContent = 'Error';
    }
  });

  // Play/Pause functionality
  function togglePlay() {
    if (video.paused) {
      fixVideoHeight();
      video.play().catch(err => console.error('Error playing video:', err));
      playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
      playOverlay.classList.add('hidden');
      container.classList.add('playing');
    } else {
      video.pause();
      playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
      playOverlay.classList.remove('hidden');
      container.classList.remove('playing');
    }
  }

  // Fix height on initial load
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fixVideoHeight);
  } else {
    setTimeout(fixVideoHeight, 100);
  }

  // Fix height on window resize
  window.addEventListener('resize', fixVideoHeight);

  playPauseBtn.addEventListener('click', function (e) {
    e.stopPropagation();
    togglePlay();
  });

  playButton.addEventListener('click', function (e) {
    e.stopPropagation();
    togglePlay();
  });

  playOverlay.addEventListener('click', function (e) {
    e.stopPropagation();
    togglePlay();
  });

  video.addEventListener('click', function (e) {
    if (e.target === video || e.target.classList.contains('custom-video-player')) {
      togglePlay();
    }
  });

  video.addEventListener('play', function () {
    playPauseBtn.innerHTML = '<i class="fas fa-pause"></i>';
    playOverlay.classList.add('hidden');
    container.classList.add('playing');
  });

  video.addEventListener('pause', function () {
    playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
    container.classList.remove('playing');
  });

  // Progress bar scrubbing
  progressSlider.addEventListener('input', function () {
    if (video.duration && isFinite(video.duration)) {
      const percent = this.value;
      video.currentTime = (percent / 100) * video.duration;
      progressFilled.style.width = percent + '%';
    }
  });

  progressBar.addEventListener('click', function (e) {
    if (video.duration && isFinite(video.duration)) {
      const rect = progressBar.getBoundingClientRect();
      const percent = ((e.clientX - rect.left) / rect.width) * 100;
      video.currentTime = (percent / 100) * video.duration;
      progressFilled.style.width = percent + '%';
      progressSlider.value = percent;
    }
  });

  // Update progress on time update
  video.addEventListener('timeupdate', updateProgress);

  // Volume control
  volumeSlider.addEventListener('input', function () {
    video.volume = this.value / 100;
    updateVolumeIcon(this.value);
  });

  function updateVolumeIcon(volume) {
    if (volume == 0) {
      volumeBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
    } else if (volume < 50) {
      volumeBtn.innerHTML = '<i class="fas fa-volume-down"></i>';
    } else {
      volumeBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
    }
  }

  volumeBtn.addEventListener('click', function () {
    if (video.volume > 0) {
      video.volume = 0;
      volumeSlider.value = 0;
      volumeBtn.innerHTML = '<i class="fas fa-volume-mute"></i>';
    } else {
      video.volume = 1;
      volumeSlider.value = 100;
      volumeBtn.innerHTML = '<i class="fas fa-volume-up"></i>';
    }
  });

  // Initialize volume icon
  updateVolumeIcon(volumeSlider.value);

  // Fullscreen functionality
  function enterFullscreen() {
    if (container.requestFullscreen) {
      container.requestFullscreen();
    } else if (container.webkitRequestFullscreen) {
      container.webkitRequestFullscreen();
    } else if (container.mozRequestFullScreen) {
      container.mozRequestFullScreen();
    } else if (container.msRequestFullscreen) {
      container.msRequestFullscreen();
    }
  }

  function exitFullscreen() {
    if (document.exitFullscreen) {
      document.exitFullscreen();
    } else if (document.webkitExitFullscreen) {
      document.webkitExitFullscreen();
    } else if (document.mozCancelFullScreen) {
      document.mozCancelFullScreen();
    } else if (document.msExitFullscreen) {
      document.msExitFullscreen();
    }
  }

  function updateFullscreenSize() {
    const wrapper = container.querySelector('.video-wrapper');
    if (document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement) {
      // In fullscreen
      container.style.width = '100vw';
      container.style.height = '100vh';
      if (wrapper) {
        wrapper.style.width = '100vw';
        wrapper.style.height = '100vh';
        wrapper.style.minHeight = '100vh';
        wrapper.style.maxHeight = '100vh';
      }
      video.style.width = '100vw';
      video.style.height = '100vh';
      video.style.maxWidth = '100vw';
      video.style.maxHeight = '100vh';
    } else {
      // Exit fullscreen - restore original
      container.style.width = '';
      container.style.height = '';
      if (wrapper) {
        wrapper.style.width = '';
        wrapper.style.height = '';
        wrapper.style.minHeight = '';
        wrapper.style.maxHeight = '';
      }
      video.style.width = '';
      video.style.height = '';
      video.style.maxWidth = '';
      video.style.maxHeight = '';
      fixVideoHeight();
    }
  }

  fullscreenBtn.addEventListener('click', function () {
    if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.mozFullScreenElement && !document.msFullscreenElement) {
      enterFullscreen();
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
    } else {
      exitFullscreen();
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
    }
  });

  document.addEventListener('fullscreenchange', function () {
    if (!document.fullscreenElement) {
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
    } else {
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
    }
    updateFullscreenSize();
  });

  document.addEventListener('webkitfullscreenchange', function () {
    if (!document.webkitFullscreenElement) {
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
    } else {
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
    }
    updateFullscreenSize();
  });

  document.addEventListener('mozfullscreenchange', function () {
    if (!document.mozFullScreenElement) {
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
    } else {
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
    }
    updateFullscreenSize();
  });

  document.addEventListener('msfullscreenchange', function () {
    if (!document.msFullscreenElement) {
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
    } else {
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
    }
    updateFullscreenSize();
  });

  // Hide controls when video ends
  video.addEventListener('ended', function () {
    playPauseBtn.innerHTML = '<i class="fas fa-play"></i>';
    playOverlay.classList.remove('hidden');
    container.classList.remove('playing');
  });
}

// Export functions for potential API integration
if (typeof module !== 'undefined' && module.exports) {
  module.exports = {
    extractYouTubeId,
    getYouTubeEmbedUrl,
    getFacebookVideoEmbedUrl,
    createVideoCard,
    loadExperiences,
    renderPagination,
    initializeCustomVideoControls
  };
}
