(function() {
    'use strict';

    var token = typeof BANNER_CLIENTE_TOKEN !== 'undefined' ? String(BANNER_CLIENTE_TOKEN || '').trim() : '';
    var services = typeof SERVICES !== 'undefined' ? String(SERVICES || '').trim() : '';
    var canTrackBannerCliente = !!token && !!services;
    var bannerObserver = null;

    function getBannerId(element) {
        if (!element) {
            return 0;
        }

        var idBanner = parseInt(element.getAttribute('data-banner-cliente-id') || '0', 10);

        return idBanner > 0 ? idBanner : 0;
    }

    function sendBannerMetric(endpoint, idBanner) {
        if (!canTrackBannerCliente || !idBanner) {
            return;
        }

        var formData = new FormData();
        formData.append('id_banner', idBanner);
        formData.append('csrf_token', token);

        if (navigator.sendBeacon) {
            try {
                navigator.sendBeacon(services + endpoint, formData);
                return;
            } catch (error) {}
        }

        if (window.fetch) {
            fetch(services + endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData,
                keepalive: true
            }).catch(function() {});
            return;
        }

        if (window.jQuery) {
            window.jQuery.ajax({
                type: 'POST',
                url: services + endpoint,
                dataType: 'json',
                data: {
                    id_banner: idBanner,
                    csrf_token: token
                }
            });
        }
    }

    function openBannerCliente(element) {
        if (!element) {
            return;
        }

        var url = String(element.getAttribute('data-banner-cliente-url') || '').trim();

        if (!url) {
            return;
        }

        var destino = String(element.getAttribute('data-banner-cliente-destino') || '_self').trim();
        var target = (destino === '_blank') ? '_blank' : '_self';

        if (!document.body) {
            window.open(url, target);
            return;
        }

        var tempLink = document.createElement('a');
        tempLink.href = url;
        tempLink.target = target;
        if (target === '_blank') {
            tempLink.rel = 'noopener noreferrer';
        }
        tempLink.style.display = 'none';

        document.body.appendChild(tempLink);
        tempLink.click();
        document.body.removeChild(tempLink);
    }

    function bindBannerClickTracking() {
        var banners = document.querySelectorAll('.banner-cliente-item[data-banner-cliente-url][data-banner-cliente-id]:not([data-banner-cliente-click-bound="1"])');

        banners.forEach(function(banner) {
            banner.setAttribute('data-banner-cliente-click-bound', '1');

            banner.addEventListener('click', function(event) {
                event.preventDefault();
                sendBannerMetric('banner-cliente-clique.php', getBannerId(banner));
                openBannerCliente(banner);
            });

            banner.addEventListener('auxclick', function(event) {
                if (event.button === 1) {
                    event.preventDefault();
                    sendBannerMetric('banner-cliente-clique.php', getBannerId(banner));
                    openBannerCliente(banner);
                }
            });

            banner.addEventListener('keydown', function(event) {
                if (event.key !== 'Enter' && event.key !== ' ') {
                    return;
                }

                event.preventDefault();
                sendBannerMetric('banner-cliente-clique.php', getBannerId(banner));
                openBannerCliente(banner);
            });
        });
    }

    function sendBannerImpression(banner) {
        if (!banner || banner.getAttribute('data-banner-cliente-tracked') === '1') {
            return;
        }

        var idBanner = getBannerId(banner);

        if (!idBanner) {
            return;
        }

        banner.setAttribute('data-banner-cliente-tracked', '1');
        sendBannerMetric('banner-cliente-visualizacao.php', idBanner);
    }

    function observeBanners() {
        bindBannerClickTracking();

        var banners = document.querySelectorAll('[data-track-banner-cliente="1"]:not([data-banner-cliente-observed="1"]):not([data-banner-cliente-tracked="1"])');

        if (!banners.length) {
            return;
        }

        if (!('IntersectionObserver' in window)) {
            banners.forEach(function(banner) {
                sendBannerImpression(banner);
            });
            return;
        }

        if (!bannerObserver) {
            bannerObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (!entry.isIntersecting) {
                        return;
                    }

                    sendBannerImpression(entry.target);
                    bannerObserver.unobserve(entry.target);
                });
            }, {
                threshold: 0.35
            });
        }

        banners.forEach(function(banner) {
            banner.setAttribute('data-banner-cliente-observed', '1');
            bannerObserver.observe(banner);
        });
    }

    window.observeBannerCliente = observeBanners;
    document.addEventListener('imovel:cards-updated', observeBanners);

    if ('MutationObserver' in window && document.body) {
        var observeTimer = null;
        var mutationObserver = new MutationObserver(function(mutations) {
            var hasNewBanner = mutations.some(function(mutation) {
                return Array.prototype.some.call(mutation.addedNodes || [], function(node) {
                    return node.nodeType === 1 && (
                        node.matches('[data-track-banner-cliente="1"]') ||
                        node.querySelector('[data-track-banner-cliente="1"]')
                    );
                });
            });

            if (!hasNewBanner) {
                return;
            }

            clearTimeout(observeTimer);
            observeTimer = setTimeout(observeBanners, 50);
        });

        mutationObserver.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observeBanners);
    } else {
        observeBanners();
    }
})();
