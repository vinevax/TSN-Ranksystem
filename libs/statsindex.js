/*
 * TSN Ranksystem statistics dashboard.
 *
 * Modified 2026-12-13 by VineVax (https://github.com/vinevax/TSN-Ranksystem):
 * rewrote the chart bootstrap so the server-usage graph is created with its
 * data instead of initialising Morris with an empty series. Also guards the
 * uptime counter for pages where the elements are not present.
 * See the NOTICE file for details.
 *
 * This file is part of the VineVax fork of TSN-Ranksystem and is licensed
 * under the GNU General Public License, version 3. See LICENSE.
 */
(function () {
	'use strict';

	function colorOf(id) {
		var node = document.getElementById(id);
		if (!node) {
			return '';
		}
		return window.getComputedStyle(node).getPropertyValue('color');
	}

	function opacityOf(id) {
		var node = document.getElementById(id);
		if (!node) {
			return 0.18;
		}
		var value = parseFloat(window.getComputedStyle(node).getPropertyValue('opacity'));
		return isNaN(value) ? 0.18 : value;
	}

	function valueOf(id) {
		var node = document.getElementById(id);
		return node ? node.value : '';
	}

	function initDonuts(cfg) {
		Morris.Donut({
			element: 'time-gap-donut',
			data: [
				{ label: valueOf('tsn1'), value: valueOf('tsn4') },
				{ label: valueOf('tsn2'), value: valueOf('tsn5') }
			],
			colors: [colorOf('donut_time_color_1'), colorOf('donut_time_color_2')]
		});

		Morris.Donut({
			element: 'client-version-donut',
			data: [
				{ label: valueOf('tsn6'), value: valueOf('tsn11') },
				{ label: valueOf('tsn7'), value: valueOf('tsn12') },
				{ label: valueOf('tsn8'), value: valueOf('tsn13') },
				{ label: valueOf('tsn9'), value: valueOf('tsn14') },
				{ label: valueOf('tsn10'), value: valueOf('tsn15') },
				{ label: valueOf('tsn3'), value: valueOf('tsn16') }
			],
			colors: [
				colorOf('donut_version_color_1'),
				colorOf('donut_version_color_2'),
				colorOf('donut_version_color_3'),
				colorOf('donut_version_color_4'),
				colorOf('donut_version_color_5'),
				colorOf('donut_version_color_6')
			]
		});

		Morris.Donut({
			element: 'user-descent-donut',
			data: [
				{ label: valueOf('tsn17'), value: valueOf('tsn22') },
				{ label: valueOf('tsn18'), value: valueOf('tsn23') },
				{ label: valueOf('tsn19'), value: valueOf('tsn24') },
				{ label: valueOf('tsn20'), value: valueOf('tsn25') },
				{ label: valueOf('tsn21'), value: valueOf('tsn26') },
				{ label: valueOf('tsn3'), value: valueOf('tsn27') }
			],
			colors: [
				colorOf('donut_nation_color_1'),
				colorOf('donut_nation_color_2'),
				colorOf('donut_nation_color_3'),
				colorOf('donut_nation_color_4'),
				colorOf('donut_nation_color_5'),
				colorOf('donut_nation_color_6')
			]
		});

		Morris.Donut({
			element: 'user-platform-donut',
			data: [
				{ label: 'Windows', value: valueOf('tsn28') },
				{ label: 'iOS', value: valueOf('tsn29') },
				{ label: 'Linux', value: valueOf('tsn30') },
				{ label: 'Android', value: valueOf('tsn31') },
				{ label: 'OSX', value: valueOf('tsn32') },
				{ label: valueOf('tsn3'), value: valueOf('tsn33') }
			],
			colors: [
				colorOf('donut_platform_color_1'),
				colorOf('donut_platform_color_2'),
				colorOf('donut_platform_color_3'),
				colorOf('donut_platform_color_4'),
				colorOf('donut_platform_color_5'),
				colorOf('donut_platform_color_6')
			]
		});
	}

	function initUsageChart() {
		var element = document.getElementById('serverusagechart');
		var period = document.getElementById('period');
		if (!element || !period || typeof Morris === 'undefined' || typeof Morris.Area === 'undefined') {
			return;
		}

		var showAll = valueOf('tsn35') === '0' || valueOf('tsn35') === '1';
		var goals = (valueOf('tsn35') === '0' || valueOf('tsn35') === '2')
			? [0, 0, parseInt(valueOf('tsn34'), 10) || 0]
			: 0;

		var options = {
			element: 'serverusagechart',
			behaveLikeLine: true,
			data: [],
			xkey: 'y',
			ykeys: showAll ? ['a', 'b'] : ['a'],
			hideHover: 'auto',
			fillOpacity: opacityOf('graph_fillOpacity'),
			goals: goals,
			labels: showAll ? ['Clients', 'Channel'] : ['Clients'],
			lineColors: showAll
				? [colorOf('graph_lineColors_1'), colorOf('graph_lineColors_2')]
				: [colorOf('graph_lineColors_1')],
			pointFillColors: showAll
				? [colorOf('graph_pointFillColors_1'), colorOf('graph_pointFillColors_2')]
				: [colorOf('graph_pointFillColors_1')],
			pointStrokeColors: showAll
				? [colorOf('graph_pointStrokeColors_1'), colorOf('graph_pointStrokeColors_2')]
				: [colorOf('graph_pointStrokeColors_1')],
			resize: true
		};

		if (showAll) {
			options.hoverCallback = function (index, options, content, row) {
				return '<b>' + row.y + '</b>' +
					'<div class="morris-hover-point graph_tooltip_client_color">Clients: ' + row.a + '</div>' +
					'<div class="morris-hover-point graph_tooltip_channel_color">Channel: ' + row.b + '</div>';
			};
		} else {
			options.hoverCallback = function (index, options, content, row) {
				return '<b>' + row.y + '</b>' +
					'<div class="morris-hover-point graph_tooltip_client_color">Clients: ' + row.a + '</div>';
			};
		}

		var chart = null;

		function render(data) {
			if (!data || !data.length) {
				return;
			}
			if (chart) {
				chart.setData(data);
				return;
			}
			options.data = data;
			chart = Morris.Area(options);
		}

		function load(selectedPeriod) {
			var url = 'update_graph.php?serverusagechart=' + encodeURIComponent(selectedPeriod);
			if (typeof window.fetch === 'function') {
				window.fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
					.then(function (response) {
						if (!response.ok) {
							throw new Error('HTTP ' + response.status);
						}
						return response.json();
					})
					.then(render)
					.catch(function () { return; });
			} else if (window.XMLHttpRequest) {
				var xhr = new XMLHttpRequest();
				xhr.open('GET', url, true);
				xhr.onreadystatechange = function () {
					if (xhr.readyState === 4 && xhr.status === 200) {
						try {
							render(JSON.parse(xhr.responseText));
						} catch (error) {
							return;
						}
					}
				};
				xhr.send();
			}
		}

		period.addEventListener('change', function () {
			load(period.value);
		});

		load(period.value);
	}

	function initUptime() {
		var days = document.getElementById('days');
		var hours = document.getElementById('hours');
		var minutes = document.getElementById('minutes');
		var seconds = document.getElementById('seconds');
		var uptime = document.getElementById('sut');
		if (!days || !hours || !minutes || !seconds || !uptime) {
			return;
		}

		var elapsed = parseInt(uptime.value, 10) || 0;

		function pad(value) {
			value = String(value);
			return value.length < 2 ? '0' + value : value;
		}

		function tick() {
			elapsed++;
			seconds.textContent = pad(elapsed % 60);
			minutes.textContent = pad(Math.floor(elapsed / 60) % 60);
			hours.textContent = pad(Math.floor(elapsed / 3600) % 24);
			days.textContent = pad(Math.floor(elapsed / 86400));
		}

		tick();
		window.setInterval(tick, 1000);
	}

	document.addEventListener('DOMContentLoaded', function () {
		initDonuts();
		initUsageChart();
		initUptime();
	});
})();
