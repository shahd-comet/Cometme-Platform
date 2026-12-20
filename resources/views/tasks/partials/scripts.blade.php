<style>
    .task-done .task-title { text-decoration: line-through; color: #a1acb8; }
    .task-row .task-delete { cursor: pointer; }
</style>

<script>
    (function () {
        var csrf = '{{ csrf_token() }}';
        var doneId = {{ (int) config('tasks.completed_status_id') }};
        var defaultId = {{ (int) config('tasks.default_status_id') }};
        var week = '{{ $weekStart->toDateString() }}';

        function applyStats(s) {
            $('[data-stat="total"]').text(s.total);
            $('[data-stat="done"]').text(s.done);
            $('[data-stat="in_progress"]').text(s.in_progress);
            $('[data-stat="overdue"]').text(s.overdue);
            $('[data-stat="percent"]').text(s.percent + '%');
            $('#weekProgress').css('width', s.percent + '%').attr('aria-valuenow', s.percent);
        }

        function setStatus($row, statusId) {
            $.ajax({
                url: '{{ url("my-tasks") }}/' + $row.data('id') + '/status',
                type: 'POST',
                data: { _token: csrf, _method: 'PATCH', status_id: statusId, week: week },
                success: function (r) {
                    $row.toggleClass('task-done', r.status === doneId);
                    $row.find('.task-check').prop('checked', r.status === doneId);
                    $row.find('.task-status').val(r.status);
                    applyStats(r.stats);
                },
                error: function () {
                    Swal.fire({ icon: 'error', title: 'Could not update the task', text: 'Reload the page and try again.' });
                }
            });
        }

        $(document).on('change', '.task-check', function () {
            var $row = $(this).closest('.task-row');
            setStatus($row, this.checked ? doneId : defaultId);
        });

        $(document).on('change', '.task-status', function () {
            setStatus($(this).closest('.task-row'), $(this).val());
        });

        $(document).on('click', '.task-delete', function () {
            var $row = $(this).closest('.task-row');
            Swal.fire({
                icon: 'warning',
                title: 'Delete this task?',
                showCancelButton: true,
                confirmButtonText: 'Delete'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: '{{ url("my-tasks") }}/' + $row.data('id'),
                    type: 'POST',
                    data: { _token: csrf, _method: 'DELETE' },
                    success: function () { location.reload(); },
                    error: function () { Swal.fire({ icon: 'error', title: 'You cannot delete this task' }); }
                });
            });
        });
    })();
</script>
