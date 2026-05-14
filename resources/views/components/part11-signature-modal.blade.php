<script>
  document.addEventListener('DOMContentLoaded', function() {
    var activeForm = null;
    var bypass = false;
    var modalHtml = '' +
      '<div class="modal fade" id="part11SignatureModal" tabindex="-1" aria-hidden="true">' +
      '  <div class="modal-dialog modal-dialog-centered">' +
      '    <div class="modal-content">' +
      '      <div class="modal-header"><h5 class="modal-title">Electronic Signature</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>' +
      '      <div class="modal-body">' +
      '        <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" id="part11Password" autocomplete="current-password"></div>' +
      '        <div class="mb-3"><label class="form-label">Reason for change/action</label><textarea class="form-control" id="part11Reason" rows="3"></textarea></div>' +
      '        <div class="mb-0"><label class="form-label">Signature meaning</label><select class="form-select" id="part11Meaning"><option value="I performed and approve this regulated action">I performed and approve this regulated action</option><option value="I reviewed and approve this record">I reviewed and approve this record</option><option value="I confirm this correction is accurate">I confirm this correction is accurate</option></select></div>' +
      '      </div>' +
      '      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-primary" id="part11ApplySignature">Sign and Submit</button></div>' +
      '    </div>' +
      '  </div>' +
      '</div>';

    var hasBootstrapModal = window.bootstrap && bootstrap.Modal;
    if (hasBootstrapModal) {
      document.body.insertAdjacentHTML('beforeend', modalHtml);
    }
    var modal = hasBootstrapModal ? new bootstrap.Modal(document.getElementById('part11SignatureModal')) : null;

    function upsertHidden(form, name, value) {
      var input = form.querySelector('input[name="' + name + '"]');
      if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        form.appendChild(input);
      }
      input.value = value;
    }

    window.part11CollectSignature = function() {
      return new Promise(function(resolve) {
        var password = prompt('Electronic signature password');
        if (!password) {
          resolve(null);
          return;
        }

        var reason = prompt('Reason for change/action');
        if (!reason) {
          resolve(null);
          return;
        }

        resolve({
          electronic_signature_password: password,
          signature_reason: reason,
          signature_meaning: 'I performed and approve this regulated action'
        });
      });
    };

    document.addEventListener('submit', function(event) {
      var form = event.target;
      var method = (form.getAttribute('method') || 'GET').toUpperCase();
      if (bypass || form.dataset.noPart11 === 'true' || method === 'GET') {
        bypass = false;
        return;
      }

      if (form.querySelector('input[name="electronic_signature_password"]')) {
        return;
      }

      event.preventDefault();
      activeForm = form;

      if (!hasBootstrapModal) {
        var password = prompt('Electronic signature password');
        var reason = prompt('Reason for change/action');
        if (!password || !reason) {
          return;
        }
        upsertHidden(activeForm, 'electronic_signature_password', password);
        upsertHidden(activeForm, 'signature_reason', reason);
        upsertHidden(activeForm, 'signature_meaning', 'I performed and approve this regulated action');
        bypass = true;
        activeForm.requestSubmit();
        return;
      }

      document.getElementById('part11Password').value = '';
      document.getElementById('part11Reason').value = '';
      modal.show();
    }, true);

    if (!hasBootstrapModal) {
      return;
    }

    document.getElementById('part11ApplySignature').addEventListener('click', function() {
      if (!activeForm) {
        return;
      }

      var password = document.getElementById('part11Password').value;
      var reason = document.getElementById('part11Reason').value;
      var meaning = document.getElementById('part11Meaning').value;

      if (!password || !reason || !meaning) {
        alert('Password, reason, and signature meaning are required.');
        return;
      }

      upsertHidden(activeForm, 'electronic_signature_password', password);
      upsertHidden(activeForm, 'signature_reason', reason);
      upsertHidden(activeForm, 'signature_meaning', meaning);
      bypass = true;
      modal.hide();
      activeForm.requestSubmit();
    });
  });
</script>
