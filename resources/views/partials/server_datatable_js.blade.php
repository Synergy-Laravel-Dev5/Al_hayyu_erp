<style>
    #datatable_wrapper .dataTables_paginate,
    #datatable_wrapper .dataTables_info {
        display: none !important;
    }
</style>
<script>
    (function() {
        var currentSearch = @json(request('search', ''));
        var currentPerPage = {{ (int) request('per_page', $perPage ?? 50) }};
        var timer = null;
        var activeXhr = null;

        function getPaginationBox() {
            var $wrap = $('#datatable').closest('.table-responsive');
            var $next = $wrap.next('.d-flex');
            return $next.length ? $next : null;
        }

        function syncToolbar() {
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#datatable')) {
                var dt = $('#datatable').DataTable();
                if (dt.page.len() !== -1) {
                    dt.page.len(-1).draw(false);
                }
            }
            var $input = $('#datatable_filter input');
            if ($input.length) {
                $input.off('.dt');
                if (currentSearch && !$input.is(':focus')) {
                    $input.val(currentSearch);
                }
            }
            var $lenSelect = $('#datatable_length select');
            if ($lenSelect.length) {
                if (!$lenSelect.find('option[value="200"]').length) {
                    $lenSelect.append('<option value="200">200</option>');
                }
                $lenSelect.off('change.dt').val(String(currentPerPage));
            }
        }

        function loadViaAjax(urlStr) {
            if (activeXhr && activeXhr.readyState !== 4) {
                activeXhr.abort();
            }

            activeXhr = $.ajax({
                url: urlStr,
                type: 'GET',
                dataType: 'html',
                success: function(html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var newRows = doc.querySelectorAll('#datatable tbody tr');

                    try {
                        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#datatable')) {
                            var dt = $('#datatable').DataTable();
                            dt.clear();
                            var validRows = [];
                            newRows.forEach(function(r) {
                                if (!r.querySelector('td[colspan]')) {
                                    validRows.push(r);
                                }
                            });
                            if (validRows.length) {
                                dt.rows.add(validRows);
                            }
                            dt.page.len(-1).draw(false);
                        } else {
                            var tbody = document.querySelector('#datatable tbody');
                            if (tbody) {
                                tbody.innerHTML = '';
                                newRows.forEach(function(r) { tbody.appendChild(r); });
                            }
                        }
                    } catch (domErr) {
                        var tbodyFallback = document.querySelector('#datatable tbody');
                        if (tbodyFallback) {
                            tbodyFallback.innerHTML = '';
                            newRows.forEach(function(r) { tbodyFallback.appendChild(r); });
                        }
                    }

                    var $curPag = getPaginationBox();
                    var newTable = doc.querySelector('#datatable');
                    var newWrap = newTable ? newTable.closest('.table-responsive') : null;
                    var newPag = newWrap ? newWrap.nextElementSibling : null;
                    if ($curPag && newPag && newPag.classList.contains('d-flex')) {
                        $curPag.html(newPag.innerHTML);
                    }
                }
            });
        }

        function submitSearch(val) {
            var url = new URL(window.location.href);
            val = (val || '').trim();
            if (val === currentSearch) return;
            currentSearch = val;
            if (val) {
                url.searchParams.set('search', val);
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.delete('page');
            loadViaAjax(url.toString());
        }

        $(document).on('init.dt.srv', '#datatable', syncToolbar);
        $(document).ready(function() {
            syncToolbar();
            setTimeout(syncToolbar, 350);
            setTimeout(syncToolbar, 900);
        });

        $(document).on('keydown.srv', '#datatable_filter input', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                clearTimeout(timer);
                submitSearch($(this).val());
            }
        });

        $(document).on('input.srv', '#datatable_filter input', function(e) {
            e.stopImmediatePropagation();
            var val = $(this).val();
            clearTimeout(timer);
            timer = setTimeout(function() {
                submitSearch(val);
            }, 400);
        });

        $(document).on('change.srv', '#datatable_length select', function(e) {
            e.stopImmediatePropagation();
            currentPerPage = parseInt($(this).val(), 10) || 50;
            var url = new URL(window.location.href);
            url.searchParams.set('per_page', String(currentPerPage));
            url.searchParams.delete('page');
            loadViaAjax(url.toString());
        });

        $(document).on('click.srvpag', '.pagination a.page-link', function(e) {
            var href = $(this).attr('href');
            if (href && href !== '#') {
                e.preventDefault();
                loadViaAjax(href);
            }
        });
    })();
</script>
