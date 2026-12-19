/*
 * Touch screens have no hover: a Bootstrap tooltip opened by a tap stays on the screen.
 * On devices without a mouse, tooltips are switched off (popovers keep working).
 */
(function ($) {
	if (!$ || !$.fn || !$.fn.tooltip || !window.matchMedia) {
		return;
	}
	if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
		return;
	}
	var original = $.fn.tooltip;
	var noop = function () { return this; };
	noop.Constructor = original.Constructor;
	noop.noConflict = function () { $.fn.tooltip = original; return noop; };
	$.fn.tooltip = noop;
})(window.jQuery);
