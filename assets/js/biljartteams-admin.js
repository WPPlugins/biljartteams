/**
 * Copyright 2026 F.W. Dillema
 * 
 * This program is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either version
 * 3 of the License, or (at your option) any later version.
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; 
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. 
 * See the GNU General Public License for more details.
 * 
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        function setupEditor(config) {
            var editor = document.querySelector(config.editor);
            var rows = document.getElementById(config.rows);
            var template = document.getElementById(config.template);
            var addButton = document.getElementById(config.addButton);

            if (!editor || !rows || !template || !addButton) {
                return;
            }

            var emptyMessage = editor.querySelector(config.emptyMessage);

            function updateEmptyState() {
                if (emptyMessage) {
                    emptyMessage.classList.toggle('hidden', rows.children.length > 0);
                }
            }

            addButton.addEventListener('click', function () {
                var index = Number(editor.getAttribute('data-next-index') || '0');
                var markup = template.innerHTML.replace(/__INDEX__/g, String(index));
                rows.insertAdjacentHTML('beforeend', markup);
                editor.setAttribute('data-next-index', String(index + 1));
                updateEmptyState();

                var addedRow = rows.lastElementChild;
                var firstInput = addedRow ? addedRow.querySelector('input') : null;
                if (firstInput) {
                    firstInput.focus();
                }
            });

            rows.addEventListener('click', function (event) {
                var button = event.target.closest(config.deleteButton);
                if (!button) {
                    return;
                }

                var row = button.closest(config.row);
                if (row) {
                    row.remove();
                    updateEmptyState();
                }
            });

            updateEmptyState();
        }

        setupEditor({
            editor: '.btwp-activities-wrap',
            rows: 'btwp-activity-rows',
            template: 'btwp-activity-row-template',
            addButton: 'btwp-add-activity',
            emptyMessage: '.btwp-empty-activities',
            deleteButton: '.btwp-delete-activity',
            row: '.btwp-activity-row'
        });

        setupEditor({
            editor: '.btwp-archive-wrap',
            rows: 'btwp-archive-rows',
            template: 'btwp-archive-row-template',
            addButton: 'btwp-add-archived-activity',
            emptyMessage: '.btwp-empty-archive',
            deleteButton: '.btwp-delete-archived-activity',
            row: '.btwp-archive-row'
        });
    });
}());
