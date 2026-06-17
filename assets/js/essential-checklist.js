(function () {
    'use strict';

    var SPEEDS = [1, 1.25, 1.5, 2];
    var BAR_COUNT = 72;

    function initAudio(shell) {
        var widget = shell.querySelector('[data-ecl-audio]');
        if (!widget || widget.dataset.eclReady === '1') {
            return;
        }
        widget.dataset.eclReady = '1';

        var audio = widget.querySelector('[data-ecl-audio-el]');
        var playBtn = widget.querySelector('[data-ecl-play]');
        var playIcon = widget.querySelector('[data-ecl-play-icon]');
        var pauseIcon = widget.querySelector('[data-ecl-pause-icon]');
        var waveform = widget.querySelector('[data-ecl-waveform]');
        var barsWrap = widget.querySelector('[data-ecl-bars]');
        var speedBtn = widget.querySelector('[data-ecl-speed]');
        var timeCurrent = widget.querySelector('[data-ecl-time-current]');
        var timeTotal = widget.querySelector('[data-ecl-time-total]');

        if (!audio || !playBtn || !barsWrap || !waveform) {
            return;
        }

        var speedIndex = 0;
        var heights = buildBarHeights(BAR_COUNT);

        heights.forEach(function (h) {
            var bar = document.createElement('span');
            bar.className = 'ecl-bar is-empty';
            bar.style.height = h + '%';
            barsWrap.appendChild(bar);
        });

        var bars = barsWrap.querySelectorAll('.ecl-bar');

        playBtn.addEventListener('click', function () {
            if (audio.paused) {
                audio.play().catch(function () {});
            } else {
                audio.pause();
            }
        });

        audio.addEventListener('play', setPlayingUi);
        audio.addEventListener('pause', setPausedUi);
        audio.addEventListener('ended', setPausedUi);
        audio.addEventListener('loadedmetadata', updateTimeDisplay);
        audio.addEventListener('durationchange', updateTimeDisplay);
        audio.addEventListener('timeupdate', updateProgress);

        waveform.addEventListener('click', seekFromEvent);

        waveform.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                audio.currentTime = Math.min(audio.duration || 0, audio.currentTime + 5);
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                audio.currentTime = Math.max(0, audio.currentTime - 5);
            } else if (e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                playBtn.click();
            }
        });

        if (speedBtn) {
            speedBtn.addEventListener('click', function () {
                speedIndex = (speedIndex + 1) % SPEEDS.length;
                audio.playbackRate = SPEEDS[speedIndex];
                speedBtn.textContent = SPEEDS[speedIndex] === 1 ? '1x' : SPEEDS[speedIndex] + 'x';
            });
        }

        function setPlayingUi() {
            if (playIcon) {
                playIcon.hidden = true;
            }
            if (pauseIcon) {
                pauseIcon.hidden = false;
            }
            playBtn.setAttribute('aria-label', 'Pause audio');
        }

        function setPausedUi() {
            if (playIcon) {
                playIcon.hidden = false;
            }
            if (pauseIcon) {
                pauseIcon.hidden = true;
            }
            playBtn.setAttribute('aria-label', 'Play audio');
        }

        function formatTime(seconds) {
            if (!isFinite(seconds) || seconds < 0) {
                return '0:00';
            }

            var totalSeconds = Math.floor(seconds);
            var minutes = Math.floor(totalSeconds / 60);
            var secs = totalSeconds % 60;

            return minutes + ':' + (secs < 10 ? '0' : '') + secs;
        }

        function updateTimeDisplay() {
            if (timeTotal) {
                timeTotal.textContent = formatTime(audio.duration);
            }
            if (timeCurrent) {
                timeCurrent.textContent = formatTime(audio.currentTime);
            }
        }

        function updateProgress() {
            var duration = audio.duration;

            updateTimeDisplay();

            if (!duration || !isFinite(duration)) {
                return;
            }

            var pct = Math.min(100, Math.max(0, (audio.currentTime / duration) * 100));
            var filledCount = Math.round((pct / 100) * bars.length);

            for (var i = 0; i < bars.length; i++) {
                if (i < filledCount) {
                    bars[i].classList.add('is-filled');
                    bars[i].classList.remove('is-empty');
                } else {
                    bars[i].classList.remove('is-filled');
                    bars[i].classList.add('is-empty');
                }
            }

            waveform.setAttribute('aria-valuenow', String(Math.round(pct)));
        }

        function seekFromEvent(e) {
            var duration = audio.duration;
            if (!duration || !isFinite(duration)) {
                return;
            }
            var rect = waveform.getBoundingClientRect();
            var ratio = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
            audio.currentTime = ratio * duration;
        }

        setPausedUi();
        updateTimeDisplay();
    }

    function buildBarHeights(count) {
        var heights = [];
        for (var i = 0; i < count; i++) {
            var wave = Math.sin(i * 0.35) * 0.35 + Math.sin(i * 0.12) * 0.25;
            var h = 28 + Math.abs(wave) * 52 + (i % 5) * 3;
            heights.push(Math.min(95, Math.max(18, h)));
        }
        return heights;
    }

    function initNav(shell) {
        var links = shell.querySelectorAll('.ecl-toc-link');
        var headings = shell.querySelectorAll('.ecl-heading[id]');

        if (!links.length || !headings.length) {
            return;
        }

        var linkMap = {};
        links.forEach(function (link) {
            var id = (link.getAttribute('href') || '').replace(/^#/, '');
            if (id) {
                linkMap[id] = link;
            }

            link.addEventListener('click', function (event) {
                var targetId = (link.getAttribute('href') || '').replace(/^#/, '');
                var target = targetId ? document.getElementById(targetId) : null;

                if (!target) {
                    return;
                }

                event.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                history.replaceState(null, '', '#' + targetId);
                setActive(link);
            });
        });

        function setActive(activeLink) {
            links.forEach(function (link) {
                link.classList.toggle('is-active', link === activeLink);
            });
        }

        function setActiveById(id) {
            if (linkMap[id]) {
                setActive(linkMap[id]);
            }
        }

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(
                function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            setActiveById(entry.target.id);
                        }
                    });
                },
                {
                    root: null,
                    rootMargin: '-20% 0px -65% 0px',
                    threshold: 0,
                }
            );

            headings.forEach(function (heading) {
                observer.observe(heading);
            });
        }

        var initialHash = (window.location.hash || '').replace(/^#/, '');
        if (initialHash && linkMap[initialHash]) {
            setActiveById(initialHash);
        } else if (links[0]) {
            links[0].classList.add('is-active');
        }
    }

    function initShell(shell) {
        initAudio(shell);
        initNav(shell);
    }

    function reloadAllAudio() {
        setTimeout(function () {
            document.querySelectorAll('.ecl-audio-el').forEach(a => a.load());
            console.log('-audio loaded-');
        }, 500);
    }

    function boot() {
        document.querySelectorAll('.ecl-shell').forEach(initShell);
        reloadAllAudio();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
