/**
 * FVAudioManager - a single reusable Web Audio API manager for the whole
 * site. There is no visible sound toggle (per spec). It attempts to
 * initialize on load, then silently resumes on the very first user
 * gesture (click/tap/wheel/scroll/keydown) with no permission prompt. If
 * the browser never grants an interaction, or Web Audio is unavailable,
 * every method here is a safe no-op and the site remains fully usable.
 *
 * All ambient and VFX sounds are synthesized in-browser (oscillators +
 * filtered noise) rather than loaded from audio files, so the experience
 * has zero extra network weight and no binary assets to manage - a real
 * mastered ambient bed / VFX library can be swapped in later by replacing
 * the internals of this module only.
 */
(function (global) {
	'use strict';

	function FVAudioManager() {
		this.ctx = null;
		this.master = null;
		this.ambientStarted = false;
		this.ready = false;
		this.lastPlayed = {};
	}

	FVAudioManager.prototype.init = function () {
		if (this.ctx) return;
		var AC = global.AudioContext || global.webkitAudioContext;
		if (!AC) return;
		try {
			this.ctx = new AC();
			this.master = this.ctx.createGain();
			this.master.gain.value = 0.5;
			this.master.connect(this.ctx.destination);
			this.ready = true;
			this._bindGestureResume();
		} catch (e) {
			this.ctx = null;
		}
	};

	FVAudioManager.prototype._bindGestureResume = function () {
		var self = this;
		var resume = function () {
			if (!self.ctx) return;
			if (self.ctx.state === 'suspended') {
				self.ctx.resume().catch(function () {});
			}
			self.startAmbient();
			['click', 'touchstart', 'keydown', 'wheel', 'scroll'].forEach(function (evt) {
				document.removeEventListener(evt, resume, { passive: true });
			});
		};
		['click', 'touchstart', 'keydown', 'wheel', 'scroll'].forEach(function (evt) {
			document.addEventListener(evt, resume, { passive: true, once: false });
		});
	};

	/** Continuous, very low volume ambient bed - two detuned pads + slow LFO swell. */
	FVAudioManager.prototype.startAmbient = function () {
		if (!this.ready || this.ambientStarted) return;
		this.ambientStarted = true;
		var ctx = this.ctx;

		var bed = ctx.createGain();
		bed.gain.value = 0.0001;
		bed.connect(this.master);

		var filter = ctx.createBiquadFilter();
		filter.type = 'lowpass';
		filter.frequency.value = 900;
		filter.connect(bed);

		[110, 165, 220].forEach(function (freq, i) {
			var osc = ctx.createOscillator();
			osc.type = i === 1 ? 'sine' : 'triangle';
			osc.frequency.value = freq;
			var g = ctx.createGain();
			g.gain.value = 0.05 / (i + 1);
			osc.connect(g);
			g.connect(filter);
			osc.start();
		});

		// Slow LFO swell so the loop never sounds static or obviously repeating.
		var lfo = ctx.createOscillator();
		lfo.frequency.value = 0.045;
		var lfoGain = ctx.createGain();
		lfoGain.gain.value = 0.015;
		lfo.connect(lfoGain);
		lfoGain.connect(bed.gain);
		lfo.start();

		// Gentle fade-in crossfade avoids any audible "loop point".
		var now = ctx.currentTime;
		bed.gain.setValueAtTime(0.0001, now);
		bed.gain.linearRampToValueAtTime(0.02, now + 4);
	};

	FVAudioManager.prototype._throttle = function (key, ms) {
		var now = performance.now();
		if (this.lastPlayed[key] && now - this.lastPlayed[key] < ms) return false;
		this.lastPlayed[key] = now;
		return true;
	};

	FVAudioManager.prototype._envelope = function (gainNode, peak, attack, release, startAt) {
		var ctx = this.ctx;
		var t = startAt || ctx.currentTime;
		gainNode.gain.setValueAtTime(0.0001, t);
		gainNode.gain.exponentialRampToValueAtTime(peak, t + attack);
		gainNode.gain.exponentialRampToValueAtTime(0.0001, t + attack + release);
	};

	FVAudioManager.prototype._noiseBurst = function (duration, peak, filterFreq, filterType) {
		var ctx = this.ctx;
		var bufferSize = Math.floor(ctx.sampleRate * duration);
		var buffer = ctx.createBuffer(1, bufferSize, ctx.sampleRate);
		var data = buffer.getChannelData(0);
		for (var i = 0; i < bufferSize; i++) {
			data[i] = (Math.random() * 2 - 1) * (1 - i / bufferSize);
		}
		var src = ctx.createBufferSource();
		src.buffer = buffer;
		var filter = ctx.createBiquadFilter();
		filter.type = filterType || 'bandpass';
		filter.frequency.value = filterFreq || 2200;
		var gain = ctx.createGain();
		this._envelope(gain, peak, 0.01, duration);
		src.connect(filter);
		filter.connect(gain);
		gain.connect(this.master);
		src.start();
		src.stop(ctx.currentTime + duration + 0.05);
	};

	FVAudioManager.prototype._tone = function (freqStart, freqEnd, duration, peak, type) {
		var ctx = this.ctx;
		var osc = ctx.createOscillator();
		osc.type = type || 'sine';
		osc.frequency.setValueAtTime(freqStart, ctx.currentTime);
		if (freqEnd && freqEnd !== freqStart) {
			osc.frequency.exponentialRampToValueAtTime(freqEnd, ctx.currentTime + duration);
		}
		var gain = ctx.createGain();
		this._envelope(gain, peak, 0.015, duration);
		osc.connect(gain);
		gain.connect(this.master);
		osc.start();
		osc.stop(ctx.currentTime + duration + 0.05);
	};

	/**
	 * play(event) - VFX event sounds, all short and very quiet:
	 * enter, approach, screening, verified, exit, filterChange
	 */
	FVAudioManager.prototype.play = function (event) {
		if (!this.ready || !this.ctx || this.ctx.state !== 'running') return;
		try {
			switch (event) {
				case 'enter':
					if (this._throttle('enter', 400)) this._noiseBurst(0.35, 0.02, 3200, 'highpass');
					break;
				case 'approach':
					if (this._throttle('approach', 1800)) this._noiseBurst(0.5, 0.015, 1800, 'bandpass');
					break;
				case 'screening':
					if (this._throttle('screening', 900)) this._tone(420, 900, 0.35, 0.03, 'sine');
					break;
				case 'verified':
					if (this._throttle('verified', 600)) {
						this._tone(1046, 1046, 0.12, 0.045, 'sine');
						var self = this;
						setTimeout(function () { self._tone(1568, 1568, 0.18, 0.035, 'sine'); }, 90);
					}
					break;
				case 'exit':
					if (this._throttle('exit', 1200)) this._tone(600, 300, 0.4, 0.025, 'triangle');
					break;
				case 'filterChange':
					if (this._throttle('filterChange', 150)) this._noiseBurst(0.08, 0.03, 4200, 'highpass');
					break;
			}
		} catch (e) { /* audio must never break the UI */ }
	};

	global.FVAudio = new FVAudioManager();
	document.addEventListener('DOMContentLoaded', function () {
		global.FVAudio.init();
	});
})(window);
