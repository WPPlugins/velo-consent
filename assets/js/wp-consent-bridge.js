/**
 * Velo Consent -> WP Consent API bridge.
 *
 * Maps Velo consent categories (analytics, ads, functional, personalization)
 * to WP Consent API categories and sets window.wp_consent_type from the
 * visitor's resolved regional mode.
 */
(function (win, doc) {
	'use strict';

	if (!win) {
		return;
	}

	var CATEGORY_ORDER = [
		'functional',
		'preferences',
		'statistics',
		'statistics-anonymous',
		'marketing'
	];

	var lastSynced = {};
	var definedConsentType = null;

	function mapCategories(categories) {
		var c = categories || {};
		var analytics = c.analytics ? 'allow' : 'deny';
		var ads = c.ads ? 'allow' : 'deny';
		var preferences = (c.functional && c.personalization) ? 'allow' : 'deny';

		return {
			'functional': 'allow',
			'preferences': preferences,
			'statistics': analytics,
			'statistics-anonymous': analytics,
			'marketing': ads
		};
	}

	function readConsentCookie(category) {
		if (!doc || typeof doc.cookie !== 'string' || !doc.cookie) {
			return null;
		}
		var prefix = 'wp_consent_' + category + '=';
		var parts = doc.cookie.split(';');
		for (var i = 0; i < parts.length; i++) {
			var part = parts[i].replace(/^\s+|\s+$/g, '');
			if (part.indexOf(prefix) === 0) {
				var raw = part.substring(prefix.length);
				var val = raw;
				try {
					val = decodeURIComponent(raw);
				} catch (e) {
					val = raw;
				}
				if (val === 'allow' || val === 'deny') {
					return val;
				}
			}
		}
		return null;
	}

	function currentConsentValue(category) {
		var cookieVal = readConsentCookie(category);
		if (cookieVal === 'allow' || cookieVal === 'deny') {
			return cookieVal;
		}
		if (typeof win.wp_has_consent === 'function') {
			try {
				var has = win.wp_has_consent(category);
				if (has === 'allow' || has === 'deny') {
					return has;
				}
				if (typeof has === 'boolean') {
					return has ? 'allow' : 'deny';
				}
			} catch (e) {
				// Ignore errors from custom wp_has_consent implementations.
			}
		}
		if (Object.prototype.hasOwnProperty.call(lastSynced, category)) {
			return lastSynced[category];
		}
		return null;
	}

	function syncCategories(categories) {
		if (!categories || typeof categories !== 'object') {
			return;
		}
		if (typeof win.wp_set_consent !== 'function') {
			return;
		}
		var mapped = mapCategories(categories);
		for (var i = 0; i < CATEGORY_ORDER.length; i++) {
			var cat = CATEGORY_ORDER[i];
			var nextVal = mapped[cat];
			var curVal = currentConsentValue(cat);
			if (curVal !== nextVal) {
				try {
					win.wp_set_consent(cat, nextVal);
					lastSynced[cat] = nextVal;
				} catch (e) {
					// Never break host page scripts if wp_set_consent fails.
				}
			}
		}
	}

	function dispatchConsentTypeDefined() {
		if (!doc || typeof doc.dispatchEvent !== 'function') {
			return;
		}
		var evt = null;
		var EventCtor = (typeof Event === 'function' && Event) || (typeof win.Event === 'function' && win.Event);
		if (EventCtor) {
			try {
				evt = new EventCtor('wp_consent_type_defined');
			} catch (e) {
				evt = null;
			}
		}
		if (!evt && typeof doc.createEvent === 'function') {
			try {
				evt = doc.createEvent('Event');
				evt.initEvent('wp_consent_type_defined', true, true);
			} catch (e) {
				evt = null;
			}
		}
		if (!evt) {
			evt = { type: 'wp_consent_type_defined' };
		}
		try {
			doc.dispatchEvent(evt);
		} catch (e) {
			// Ignore dispatch failures in non-standard environments.
		}
	}

	function syncConsentType(velo, allowUnresolvedRegion) {
		if (!velo || typeof velo.region !== 'function') {
			return false;
		}
		var reg = null;
		try {
			reg = velo.region();
		} catch (e) {
			return false;
		}
		if (!reg || (reg.mode !== 'opt_in' && reg.mode !== 'opt_out')) {
			return false;
		}
		var hasResolvedRegion = typeof reg.region === 'string' && reg.region.length > 0;
		if (!hasResolvedRegion && !allowUnresolvedRegion) {
			return false;
		}
		var nextType = reg.mode === 'opt_out' ? 'optout' : 'optin';
		if (definedConsentType !== nextType || win.wp_consent_type !== nextType) {
			win.wp_consent_type = nextType;
			definedConsentType = nextType;
			dispatchConsentTypeDefined();
		}
		return true;
	}

	function checkVeloReady(allowUnresolvedRegion) {
		var velo = win.Velo;
		if (!velo) {
			return false;
		}
		var typeReady = syncConsentType(velo, !!allowUnresolvedRegion);
		if (typeof velo.consentState === 'function') {
			var state = null;
			try {
				state = velo.consentState();
			} catch (e) {
				state = null;
			}
			if (state && typeof state === 'object') {
				syncCategories(state);
			}
		}
		return typeReady;
	}

	if (typeof win.addEventListener === 'function') {
		win.addEventListener('velo:consent', function (event) {
			if (win.Velo) {
				syncConsentType(win.Velo, true);
			}
			var detail = event && event.detail;
			if (detail && detail.categories) {
				syncCategories(detail.categories);
			}
		});
	}

	if (!checkVeloReady(false) && typeof setInterval === 'function') {
		var attempts = 0;
		var maxAttempts = 100;
		var timer = setInterval(function () {
			attempts += 1;
			if (checkVeloReady(attempts >= maxAttempts) || attempts >= maxAttempts) {
				if (typeof clearInterval === 'function') {
					clearInterval(timer);
				}
			}
		}, 100);
	}
})(
	typeof window !== 'undefined' ? window : null,
	typeof document !== 'undefined' ? document : null
);
