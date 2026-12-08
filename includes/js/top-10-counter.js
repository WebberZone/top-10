document.addEventListener('DOMContentLoaded', function () {
    var counters = document.querySelectorAll('.tptn_counter[data-tptn-url]');

    counters.forEach(function (el) {
        var counterDataUrl = el.getAttribute('data-tptn-url');
        var counterUrl;

        try {
            counterUrl = new URL(counterDataUrl, window.location.href);
        } catch (error) {
            return;
        }

        var postId = counterUrl.searchParams.get('top_ten_id');
        var nonce = counterUrl.searchParams.get('_wpnonce');
        var counterId = /^tptn_counter_(\d+)$/.exec(el.id);

        if (
            !counterId ||
            !postId ||
            !nonce ||
            counterUrl.origin !== window.location.origin ||
            counterUrl.searchParams.get('view_counter') !== '1' ||
            counterId[1] !== postId
        ) {
            return;
        }

        var counterData = window['tptnCounter_' + postId + '_' + nonce];

        if (!counterData || String(counterData.postId) !== postId || counterData.url !== counterDataUrl) {
            return;
        }

        fetch(counterData.url, { credentials: 'same-origin', redirect: 'error' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Counter request failed');
                }
                if (new URL(response.url).origin !== window.location.origin) {
                    throw new Error('Counter request redirected off-site');
                }
                return response.json();
            })
            .then(function (data) {
                if (data && typeof data.count !== 'undefined') {
                    el.textContent = data.count;
                }
            })
            .catch(function (error) {
                console.error('Error:', error);
            });
    });
});
