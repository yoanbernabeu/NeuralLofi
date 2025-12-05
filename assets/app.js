/**
 * Neural_Lofi - Application JavaScript Vanilla
 * Gestion de la génération musicale, du player audio et de la bibliothèque
 */

// Import CSS via AssetMapper
import './styles/app.css';

// === STATE ===
const state = {
    textures: [],
    library: [],
    currentTrackIndex: -1,
    isPlaying: false,
    isGenerating: false,
    pollingInterval: null,
    currentTaskId: null,
    currentStyle: null,
};

// === AUDIO CONTEXT (Web Audio API) ===
let audioContext = null;
let analyser = null;
let sourceNode = null;
let gainNode = null;

// === DOM ELEMENTS ===
let elements = {};

// === AUDIO ELEMENTS ===
const audio = new Audio();
const crossfadeAudio = new Audio();

// === CONSOLE LOGGER ===
function log(message, type = 'info') {
    const line = document.createElement('div');
    line.className = 'console-line' + (type === 'error' ? ' error' : '');
    line.textContent = message;
    elements.console.appendChild(line);
    elements.console.scrollTop = elements.console.scrollHeight;
}

// === TEXTURE SELECTION ===
function initTextureButtons() {
    document.querySelectorAll('.texture-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const texture = btn.dataset.texture;
            btn.classList.toggle('active');

            if (state.textures.includes(texture)) {
                state.textures = state.textures.filter(t => t !== texture);
            } else {
                state.textures.push(texture);
            }
        });
    });
}

// === GENERATION ===
async function startGeneration() {
    if (state.isGenerating) return;

    const selectedStyle = document.querySelector('input[name="style"]:checked').value;
    
    state.isGenerating = true;
    state.currentStyle = selectedStyle;
    elements.generateBtn.disabled = true;
    elements.generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion MusicGPT...';

    log(`[POST] /api/generate - Style: ${selectedStyle}, Textures: [${state.textures.join(', ')}]`);

    try {
        const response = await fetch('/api/generate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                style: selectedStyle,
                sounds: state.textures,
            }),
        });

        const data = await response.json();

        if (data.error) {
            throw new Error(data.error);
        }

        state.currentTaskId = data.taskId;
        log(`[RESP] Task ID: ${data.taskId} received. ETA: ~${data.eta}s`);
        
        elements.generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Génération en cours...';

        // Start polling
        startPolling(data.taskId, selectedStyle);

    } catch (error) {
        log(`[ERROR] ${error.message}`, 'error');
        resetGenerateButton();
    }
}

function startPolling(taskId, style) {
    state.pollingInterval = setInterval(async () => {
        try {
            const response = await fetch(`/api/status/${taskId}?style=${style}`);
            const data = await response.json();

            if (data.status === 'completed') {
                clearInterval(state.pollingInterval);
                state.pollingInterval = null;
                
                log(`[SUCCESS] Generation completed. Files ready.`);
                data.files.forEach(file => {
                    log(`+ ${file.url.split('/').pop()} created.`);
                });

                await refreshLibrary();
                resetGenerateButton();

            } else if (data.status === 'failed') {
                clearInterval(state.pollingInterval);
                state.pollingInterval = null;
                
                log(`[ERROR] ${data.error}`, 'error');
                resetGenerateButton();

            } else if (data.status === 'processing') {
                log(`[POLL] Status: ${data.progress || 'processing'}...`);
            }

        } catch (error) {
            log(`[ERROR] Polling failed: ${error.message}`, 'error');
        }
    }, 5000);
}

function resetGenerateButton() {
    state.isGenerating = false;
    state.currentTaskId = null;
    elements.generateBtn.disabled = false;
    elements.generateBtn.innerHTML = '<i class="fas fa-bolt"></i> Initialiser la Génération';
}

// === LIBRARY ===
async function refreshLibrary() {
    try {
        const response = await fetch('/api/library');
        state.library = await response.json();
        renderLibrary();
    } catch (error) {
        log(`[ERROR] Failed to load library: ${error.message}`, 'error');
    }
}

