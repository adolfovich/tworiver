(function () {
  'use strict';
  var page = 1, pages = 1, sequence = 0, request, timer, exporting = false;
  function filters() {
    return {string: $('#searchUser').val(), sorting: $('#sortUser').val(), balance: $('#balanceType').val()};
  }
  function status(message) { $('#usersStatus').text(message); }
  function fetchPage(filter, number, size) {
    return $.ajax({url: '/pages/ajax/searchUsers.php', method: 'POST', data: $.extend({}, filter, {page: number, page_size: size}), dataType: 'html'});
  }
  function load(number) {
    var current = ++sequence, filter = filters(), label = $('#balanceType option:selected').text();
    if (request) request.abort();
    $('#usersPrevious,#usersNext').prop('disabled', true);
    status('Загрузка…');
    request = fetchPage(filter, number, 25).done(function (html, _, xhr) {
      if (current !== sequence) return;
      page = Number(xhr.getResponseHeader('X-Page'));
      pages = Number(xhr.getResponseHeader('X-Total-Pages'));
      $('#usersResult').html(html);
      $('#balance_name').text(label);
      status('Найдено: ' + xhr.getResponseHeader('X-Total-Count') + '. Страница ' + page + ' из ' + pages);
      $('#usersPrevious').prop('disabled', page <= 1);
      $('#usersNext').prop('disabled', page >= pages);
    }).fail(function (_, reason) {
      if (current === sequence && reason !== 'abort') { $('#usersResult').empty(); status('Не удалось загрузить пользователей. Повторите поиск.'); }
    });
  }
  window.searchUsers = function () {
    clearTimeout(timer);
    ++sequence;
    if (request) request.abort();
    $('#usersPrevious,#usersNext').prop('disabled', true);
    timer = setTimeout(function () { load(1); }, 250);
  };
  // Export all matching pages using a fixed filter, independently of the visible page.
  function allRows(done, failed) {
    if (exporting) return false;
    exporting = true;
    var filter = filters(), number = 1, expectedTotal, expectedPages, seen = {};
    var table = document.getElementById('for-print').cloneNode(true);
    var body = table.querySelector('tbody');
    body.innerHTML = '';
    table.querySelector('#balance_name').textContent = $('#balanceType option:selected').text();
    function finish(error) { exporting = false; if (error) { status(error); if (failed) failed(); } else done(table); }
    function next() {
      fetchPage(filter, number, 100).done(function (html, _, xhr) {
        var total = Number(xhr.getResponseHeader('X-Total-Count')), count = Number(xhr.getResponseHeader('X-Total-Pages'));
        if (number === 1) { expectedTotal = total; expectedPages = count; }
        if (total !== expectedTotal || count !== expectedPages || Number(xhr.getResponseHeader('X-Page')) !== number) return finish('Список изменился. Повторите выгрузку.');
        var fragment = document.createElement('tbody');
        fragment.innerHTML = html;
        var rows = Array.from(fragment.rows);
        for (var i = 0; i < rows.length; i++) {
          var id = rows[i].querySelector('input[name="id"]').value;
          if (seen[id]) return finish('Список изменился. Повторите выгрузку.');
          seen[id] = true;
          body.appendChild(rows[i]);
        }
        if (number++ < expectedPages) next();
        else if (body.rows.length !== expectedTotal) finish('Список изменился. Повторите выгрузку.');
        else { table.querySelectorAll('form').forEach(function (form) { form.remove(); }); finish(); }
      }).fail(function () { finish('Не удалось выгрузить список. Повторите попытку.'); });
    }
    next();
    return true;
  }
  window.exportCSV = function () {
    allRows(function (table) {
      var csv = Array.from(table.rows).map(function (row) {
        return Array.from(row.cells).map(function (cell) {
          var text = cell.textContent.trim();
          if (/^[=+@\-\t\r]/.test(text)) text = "'" + text;
          return '"' + text.replace(/"/g, '""') + '"';
        }).join(';');
      }).join('\r\n');
      var url = URL.createObjectURL(new Blob(['\ufeff', csv], {type: 'text/csv;charset=utf-8'}));
      var link = document.createElement('a');
      link.href = url; link.download = 'users.csv'; document.body.appendChild(link); link.click(); link.remove();
      setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });
  };
  window.printData = function () {
    if (exporting) return;
    var popup = window.open('', '_blank', 'height=600,width=1000');
    if (!popup) { status('Разрешите всплывающее окно для печати.'); return; }
    allRows(function (table) {
      if (popup.closed) return;
      popup.document.open();
      popup.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Пользователи</title><style>table{border-collapse:collapse;font:12px sans-serif}td,th{border:1px solid #aaa;padding:4px}a{color:inherit;text-decoration:none}</style></head><body></body></html>');
      popup.document.close();
      popup.document.body.appendChild(popup.document.importNode(table, true));
      popup.focus(); popup.print();
    }, function () { popup.close(); });
  };
  $(function () {
    $('#searchUser').closest('form').on('submit', function (event) { event.preventDefault(); clearTimeout(timer); load(1); });
    $('#usersPrevious').on('click', function () { load(page - 1); });
    $('#usersNext').on('click', function () { load(page + 1); });
    load(1);
  });
}());
