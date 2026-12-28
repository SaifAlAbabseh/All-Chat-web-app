
function renderImage() {
    let fileField = document.getElementById("picField");
    let file = fileField.files[0];
    let absolutePath = URL.createObjectURL(file);
    let imageRenderBox;
    if (!(imageRenderBox = document.getElementById("imageRenderBox"))) {
        imageRenderBox = document.createElement("img");
        imageRenderBox.setAttribute("id", "imageRenderBox");
    }
    imageRenderBox.setAttribute("src", absolutePath);
    document.getElementById("imageRenderOuterBox").appendChild(imageRenderBox);
}

function generateURL(path, pathPrevHowMuch) {
    const pathPrev = "../".repeat(pathPrevHowMuch);
    return fetch(`${pathPrev}js_env.php?var=PUBLIC_SITE_URL`)
        .then(response => response.json())
        .then(env => {
            urlMainPath = env.PUBLIC_SITE_URL;
            let origin = window.location.origin;
            let fullLink = `${origin}/${urlMainPath}/`;
            return fullLink + path;
        });
}

function showBlurOnTop() {
    const messagesBox = document.getElementById("messages");
    messagesBox.classList.toggle("at-top", messagesBox.scrollTop === 0);
}

function checkChatIfEmpty(messagesContainer) {
    const messsages = document.getElementsByClassName("message-container-outer");
    if (messsages.length === 0) {
        messagesContainer.innerHTML = "";
    }
}

// Global Custom Audio Player Logic
let currentAudio = null;
let currentPlayBtn = null;

document.addEventListener('click', function(e) {
    if (e.target.closest('.audio-play-btn')) {
        const btn = e.target.closest('.audio-play-btn');
        const playerDiv = btn.closest('.custom-audio-player');
        const src = playerDiv.getAttribute('data-src');
        const progressDiv = playerDiv.querySelector('.audio-progress-bar');
        const timeSpan = playerDiv.querySelector('.audio-time');
        
        if (currentAudio && currentAudio.src.includes(src)) {
            if (currentAudio.paused) {
                currentAudio.play();
                btn.innerHTML = '⏸';
            } else {
                currentAudio.pause();
                btn.innerHTML = '▶';
            }
        } else {
            if (currentAudio) {
                currentAudio.pause();
                if (currentPlayBtn) currentPlayBtn.innerHTML = '▶';
            }
            currentAudio = new Audio(src);
            currentPlayBtn = btn;
            
            currentAudio.addEventListener('timeupdate', () => {
                if (!currentAudio.duration) return;
                const percent = (currentAudio.currentTime / currentAudio.duration) * 100;
                progressDiv.style.width = percent + '%';
                
                let mins = Math.floor(currentAudio.currentTime / 60);
                let secs = Math.floor(currentAudio.currentTime % 60);
                if (secs < 10) secs = '0' + secs;
                timeSpan.innerText = mins + ':' + secs;
            });
            
            currentAudio.addEventListener('ended', () => {
                btn.innerHTML = '▶';
                progressDiv.style.width = '0%';
                timeSpan.innerText = '0:00';
            });
            
            currentAudio.play();
            btn.innerHTML = '⏸';
        }
    }
    
    // Scrubbing/Seeking logic
    if (e.target.closest('.audio-progress-container')) {
        if (!currentAudio) return;
        const container = e.target.closest('.audio-progress-container');
        const playerDiv = container.closest('.custom-audio-player');
        const src = playerDiv.getAttribute('data-src');
        
        // Only seek if this is the currently loaded audio
        if (currentAudio.src.includes(src) && currentAudio.duration) {
            const rect = container.getBoundingClientRect();
            const clickX = e.clientX - rect.left;
            const percent = clickX / rect.width;
            currentAudio.currentTime = percent * currentAudio.duration;
        }
    }
});

// --- Custom Alert Implementation ---
document.addEventListener('DOMContentLoaded', () => {
    if (window.pendingAlerts && window.pendingAlerts.length > 0) {
        window.pendingAlerts.forEach(msg => window.customAlert(msg));
        window.pendingAlerts = [];
    }
});

