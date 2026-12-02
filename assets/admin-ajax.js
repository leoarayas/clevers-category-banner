(function ($) {
    'use strict';

    $.ajaxPrefilter(function (options) {
        var data = options.data;
        if (!options.crossDomain && typeof FormData !== 'undefined' &&
            data instanceof FormData && typeof data.get === 'function' &&
            data.get('action') === 'upload-attachment') {
            // WooCommerce's term ordering listener expects a string in ajaxComplete.
            options.global = false;
        }
    });
})(jQuery);
