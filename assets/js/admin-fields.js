/* Anmeldefelder-Editor im Fortbildungs-Meta-Bochs: Zeilen hinzufügen/entfernen,
   Optionen nur bei Typ "Auswahl" einblenden. Kein Build-Schritt nötig. */
(function () {
  'use strict';

  function rowTemplate(index) {
    var row = document.createElement('tr');
    row.className = 'flz-ibf-feld-row';
    row.innerHTML =
      '<td><input type="text" name="flz_ibf_meta[felder][' + index + '][label]" value="" />' +
      '<input type="hidden" name="flz_ibf_meta[felder][' + index + '][key]" value="" /></td>' +
      '<td><select name="flz_ibf_meta[felder][' + index + '][type]" class="flz-ibf-feld-type">' +
      '<option value="text">Text</option><option value="select">Auswahl</option><option value="checkbox">Checkbox</option>' +
      '</select></td>' +
      '<td><textarea name="flz_ibf_meta[felder][' + index + '][options]" rows="2" class="flz-ibf-feld-options" style="display:none"></textarea></td>' +
      '<td><input type="checkbox" name="flz_ibf_meta[felder][' + index + '][pflicht]" value="1" /></td>' +
      '<td><button type="button" class="button flz-ibf-feld-remove">Entfernen</button></td>';
    return row;
  }

  function nextIndex() {
    var rows = document.querySelectorAll('#flz-ibf-felder-rows .flz-ibf-feld-row');
    var max = -1;
    rows.forEach(function (row) {
      var input = row.querySelector('input[name*="[label]"]');
      if (input) {
        var match = input.name.match(/\[felder\]\[(\d+)\]/);
        if (match) {
          max = Math.max(max, parseInt(match[1], 10));
        }
      }
    });
    return max + 1;
  }

  function toggleOptions(row) {
    var select = row.querySelector('.flz-ibf-feld-type');
    var options = row.querySelector('.flz-ibf-feld-options');
    if (select && options) {
      options.style.display = select.value === 'select' ? '' : 'none';
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('flz-ibf-felder-rows');
    var addButton = document.getElementById('flz-ibf-feld-add');
    if (!container || !addButton) {
      return;
    }

    container.querySelectorAll('.flz-ibf-feld-row').forEach(toggleOptions);

    container.addEventListener('change', function (event) {
      if (event.target.classList.contains('flz-ibf-feld-type')) {
        toggleOptions(event.target.closest('.flz-ibf-feld-row'));
      }
    });

    container.addEventListener('click', function (event) {
      if (event.target.classList.contains('flz-ibf-feld-remove')) {
        var row = event.target.closest('.flz-ibf-feld-row');
        if (row && container.querySelectorAll('.flz-ibf-feld-row').length > 1) {
          row.remove();
        }
      }
    });

    addButton.addEventListener('click', function () {
      var row = rowTemplate(nextIndex());
      container.appendChild(row);
      toggleOptions(row);
    });
  });
})();
