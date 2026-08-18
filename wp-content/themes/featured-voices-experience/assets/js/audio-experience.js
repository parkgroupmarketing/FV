/**
 * FVXAudio - the Featured Voices sound environment. A single reusable
 * Web Audio manager shared across every page. No visible control. Arms on
 * load, silently activates on the visitor's first interaction (click, tap,
 * scroll, wheel, keydown) with no permission prompt. Every sound is
 * synthesized in-browser (oscillators + filtered noise) - there is no
 * audio file to fetch, so nothing here can ever block or slow the page.
 *
 * Palette: think luxury screening room / premium gallery installation, not
 * a game. Ambient bed stays under a soft ceiling; every event sound is a
 * short, refined accent.
 */
(function (global) {
	'use strict';

	function FVXAudioEngine() {
		this.ctx = null;
		this.master = null;
		this.ambientStarted = false;
		this.ready = false;
		this.last = {};
	}

	FVXAudioEngine.prototype.init = function () {
		if (this.ctx) return;
		var AC = global.AudioContext || global.webkitAudioContext;
		if (!AC) return;
		try {
			this.ctx = new AC();
			this.master = this.ctx.createGain();
			this.master.gain.value = 0.55;
			this.master.connect(this.ctx.destination);
			this.ready = true;
			this._armGesture();
		} catch (e) { this.ctx = null; }
	};

	FVXAudioEngine.prototype._armGesture = function () {
		var self = this;
		var resume = function () {
			if (!self.ctx) return;
			if (self.ctx.state === 'suspended') self.ctx.resume().catch(function () {});
			self.startAmbient();
			['click', 'touchstart', 'keydown', 'wheel', 'scroll'].forEach(function (evt) {
				document.removeEventListener(evt, resume, { passive: true });
			});
		};
		['click', 'touchstart', 'keydown', 'wheel', 'scroll'].forEach(function (evt) {
			document.addEventListener(evt, resume, { passive: true });
		});
	};

	FVXAudioEngine.prototype.startAmbient = function () {
		if (!this.ready || this.ambientStarted) return;
		this.ambientStarted = true;
		var ctx = this.ctx;

		var bed = ctx.createGain();
		bed.gain.value = 0.0001;
		bed.connect(this.master);

		var filter = ctx.createBiquadFilter();
		filter.type = 'lowpass';
		filter.frequency.value = 780;
		filter.Q.value = 0.4;
		filter.connect(bed);

		[98, 147, 196].forEach(function (freq, i) {
			var osc = ctx.createOscillator();
			osc.type = i === 1 ? 'sine' : 'triangle';
			osc.frequency.value = freq;
			var g = ctx.createGain();
			g.gain.value = 0.045 / (i + 1);
			osc.connect(g);
			g.connect(filter);
			osc.start();
		});

		var lfo = ctx.createOscillator();
		lfo.frequency.value = 0.035;
		var lfoGain = ctx.createGain();
		lfoGain.gain.value = 0.012;
		lfo.connect(lfoGain);
		lfoGain.connect(bed.gain);
		lfo.start();

		var now = ctx.currentTime;
		bed.gain.setValueAtTime(0.0001, now);
		bed.gain.linearRampToValueAtTime(0.017, now + 5);
	};

	FVXAudioEngine.prototype._throttle = function (key, ms) {
		var now = performance.now();
		if (this.last[key] && now - this.last[key] < ms) return false;
		this.last[key] = now;
		return true;
	};

	FVXAudioEngine.prototype._env = function (gain, peak, attack, release) {
		var t = this.ctx.currentTime;
		gain.gain.setValueAtTime(0.0001, t);
		gain.gain.exponentialRampToValueAtTime(peak, t + attack);
		gain.gain.exponentialRampToValueAtTime(0.0001, t + attack + release);
	};

	FVXAudioEngine.prototype._noise = function (duration, peak, freq, type) {
		var ctx = this.ctx;
		var buffer = ctx.createBuffer(1, Math.floor(ctx.sampleRate * duration), ctx.sampleRate);
		var data = buffer.getChannelData(0);
		for (var i = 0; i < data.length; i++) data[i] = (Math.random() * 2 - 1) * (1 - i / data.length);
		var src = ctx.createBufferSource();
		src.buffer = buffer;
		var filt = ctx.createBiquadFilter();
		filt.type = type || 'bandpass';
		filt.frequency.value = freq || 2000;
		var gain = ctx.createGain();
		this._env(gain, peak, 0.008, duration);
		src.connect(filt); filt.connect(gain); gain.connect(this.master);
		src.start(); src.stop(ctx.currentTime + duration + 0.05);
	};

	FVXAudioEngine.prototype._tone = function (f1, f2, duration, peak, type) {
		var ctx = this.ctx;
		var osc = ctx.createOscillator();
		osc.type = type || 'sine';
		osc.frequency.setValueAtTime(f1, ctx.currentTime);
		if (f2 && f2 !== f1) osc.frequency.exponentialRampToValueAtTime(f2, ctx.currentTime + duration);
		var gain = ctx.createGain();
		this._env(gain, peak, 0.012, duration);
		osc.connect(gain); gain.connect(this.master);
		osc.start(); osc.stop(ctx.currentTime + duration + 0.05);
	};

	/** play(event): incoming | approach | screening | verified | selected | filter */
	FVXAudioEngine.prototype.play = function (event) {
		if (!this.ready || !this.ctx || this.ctx.state !== 'running') return;
		try {
			switch (event) {
				case 'incoming':
					if (this._throttle('incoming', 500)) this._noise(0.3, 0.014, 3400, 'highpass');
					break;
				case 'approach':
					if (this._throttle('approach', 2000)) this._noise(0.45, 0.012, 1700, 'bandpass');
					break;
				case 'screening':
					if (this._throttle('screening', 900)) this._tone(400, 880, 0.3, 0.022, 'sine');
					break;
				case 'verified':
					if (this._throttle('verified', 700)) {
						this._tone(1046, 1046, 0.1, 0.03, 'sine');
						var self = this;
						setTimeout(function () { self._tone(1568, 1568, 0.16, 0.024, 'sine'); }, 80);
					}
					break;
				case 'selected':
					if (this._throttle('selected', 1300)) this._tone(560, 260, 0.4, 0.018, 'triangle');
					break;
				case 'filter':
					if (this._throttle('filter', 130)) this._noise(0.07, 0.02, 4000, 'highpass');
					break;
			}
		} catch (e) { /* never break the UI */ }
	};

	global.FVXAudio = new FVXAudioEngine();
	document.addEventListener('DOMContentLoaded', function () { global.FVXAudio.init(); });
})(window);
