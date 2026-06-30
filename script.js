/**
 * script.js
 * Shared front-end behaviour for ShopEase.
 *
 * Currently implements the live delivery countdown timer used on
 * orders.php. Based on the W3Schools countdown pattern:
 * https://www.w3schools.com/howto/howto_js_countdown.asp
 */

document.addEventListener('DOMContentLoaded', function () {
    const countdownEls = document.querySelectorAll('.countdown');

    countdownEls.forEach(function (el) {
        const deliveryTime = parseInt(el.getAttribute('data-delivery'), 10);
        if (!deliveryTime) {
            return;
        }

        const timer = setInterval(function () {
            const now = new Date().getTime();
            const distance = deliveryTime - now;

            if (distance <= 0) {
                clearInterval(timer);
                el.innerHTML = 'Delivered';
                el.classList.add('countdown-done');
                return;
            }

            const days    = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours   = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            el.innerHTML = 'Arrives in: ' + days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's';
        }, 1000);
    });
});
