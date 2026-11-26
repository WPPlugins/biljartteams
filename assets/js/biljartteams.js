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
    function parseData(element, name) {
        try {
            return JSON.parse(element.getAttribute(name) || 'null');
        } catch (_error) {
            return null;
        }
    }

    function renderChart(chart, datasets) {
        var maxLength = datasets.reduce(function (max, dataset) {
            return Math.max(max, Array.isArray(dataset.data) ? dataset.data.length : 0);
        }, 0);
        var extraTick = (maxLength + 1) % 2;
        var labels = [];

        for (var i = 0; i < maxLength + extraTick; i += 1) {
            labels.push(String(i + 1));
        }

        chart.data.labels = labels;
        chart.data.datasets = datasets;
        chart.update();
    }

    function makeChart(container, datasets) {
        if (!window.Chart || !Array.isArray(datasets) || datasets.length === 0) {
            return null;
        }

        var canvas = container.querySelector('canvas');
        if (!canvas) {
            return null;
        }

        var chart = new window.Chart(canvas.getContext('2d'), {
            data: {
                labels: [],
                datasets: []
            },
            options: {
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function (value) {
                                return Math.floor(value * 1000) / 1000;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false,
                        position: 'top'
                    },
                    title: {
                        display: true,
                        position: 'left',
                        text: container.getAttribute('data-btwp-charttitle') || ''
                    }
                }
            }
        });

        renderChart(chart, datasets);
        return chart;
    }

    function normalizeOverviewData(data) {
        if (!data || !Array.isArray(data.data)) {
            return [];
        }

        if (Array.isArray(data.data2)) {
            return [
                data,
                {
                    type: 'line',
                    label: '',
                    pointStyle: false,
                    pointRadius: 0,
                    borderWidth: 1,
                    borderDash: [5, 5],
                    borderColor: data.borderColor || data.backgroundColor,
                    backgroundColor: data.backgroundColor,
                    data: data.data2
                }
            ];
        }

        return [data];
    }

    function initOverviewGraphs(root) {
        root.querySelectorAll('.btwp-overviewgraphs .btwp-chart-container').forEach(function (container) {
            makeChart(container, normalizeOverviewData(parseData(container, 'data-btwp-chartdata')));
        });
    }

    function initResultGraphs(root) {
        var charts = {};
        var chartData = {};
        var gameIndex = null;

        root.querySelectorAll('.btwp-resultgraphs .btwp-chart-container').forEach(function (container) {
            var name = container.getAttribute('data-btwp-chart');
            var data = parseData(container, 'data-btwp-chartdata');
            if (!name || !Array.isArray(data)) {
                return;
            }

            chartData[name] = data;
            charts[name] = makeChart(container, data.filter(Boolean));
        });

        function rerender() {
            Object.keys(charts).forEach(function (name) {
                if (!charts[name]) {
                    return;
                }

                var data = chartData[name] || [];
                if (gameIndex !== null) {
                    data = name === 'moy'
                        ? data.slice(gameIndex * 4, gameIndex * 4 + 4)
                        : data.slice(gameIndex * 2, gameIndex * 2 + 2);
                }
                renderChart(charts[name], data.filter(Boolean));
            });
        }

        root.querySelectorAll('.btwp-game-result-table').forEach(function (table, index) {
            table.setAttribute('tabindex', '0');
            table.addEventListener('click', function () {
                gameIndex = gameIndex === index ? null : index;
                root.querySelectorAll('.btwp-game-result-table').forEach(function (element) {
                    element.classList.remove('btwp-selected');
                });
                if (gameIndex !== null) {
                    table.classList.add('btwp-selected');
                }
                rerender();
            });
        });
    }

    function initQrCodes(root) {
        if (!window.QRCodeStyling) {
            return;
        }

        root.querySelectorAll('.btwp-qr[data-btwp-qr-data]').forEach(function (container) {
            if (container.getAttribute('data-btwp-qr-rendered') === '1') {
                return;
            }

            var data = container.getAttribute('data-btwp-qr-data') || '';
            if (!data) {
                return;
            }

            var image = container.getAttribute('data-btwp-qr-image') || '';
            var options = {
                width: 250,
                height: 250,
                type: 'svg',
                data: data,
                dotsOptions: {
                    type: 'square'
                },
                backgroundOptions: {},
                imageOptions: {
                    crossOrigin: 'anonymous',
                    margin: 7
                }
            };

            if (image) {
                options.image = image;
            }

            new window.QRCodeStyling(options).append(container);
            container.setAttribute('data-btwp-qr-rendered', '1');
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initQrCodes(document);
        initOverviewGraphs(document);
        initResultGraphs(document);
    });
}());
