/**
 * Live member search — table filter mode and combobox mode.
 * No dependencies. Uses fetch + AbortController.
 *
 * Usage:
 *   LiveSearch.attach({
 *     input:     '#member-search',
 *     results:   '#member-results',   // container that renders matched rows
 *     endpoint:  'api/search-members.php',
 *     mode:      'table' | 'combobox',
 *     urlSync:   true,
 *     memberLink:'member.php?id=',    // prefix for row links in table mode
 *     onSelect:  function (member) {},// combobox only
 *     scope:     'public' | 'admin'
 *   });
 */
(function (global) {
    'use strict';

    var DEBOUNCE_MS = 150;

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c];
        });
    }

    function initials(name) {
        return name.split(/\s+/).slice(0, 2).map(function (w) {
            return w.charAt(0).toUpperCase();
        }).join('');
    }

    function formatDate(yyyymmdd) {
        if (!yyyymmdd) return '';
        var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        var parts = yyyymmdd.split('-');
        if (parts.length !== 3) return yyyymmdd;
        return months[parseInt(parts[1], 10) - 1] + ' ' + parseInt(parts[2], 10) + ', ' + parts[0];
    }

    function attach(opts) {
        var input   = typeof opts.input === 'string'   ? document.querySelector(opts.input)   : opts.input;
        var results = typeof opts.results === 'string' ? document.querySelector(opts.results) : opts.results;
        if (!input) { console.error('LiveSearch: input not found', opts.input); return; }

        var endpoint   = opts.endpoint   || 'api/search-members.php';
        var mode       = opts.mode       || 'table';
        var urlSync    = opts.urlSync !== false;
        var scope      = opts.scope === 'admin' ? 'admin' : 'public';
        var memberLink = opts.memberLink || 'member.php?id=';
        var onSelect   = typeof opts.onSelect === 'function' ? opts.onSelect : null;

        var debounceTimer = null;
        var controller = null;
        var lastQuery = null;
        var activeIndex = -1;
        var cache = new Map();

        // Combobox scaffolding
        var hiddenInput = null;
        if (mode === 'combobox') {
            if (opts.hidden) hiddenInput = typeof opts.hidden === 'string'
                ? document.querySelector(opts.hidden) : opts.hidden;
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = opts.hiddenName || 'member_id';
                input.parentNode.appendChild(hiddenInput);
            }
            input.setAttribute('autocomplete', 'off');
        }
                // Close combobox if clicking outside
        if (mode === 'combobox' && results) {
            document.addEventListener('click', function (ev) {
                // If the click is NOT inside the input's parent container
                if (!input.parentNode.contains(ev.target)) {
                    results.classList.remove('is-open');
                }
            });
        }

        // Spinner
        function showSpinner(visible) {
            var parent = input.parentNode;
            var spinner = parent.querySelector('.search-spinner');
            if (!spinner && visible) {
                spinner = document.createElement('span');
                spinner.className = 'search-spinner';
                spinner.setAttribute('aria-hidden', 'true');
                parent.appendChild(spinner);
            }
            if (spinner) spinner.style.display = visible ? 'inline-block' : 'none';
        }

        // Fetch
        function fetchResults(query) {
            var key = query + '|' + scope;
            if (cache.has(key)) { render(cache.get(key), query); return; }
            if (controller) controller.abort();
            controller = new AbortController();

            var url = endpoint + '?q=' + encodeURIComponent(query);
            if (scope === 'admin') url += '&include_archived=1';

            showSpinner(true);

            fetch(url, { signal: controller.signal, headers: { 'Accept': 'application/json' } })
                .then(function (r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function (data) { cache.set(key, data); render(data, query); })
                .catch(function (err) {
                    if (err.name === 'AbortError') return;
                    console.error('LiveSearch fetch failed:', err, 'URL:', url);
                })
                .finally(function () { showSpinner(false); });
        }

        // Render dispatch
        function render(data, query) {
            if (mode === 'table')    renderTable(data, query);
            if (mode === 'combobox') renderCombobox(data, query);
            syncUrl(query);
        }

        function renderTable(data, query) {
            if (!results) return;
            if (data.count === 0) {
                results.innerHTML =
                    '<div class="search-empty">' +
                    (query === ''
                        ? 'No members found.'
                        : 'No members match "<strong>' + escapeHtml(query) + '</strong>". ' +
                          '<button type="button" class="btn btn-sm btn-ghost" data-clear-search>Clear search</button>') +
                    '</div>';
                var btn = results.querySelector('[data-clear-search]');
                if (btn) btn.addEventListener('click', function () {
                    input.value = '';
                    input.focus();
                    fetchResults('');
                });
                return;
            }

            var html = '<div class="table-wrap" style="box-shadow: none;"><table class="data"><thead><tr>' +
                       '<th></th><th>Name</th><th>Joined</th><th>Status</th><th class="text-right"></th>' +
                       '</tr></thead><tbody>';
            data.results.forEach(function (m) {
                html += '<tr>' +
                    '<td><div class="avatar">' + escapeHtml(initials(m.full_name)) + '</div></td>' +
                    '<td><strong>' + m.full_name_html + '</strong></td>' +
                    '<td class="text-muted text-sm">' + escapeHtml(formatDate(m.joined_at)) + '</td>' +
                    '<td><span class="badge badge-' + (m.status === 'active' ? 'paid' : 'upcoming') + '">' +
                        escapeHtml(m.status.charAt(0).toUpperCase() + m.status.slice(1)) + '</span></td>' +
                    '<td class="text-right"><a href="' + memberLink + m.id + '" class="btn btn-sm btn-ghost">View details</a></td>' +
                    '</tr>';
            });
            html += '</tbody></table></div>';
            if (data.total > data.count) {
                html += '<p class="text-muted text-sm mt-3" style="text-align:center;">' +
                        'Showing first ' + data.count + ' of ' + data.total + '. Refine your search.</p>';
            }
            var headerCount = document.querySelector('[data-member-count]');
            if (headerCount) {
                headerCount.textContent = '(' + data.total + ')';
            }
            results.innerHTML = html;
        }

        function renderCombobox(data, query) {
            if (!results) return;

            // Only open the dropdown while the user is actually in the field.
            // Stops late-arriving fetches from reopening it after a selection or blur.
            if (document.activeElement !== input) return;

            activeIndex = -1;
            if (data.count === 0) {
                results.innerHTML = '<div class="combobox-empty">' +
                    (query === '' ? 'Start typing to search members…' : 'No matches') + '</div>';
                results.classList.add('is-open');
                return;
            }
            var html = '';
            data.results.forEach(function (m) {
                html += '<div class="combobox-option" data-id="' + m.id + '" data-name="' +
                        escapeHtml(m.full_name) + '" role="option">' +
                        m.full_name_html +
                        (m.status === 'archived' ? ' <small class="text-muted">(archived)</small>' : '') +
                        '</div>';
            });
            results.innerHTML = html;
            results.classList.add('is-open');
            results.querySelectorAll('.combobox-option').forEach(function (opt) {
                opt.addEventListener('click', function () { selectCombobox(opt); });
            });
        }

        function selectCombobox(opt) {
            input.value = opt.getAttribute('data-name');
            if (hiddenInput) hiddenInput.value = opt.getAttribute('data-id');

            // Hide the dropdown and clear its HTML so it disappears immediately
            if (results) {
                results.classList.remove('is-open');
                results.innerHTML = '';
            }

            // Remove focus so the dropdown doesn't reopen
            input.blur();

            if (onSelect) onSelect({
                id: parseInt(opt.getAttribute('data-id'), 10),
                full_name: opt.getAttribute('data-name')
            });
        }

        function syncUrl(query) {
            if (!urlSync) return;
            try {
                var url = new URL(window.location.href);
                if (query === '') url.searchParams.delete('q');
                else url.searchParams.set('q', query);
                window.history.replaceState({}, '', url.toString());
            } catch (e) { /* ignore */ }
        }

        // Input handler
        input.addEventListener('input', function () {
            if (mode === 'combobox' && hiddenInput) hiddenInput.value = '';
            clearTimeout(debounceTimer);
            var q = input.value;
            debounceTimer = setTimeout(function () {
                if (q === lastQuery) return;
                lastQuery = q;
                fetchResults(q);
            }, DEBOUNCE_MS);
        });

        // Combobox keyboard
        if (mode === 'combobox') {
            input.addEventListener('keydown', function (ev) {
                var options = results ? results.querySelectorAll('.combobox-option') : [];
                if (ev.key === 'ArrowDown') {
                    ev.preventDefault();
                    activeIndex = Math.min(activeIndex + 1, options.length - 1);
                    options.forEach(function (o, i) { o.classList.toggle('active', i === activeIndex); });
                } else if (ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    activeIndex = Math.max(activeIndex - 1, 0);
                    options.forEach(function (o, i) { o.classList.toggle('active', i === activeIndex); });
                } else if (ev.key === 'Enter') {
                    if (activeIndex >= 0 && options[activeIndex]) {
                        ev.preventDefault();
                        selectCombobox(options[activeIndex]);
                    }
                } else if (ev.key === 'Escape') {
                    if (results) results.classList.remove('is-open');
                }
            });

            input.addEventListener('focus', function () {
                if (input.value === '') {
                    fetchResults('');
                } else if (results && results.innerHTML && !results.classList.contains('is-open')) {
                    // A real selection already exists (hidden ID set): don't auto-open
                    if (hiddenInput && hiddenInput.value !== '') {
                        return;
                    }
                    results.classList.add('is-open');
                }
            });

            // Close the dropdown while the user is typing; it reopens when new results arrive
            input.addEventListener('input', function () {
                if (results) results.classList.remove('is-open');
            });
        }

        // Initial fetch if input has a value (from ?q= in URL or pre-filled by PHP).
        // In combobox mode, skip it when a member is already selected, otherwise
        // the dropdown opens on page load (e.g. after "Preview allocation").
        if (input.value) {
            lastQuery = input.value;
            var alreadySelected = mode === 'combobox' && hiddenInput && hiddenInput.value !== '';
            if (!alreadySelected) {
                fetchResults(input.value);
            }
        }
    }

    global.LiveSearch = { attach: attach };
})(window);