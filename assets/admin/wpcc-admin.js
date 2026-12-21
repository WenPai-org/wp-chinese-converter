/* 文派译词（WP Chinese Converter）后台交互脚本：纯原生 ES6，零 jQuery，零模态弹窗。 */
(function () {
	"use strict";

	var CFG = window.wpccAdminConfig || {};

	var SAMPLES = {
		software: "这套开源软件支持高并发服务器部署，默认开启缓存与数据库优化，自动同步配置文件。",
		hardware: "当内存占用偏高时，请检查网络请求队列与本地磁盘缓存，保持程序响应稳定。",
		protected: "系统已启用新版软件引擎，[wpcc_nc]WP_MEMORY_LIMIT 与专有术语[/wpcc_nc]保持原文，其余网络与内存描述自动转换。"
	};

	var LANG_META = {
		"zh-cn": { name: "简体中文", bcp: "zh-CN", defaultTip: "简体" },
		"zh-tw": { name: "台灣正體", bcp: "zh-TW", defaultTip: "繁体" },
		"zh-hk": { name: "港澳繁體", bcp: "zh-HK", defaultTip: "港澳" },
		"zh-hans": { name: "简体中文（国际）", bcp: "zh-Hans", defaultTip: "简体" },
		"zh-hant": { name: "繁體中文（國際）", bcp: "zh-Hant", defaultTip: "繁体" },
		"zh-sg": { name: "马新简体", bcp: "zh-SG", defaultTip: "马新" },
		"zh-jp": { name: "日式汉字", bcp: "zh-JP", defaultTip: "日式" }
	};

	/* 常见地区习惯词表（供 OpenCC 试译高亮与离线兜底） */
	var OPENCC_PHRASES = {
		"zh-tw": [
			["配置文件", "設定檔案"], ["开源软件", "開源軟體"], ["软件", "軟體"],
			["服务器", "伺服器"], ["内存", "記憶體"], ["网络", "網路"],
			["磁盘", "磁碟"], ["默认", "預設"], ["数据库", "資料庫"],
			["缓存", "快取"], ["优化", "最佳化"], ["信息", "資訊"],
			["程序", "程式"], ["文件", "檔案"], ["支持", "支援"],
			["队列", "佇列"], ["响应", "回應"], ["本地", "本機"]
		],
		"zh-hk": [
			["配置文件", "設定檔案"], ["服务器", "伺服器"], ["内存", "記憶體"],
			["磁盘", "磁碟"], ["默认", "預設"], ["缓存", "快取"],
			["信息", "資訊"], ["程序", "程式"], ["文件", "檔案"], ["支持", "支援"]
		],
		"zh-sg": [
			["默认", "预设"], ["缓存", "快取"], ["信息", "资讯"],
			["优化", "最佳化"], ["文件", "档案"]
		],
		"zh-jp": [
			["发", "発"], ["对", "対"], ["读", "読"], ["实", "実"],
			["关", "関"], ["应", "応"], ["检", "検"], ["译", "訳"]
		]
	};

	var CHAR_TRAD = [
		["开", "開"], ["软", "軟"], ["并", "並"], ["发", "發"], ["务", "務"],
		["认", "認"], ["启", "啟"], ["缓", "緩"], ["与", "與"], ["数", "數"],
		["据", "據"], ["库", "庫"], ["优", "優"], ["动", "動"], ["当", "當"],
		["内", "內"], ["占", "佔"], ["时", "時"], ["请", "請"], ["检", "檢"],
		["网", "網"], ["络", "絡"], ["队", "隊"], ["盘", "盤"], ["确", "確"],
		["响", "響"], ["应", "應"], ["稳", "穩"], ["统", "統"], ["转", "轉"],
		["换", "換"], ["专", "專"], ["术", "術"], ["语", "語"], ["余", "餘"],
		["这", "這"], ["为", "為"], ["对", "對"], ["从", "從"], ["仅", "僅"],
		["简", "簡"], ["体", "體"], ["词", "詞"], ["页", "頁"], ["点", "點"],
		["后", "後"], ["过", "過"]
	];

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;");
	}

	function applyCharMap(str, pairs) {
		var out = str;
		for (var i = 0; i < pairs.length; i++) {
			out = out.split(pairs[i][0]).join(pairs[i][1]);
		}
		return out;
	}

	function highlightOpenccPhrases(convertedText, target) {
		var rules = OPENCC_PHRASES[target] || [];
		if (!rules.length) {
			return escapeHtml(convertedText);
		}
		var tokens = [{ text: convertedText, matched: false }];
		for (var r = 0; r < rules.length; r++) {
			var dst = rules[r][1];
			if (!dst) {
				continue;
			}
			var nextTokens = [];
			for (var t = 0; t < tokens.length; t++) {
				var tok = tokens[t];
				if (tok.matched || tok.text.indexOf(dst) === -1) {
					nextTokens.push(tok);
					continue;
				}
				var segs = tok.text.split(dst);
				for (var s = 0; s < segs.length; s++) {
					if (segs[s]) {
						nextTokens.push({ text: segs[s], matched: false });
					}
					if (s < segs.length - 1) {
						nextTokens.push({ text: dst, matched: true });
					}
				}
			}
			tokens = nextTokens;
		}
		var html = "";
		for (var i = 0; i < tokens.length; i++) {
			html += tokens[i].matched
				? '<span class="wpcc-bench__phrase" title="OpenCC 地区习惯词替换">' + escapeHtml(tokens[i].text) + "</span>"
				: escapeHtml(tokens[i].text);
		}
		return html;
	}

	function fallbackConvertPlain(chunk, target, engine) {
		if (!chunk || target === "zh-cn" || target === "zh-hans") {
			return escapeHtml(chunk);
		}
		if (engine === "mediawiki") {
			return target === "zh-sg" ? escapeHtml(chunk) : escapeHtml(applyCharMap(chunk, CHAR_TRAD));
		}
		var rules = OPENCC_PHRASES[target] || [];
		var out = chunk;
		for (var i = 0; i < rules.length; i++) {
			out = out.split(rules[i][0]).join(rules[i][1]);
		}
		if (target === "zh-tw" || target === "zh-hk" || target === "zh-hant") {
			out = applyCharMap(out, CHAR_TRAD);
		}
		return highlightOpenccPhrases(out, target);
	}

	function splitProtectionParts(text) {
		var raw = String(text || "").split(/(\[wpcc_nc\][\s\S]*?\[\/wpcc_nc\])/g);
		var result = [];
		for (var i = 0; i < raw.length; i++) {
			if (!raw[i]) {
				continue;
			}
			var match = raw[i].match(/^\[wpcc_nc\]([\s\S]*?)\[\/wpcc_nc\]$/);
			if (match) {
				result.push({ protected: true, text: match[1] });
			} else {
				result.push({ protected: false, text: raw[i] });
			}
		}
		return result;
	}

	function renderFallbackHtml(text, target, engine) {
		var parts = splitProtectionParts(text);
		var html = "";
		for (var i = 0; i < parts.length; i++) {
			html += parts[i].protected
				? '<span class="wpcc-bench__nc" title="局部保护片段，原样保留不转换">' + escapeHtml(parts[i].text) + "</span>"
				: fallbackConvertPlain(parts[i].text, target, engine);
		}
		return html;
	}

	function requestRestConvert(text, target, engine, signal) {
		if (!CFG.restConvertUrl || !window.fetch) {
			return Promise.reject(new Error("REST 接口不可用"));
		}
		var headers = { "Content-Type": "application/json" };
		if (CFG.restNonce) {
			headers["X-WP-Nonce"] = CFG.restNonce;
		}
		return window.fetch(CFG.restConvertUrl, {
			method: "POST",
			credentials: "same-origin",
			headers: headers,
			signal: signal,
			body: JSON.stringify({ text: text, target: target, engine: engine })
		}).then(function (resp) {
			return resp.json().catch(function () {
				return {};
			}).then(function (data) {
				var payload = (data && data.data && typeof data.data === "object") ? data.data : data;
				if (!resp.ok || !payload || typeof payload.converted !== "string") {
					var errMsg = (data && data.message) ? data.message : "实时试译请求失败";
					throw new Error(errMsg);
				}
				return payload;
			});
		});
	}

	function convertPartsViaRest(text, target, engine, signal) {
		var parts = splitProtectionParts(text);
		var tasks = parts.map(function (part) {
			if (part.protected) {
				return Promise.resolve('<span class="wpcc-bench__nc" title="局部保护片段，原样保留不转换">' + escapeHtml(part.text) + "</span>");
			}
			return requestRestConvert(part.text, target, engine, signal).then(function (data) {
				var converted = data.converted;
				return engine === "opencc"
					? highlightOpenccPhrases(converted, target)
					: escapeHtml(converted);
			});
		});
		return Promise.all(tasks).then(function (chunks) {
			return chunks.join("");
		});
	}

	function initConverterPage() {
		var bench = document.getElementById("wpcc-workbench");
		if (!bench) {
			return;
		}
		var input = document.getElementById("wpcc-bench-input");
		var grid = document.getElementById("wpcc-bench-grid");
		var statusEl = document.getElementById("wpcc-bench-status");
		var enginePill = document.getElementById("wpcc-bench-engine-pill");
		var engineRadios = document.querySelectorAll('input[name="wpcc_options[wpcc_engine]"]');
		var moreToggle = document.querySelector('input[name="wpcc_options[wpcc_show_more_langs]"][type="checkbox"]');
		var moreRow = document.getElementById("wpcc-more-langs-row");
		var langToggles = document.querySelectorAll("[data-wpcc-lang-toggle]");
		var langInputs = document.querySelectorAll("[data-wpcc-lang-label]");
		var styleRadios = document.querySelectorAll('input[name="wpcc_options[wpcc_translate_type]"]');
		var ncInput = document.querySelector('input[name="wpcc_options[nctip]"]');
		var switcherBox = document.getElementById("wpcc-switcher-preview");
		var jpRow = document.querySelector('[data-wpcc-lang-item="zh-jp"]');
		var jpCheck = document.querySelector('input[data-wpcc-lang-toggle="zh-jp"]');
		var jpNote = document.getElementById("wpcc-jp-engine-note");
		var sampleBtns = bench.querySelectorAll("[data-wpcc-sample]");

		var debounceTimer = null;
		var activeController = null;
		var seq = 0;

		function setBenchStatus(msg, isWarn) {
			if (!statusEl) {
				return;
			}
			if (!msg) {
				statusEl.textContent = "";
				statusEl.classList.remove("is-warn");
				statusEl.setAttribute("hidden", "");
				return;
			}
			statusEl.textContent = msg;
			statusEl.classList.toggle("is-warn", !!isWarn);
			statusEl.removeAttribute("hidden");
		}

		function getEngine() {
			for (var i = 0; i < engineRadios.length; i++) {
				if (engineRadios[i].checked) {
					return engineRadios[i].value;
				}
			}
			return "mediawiki";
		}

		function isMoreEnabled() {
			return !moreToggle || moreToggle.checked;
		}

		function getActiveLanguages() {
			var baseCodes = { "zh-cn": true, "zh-tw": true, "zh-hk": true };
			var allowMore = isMoreEnabled();
			var list = [];
			for (var i = 0; i < langToggles.length; i++) {
				var chk = langToggles[i];
				var code = chk.getAttribute("data-wpcc-lang-toggle");
				if (!baseCodes[code] && !allowMore) {
					continue;
				}
				if (chk.checked && !chk.disabled) {
					var labelEl = document.querySelector('[data-wpcc-lang-label="' + code + '"]');
					var meta = LANG_META[code] || { name: code, bcp: code, defaultTip: code };
					var tip = labelEl && labelEl.value.trim() ? labelEl.value.trim() : meta.defaultTip;
					list.push({ code: code, name: meta.name, bcp: meta.bcp, tip: tip });
				}
			}
			if (!list.length) {
				list.push({ code: "zh-cn", name: "简体中文", bcp: "zh-CN", tip: "简体" });
			}
			return list;
		}

		function buildPaneShell(langs, initialHtmlMap) {
			var html = "";
			for (var i = 0; i < langs.length; i++) {
				var item = langs[i];
				var body = initialHtmlMap[item.code] || "";
				html += '<div class="wpcc-bench__pane" data-wpcc-pane="' + escapeHtml(item.code) + '">';
				html += '<div class="wpcc-bench__pane-head">';
				html += '<span class="wpcc-bench__pane-title">' + escapeHtml(item.name) + ' <span class="wpcc-bench__pane-tag">' + escapeHtml(item.tip) + "</span></span>";
				html += '<span class="wpcc-bench__pane-code">' + escapeHtml(item.bcp) + "</span>";
				html += "</div>";
				html += '<p class="wpcc-bench__output" data-wpcc-output="' + escapeHtml(item.code) + '">' + body + "</p>";
				html += "</div>";
			}
			grid.innerHTML = html;
		}

		function runBenchLive() {
			if (!grid) {
				return;
			}
			var text = input ? input.value : "";
			var engine = getEngine();
			var langs = getActiveLanguages();
			var mySeq = ++seq;

			if (activeController) {
				activeController.abort();
				activeController = null;
			}

			var initialMap = {};
			for (var i = 0; i < langs.length; i++) {
				initialMap[langs[i].code] = renderFallbackHtml(text, langs[i].code, engine);
			}
			buildPaneShell(langs, initialMap);

			if (!text.trim()) {
				setBenchStatus("", false);
				return;
			}
			if (!CFG.restConvertUrl || !window.fetch) {
				setBenchStatus("当前环境未接入实时接口，正在显示本地预览结果。", true);
				return;
			}

			var controller = typeof AbortController !== "undefined" ? new AbortController() : null;
			activeController = controller;
			var signal = controller ? controller.signal : undefined;

			Promise.all(langs.map(function (lang) {
				return convertPartsViaRest(text, lang.code, engine, signal).then(function (renderedHtml) {
					return { code: lang.code, html: renderedHtml, ok: true };
				}).catch(function (err) {
					if (err && err.name === "AbortError") {
						throw err;
					}
					return { code: lang.code, html: initialMap[lang.code], ok: false, error: err ? err.message : "" };
				});
			})).then(function (results) {
				if (mySeq !== seq) {
					return;
				}
				var hadFailure = false;
				var firstError = "";
				for (var j = 0; j < results.length; j++) {
					var res = results[j];
					var outEl = grid.querySelector('[data-wpcc-output="' + res.code + '"]');
					if (outEl) {
						outEl.innerHTML = res.html;
					}
					if (!res.ok) {
						hadFailure = true;
						if (!firstError && res.error) {
							firstError = res.error;
						}
					}
				}
				if (hadFailure) {
					setBenchStatus("站点实时试译接口暂不可用（" + (firstError || "网络异常") + "），已切换本地回退预览。", true);
				} else {
					setBenchStatus("", false);
				}
			}).catch(function (err) {
				if (err && err.name === "AbortError") {
					return;
				}
				if (mySeq === seq) {
					setBenchStatus("实时试译连接失败，已显示本地预览结果。", true);
				}
			});
		}

		function scheduleBench(immediate) {
			if (debounceTimer) {
				clearTimeout(debounceTimer);
			}
			if (immediate) {
				runBenchLive();
				return;
			}
			debounceTimer = setTimeout(runBenchLive, 220);
		}

		function renderSwitcher() {
			if (!switcherBox) {
				return;
			}
			var styleVal = "1";
			for (var i = 0; i < styleRadios.length; i++) {
				if (styleRadios[i].checked) {
					styleVal = styleRadios[i].value;
				}
			}
			var ncText = ncInput && ncInput.value.trim() ? ncInput.value.trim() : "不转换";
			var langs = getActiveLanguages();
			if (styleVal === "0") {
				var opts = '<option value="nc">' + escapeHtml(ncText) + "</option>";
				for (var j = 0; j < langs.length; j++) {
					opts += '<option value="' + escapeHtml(langs[j].code) + '">' + escapeHtml(langs[j].tip) + "</option>";
				}
				switcherBox.innerHTML = '<select aria-label="前台语言切换器下拉预览">' + opts + "</select>";
			} else {
				var links = '<span class="wpcc-switcher-link is-current">' + escapeHtml(ncText) + "</span>";
				for (var k = 0; k < langs.length; k++) {
					links += '<span class="wpcc-switcher-link">' + escapeHtml(langs[k].tip) + "</span>";
				}
				switcherBox.innerHTML = '<div class="wpcc-switcher-links">' + links + "</div>";
			}
		}

		function syncControlsState(immediate) {
			var engine = getEngine();
			var opencc = engine === "opencc";
			if (enginePill) {
				enginePill.textContent = opencc ? "OpenCC 词汇级" : "MediaWiki 字符级";
			}
			if (moreRow) {
				if (isMoreEnabled()) {
					moreRow.removeAttribute("hidden");
				} else {
					moreRow.setAttribute("hidden", "");
				}
			}
			if (jpCheck) {
				jpCheck.disabled = !opencc;
				if (!opencc) {
					jpCheck.checked = false;
				}
			}
			if (jpRow) {
				jpRow.classList.toggle("is-disabled", !opencc);
			}
			if (jpNote) {
				jpNote.textContent = opencc
					? "仅 OpenCC 引擎支持"
					: "已禁用：需切换为 OpenCC 词汇级引擎后启用";
			}
			scheduleBench(!!immediate);
			renderSwitcher();
		}

		if (input) {
			input.addEventListener("input", function () {
				scheduleBench(false);
			});
		}
		for (var i = 0; i < engineRadios.length; i++) {
			engineRadios[i].addEventListener("change", function () {
				syncControlsState(true);
			});
		}
		if (moreToggle) {
			moreToggle.addEventListener("change", function () {
				syncControlsState(true);
			});
		}
		for (var l = 0; l < langToggles.length; l++) {
			langToggles[l].addEventListener("change", function () {
				scheduleBench(true);
				renderSwitcher();
			});
		}
		for (var li = 0; li < langInputs.length; li++) {
			langInputs[li].addEventListener("input", function () {
				scheduleBench(false);
				renderSwitcher();
			});
		}
		for (var s = 0; s < styleRadios.length; s++) {
			styleRadios[s].addEventListener("change", renderSwitcher);
		}
		if (ncInput) {
			ncInput.addEventListener("input", renderSwitcher);
		}
		for (var b = 0; b < sampleBtns.length; b++) {
			sampleBtns[b].addEventListener("click", function () {
				var key = this.getAttribute("data-wpcc-sample");
				if (SAMPLES[key] && input) {
					input.value = SAMPLES[key];
					for (var x = 0; x < sampleBtns.length; x++) {
						sampleBtns[x].classList.toggle("is-active", sampleBtns[x] === this);
					}
					scheduleBench(true);
				}
			});
		}

		// Preset inline confirmation + live AJAX apply (WPCC_Presets).
		var presetCards = document.querySelectorAll("[data-wpcc-preset]");
		var presetReceipt = document.getElementById("wpcc-preset-receipt");
		for (var p = 0; p < presetCards.length; p++) {
			(function (card) {
				var slug = card.getAttribute("data-wpcc-preset");
				var openBtn = card.querySelector("[data-wpcc-preset-open]");
				var confirmEl = card.querySelector("[data-wpcc-preset-confirm]");
				var applyBtn = card.querySelector("[data-wpcc-preset-apply]");
				var cancelBtn = card.querySelector("[data-wpcc-preset-cancel]");
				if (openBtn && confirmEl) {
					openBtn.addEventListener("click", function () {
						for (var q = 0; q < presetCards.length; q++) {
							var other = presetCards[q].querySelector("[data-wpcc-preset-confirm]");
							if (other && other !== confirmEl) {
								other.setAttribute("hidden", "");
							}
						}
						confirmEl.removeAttribute("hidden");
					});
				}
				if (cancelBtn && confirmEl) {
					cancelBtn.addEventListener("click", function () {
						confirmEl.setAttribute("hidden", "");
					});
				}
				if (applyBtn && confirmEl) {
					applyBtn.addEventListener("click", function () {
						confirmEl.setAttribute("hidden", "");
						applyBtn.disabled = true;
						var body = new URLSearchParams();
						body.set("action", "wpcc_apply_preset");
						body.set("nonce", CFG.presetNonce || "");
						body.set("preset", slug || "");
						window.fetch(CFG.ajaxUrl || "admin-ajax.php", {
							method: "POST",
							credentials: "same-origin",
							headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
							body: body.toString()
						}).then(function (resp) {
							return resp.json().catch(function () { return {}; });
						}).then(function (payload) {
							applyBtn.disabled = false;
							if (!payload || !payload.success) {
								var errMsg = (payload && typeof payload.data === "string") ? payload.data : "套用预设失败，请稍后重试。";
								if (presetReceipt) {
									presetReceipt.textContent = errMsg;
									presetReceipt.classList.add("is-error");
									presetReceipt.removeAttribute("hidden");
								}
								return;
							}
							var data = payload.data || {};
							var opts = data.options || {};
							if (opts.wpcc_engine) {
								for (var r = 0; r < engineRadios.length; r++) {
									engineRadios[r].checked = engineRadios[r].value === opts.wpcc_engine;
								}
							}
							if (moreToggle && typeof opts.wpcc_show_more_langs !== "undefined") {
								moreToggle.checked = !!Number(opts.wpcc_show_more_langs);
							}
							if (Array.isArray(opts.wpcc_used_langs)) {
								for (var lt = 0; lt < langToggles.length; lt++) {
									var c = langToggles[lt].getAttribute("data-wpcc-lang-toggle");
									langToggles[lt].checked = opts.wpcc_used_langs.indexOf(c) !== -1;
								}
							}
							syncControlsState(true);
							if (presetReceipt) {
								presetReceipt.textContent = data.message || "场景预设已生效。";
								presetReceipt.classList.remove("is-error");
								presetReceipt.removeAttribute("hidden");
							}
						}).catch(function () {
							applyBtn.disabled = false;
							if (presetReceipt) {
								presetReceipt.textContent = "网络异常，套用预设失败。";
								presetReceipt.classList.add("is-error");
								presetReceipt.removeAttribute("hidden");
							}
						});
					});
				}
			})(presetCards[p]);
		}

		syncControlsState(true);
	}

	function initRoutingPage() {
		var radios = document.querySelectorAll('input[name="wpcc_options[wpcc_use_permalink]"]');
		var wrap = document.getElementById("wpcc-url-preview-wrap");
		var twEl = document.getElementById("wpcc-url-preview-tw");
		var hkEl = document.getElementById("wpcc-url-preview-hk");
		if (!radios.length || !twEl || !wrap) {
			return;
		}
		var base = (wrap.getAttribute("data-site-base") || "").replace(/\/$/, "");
		var map = {
			"0": { tw: base + "/hello-world/?variant=zh-tw", hk: base + "/hello-world/?variant=zh-hk" },
			"1": { tw: base + "/hello-world/zh-tw/", hk: base + "/hello-world/zh-hk/" },
			"2": { tw: base + "/zh-tw/hello-world/", hk: base + "/zh-hk/hello-world/" }
		};
		function updatePreview() {
			var val = "0";
			for (var i = 0; i < radios.length; i++) {
				if (radios[i].checked) {
					val = radios[i].value;
				}
			}
			var cur = map[val] || map["0"];
			twEl.textContent = cur.tw;
			if (hkEl) {
				hkEl.textContent = cur.hk;
			}
		}
		for (var i = 0; i < radios.length; i++) {
			radios[i].addEventListener("change", updatePreview);
		}
		updatePreview();
	}

	function initExclusionsPage() {
		var input = document.querySelector('input[name="wpcc_options[wpcc_no_conversion_tag]"]');
		var chips = document.querySelectorAll("[data-wpcc-tag-chip]");
		if (!input || !chips.length) {
			return;
		}
		function parseList() {
			return input.value.split(",").map(function (s) { return s.trim(); }).filter(Boolean);
		}
		function sync() {
			var list = parseList();
			for (var i = 0; i < chips.length; i++) {
				var tag = chips[i].getAttribute("data-wpcc-tag-chip");
				chips[i].classList.toggle("is-active", list.indexOf(tag) !== -1);
			}
		}
		for (var i = 0; i < chips.length; i++) {
			chips[i].addEventListener("click", function () {
				var tag = this.getAttribute("data-wpcc-tag-chip");
				var list = parseList();
				var idx = list.indexOf(tag);
				if (idx === -1) {
					list.push(tag);
				} else {
					list.splice(idx, 1);
				}
				input.value = list.join(", ");
				input.dispatchEvent(new Event("input", { bubbles: true }));
				sync();
			});
		}
		input.addEventListener("input", sync);
		sync();
	}

	function initSeoPage() {
		var hreflangChk = document.querySelector('input[name="wpcc_options[wpcc_enable_hreflang_tags]"][type="checkbox"]');
		var xDefaultChk = document.querySelector('input[name="wpcc_options[wpcc_enable_hreflang_x_default]"][type="checkbox"]');
		var xDefaultSel = document.querySelector('select[name="wpcc_options[wpcc_hreflang_x_default]"]');
		var wrap = document.getElementById("wpcc-hreflang-code-wrap");
		var codeBox = wrap ? wrap.querySelector("code") : null;
		if (!codeBox || !wrap) {
			return;
		}
		var base = (wrap.getAttribute("data-site-base") || "").replace(/\/$/, "");
		var enabledRaw = (wrap.getAttribute("data-enabled-langs") || "zh-cn,zh-tw").split(",").map(function (s) {
			return s.trim();
		}).filter(Boolean);

		function syncHreflangCode() {
			var onHreflang = !hreflangChk || hreflangChk.checked;
			var onXDefault = !xDefaultChk || xDefaultChk.checked;
			var defLang = xDefaultSel ? xDefaultSel.value : "zh-cn";
			if (!onHreflang) {
				codeBox.textContent = "<!-- 已关闭多语言关联标记输出 -->";
				return;
			}
			var lines = [];
			for (var i = 0; i < enabledRaw.length; i++) {
				var code = enabledRaw[i];
				var bcp = (LANG_META[code] && LANG_META[code].bcp) ? LANG_META[code].bcp : code;
				lines.push('<link rel="alternate" hreflang="' + bcp + '" href="' + base + "/" + code + '/hello-world/" />');
			}
			if (onXDefault) {
				lines.push('<link rel="alternate" hreflang="x-default" href="' + base + "/" + defLang + '/hello-world/" />');
			}
			codeBox.textContent = lines.join("\n");
		}
		if (hreflangChk) {
			hreflangChk.addEventListener("change", syncHreflangCode);
		}
		if (xDefaultChk) {
			xDefaultChk.addEventListener("change", syncHreflangCode);
		}
		if (xDefaultSel) {
			xDefaultSel.addEventListener("change", syncHreflangCode);
		}
		syncHreflangCode();
	}

	function initToolsActions() {
		var btns = document.querySelectorAll("[data-wpcc-tool-action]");
		for (var i = 0; i < btns.length; i++) {
			btns[i].addEventListener("click", function () {
				var btn = this;
				var action = btn.getAttribute("data-wpcc-tool-action") || "";
				var outId = btn.getAttribute("data-wpcc-tool-out") || "wpcc-tool-result";
				var outEl = document.getElementById(outId);
				if (!action) {
					return;
				}
				var nonce = action === "wpcc_flush_rewrite_rules" ? (CFG.flushNonce || "") : (CFG.toolsNonce || "");
				var body = new URLSearchParams();
				body.set("action", action);
				body.set("nonce", nonce);

				btn.disabled = true;
				window.fetch(CFG.ajaxUrl || "admin-ajax.php", {
					method: "POST",
					credentials: "same-origin",
					headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
					body: body.toString()
				}).then(function (resp) {
					return resp.json().catch(function () { return {}; });
				}).then(function (payload) {
					btn.disabled = false;
					if (!outEl) {
						return;
					}
					if (payload && payload.success) {
						var msg = (payload.data && payload.data.message) ? payload.data.message : (typeof payload.data === "string" ? payload.data : "维护操作已完成。");
						outEl.textContent = msg;
						outEl.classList.remove("is-error");
					} else {
						var err = (payload && typeof payload.data === "string") ? payload.data : "操作执行失败，请检查权限或重试。";
						outEl.textContent = err;
						outEl.classList.add("is-error");
					}
					outEl.removeAttribute("hidden");
				}).catch(function () {
					btn.disabled = false;
					if (outEl) {
						outEl.textContent = "网络请求失败，未能完成维护操作。";
						outEl.classList.add("is-error");
						outEl.removeAttribute("hidden");
					}
				});
			});
		}
	}

	document.addEventListener("DOMContentLoaded", function () {
		initConverterPage();
		initRoutingPage();
		initExclusionsPage();
		initSeoPage();
		initToolsActions();
	});
})();
