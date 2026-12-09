(function () {
    var trigger = document.querySelector('.stat-card-contract-download');
    if (!trigger) {
        return;
    }

    trigger.addEventListener('click', function () {
        var contractId = (trigger.getAttribute('data-contract-id') || '').trim();
        var contractToken = (trigger.getAttribute('data-contract-token') || '').trim();

        if (!contractId || !contractToken || typeof SERVICES === 'undefined') {
            return;
        }

        var baseService = String(SERVICES || '').replace(/\/+$/, '');
        var endpoint = baseService + '/cliente-contrato-download.php';
        var params = '?id=' + encodeURIComponent(contractId) + '&token=' + encodeURIComponent(contractToken);

        window.location.assign(endpoint + params);
    });
})();
