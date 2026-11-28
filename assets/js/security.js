(function () {
  'use strict';
  var meta = document.querySelector('meta[name="csrf-token"]');
  if (!meta) return;
  var token = meta.content;
  function protect(form) {
    if (form.method.toLowerCase() !== 'post' || new URL(form.action, location.href).origin !== location.origin) return;
    var input = form.querySelector('input[name="_csrf"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden'; input.name = '_csrf'; form.appendChild(input);
    }
    input.value = token;
  }
  document.addEventListener('submit', function (event) { protect(event.target); }, true);
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form').forEach(protect);
    if (window.jQuery) {
      window.jQuery.ajaxPrefilter(function (options, original, xhr) {
        if (new URL(options.url, location.href).origin === location.origin && !/^(GET|HEAD)$/i.test(options.type)) xhr.setRequestHeader('X-CSRF-Token', token);
      });
    }
  });
}());