window.customAlert = function(message) {
    function createAlert() {
        let modal = document.getElementById('globalCustomAlertModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'globalCustomAlertModal';
            modal.className = 'custom-modal';
            modal.style.zIndex = '99999';
            modal.innerHTML = `
                <div class="custom-modal-content">
                    <h3 style="color:#F76D57; margin-bottom: 20px; font-size: 1.4rem;">Notice</h3>
                    <p id="globalCustomAlertText" style="color:#ccc; margin-bottom: 30px; font-size: 1.1rem; line-height: 1.4;"></p>
                    <div class="custom-modal-actions" style="justify-content: center;">
                        <button onclick="closeCustomAlert()" class="btn-confirm" style="min-width: 120px;">OK</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        document.getElementById('globalCustomAlertText').innerText = message;
        modal.style.display = "flex";
        setTimeout(() => modal.classList.add("show"), 10);
    }

        if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', createAlert);
    } else {
        createAlert();
    }
};

window.customConfirm = function(message, formElement, btnName, btnValue) {
    function createConfirm() {
        let modal = document.getElementById('globalCustomConfirmModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'globalCustomConfirmModal';
            modal.className = 'custom-modal';
            modal.style.zIndex = '99999';
            modal.innerHTML = `
                <div class="custom-modal-content">
                    <h3 style="color:#F76D57; margin-bottom: 20px; font-size: 1.4rem;">Confirmation</h3>
                    <p id="globalCustomConfirmText" style="color:#ccc; margin-bottom: 30px; font-size: 1.1rem; line-height: 1.4;"></p>
                    <div class="custom-modal-actions">
                        <button id="customConfirmCancelBtn" class="btn-cancel">Cancel</button>
                        <button id="customConfirmConfirmBtn" class="btn-confirm">Confirm</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        document.getElementById('globalCustomConfirmText').innerText = message;
        
        let cancelBtn = document.getElementById('customConfirmCancelBtn');
        let confirmBtn = document.getElementById('customConfirmConfirmBtn');
        
        // Remove old event listeners
        let newCancelBtn = cancelBtn.cloneNode(true);
        cancelBtn.parentNode.replaceChild(newCancelBtn, cancelBtn);
        let newConfirmBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
        
        newCancelBtn.addEventListener('click', () => {
            modal.classList.remove("show");
            setTimeout(() => { modal.style.display = "none"; }, 300);
        });
        
        newConfirmBtn.addEventListener('click', () => {
            modal.classList.remove("show");
            setTimeout(() => { modal.style.display = "none"; }, 300);
            
            // Submit form with button data
            let hidden = document.createElement("input");
            hidden.type = "hidden";
            hidden.name = btnName;
            hidden.value = btnValue;
            formElement.appendChild(hidden);
            formElement.submit();
        });
        
        modal.style.display = "flex";
        setTimeout(() => modal.classList.add("show"), 10);
    }
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', createConfirm);
    } else {
        createConfirm();
    }
    return false; // Prevents default form submission
};

window.closeCustomAlert = function() {
    let modal = document.getElementById('globalCustomAlertModal');
    if (modal) {
        modal.classList.remove("show");
        setTimeout(() => {
            modal.style.display = "none";
        }, 300);
    }
};

// --- Common Loading Spinner Component ---
let activeLoadingTimer = null;
let activeLoadingSocketCleanup = null;

function clearActiveLoadingState() {
    if (activeLoadingTimer !== null) {
        clearTimeout(activeLoadingTimer);
        activeLoadingTimer = null;
    }
    if (typeof activeLoadingSocketCleanup === 'function') {
        const cleanup = activeLoadingSocketCleanup;
        activeLoadingSocketCleanup = null;
        cleanup();
    }
}

function resolveSocket(socketOrGetter) {
    if (typeof socketOrGetter === 'function') {
        return socketOrGetter();
    }
    return socketOrGetter || null;
}

function updateLoadingLabel(label) {
    const loader = document.getElementById('loading_box_outer_id');
    if (!loader) return;
    const text = loader.querySelector('.loading_label');
    if (text && label) {
        text.textContent = label;
    }
}

function waitForSocketThenFinish(socketOrGetter, options, finish) {
    const { maxWait = 15000, connectingLabel = 'Connecting...' } = options;
    const ws = resolveSocket(socketOrGetter);

    // No socket, already open, or already failed/closed: finish immediately.
    if (!ws || ws.readyState !== WebSocket.CONNECTING) {
        finish();
        return;
    }

    updateLoadingLabel(connectingLabel);

    let done = false;
    let waitTimer = null;

    const cleanup = () => {
        if (waitTimer !== null) {
            clearTimeout(waitTimer);
            waitTimer = null;
        }
        ws.removeEventListener('open', onSettled);
        ws.removeEventListener('error', onSettled);
        ws.removeEventListener('close', onSettled);
    };

    const onSettled = () => {
        if (done) return;
        done = true;
        cleanup();
        if (activeLoadingSocketCleanup === cleanup) {
            activeLoadingSocketCleanup = null;
        }
        finish();
    };

    activeLoadingSocketCleanup = cleanup;
    ws.addEventListener('open', onSettled);
    ws.addEventListener('error', onSettled);
    ws.addEventListener('close', onSettled);

    if (maxWait > 0) {
        waitTimer = setTimeout(onSettled, maxWait);
    }
}

function createLoadingBoxElement(label = 'Loading') {
    const existing = document.getElementById('loading_box_outer_id');
    if (existing) {
        existing.remove();
    }

    const wrapper = document.createElement('div');
    wrapper.id = 'loading_box_outer_id';
    wrapper.className = 'loading_box_outer';
    wrapper.setAttribute('role', 'status');
    wrapper.setAttribute('aria-live', 'polite');

    const spinner = document.createElement('div');
    spinner.className = 'loading_bar';

    const text = document.createElement('h3');
    text.className = 'loading_label';
    text.textContent = label;

    wrapper.appendChild(spinner);
    wrapper.appendChild(text);
    return wrapper;
}

