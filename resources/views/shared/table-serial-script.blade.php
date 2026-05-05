<script>
  (function() {
    const HEADER_LABEL = 'Sr. No.';
    let scheduled = false;

    function normalize(text) {
      return (text || '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function ensureHeaderRowPrefix(row, label) {
      if (!row) {
        return;
      }

      const firstCell = row.cells[0];

      if (firstCell && (firstCell.dataset.autoSrno === 'true' || normalize(firstCell.textContent) === normalize(label))) {
        if (firstCell.dataset.autoSrno === 'true') {
          firstCell.textContent = label;
        }

        return;
      }

      const th = document.createElement('th');
      th.textContent = label;
      th.dataset.autoSrno = 'true';
      row.insertBefore(th, row.firstChild);
    }

    function ensureHeaderSpacer(row) {
      if (!row) {
        return;
      }

      const firstCell = row.cells[0];

      if (firstCell && firstCell.dataset.autoSrno === 'true') {
        return;
      }

      const th = document.createElement('th');
      th.textContent = '';
      th.dataset.autoSrno = 'true';
      row.insertBefore(th, row.firstChild);
    }

    function updateTable(table) {
      if (!table || table.dataset.noAutoSrno === 'true') {
        return;
      }

      if (table.tHead && table.tHead.rows.length) {
        ensureHeaderRowPrefix(table.tHead.rows[0], HEADER_LABEL);

        for (let index = 1; index < table.tHead.rows.length; index += 1) {
          ensureHeaderSpacer(table.tHead.rows[index]);
        }
      }

      Array.from(table.tBodies).forEach((tbody) => {
        let serial = 1;

        Array.from(tbody.rows).forEach((row) => {
          const firstCell = row.cells[0];

          if (!firstCell) {
            return;
          }

          const colspan = Number(firstCell.getAttribute('colspan') || 1);
          if (row.cells.length === 1 && colspan >= 1 && firstCell.dataset.autoSrno !== 'true') {
            if (row.dataset.autoSrnoColspanAdjusted !== 'true') {
              firstCell.setAttribute('colspan', String(colspan + 1));
              row.dataset.autoSrnoColspanAdjusted = 'true';
            }
            return;
          }

          let serialCell = firstCell.dataset.autoSrno === 'true' ? firstCell : null;
          if (!serialCell) {
            serialCell = document.createElement('td');
            serialCell.dataset.autoSrno = 'true';
            row.insertBefore(serialCell, row.firstChild);
          }

          serialCell.textContent = serial;
          serial += 1;
        });
      });
    }

    function applySerialNumbers(root = document) {
      root.querySelectorAll('table').forEach(updateTable);
    }

    function scheduleApply() {
      if (scheduled) {
        return;
      }

      scheduled = true;
      window.requestAnimationFrame(() => {
        scheduled = false;
        applySerialNumbers(document);
      });
    }

    document.addEventListener('DOMContentLoaded', function() {
      applySerialNumbers(document);

      const observer = new MutationObserver(scheduleApply);
      observer.observe(document.body, {
        childList: true,
        subtree: true,
      });
    });
  })();
</script>
