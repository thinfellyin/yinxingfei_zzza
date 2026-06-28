(function () {
	var root = document.getElementById('zzzaHallRoot');
	var openButton = document.getElementById('zzzaDrawOpenButton');
	var modal = document.getElementById('zzzaDrawModal');
	var modalMask = document.getElementById('zzzaDrawModalMask');
	var modalClose = document.getElementById('zzzaDrawModalClose');
	var button = document.getElementById('zzzaDrawButton');
	var message = document.getElementById('zzzaDrawMessage');
	var result = document.getElementById('zzzaAwardResult');
	var slot = document.getElementById('zzzaSlotMachine');
	var slotTimer = null;
	if (!root) {
		return;
	}

	function openModal() {
		if (!modal) { return; }
		modal.style.display = 'flex';
		document.body.className += document.body.className.indexOf('zzza-draw-modal-open') === -1 ? ' zzza-draw-modal-open' : '';
	}

	function closeModal() {
		if (!modal) { return; }
		modal.style.display = 'none';
		document.body.className = document.body.className.replace(/\s*zzza-draw-modal-open/g, '');
	}

	if (openButton) {
		openButton.onclick = openModal;
	}
	if (modalMask) {
		modalMask.onclick = closeModal;
	}
	if (modalClose) {
		modalClose.onclick = closeModal;
	}
	document.onkeyup = function (e) {
		e = e || window.event;
		if (e.keyCode === 27) {
			closeModal();
		}
	};


	function equalizeActivityColumns() {
		if (!document.querySelector) { return; }
		var layout = document.querySelector('.zzza-old-main-layout');
		if (!layout) { return; }
		var left = layout.querySelector('.zzza-old-left-honor');
		var center = layout.querySelector('.zzza-old-center-board');
		var right = layout.querySelector('.zzza-old-right-panel');
		if (!left || !center || !right) { return; }

		center.style.minHeight = '';
		right.style.minHeight = '';
		if (window.innerWidth && window.innerWidth <= 1200) {
			return;
		}
		window.setTimeout(function () {
			var base = left.offsetHeight || 0;
			if (base > 0) {
				center.style.minHeight = base + 'px';
				right.style.minHeight = base + 'px';
			}
		}, 0);
	}

	function scheduleEqualizeActivityColumns() {
		equalizeActivityColumns();
		window.setTimeout(equalizeActivityColumns, 80);
		window.setTimeout(equalizeActivityColumns, 260);
	}


	function setupRankPagerForPanel(panel) {
		// UI14: 每个榜单页直接展示 TOP24，不再对 4 名以后做分页隐藏。
		if (!panel || panel.getAttribute('data-rank-pager-ready') === '1') { return; }
		panel.setAttribute('data-rank-pager-ready', '1');
		var children = panel.children;
		for (var i = 0; i < children.length; i++) {
			if (children[i].className) {
				children[i].className = children[i].className.replace(/\s*zzza-rank-extra-hidden/g, '');
			}
		}
	}

	function updateRankPagerActive(activeName) {
		if (!document.querySelectorAll) { return; }
		var pagers = document.querySelectorAll('.zzza-rank-extra-pager');
		for (var i = 0; i < pagers.length; i++) {
			pagers[i].className = pagers[i].className.replace(/\s*zzza-rank-extra-pager-active/g, '');
			if (pagers[i].getAttribute('data-rank-pager') === activeName) {
				pagers[i].className += ' zzza-rank-extra-pager-active';
			}
		}
	}

	function initRankTabs() {
		var tabsWrap = document.getElementById('zzzaRankTabs');
		var panelsWrap = document.getElementById('zzzaRankPanels');
		if (!tabsWrap || !panelsWrap) { return; }
		var tabs = tabsWrap.getElementsByTagName('button');
		var panels = panelsWrap.getElementsByTagName('ul');
		for (var setupIndex = 0; setupIndex < panels.length; setupIndex++) {
			setupRankPagerForPanel(panels[setupIndex]);
		}
		function activate(name) {
			for (var i = 0; i < tabs.length; i++) {
				var tabName = tabs[i].getAttribute('data-rank-tab');
				tabs[i].className = tabs[i].className.replace(/\s*zzza-board-tab-active/g, '');
				if (tabName === name) {
					tabs[i].className += ' zzza-board-tab-active';
				}
			}
			for (var j = 0; j < panels.length; j++) {
				var panelName = panels[j].getAttribute('data-rank-panel');
				panels[j].className = panels[j].className.replace(/\s*zzza-rank-panel-active/g, '');
				if (panelName === name) {
					panels[j].className += ' zzza-rank-panel-active';
				}
			}
			updateRankPagerActive(name);
			scheduleEqualizeActivityColumns();
		}
		for (var k = 0; k < tabs.length; k++) {
			tabs[k].onclick = function () {
				activate(this.getAttribute('data-rank-tab'));
			};
		}
		var defaultName = 'total';
		for (var d = 0; d < tabs.length; d++) {
			if (tabs[d].className.indexOf('zzza-board-tab-active') !== -1) {
				defaultName = tabs[d].getAttribute('data-rank-tab') || defaultName;
				break;
			}
		}
		updateRankPagerActive(defaultName);
	}
	initRankTabs();
	scheduleEqualizeActivityColumns();
	if (window.addEventListener) {
		window.addEventListener('load', scheduleEqualizeActivityColumns, false);
		window.addEventListener('resize', scheduleEqualizeActivityColumns, false);
	} else if (window.attachEvent) {
		window.attachEvent('onload', scheduleEqualizeActivityColumns);
		window.attachEvent('onresize', scheduleEqualizeActivityColumns);
	}

	function setMessage(text, type) {
		if (!message) {
			return;
		}
		message.className = 'zzza-message ' + (type || '');
		message.innerHTML = text || '';
	}

	function setText(id, value) {
		var el = document.getElementById(id);
		if (el && typeof value !== 'undefined' && value !== null) {
			el.innerHTML = value;
		}
	}

	function addDisabledClass() {
		if (!button) { return; }
		if (button.className.indexOf('zzza-button-disabled') === -1) {
			button.className += ' zzza-button-disabled';
		}
	}

	function removeDisabledClass() {
		if (!button) { return; }
		button.className = button.className.replace(/\s*zzza-button-disabled/g, '');
	}

	function encode(data) {
		var parts = [];
		for (var key in data) {
			if (data.hasOwnProperty(key)) {
				parts.push(encodeURIComponent(key) + '=' + encodeURIComponent(data[key]));
			}
		}
		return parts.join('&');
	}

	function slotWrap() {
		return slot ? slot.parentNode : null;
	}

	function setSlotValue(value) {
		if (!slot) {
			return;
		}
		var text = ('000' + parseInt(value || 0, 10)).slice(-3);
		var spans = slot.getElementsByTagName('span');
		for (var i = 0; i < spans.length && i < 3; i++) {
			spans[i].innerHTML = text.charAt(i);
		}
	}

	function clearSlotTimer() {
		if (slotTimer) {
			window.clearInterval(slotTimer);
			slotTimer = null;
		}
		var wrap = slotWrap();
		if (wrap) {
			wrap.className = wrap.className.replace(/\s*zzza-is-spinning/g, '');
		}
	}

	function startSlotLoop() {
		if (!slot) {
			return;
		}
		clearSlotTimer();
		var wrap = slotWrap();
		if (wrap && wrap.className.indexOf('zzza-is-spinning') === -1) {
			wrap.className += ' zzza-is-spinning';
		}
		slotTimer = window.setInterval(function () {
			setSlotValue(Math.floor(Math.random() * 1000));
		}, 72);
	}

	function stopSlotAt(finalValue, done) {
		var started = new Date().getTime();
		var minDuration = 620;
		var wait = window.setInterval(function () {
			if (new Date().getTime() - started < minDuration) {
				return;
			}
			window.clearInterval(wait);
			clearSlotTimer();
			setSlotValue(finalValue);
			if (done) {
				done();
			}
		}, 80);
	}

	if (!button) {
		return;
	}

	button.onclick = function () {
		if (button.disabled) {
			return;
		}
		button.disabled = true;
		addDisabledClass();
		setMessage('正在摇奖，请稍候……', 'zzza-message-loading');
		startSlotLoop();

		var xhr = new XMLHttpRequest();
		xhr.open('POST', root.getAttribute('data-draw-url'), true);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
		xhr.onreadystatechange = function () {
			if (xhr.readyState !== 4) {
				return;
			}
			var data = null;
			try {
				data = JSON.parse(xhr.responseText || '{}');
			} catch (e) {
				clearSlotTimer();
				setMessage('服务器返回异常，请刷新页面后重试。', 'zzza-message-error');
				button.disabled = false;
				removeDisabledClass();
				return;
			}

			if (data.ok) {
				var points = data.award_points || (data.draw ? data.draw.award_points : 0);
				var creditName = data.credit_name || '';
				stopSlotAt(points, function () {
					if (result) {
						result.innerHTML = '恭喜摇中 <strong>' + points + '</strong> ' + creditName;
					}
					if (data.stat) {
						setText('zzzaTotalPoints', data.stat.total_points);
						setText('zzzaDrawCount', data.stat.draw_count);
						setText('zzzaStreakDays', data.stat.streak_days);
					}
					setMessage((data.message || '摇奖成功。') + ' 页面刷新后会更新排行榜和日历。', 'zzza-message-success');
					button.innerHTML = '今日已摇过';
					if (openButton) {
						openButton.innerHTML = '已摇过';
						if (openButton.className.indexOf('zzza-hero-draw-button-done') === -1) {
							openButton.className += ' zzza-hero-draw-button-done';
						}
					}
				});
				return;
			}

			clearSlotTimer();
			setMessage(data.message || '摇奖失败，请稍后重试。', 'zzza-message-error');
			if (data.code !== 'already_drawn' && data.code !== 'draw_locked' && data.code !== 'draw_processing') {
				button.disabled = false;
				removeDisabledClass();
			}
		};
		xhr.send(encode({formhash: root.getAttribute('data-formhash')}));
	};
})();
