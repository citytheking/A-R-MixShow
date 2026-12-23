(function () {
    'use strict';

    var lists = [
        { form: 'episode-edit-form', row: '.gas-episode-item', table: 'episodes' },
        { form: 'mixtape-edit-form', row: '.gas-mixtape-item', table: 'mixtapes' },
        { form: 'interview-edit-form', row: '.gas-interview-item', table: 'interviews' },
        { form: 'song-edit-form', row: '.gas-song-item', table: 'playlist' },
        { form: 'video-edit-form', row: '.gas-video-item', table: 'videos' }
    ];

    lists.forEach(function (list) {
        var form = document.getElementById(list.form);
        if (!form) return;

        var status = document.createElement('span');
        status.className = 'form-message';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.appendChild(status);

        function rows() {
            return Array.prototype.filter.call(form.children, function (child) {
                return child.matches(list.row);
            });
        }
        function ids() {
            return rows().map(function (row) { return Number(row.getAttribute('data-id')); });
        }
        function restore(order) {
            var current = rows();
            var anchor = current.length ? current[current.length - 1].nextSibling : null;
            order.forEach(function (id) {
                var row = current.find(function (item) { return Number(item.getAttribute('data-id')) === id; });
                if (row) form.insertBefore(row, anchor);
            });
        }

        if (typeof Sortable === 'undefined') {
            status.textContent = 'Reordering is unavailable. Reload the page and try again.';
            return;
        }
        var savedOrder = ids();
        var sortable = new Sortable(form, {
            draggable: list.row,
            filter: 'a, input, button, .gas-item-button, .edit-video-button',
            preventOnFilter: false,
            animation: 150,
            onEnd: function () {
                var next = ids();
                if (JSON.stringify(next) === JSON.stringify(savedOrder)) return;
                sortable.option('disabled', true);
                status.textContent = 'Saving order…';
                $.ajax({
                    type: 'POST',
                    url: 'php/functions/radio-reorder.php',
                    contentType: 'application/json; charset=utf-8',
                    dataType: 'json',
                    data: JSON.stringify({
                        table: list.table,
                        previous: savedOrder,
                        order: next.map(function (id, position) { return { id: id, position: position }; })
                    }),
                    success: function (response) {
                        if (!response || response.status !== 'success') {
                            restore(savedOrder);
                            status.textContent = 'Order could not be saved. Reload the page and try again.';
                            return;
                        }
                        savedOrder = next;
                        status.textContent = 'Order saved.';
                    },
                    error: function (xhr) {
                        restore(savedOrder);
                        status.textContent = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : 'Order could not be saved. Reload the page and try again.';
                    },
                    complete: function () { sortable.option('disabled', false); }
                });
            }
        });
    });
}());