function renderLibrary() {
    elements.trackCount.textContent = `${state.library.length} tracks`;

    if (state.library.length === 0) {
        elements.trackList.innerHTML = `
            <div class="empty-library">
                <i class="fas fa-music"></i>
                <p>Aucun morceau généré</p>
                <p>Utilisez le générateur pour créer votre première track</p>
            </div>
        `;
        return;
    }

    elements.trackList.innerHTML = state.library.map((track, index) => `
        <div class="track-item ${state.currentTrackIndex === index ? 'playing' : ''}" data-index="${index}">
            <div class="track-icon">
                <i class="fas fa-music"></i>
            </div>
            <div class="track-info">
                <div class="track-title">${track.title} <span class="badge">${track.version}</span></div>
                <div class="track-meta">
                    <span style="color:var(--primary)">${track.styleDisplay}</span>
                    <span>${track.date}</span>
                    <span>${track.size}</span>
                </div>
            </div>
            <div class="track-actions">
                <button class="btn-icon btn-play-track" data-index="${index}"><i class="fas fa-play"></i></button>
                <a href="${track.url}" download class="btn-icon"><i class="fas fa-download"></i></a>
            </div>
        </div>
    `).join('');

    // Add click handlers
    document.querySelectorAll('.btn-play-track').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            loadTrack(parseInt(btn.dataset.index));
        });
    });

    document.querySelectorAll('.track-item').forEach(item => {
        item.addEventListener('dblclick', () => {
            loadTrack(parseInt(item.dataset.index));
        });
    });
}

// === PLAYER ===
function initAudioContext() {
    if (audioContext) return;

    audioContext = new (window.AudioContext || window.webkitAudioContext)();
    analyser = audioContext.createAnalyser();
    analyser.fftSize = 256;
    
    gainNode = audioContext.createGain();
    
    gainNode.connect(analyser);
    analyser.connect(audioContext.destination);
}

function loadTrack(index) {
    if (index < 0 || index >= state.library.length) return;

    initAudioContext();
    
    const track = state.library[index];
    state.currentTrackIndex = index;

    // Update UI
    elements.playerTitle.textContent = track.title;
    elements.playerMeta.textContent = `${track.styleDisplay} • ${track.version}`;
    renderLibrary();

    // Load audio
    audio.src = track.url;
    audio.load();
    
    // Connect to Web Audio API (only once - MediaElementSourceNode can only be created once per audio element)
    if (!sourceNode) {
        sourceNode = audioContext.createMediaElementSource(audio);
        sourceNode.connect(gainNode);
    }

    // Auto play
    playAudio();
}

function playAudio() {
    if (audioContext && audioContext.state === 'suspended') {
        audioContext.resume();
    }
    audio.play();
    state.isPlaying = true;
    updatePlayButton();
    startVisualizer();
}

function pauseAudio() {
    audio.pause();
    state.isPlaying = false;
    updatePlayButton();
}

function togglePlay() {
    if (state.currentTrackIndex === -1 && state.library.length > 0) {
        loadTrack(0);
        return;
    }
    
    if (state.isPlaying) {
        pauseAudio();
    } else {
        playAudio();
    }
}

function updatePlayButton() {
    const icon = state.isPlaying ? 'fa-pause' : 'fa-play';
    elements.playPauseBtn.innerHTML = `<i class="fas ${icon}"></i>`;
}

function playPrevious() {
    if (state.library.length === 0) return;
    let newIndex = state.currentTrackIndex - 1;
    if (newIndex < 0) newIndex = state.library.length - 1;
    loadTrack(newIndex);
}

function playNext() {
    if (state.library.length === 0) return;
    let newIndex = state.currentTrackIndex + 1;
    if (newIndex >= state.library.length) newIndex = 0;
    loadTrack(newIndex);
}

function crossfadeToNext() {
    if (state.library.length <= 1) {
        playNext();
        return;
    }

    const nextIndex = (state.currentTrackIndex + 1) % state.library.length;
    const nextTrack = state.library[nextIndex];

    // Setup crossfade audio
    crossfadeAudio.src = nextTrack.url;
    crossfadeAudio.volume = 0;
    crossfadeAudio.play();

    // Crossfade over 3 seconds
    const fadeDuration = 3000;
    const fadeSteps = 30;
    const fadeInterval = fadeDuration / fadeSteps;
    let step = 0;

    const fadeTimer = setInterval(() => {
        step++;
        const progress = step / fadeSteps;
        
        audio.volume = 1 - progress;
        crossfadeAudio.volume = progress;

        if (step >= fadeSteps) {
            clearInterval(fadeTimer);
            
            // Switch to new track
            audio.pause();
            audio.src = nextTrack.url;
            audio.volume = 1;
            
            state.currentTrackIndex = nextIndex;
            elements.playerTitle.textContent = nextTrack.title;
            elements.playerMeta.textContent = `${nextTrack.styleDisplay} • ${nextTrack.version}`;
            renderLibrary();

            // Continue playback on main audio
            audio.play();
            crossfadeAudio.pause();
            crossfadeAudio.src = '';
        }
    }, fadeInterval);
}

