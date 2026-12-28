<style>
    #datatable_wrapper .dataTables_paginate,
    #datatable_wrapper .dataTables_info {
        display: none !important;
    }
</style>
<script>
    $(document).ready(function() {
        var currentSearch = @json(request('search', ''));
        var currentPerPage = {{ (int) request('per_page', $perPage ?? 50) }};
        var timer = null;

        function bindServerSearch() {
            var $input = $('#datatable_filter input');
            if (!$input.length) return false;

            if ($.fn.DataTable.isDataTable('#datatable')) {
                $('#datatable').DataTable().page.len(-1).draw(false);
            }

            var $lenSelect = $('#datatable_length select');
            if ($lenSelect.length) {
                if (!$lenSelect.find('option[value="200"]').length) {
                    $lenSelect.append('<option value="200">200</option>');
                }
                $lenSelect.val(String(currentPerPage));
                $lenSelect.off('change.dt').on('change.srv', function() {
                    var url = new URL(window.location.href);
                    url.searchParams.set('per_page', $(this).val());
                    url.searchParams.delete('page');
                    window.location.href = url.toString();
                });
            }

            if (currentSearch) {
                $input.val(currentSearch);
            }

            $input.off('.dt').on('keydown.srv', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(timer);
                    submitSearch($(this).val());
                }
            }).on('input.srv', function() {
                var val = $(this).val();
                clearTimeout(timer);
                timer = setTimeout(function() {
                    if (val.trim().length >= 2 || (val.trim() === '' && currentSearch !== '')) {
                        submitSearch(val);
                    }
                }, 650);
            });
            return true;
        }

        function submitSearch(val) {
            var url = new URL(window.location.href);
            val = (val || '').trim();
            if (val) {
                url.searchParams.set('search', val);
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.delete('page');
            if (url.toString() !== window.location.href) {
                window.location.href = url.toString();
            }
        }

        if (!bindServerSearch()) {
            setTimeout(bindServerSearch, 300);
        }
    });
</script>