function hideMainBoxBeforeLoading(boxId, options = {}) {
    if (!boxId) return;
    const { immediate = false, fadeOutDuration = 300 } = options;
    const el = document.getElementById(boxId);
    if (!el) return;

    el.style.pointerEvents = 'none';
    el.style.userSelect = 'none';

    if (immediate || !window.jQuery) {
        el.style.opacity = '0';
    } else {
        $(el).stop(true, true).animate({ opacity: 0 }, fadeOutDuration);
    }
}

function showLoadingBox(options = {}) {
    const {
        label = 'Loading',
        immediate = false,
        fadeInDuration = 1000
    } = options;

    const loader = createLoadingBoxElement(label);
    if (immediate || !window.jQuery) {
        loader.style.opacity = '1';
        document.body.appendChild(loader);
    } else {
        loader.style.opacity = '0';
        document.body.appendChild(loader);
        $(loader).stop(true, true).animate({ opacity: 1 }, fadeInDuration);
    }
    return loader;
}

function hideLoadingBox(boxId = null, options = {}) {
    const { immediate = true, fadeOutDuration = 1000 } = options;
    clearActiveLoadingState();

    if (boxId) {
        const el = document.getElementById(boxId);
        if (el) {
            el.style.pointerEvents = 'all';
            el.style.userSelect = 'auto';
            if (immediate || !window.jQuery) {
                if (window.jQuery) {
                    $(el).stop(true, true);
                }
                el.style.opacity = '1';
            } else {
                $(el).stop(true, true).animate({ opacity: 1 }, fadeOutDuration);
            }
        }
    }

    const loader = document.getElementById('loading_box_outer_id');
    if (!loader) return;

    if (immediate || !window.jQuery) {
        if (window.jQuery) {
            $(loader).stop(true, true);
        }
        loader.remove();
    } else {
        $(loader).stop(true, true).animate({ opacity: 0 }, fadeOutDuration, function() {
            loader.remove();
        });
    }
}

function returnAfterLoading(boxId, options = {}) {
    const {
        duration = 5000,
        fadeOutDuration = 1000,
        onComplete = null,
        socket = null,
        maxWait = 15000,
        connectingLabel = 'Connecting...'
    } = options;

    clearActiveLoadingState();

    const finish = () => {
        if (typeof onComplete === 'function') {
            onComplete();
            return;
        }
        hideLoadingBox(boxId, { immediate: false, fadeOutDuration });
    };

    activeLoadingTimer = setTimeout(function() {
        activeLoadingTimer = null;
        if (socket) {
            waitForSocketThenFinish(socket, { maxWait, connectingLabel }, finish);
        } else {
            finish();
        }
    }, duration);
}

function startLoading(boxId, options = {}) {
    const {
        label = 'Loading',
        duration = 5000,
        immediateHide = false,
        fadeOutDuration = 300,
        fadeInDuration = 1000,
        returnFadeDuration = 1000,
        immediateShow = false,
        onComplete = null,
        socket = null,
        maxWait = 15000,
        connectingLabel = 'Connecting...'
    } = options;

    hideMainBoxBeforeLoading(boxId, {
        immediate: immediateHide,
        fadeOutDuration
    });
    showLoadingBox({
        label,
        immediate: immediateShow,
        fadeInDuration
    });
    returnAfterLoading(boxId, {
        duration,
        fadeOutDuration: returnFadeDuration,
        onComplete,
        socket,
        maxWait,
        connectingLabel
    });
}

// --- Reusable Password Visibility Toggle ---
const PASSWORD_EYE_OPEN_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
const PASSWORD_EYE_OFF_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';

function setPasswordVisibility(input, btn, visible) {
    input.type = visible ? 'text' : 'password';
    btn.innerHTML = visible ? PASSWORD_EYE_OFF_SVG : PASSWORD_EYE_OPEN_SVG;
    btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    btn.setAttribute('title', visible ? 'Hide password' : 'Show password');
    btn.setAttribute('aria-pressed', visible ? 'true' : 'false');
}

function initPasswordToggles(root = document) {
    const inputs = root.querySelectorAll('input[data-password-toggle]');
    inputs.forEach(input => {
        if (input.dataset.passwordToggleInitialized === 'true') return;
        input.dataset.passwordToggleInitialized = 'true';

        const wrapper = document.createElement('div');
        wrapper.className = 'password-field-wrapper';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'password-toggle-btn';
        setPasswordVisibility(input, btn, false);

        btn.addEventListener('click', () => {
            setPasswordVisibility(input, btn, input.type === 'password');
        });

        wrapper.appendChild(btn);

        if (input.form && !input.form.dataset.passwordToggleResetBound) {
            input.form.dataset.passwordToggleResetBound = 'true';
            input.form.addEventListener('reset', () => {
                input.form.querySelectorAll('input[data-password-toggle]').forEach(pw => {
                    const toggleBtn = pw.parentElement && pw.parentElement.querySelector('.password-toggle-btn');
                    if (toggleBtn) setPasswordVisibility(pw, toggleBtn, false);
                });
            });
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initPasswordToggles());
} else {
    initPasswordToggles();
}