function formatTime(seconds) {
    if (isNaN(seconds)) return '0:00';
    const mins = Math.floor(seconds / 60);
    const secs = Math.floor(seconds % 60);
    return `${mins}:${secs.toString().padStart(2, '0')}`;
}

function updateProgress() {
    if (audio.duration) {
        const progress = (audio.currentTime / audio.duration) * 100;
        elements.progressFill.style.width = `${progress}%`;
        elements.currentTime.textContent = formatTime(audio.currentTime);
        elements.totalTime.textContent = formatTime(audio.duration);
    }
}

function seek(e) {
    const rect = elements.progressBar.getBoundingClientRect();
    const percent = (e.clientX - rect.left) / rect.width;
    audio.currentTime = percent * audio.duration;
}

function setVolume(value) {
    audio.volume = value / 100;
}

// === VISUALIZER ===
let canvas = null;
let ctx = null;
let animationId = null;

function resizeCanvas() {
    if (!canvas) return;
    const playerBar = document.querySelector('.player-bar');
    canvas.width = playerBar.offsetWidth;
    canvas.height = playerBar.offsetHeight;
}

function startVisualizer() {
    if (animationId) return;
    drawVisualizer();
}

function drawVisualizer() {
    animationId = requestAnimationFrame(drawVisualizer);
    
    if (!ctx) return;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    
    if (!state.isPlaying || !analyser) return;

    const bufferLength = analyser.frequencyBinCount;
    const dataArray = new Uint8Array(bufferLength);
    analyser.getByteFrequencyData(dataArray);

    const barWidth = canvas.width / bufferLength * 2.5;
    let x = 0;

    ctx.fillStyle = 'rgba(189, 0, 255, 0.3)';

    for (let i = 0; i < bufferLength; i++) {
        const barHeight = (dataArray[i] / 255) * canvas.height * 0.8;
        
        ctx.fillRect(x, canvas.height - barHeight, barWidth - 2, barHeight);
        x += barWidth;
    }
}

// === EVENT LISTENERS ===
function initEventListeners() {
    // Generate button
    elements.generateBtn.addEventListener('click', startGeneration);

    // Player controls
    elements.playPauseBtn.addEventListener('click', togglePlay);
    elements.prevBtn.addEventListener('click', playPrevious);
    elements.nextBtn.addEventListener('click', playNext);
    elements.progressBar.addEventListener('click', seek);
    elements.volumeSlider.addEventListener('input', (e) => setVolume(e.target.value));

    // Audio events
    audio.addEventListener('timeupdate', updateProgress);
    audio.addEventListener('ended', () => {
        // Crossfade to next track
        crossfadeToNext();
    });
    audio.addEventListener('loadedmetadata', updateProgress);

    // Resize canvas
    window.addEventListener('resize', resizeCanvas);
}

// === INIT ===
function init() {
    // Cache DOM elements
    elements = {
        console: document.getElementById('console'),
        trackList: document.getElementById('track-list'),
        trackCount: document.getElementById('track-count'),
        generateBtn: document.getElementById('generateBtn'),
        playPauseBtn: document.getElementById('playPauseBtn'),
        prevBtn: document.getElementById('prevBtn'),
        nextBtn: document.getElementById('nextBtn'),
        progressBar: document.getElementById('progressBar'),
        progressFill: document.getElementById('progressFill'),
        currentTime: document.getElementById('currentTime'),
        totalTime: document.getElementById('totalTime'),
        volumeSlider: document.getElementById('volumeSlider'),
        playerTitle: document.getElementById('player-title'),
        playerMeta: document.getElementById('player-meta'),
        visualizer: document.getElementById('visualizer'),
    };

    // Setup canvas
    canvas = elements.visualizer;
    ctx = canvas.getContext('2d');

    initTextureButtons();
    initEventListeners();
    resizeCanvas();
    refreshLibrary();
    
    // Set initial volume
    setVolume(elements.volumeSlider.value);

    log('Neural_Lofi initialized.');
    log('Ready to generate music...');
}

// Start app when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
