// Progressive enhancement for the installer. Every rule is enforced on the server too; this only makes the page nicer.
(function () {
    'use strict';

    // Copy-to-clipboard buttons: <button data-copy="#id" data-copied="Copied">
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.querySelector(button.getAttribute('data-copy'));
            if (!input) { return; }
            input.select();
            var done = function () {
                var original = button.textContent;
                button.textContent = button.getAttribute('data-copied') || original;
                setTimeout(function () { button.textContent = original; }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value).then(done, function () { document.execCommand('copy'); done(); });
            } else {
                document.execCommand('copy');
                done();
            }
        });
    });

    // A checkbox that must be ticked before a button works: <input type="checkbox" data-gate="#button-id">
    document.querySelectorAll('[data-gate]').forEach(function (box) {
        var target = document.querySelector(box.getAttribute('data-gate'));
        if (!target) { return; }
        var sync = function () { target.disabled = !box.checked; };
        box.addEventListener('change', sync);
        sync();
    });

    // A button that starts slow work: <button data-busy="Installing... please wait">. On submit the form shows the text and
    // an animated bar, and cannot be sent a second time. The server stays the authority (it refuses a second install).
    document.querySelectorAll('button[data-busy]').forEach(function (button) {
        var form = button.form;
        if (!form) { return; }
        var sending = false;
        form.addEventListener('submit', function (event) {
            if (sending) { event.preventDefault(); return; }
            var submitter = event.submitter;
            if (!submitter || submitter !== button) { return; }
            sending = true;
            // A disabled button is left out of the form data, so the chosen action travels in a hidden field instead.
            var action = document.createElement('input');
            action.type = 'hidden';
            action.name = submitter.name;
            action.value = submitter.value;
            form.appendChild(action);
            var note = document.createElement('div');
            note.className = 'inst-busy';
            note.setAttribute('role', 'status');
            note.setAttribute('aria-live', 'polite');
            note.innerHTML = '<span class="inst-busy-bar"></span><p></p>';
            note.querySelector('p').textContent = button.getAttribute('data-busy');
            form.appendChild(note);
            form.setAttribute('aria-busy', 'true');
            setTimeout(function () {
                form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            }, 0);
        });
        // Coming back to a page the browser kept in memory (back button) must not leave it frozen.
        window.addEventListener('pageshow', function (event) {
            if (!event.persisted) { return; }
            sending = false;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('.inst-busy, input[type=hidden][name="' + button.name + '"]').forEach(function (n) { n.remove(); });
            form.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
        });
    });
})();
