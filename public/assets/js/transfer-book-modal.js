/**
 * Open transfer booking form in a Bootstrap modal (transfer listing page).
 */
(function () {
  var bookUrl = window.transferBookUrl || '/transfer/book';

  function loadingHtml() {
    return (
      '<div class="text-center py-5 transfer-modal-loading">' +
      '<div class="spinner-border text-primary" role="status"></div>' +
      '<p class="mt-3 mb-0 text-muted">Loading booking form…</p></div>'
    );
  }

  function openBookModal(routeId) {
    var modalEl = document.getElementById('transferBookModal');
    var modalBody = document.getElementById('transferBookModalBody');
    if (!modalEl || !modalBody || typeof bootstrap === 'undefined') {
      var params = new URLSearchParams();
      if (routeId) params.set('route', routeId);
      window.location.href = bookUrl + (params.toString() ? '?' + params.toString() : '');
      return;
    }

    var params = new URLSearchParams({ modal: '1' });
    if (routeId) params.set('route', routeId);

    modalBody.innerHTML = loadingHtml();
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    fetch(bookUrl + '?' + params.toString(), {
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'text/html',
      },
    })
      .then(function (res) {
        if (!res.ok) throw new Error('Could not load booking form');
        return res.text();
      })
      .then(function (html) {
        modalBody.innerHTML = html;
        if (window.initTransferBookingForm) {
          window.initTransferBookingForm(modalBody);
        }
        var firstInput = modalBody.querySelector('input[name="travel_date"]');
        if (firstInput) {
          firstInput.focus({ preventScroll: true });
        }
      })
      .catch(function () {
        modalBody.innerHTML =
          '<div class="alert alert-danger m-4">Could not load the booking form. <a href="' +
          bookUrl +
          '">Open full page</a></div>';
      });
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('.js-transfer-book-modal');
    if (!trigger) return;
    e.preventDefault();
    var routeId = trigger.getAttribute('data-route-id') || '';
    openBookModal(routeId);
  });
})();
