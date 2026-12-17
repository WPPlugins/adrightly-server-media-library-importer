(function () {
	'use strict';

	const cfg = window.adrightlyAmfsData || {};
	const tbody = document.getElementById('adrightly-amfs-tbody');
	const breadcrumbs = document.getElementById('adrightly-amfs-breadcrumbs');
	const selectAll = document.getElementById('adrightly-amfs-select-all');
	const importBtn = document.getElementById('adrightly-amfs-import-btn');
	const modeSelect = document.getElementById('adrightly-amfs-mode');
	const progressBox = document.getElementById('adrightly-amfs-progress');
	const progressFill = document.getElementById('adrightly-amfs-progress-fill');
	const progressText = document.getElementById('adrightly-amfs-progress-text');
	const resultsBox = document.getElementById('adrightly-amfs-results');

	let currentPath = '';

	function postAjax(action, params) {
		const body = new URLSearchParams(Object.assign({ action: action, nonce: cfg.nonce }, params));
		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (res) {
			return res.json();
		});
	}

	function renderBreadcrumbs(path) {
		breadcrumbs.innerHTML = '';
		const rootBtn = document.createElement('button');
		rootBtn.type = 'button';
		rootBtn.textContent = 'Root';
		rootBtn.addEventListener('click', function () {
			loadDirectory('');
		});
		breadcrumbs.appendChild(rootBtn);

		if (!path) {
			return;
		}

		const parts = path.split('/').filter(Boolean);
		let acc = '';
		parts.forEach(function (part) {
			const sep = document.createElement('span');
			sep.textContent = '/';
			breadcrumbs.appendChild(sep);

			acc = acc ? acc + '/' + part : part;
			const target = acc;
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.textContent = part;
			btn.addEventListener('click', function () {
				loadDirectory(target);
			});
			breadcrumbs.appendChild(btn);
		});
	}

	function updateImportButton() {
		const checked = tbody.querySelectorAll('input.adrightly-amfs-file-cb:checked');
		importBtn.disabled = checked.length === 0;
	}

	function loadDirectory(path) {
		currentPath = path || '';
		selectAll.checked = false;
		importBtn.disabled = true;
		tbody.innerHTML = '<tr><td colspan="5">' + (cfg.i18n.loading || 'Loading...') + '</td></tr>';
		renderBreadcrumbs(currentPath);

		postAjax('adrightly_amfs_browse', { path: currentPath })
			.then(function (res) {
				if (!res || !res.success) {
					const msg = res && res.data && res.data.message ? res.data.message : 'Error';
					tbody.innerHTML = '<tr><td colspan="5">' + msg + '</td></tr>';
					return;
				}
				renderTable(res.data);
			})
			.catch(function () {
				tbody.innerHTML = '<tr><td colspan="5">Request failed.</td></tr>';
			});
	}

	function renderTable(data) {
		tbody.innerHTML = '';
		const folders = data.folders || [];
		const files = data.files || [];

		if (folders.length === 0 && files.length === 0) {
			tbody.innerHTML = '<tr><td colspan="5">' + (cfg.i18n.emptyDir || 'Empty directory.') + '</td></tr>';
			return;
		}

		folders.forEach(function (folder) {
			const tr = document.createElement('tr');
			const cbTd = document.createElement('td');
			const nameTd = document.createElement('td');
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'adrightly-amfs-folder-btn';
			btn.textContent = '📁 ' + folder.name;
			btn.addEventListener('click', function () {
				loadDirectory(folder.path);
			});
			nameTd.appendChild(btn);

			const typeTd = document.createElement('td');
			typeTd.textContent = 'Folder';
			const sizeTd = document.createElement('td');
			sizeTd.textContent = '-';
			const mtimeTd = document.createElement('td');
			mtimeTd.textContent = '-';

			tr.append(cbTd, nameTd, typeTd, sizeTd, mtimeTd);
			tbody.appendChild(tr);
		});

		files.forEach(function (file) {
			const tr = document.createElement('tr');
			if (!file.allowed) {
				tr.className = 'adrightly-amfs-disallowed';
			}

			const cbTd = document.createElement('th');
			cbTd.className = 'check-column';
			if (file.allowed) {
				const cb = document.createElement('input');
				cb.type = 'checkbox';
				cb.className = 'adrightly-amfs-file-cb';
				cb.value = file.path;
				cb.addEventListener('change', updateImportButton);
				cbTd.appendChild(cb);
			}

			const nameTd = document.createElement('td');
			nameTd.textContent = file.name;

			const typeTd = document.createElement('td');
			typeTd.textContent = file.allowed ? file.mime : (cfg.i18n.disallowed || 'Disallowed');

			const sizeTd = document.createElement('td');
			sizeTd.textContent = file.size_human;

			const mtimeTd = document.createElement('td');
			mtimeTd.textContent = file.mtime;

			tr.append(cbTd, nameTd, typeTd, sizeTd, mtimeTd);
			tbody.appendChild(tr);
		});
	}

	selectAll.addEventListener('change', function () {
		const boxes = tbody.querySelectorAll('input.adrightly-amfs-file-cb');
		boxes.forEach(function (cb) {
			cb.checked = selectAll.checked;
		});
		updateImportButton();
	});

	importBtn.addEventListener('click', async function () {
		const selected = Array.from(tbody.querySelectorAll('input.adrightly-amfs-file-cb:checked')).map(function (cb) {
			return cb.value;
		});

		if (selected.length === 0) {
			return;
		}

		importBtn.disabled = true;
		progressBox.hidden = false;
		resultsBox.hidden = true;
		resultsBox.innerHTML = '';

		const mode = modeSelect.value;
		let successCount = 0;
		const errors = [];

		for (let i = 0; i < selected.length; i++) {
			const file = selected[i];
			const pct = Math.round(((i + 1) / selected.length) * 100);
			progressFill.style.width = pct + '%';
			progressText.textContent = (cfg.i18n.importing || 'Importing') + ' (' + (i + 1) + '/' + selected.length + '): ' + file;

			try {
				const res = await postAjax('adrightly_amfs_import', { file: file, mode: mode });
				if (res && res.success) {
					successCount++;
				} else {
					errors.push(file + ': ' + (res && res.data && res.data.message ? res.data.message : 'Failed'));
				}
			} catch (e) {
				errors.push(file + ': Request failed');
			}
		}

		progressText.textContent = (cfg.i18n.done || 'Import complete.') + ' ' + successCount + '/' + selected.length + ' imported.';
		resultsBox.hidden = false;
		resultsBox.textContent = 'Imported ' + successCount + ' file(s).' + (errors.length ? ' Errors: ' + errors.join('; ') : '');
		loadDirectory(currentPath);
	});

	loadDirectory('');
})();
